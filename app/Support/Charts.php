<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Graphiques SVG / HTML générés côté serveur : aucune bibliothèque JS,
 * couleurs pilotées par les variables CSS (thèmes clair / sombre).
 */
final class Charts
{
    /**
     * Anneau de répartition.
     * @param list<array{label:string,value:int,tone:string}> $segments
     */
    public static function donut(array $segments, string $centerLabel): string
    {
        $total = array_sum(array_column($segments, 'value'));
        $svg = '<svg class="donut" viewBox="0 0 42 42" role="img" aria-label="' . e($centerLabel) . '">'
            . '<circle class="donut-track" cx="21" cy="21" r="15.9155" fill="none" stroke-width="5"/>';

        $offset = 25.0; // départ à midi
        foreach ($segments as $s) {
            if ($total <= 0 || $s['value'] <= 0) {
                continue;
            }
            $pct = $s['value'] / $total * 100;
            $svg .= sprintf(
                '<circle class="donut-seg tone-%s" cx="21" cy="21" r="15.9155" fill="none" stroke-width="5" stroke-dasharray="%.3F %.3F" stroke-dashoffset="%.3F"><title>%s : %d</title></circle>',
                e($s['tone']),
                $pct,
                100 - $pct,
                $offset,
                e($s['label']),
                $s['value']
            );
            $offset -= $pct;
        }
        $svg .= '</svg>';

        $legend = '<ul class="legend">';
        foreach ($segments as $s) {
            $legend .= '<li><i class="dot tone-bg-' . e($s['tone']) . '"></i><span>' . e($s['label'])
                . '</span><b>' . (int) $s['value'] . '</b></li>';
        }
        $legend .= '</ul>';

        return '<div class="donut-block"><div class="donut-wrap">' . $svg
            . '<div class="donut-center"><strong>' . (int) $total . '</strong><span>' . e($centerLabel) . '</span></div></div>'
            . $legend . '</div>';
    }

    /**
     * Histogramme vertical.
     * @param list<array{label:string,value:int|float}> $items
     */
    public static function columns(array $items, string $ariaLabel = 'Histogramme'): string
    {
        if ($items === []) {
            return '<p class="muted">Pas encore de données.</p>';
        }
        $w = 640;
        $h = 240;
        $padL = 34;
        $padR = 8;
        $padT = 16;
        $padB = 30;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;

        $max = max(1, (float) max(array_column($items, 'value')));
        $step = self::niceStep($max / 4);
        $top = $step * ceil($max / $step);

        $svg = sprintf('<svg class="columns" viewBox="0 0 %d %d" role="img" aria-label="%s" preserveAspectRatio="xMidYMid meet">', $w, $h, e($ariaLabel));
        for ($v = 0.0; $v <= $top + 0.001; $v += $step) {
            $y = $padT + $plotH - ($v / $top) * $plotH;
            $svg .= sprintf('<line class="grid" x1="%d" x2="%d" y1="%.1F" y2="%.1F"/>', $padL, $w - $padR, $y, $y);
            $svg .= sprintf('<text class="axis" x="%d" y="%.1F" text-anchor="end">%s</text>', $padL - 6, $y + 3.5, e(Format::number($v)));
        }

        $n = count($items);
        $slot = $plotW / $n;
        $bar = min(38, $slot * 0.62);
        foreach ($items as $i => $it) {
            $x = $padL + $slot * $i + ($slot - $bar) / 2;
            $bh = ($it['value'] / $top) * $plotH;
            $y = $padT + $plotH - $bh;
            $svg .= sprintf(
                '<rect class="bar" x="%.1F" y="%.1F" width="%.1F" height="%.1F" rx="4"><title>%s : %s</title></rect>',
                $x,
                $y,
                $bar,
                max(0.0, $bh),
                e($it['label']),
                e(Format::number($it['value']))
            );
            if ($it['value'] > 0) {
                $svg .= sprintf('<text class="val" x="%.1F" y="%.1F" text-anchor="middle">%s</text>', $x + $bar / 2, $y - 5, e(Format::number($it['value'])));
            }
            $svg .= sprintf('<text class="axis" x="%.1F" y="%d" text-anchor="middle">%s</text>', $x + $bar / 2, $h - 10, e($it['label']));
        }
        return $svg . '</svg>';
    }

    /**
     * Classement en barres horizontales (HTML).
     * @param list<array{label:string,value:int,hint?:string}> $items
     */
    public static function rank(array $items, string $unit = ''): string
    {
        if ($items === []) {
            return '<p class="muted">Pas encore de données.</p>';
        }
        $max = max(1, (int) max(array_column($items, 'value')));
        $html = '<ol class="rank">';
        foreach ($items as $it) {
            $pct = round($it['value'] / $max * 100);
            $html .= '<li><div class="rank-head"><span class="rank-label">' . e($it['label'])
                . (isset($it['hint']) ? ' <small class="muted">' . e($it['hint']) . '</small>' : '')
                . '</span><b>' . e(Format::number($it['value'])) . e($unit) . '</b></div>'
                . '<div class="meter"><span class="meter-fill meter-primary" style="width:' . $pct . '%"></span></div></li>';
        }
        return $html . '</ol>';
    }

    private static function niceStep(float $raw): float
    {
        if ($raw <= 1) {
            return 1.0;
        }
        $pow = 10 ** floor(log10($raw));
        foreach ([1, 2, 5, 10] as $m) {
            if ($raw <= $m * $pow) {
                return (float) ($m * $pow);
            }
        }
        return (float) (10 * $pow);
    }
}
