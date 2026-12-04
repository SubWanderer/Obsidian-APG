<?php
/**
 * Install: app/View/Elements/dashboard/Widgets/TagCount.ctp
 * Renders the data returned by TagCountWidget::handler() as a big total with an optional per-tag list.
 */
if (!isset($data['total'])) {
    echo '<div style="padding:10px;">' . h(empty($data['message']) ? __('No data.') : $data['message']) . '</div>';
    return;
}
$range = '';
if (!empty($data['start']) || !empty($data['end'])) {
    $range = h(empty($data['start']) ? 'start' : $data['start']) . ' to ' . h(empty($data['end']) ? 'now' : $data['end']);
}
?>
<div style="padding:12px; text-align:center;">
    <div style="font-size:48px; font-weight:bold; line-height:1.1;"><?= number_format((int)$data['total']) ?></div>
    <div style="font-size:14px; margin-top:4px;"><?= h($data['label']) ?></div>
    <?php if ($range !== ''): ?>
        <div style="font-size:12px; color:#898781; margin-top:2px;"><?= $range ?></div>
    <?php endif; ?>
    <?php if (!empty($data['breakdown'])): ?>
        <table style="font-size:12px; border-collapse:collapse; margin:10px auto 0;">
            <?php foreach ($data['breakdown'] as $b): ?>
                <tr>
                    <td style="padding:2px 12px 2px 0; text-align:left;"><?= h($b['label']) ?></td>
                    <td style="padding:2px 0; text-align:right; font-weight:bold;"><?= number_format((int)$b['count']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
