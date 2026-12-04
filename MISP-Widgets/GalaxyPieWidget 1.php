<?php
/**
 * Pie chart of events per cluster for any galaxy, optionally within a date range.
 *
 * Install: app/Lib/Dashboard/Custom/GalaxyPieWidget.php
 * Also needs: app/View/Elements/dashboard/Widgets/GalaxyPie.ctp
 *
 * Widget config (JSON):
 *   {
 *     "galaxy": "BPC: campaign",          required: galaxy name, type or uuid; or a list to combine galaxies
 *     "clusters": ["Cluster A", "..."],   optional: only these clusters (name or uuid); default is all
 *     "exclude_clusters": ["Cluster B"],  optional: leave these out (name or uuid); applied after "clusters"
 *     "exclude_events_with": ["..."],     optional: drop events tagged with these clusters/tags (any galaxy)
 *     "exclude_events_with_galaxies": ["..."], optional: drop events tagged with any cluster of these galaxies
 *     "start_date": "2026-01-01",         optional, inclusive, filters Event.date
 *     "end_date": "2026-03-31"            optional, inclusive
 *   }
 */
class GalaxyPieWidget
{
    public $title = 'Galaxy pie';
    // Custom element: app/View/Elements/dashboard/Widgets/GalaxyPie.ctp (2.5.x ships no Pie renderer)
    public $render = 'GalaxyPie';
    public $width = 4;
    public $height = 4;
    // Not cached, so a change in the dashboard date picker shows up on the next load.
    public $cacheLifetime = false;
    public $autoRefreshDelay = false;
    public $description = 'Events per cluster of a chosen galaxy, with counts and share of the galaxy total. Filterable by start and end date.';
    public $params = [
        'galaxy' => 'Required. Galaxy name, type or uuid, or a list of them to combine several galaxies, e.g. "BPC: campaign" or ["BPC: campaign", "BPC: actor"].',
        'clusters' => 'Optional. List of cluster names or uuids to include. Default: all clusters in the galaxy.',
        'exclude_clusters' => 'Optional. List of cluster names or uuids to leave out. Applied after "clusters".',
        'exclude_events_with' => 'Optional. Cluster names, uuids, tag names or plain tags, from ANY galaxy. Events carrying one are removed before counting.',
        'exclude_events_with_galaxies' => 'Optional. Galaxy names, types or uuids. Events carrying any cluster of these galaxies are removed before counting.',
        'start_date' => 'Optional. Earliest event date (YYYY-MM-DD).',
        'end_date' => 'Optional. Latest event date (YYYY-MM-DD).',
    ];
    public $placeholder = '{
    "galaxy": "BPC: campaign",
    "clusters": [],
    "exclude_clusters": [],
    "exclude_events_with": [],
    "exclude_events_with_galaxies": [],
    "start_date": "2026-01-01",
    "end_date": "2026-03-31"
}';

    public function handler($user, $options = [])
    {
        if (empty($options['galaxy'])) {
            return $this->empty('Set "galaxy" in the widget config.');
        }
        $shared = $this->sharedDates($user);
        $start = $this->parseDate($options['start_date'] ?? ($shared['start_date'] ?? null));
        $end = $this->parseDate($options['end_date'] ?? ($shared['end_date'] ?? null));
        $wanted = [];
        if (!empty($options['clusters'])) {
            $wanted = array_map('strval', (array)$options['clusters']);
        }
        $excluded = [];
        if (!empty($options['exclude_clusters'])) {
            $excluded = array_map('strval', (array)$options['exclude_clusters']);
        }

        $Galaxy = ClassRegistry::init('Galaxy');
        $GalaxyCluster = ClassRegistry::init('GalaxyCluster');
        $Tag = ClassRegistry::init('Tag');
        $EventTag = ClassRegistry::init('EventTag');
        $Event = ClassRegistry::init('Event');

        $needles = array_map('strval', (array)$options['galaxy']);
        $found = $Galaxy->find('all', [
            'conditions' => ['OR' => [
                'Galaxy.name' => $needles,
                'Galaxy.type' => $needles,
                'Galaxy.uuid' => $needles,
            ]],
            'recursive' => -1,
            'fields' => ['Galaxy.id', 'Galaxy.name'],
        ]);
        if (empty($found)) {
            return $this->empty('Galaxy not found: ' . implode(', ', $needles));
        }
        $galaxyNames = [];
        foreach ($found as $g) {
            $galaxyNames[$g['Galaxy']['id']] = $g['Galaxy']['name'];
        }
        $multi = count($galaxyNames) > 1;
        // Header text; with several galaxies it lists them all.
        $galaxy = ['Galaxy' => ['name' => implode(' + ', $galaxyNames)]];

        $clusterConditions = ['GalaxyCluster.galaxy_id' => array_keys($galaxyNames)];
        if (!empty($wanted)) {
            $clusterConditions['OR'] = [
                'GalaxyCluster.value' => $wanted,
                'GalaxyCluster.uuid' => $wanted,
            ];
        }
        if (!empty($excluded)) {
            $clusterConditions['NOT'] = ['OR' => [
                'GalaxyCluster.value' => $excluded,
                'GalaxyCluster.uuid' => $excluded,
            ]];
        }
        $clusters = $GalaxyCluster->find('all', [
            'conditions' => $clusterConditions,
            'recursive' => -1,
            'fields' => ['GalaxyCluster.value', 'GalaxyCluster.tag_name', 'GalaxyCluster.galaxy_id'],
        ]);
        if (empty($clusters)) {
            return $this->empty('No matching clusters in ' . $galaxy['Galaxy']['name']);
        }
        $tagNameToLabel = [];
        foreach ($clusters as $c) {
            $name = $c['GalaxyCluster']['value'];
            if ($multi) {
                $name = $galaxyNames[$c['GalaxyCluster']['galaxy_id']] . ': ' . $name;
            }
            $tagNameToLabel[$c['GalaxyCluster']['tag_name']] = $name;
        }

        $tags = $Tag->find('all', [
            'conditions' => ['Tag.name' => array_keys($tagNameToLabel)],
            'recursive' => -1,
            'fields' => ['Tag.id', 'Tag.name'],
        ]);
        $tagIdToLabel = [];
        foreach ($tags as $t) {
            $tagIdToLabel[$t['Tag']['id']] = $tagNameToLabel[$t['Tag']['name']];
        }
        if (empty($tagIdToLabel)) {
            return $this->result($galaxy, [], 0, $start, $end);
        }

        $eventConditions = [];
        if ($start) {
            $eventConditions['Event.date >='] = $start;
        }
        if ($end) {
            $eventConditions['Event.date <='] = $end;
        }
        $visibleIds = $Event->fetchSimpleEventIds($user, ['conditions' => $eventConditions]);

        // Drop events carrying any of the "exclude_events_with*" tags, whatever galaxy they come from.
        $dropTagNames = [];
        if (!empty($options['exclude_events_with'])) {
            $items = array_map('strval', (array)$options['exclude_events_with']);
            $rows = $GalaxyCluster->find('all', [
                'conditions' => ['OR' => [
                    'GalaxyCluster.value' => $items,
                    'GalaxyCluster.uuid' => $items,
                    'GalaxyCluster.tag_name' => $items,
                ]],
                'recursive' => -1,
                'fields' => ['GalaxyCluster.tag_name'],
            ]);
            foreach ($rows as $r) {
                $dropTagNames[] = $r['GalaxyCluster']['tag_name'];
            }
            $dropTagNames = array_merge($dropTagNames, $items); // plain tag names work too
        }
        if (!empty($options['exclude_events_with_galaxies'])) {
            $items = array_map('strval', (array)$options['exclude_events_with_galaxies']);
            $dropGalaxies = $Galaxy->find('all', [
                'conditions' => ['OR' => [
                    'Galaxy.name' => $items,
                    'Galaxy.type' => $items,
                    'Galaxy.uuid' => $items,
                ]],
                'recursive' => -1,
                'fields' => ['Galaxy.id'],
            ]);
            $dropGalaxyIds = array_column(array_column($dropGalaxies, 'Galaxy'), 'id');
            if (!empty($dropGalaxyIds)) {
                $rows = $GalaxyCluster->find('all', [
                    'conditions' => ['GalaxyCluster.galaxy_id' => $dropGalaxyIds],
                    'recursive' => -1,
                    'fields' => ['GalaxyCluster.tag_name'],
                ]);
                foreach ($rows as $r) {
                    $dropTagNames[] = $r['GalaxyCluster']['tag_name'];
                }
            }
        }
        if (!empty($dropTagNames) && !empty($visibleIds)) {
            $dropTags = $Tag->find('list', [
                'conditions' => ['Tag.name' => array_values(array_unique($dropTagNames))],
                'recursive' => -1,
                'fields' => ['Tag.id', 'Tag.id'],
            ]);
            if (!empty($dropTags)) {
                $dropEvents = [];
                foreach (array_chunk($visibleIds, 10000) as $chunk) {
                    $ids = $EventTag->find('list', [
                        'conditions' => [
                            'EventTag.tag_id' => array_values($dropTags),
                            'EventTag.event_id' => $chunk,
                        ],
                        'recursive' => -1,
                        'fields' => ['EventTag.event_id', 'EventTag.event_id'],
                    ]);
                    $dropEvents += $ids;
                }
                $visibleIds = array_values(array_diff($visibleIds, array_keys($dropEvents)));
            }
        }

        $perCluster = [];
        $galaxyEvents = [];
        foreach (array_chunk($visibleIds, 10000) as $chunk) {
            $rows = $EventTag->find('all', [
                'conditions' => [
                    'EventTag.tag_id' => array_keys($tagIdToLabel),
                    'EventTag.event_id' => $chunk,
                ],
                'recursive' => -1,
                'fields' => ['EventTag.event_id', 'EventTag.tag_id'],
            ]);
            foreach ($rows as $r) {
                $label = $tagIdToLabel[$r['EventTag']['tag_id']];
                $eid = $r['EventTag']['event_id'];
                $perCluster[$label][$eid] = true;
                $galaxyEvents[$eid] = true;
            }
        }

        $total = count($galaxyEvents);
        $counts = array_map('count', $perCluster);
        arsort($counts);
        $slices = [];
        foreach ($counts as $label => $n) {
            $slices[] = [
                'label' => (string)$label,
                'count' => $n,
                'percent' => round(100 * $n / $total, 1),
            ];
        }
        return $this->result($galaxy, $slices, $total, $start, $end);
    }

    private function result($galaxy, $slices, $total, $start, $end)
    {
        return [
            'slices' => $slices,
            'total' => $total,
            'galaxy' => $galaxy['Galaxy']['name'],
            'start' => $start,
            'end' => $end,
        ];
    }

    private function empty($message)
    {
        return ['slices' => [], 'total' => 0, 'message' => $message];
    }

    /**
     * Dates shared by every dashboard widget. Precedence (highest first):
     *   1. the widget's own start_date / end_date
     *   2. the viewing user's picker value (user setting "dashboard_dates")
     *   3. app/Config/dashboard_dates.json: {"start_date": "...", "end_date": "..."}
     */
    private function sharedDates($user)
    {
        $dates = [];
        $file = APP . 'Config' . DS . 'dashboard_dates.json';
        if (is_readable($file)) {
            $json = json_decode(file_get_contents($file), true);
            if (is_array($json)) {
                $dates = $json;
            }
        }
        if (!empty($user['id'])) {
            $raw = ClassRegistry::init('UserSetting')->getValueForUser($user['id'], 'dashboard_dates');
            $mine = is_string($raw) ? json_decode($raw, true) : $raw;
            if (is_array($mine)) {
                foreach (['start_date', 'end_date'] as $k) {
                    if (!empty($mine[$k])) {
                        $dates[$k] = $mine[$k];
                    }
                }
            }
        }
        return $dates;
    }

    private function parseDate($value)
    {
        if (empty($value)) {
            return null;
        }
        $ts = strtotime($value);
        return $ts === false ? null : date('Y-m-d', $ts);
    }
}
