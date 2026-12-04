<?php
/**
 * Install: app/View/Elements/dashboard/Widgets/GalaxyPie.ctp
 * Renders the data returned by GalaxyPieWidget::handler() as an inline SVG pie plus legend.
 */
$slices = empty($data['slices']) ? [] : $data['slices'];
if (empty($slices)) {
    echo '<div style="padding:10px;">' . h(empty($data['message']) ? __('No data.') : $data['message']) . '</div>';
    return;
}
$palette = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#6250d6', '#e34948', '#008300', '#898781'];
$last = count($palette) - 1;
$total = (int)$data['total'];
$sum = array_sum(array_column($slices, 'count'));
$cx = 100; $cy = 100; $r = 95;

$range = '';
if (!empty($data['start']) || !empty($data['end'])) {
    $range = ' (' . h(empty($data['start']) ? 'start' : $data['start']) . ' to ' . h(empty($data['end']) ? 'now' : $data['end']) . ')';
}

$angle = -M_PI / 2;
$paths = '';
foreach ($slices as $i => $s) {
    $colour = $palette[min($i, $last)];
    $tip = h($s['label']) . ': ' . (int)$s['count'] . ' (' . $s['percent'] . '%)';
    if (count($slices) === 1) {
        $paths .= sprintf('<circle cx="%d" cy="%d" r="%d" fill="%s" stroke="#fff" stroke-width="1.5"><title>%s</title></circle>', $cx, $cy, $r, $colour, $tip);
        continue;
    }
    $sweep = 2 * M_PI * $s['count'] / $sum;
    $x1 = $cx + $r * cos($angle);
    $y1 = $cy + $r * sin($angle);
    $angle += $sweep;
    $x2 = $cx + $r * cos($angle);
    $y2 = $cy + $r * sin($angle);
    $large = $sweep > M_PI ? 1 : 0;
    $paths .= sprintf(
        '<path d="M%d,%d L%.2f,%.2f A%d,%d 0 %d 1 %.2f,%.2f Z" fill="%s" stroke="#fff" stroke-width="1.5"><title>%s</title></path>',
        $cx, $cy, $x1, $y1, $r, $r, $large, $x2, $y2, $colour, $tip
    );
}
?>
<div style="padding:8px;">
    <div style="font-weight:bold; margin-bottom:6px;">
        <?= h($data['galaxy']) ?>: <?= $total ?> <?= __('events') ?><?= $range ?>
    </div>
    <div style="display:flex; flex-wrap:wrap; gap:16px; align-items:center;">
        <svg viewBox="0 0 200 200" style="width:200px; height:200px; flex:none;" role="img" aria-label="<?= h($data['galaxy']) ?> events per cluster">
            <?= $paths ?>
        </svg>
        <table style="font-size:12px; border-collapse:collapse;">
            <?php foreach ($slices as $i => $s): ?>
                <tr>
                    <td style="padding:2px 6px 2px 0;"><span style="display:inline-block; width:10px; height:10px; background:<?= $palette[min($i, $last)] ?>;"></span></td>
                    <td style="padding:2px 12px 2px 0;"><?= h($s['label']) ?></td>
                    <td style="padding:2px 12px 2px 0; text-align:right; font-weight:bold;"><?= (int)$s['count'] ?></td>
                    <td style="padding:2px 0; text-align:right;"><?= h($s['percent']) ?>%</td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
