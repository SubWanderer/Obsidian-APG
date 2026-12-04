<?php
/**
 * Total event count for a set of tags, optionally within a date range.
 *
 * Install: app/Lib/Dashboard/Custom/TagCountWidget.php
 * Also needs: app/View/Elements/dashboard/Widgets/TagCount.ctp
 *
 * Widget config (JSON):
 *   {
 *     "title": "TLP amber and red",           optional: label under the number, default "Events"
 *     "tags": ["tlp:amber", "tlp:red"],       required: tag names; % is a wildcard
 *     "exclude_tags": ["tlp:white"],          optional: tags removed from the counted set (wildcards ok)
 *     "only_events_with": ["..."],            optional: keep only events carrying at least one of these tags
 *     "exclude_events_with": ["..."],         optional: drop events carrying any of these tags
 *     "show_breakdown": false,                optional: also list the count per tag under the total
 *     "start_date": "2026-01-01",             optional, inclusive, filters Event.date
 *     "end_date": "2026-03-31"                optional, inclusive
 *   }
 * The total is the number of DISTINCT events carrying at least one of the counted tags.
 */
class TagCountWidget
{
    public $title = 'Tag count';
    // Custom element: app/View/Elements/dashboard/Widgets/TagCount.ctp
    public $render = 'TagCount';
    public $width = 2;
    public $height = 2;
    // Not cached, so a change in the dashboard date picker shows up on the next load.
    public $cacheLifetime = false;
    public $autoRefreshDelay = false;
    public $description = 'Total number of events carrying the chosen tags. Supports tag wildcards, tag and event exclusions, and a start/end date.';
    public $params = [
        'title' => 'Optional. Label shown under the number. Default: "Events".',
        'tags' => 'Required. Tag names to count; % is a wildcard (e.g. "tlp:%"). An event carrying several is counted once.',
        'exclude_tags' => 'Optional. Tags removed from the counted set (wildcards ok).',
        'only_events_with' => 'Optional. Keep only events carrying at least one of these tags (wildcards ok).',
        'exclude_events_with' => 'Optional. Drop events carrying any of these tags (wildcards ok).',
        'show_breakdown' => 'Optional. true to list the count per tag under the total.',
        'start_date' => 'Optional. Earliest event date (YYYY-MM-DD).',
        'end_date' => 'Optional. Latest event date (YYYY-MM-DD).',
    ];
    public $placeholder = '{
    "title": "TLP amber and red",
    "tags": ["tlp:amber", "tlp:red"],
    "exclude_tags": [],
    "only_events_with": [],
    "exclude_events_with": [],
    "show_breakdown": false,
    "start_date": "2026-01-01",
    "end_date": "2026-03-31"
}';

    public function handler($user, $options = [])
    {
        if (empty($options['tags'])) {
            return ['message' => 'Set "tags" in the widget config.'];
        }
        $label = !empty($options['title']) ? (string)$options['title'] : 'Events';
        $shared = $this->sharedDates($user);
        $start = $this->parseDate($options['start_date'] ?? ($shared['start_date'] ?? null));
        $end = $this->parseDate($options['end_date'] ?? ($shared['end_date'] ?? null));

        $Tag = ClassRegistry::init('Tag');
        $EventTag = ClassRegistry::init('EventTag');
        $Event = ClassRegistry::init('Event');

        $countTags = $this->resolveTags($Tag, $options['tags']);
        if (!empty($options['exclude_tags'])) {
            $countTags = array_diff_key($countTags, $this->resolveTags($Tag, $options['exclude_tags']));
        }
        if (empty($countTags)) {
            return ['message' => 'No matching tags found.'];
        }

        $eventConditions = [];
        if ($start) {
            $eventConditions['Event.date >='] = $start;
        }
        if ($end) {
            $eventConditions['Event.date <='] = $end;
        }
        $visibleIds = $Event->fetchSimpleEventIds($user, ['conditions' => $eventConditions]);

        if (!empty($options['only_events_with']) && !empty($visibleIds)) {
            $keepTags = $this->resolveTags($Tag, $options['only_events_with']);
            $keep = $this->eventsWithTags($EventTag, array_keys($keepTags), $visibleIds);
            $visibleIds = array_values(array_intersect($visibleIds, $keep));
        }
        if (!empty($options['exclude_events_with']) && !empty($visibleIds)) {
            $dropTags = $this->resolveTags($Tag, $options['exclude_events_with']);
            $drop = $this->eventsWithTags($EventTag, array_keys($dropTags), $visibleIds);
            $visibleIds = array_values(array_diff($visibleIds, $drop));
        }

        $perTag = [];
        $allEvents = [];
        foreach (array_chunk($visibleIds, 10000) as $chunk) {
            $rows = $EventTag->find('all', [
                'conditions' => [
                    'EventTag.tag_id' => array_keys($countTags),
                    'EventTag.event_id' => $chunk,
                ],
                'recursive' => -1,
                'fields' => ['EventTag.event_id', 'EventTag.tag_id'],
            ]);
            foreach ($rows as $r) {
                $perTag[$countTags[$r['EventTag']['tag_id']]][$r['EventTag']['event_id']] = true;
                $allEvents[$r['EventTag']['event_id']] = true;
            }
        }

        $breakdown = [];
        if (!empty($options['show_breakdown'])) {
            $counts = array_map('count', $perTag);
            arsort($counts);
            foreach ($counts as $name => $n) {
                $breakdown[] = ['label' => (string)$name, 'count' => $n];
            }
        }

        return [
            'total' => count($allEvents),
            'label' => $label,
            'breakdown' => $breakdown,
            'start' => $start,
            'end' => $end,
        ];
    }

    private function resolveTags($Tag, $patterns)
    {
        $or = [];
        foreach ((array)$patterns as $p) {
            $p = (string)$p;
            if ($p === '') {
                continue;
            }
            $or[] = strpos($p, '%') !== false ? ['Tag.name LIKE' => $p] : ['Tag.name' => $p];
        }
        if (empty($or)) {
            return [];
        }
        return $Tag->find('list', [
            'conditions' => ['OR' => $or],
            'recursive' => -1,
            'fields' => ['Tag.id', 'Tag.name'],
        ]);
    }

    private function eventsWithTags($EventTag, $tagIds, $eventIds)
    {
        if (empty($tagIds)) {
            return [];
        }
        $found = [];
        foreach (array_chunk($eventIds, 10000) as $chunk) {
            $found += $EventTag->find('list', [
                'conditions' => [
                    'EventTag.tag_id' => $tagIds,
                    'EventTag.event_id' => $chunk,
                ],
                'recursive' => -1,
                'fields' => ['EventTag.event_id', 'EventTag.event_id'],
            ]);
        }
        return array_keys($found);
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
