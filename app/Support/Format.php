<?php

declare(strict_types=1);

namespace App\Support;

/** Mise en forme des valeurs pour l'affichage (dates FR, états, batteries, durées…). */
final class Format
{
    public const STATES = [
        'disponible'     => ['label' => 'Disponible',     'tone' => 'ok'],
        'en_utilisation' => ['label' => 'En utilisation', 'tone' => 'info'],
        'en_maintenance' => ['label' => 'En maintenance', 'tone' => 'warn'],
        'hors_service'   => ['label' => 'Hors service',   'tone' => 'neutral'],
    ];

    public static function number(float|int|string|null $v, int $decimals = 0): string
    {
        if ($v === null || $v === '' || !is_numeric($v)) {
            return '—';
        }
        return number_format((float) $v, $decimals, ',', "\u{00A0}");
    }

    public static function date(?string $v): string
    {
        $ts = $v ? strtotime($v) : false;
        return $ts === false ? '—' : date('d/m/Y', $ts);
    }

    public static function dateTime(?string $v): string
    {
        $ts = $v ? strtotime($v) : false;
        return $ts === false ? '—' : date('d/m/Y H:i', $ts);
    }

    /** "02:30:00" ou "1 day 03:00:00" (intervalle PostgreSQL) → "2 h 30 min". */
    public static function interval(?string $v): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        if (!preg_match('/^(?:(\d+) days? )?(\d+):(\d{2}):(\d{2})/', $v, $m)) {
            return $v;
        }
        return self::minutes(((int) $m[1]) * 1440 + (int) $m[2] * 60 + (int) $m[3]);
    }

    /** Durée en minutes → "2 h 30 min", "45 min", "1 j 3 h". */
    public static function minutes(int $total): string
    {
        $total = max(0, $total);
        $d = intdiv($total, 1440);
        $h = intdiv($total % 1440, 60);
        $min = $total % 60;
        if ($d > 0) {
            return $d . ' j' . ($h > 0 ? " {$h} h" : '');
        }
        if ($h > 0) {
            return $h . ' h' . ($min > 0 ? sprintf(' %02d min', $min) : '');
        }
        return $min . ' min';
    }

    public static function stateLabel(string $state): string
    {
        return self::STATES[$state]['label'] ?? $state;
    }

    public static function badge(string $text, string $tone = 'neutral'): string
    {
        return '<span class="badge badge-' . e($tone) . '">' . e($text) . '</span>';
    }

    public static function stateBadge(string $state): string
    {
        $s = self::STATES[$state] ?? ['label' => $state, 'tone' => 'neutral'];
        return self::badge($s['label'], $s['tone']);
    }

    /** Jauge de batterie : barre colorée + pourcentage. */
    public static function battery(int $pct): string
    {
        $pct = max(0, min(100, $pct));
        $tone = $pct >= 50 ? 'ok' : ($pct >= 20 ? 'warn' : 'danger');
        return '<span class="meter-inline" title="' . $pct . ' %">'
            . '<span class="meter"><span class="meter-fill meter-' . $tone . '" style="width:' . $pct . '%"></span></span>'
            . '<span class="meter-value">' . $pct . ' %</span></span>';
    }

    /**
     * Cellule de tableau générique, d'après le nom de colonne SQL (en minuscules).
     * @return array{html:string, sort:string, num:bool}
     */
    public static function cell(string $col, ?string $val): array
    {
        if ($val === null || $val === '') {
            return ['html' => '<span class="muted">—</span>', 'sort' => '', 'num' => false];
        }

        switch ($col) {
            case 'etatvelo':
                return ['html' => self::stateBadge($val), 'sort' => $val, 'num' => false];
            case 'terminee':
                $done = in_array($val, ['t', 'true', '1'], true);
                return [
                    'html' => self::badge($done ? 'Terminée' : 'En cours', $done ? 'ok' : 'warn'),
                    'sort' => $done ? '1' : '0',
                    'num'  => false,
                ];
            case 'niveaubatterie':
                return ['html' => self::battery((int) $val), 'sort' => (string) (int) $val, 'num' => true];
            case 'dateheuredepart':
            case 'dateheureretour':
                return ['html' => e(self::dateTime($val)), 'sort' => (string) strtotime($val), 'num' => false];
            case 'dateintervention':
            case 'dateadhesion':
            case 'datemiseenservice':
                return ['html' => e(self::date($val)), 'sort' => (string) strtotime($val), 'num' => false];
            case 'dureeintervention':
            case 'duree_totale_indisponibilite':
                return ['html' => e(self::interval($val)), 'sort' => $val, 'num' => false];
        }

        if (is_numeric($val)) {
            $decimals = str_contains($val, '.') && (str_contains($col, 'km') || str_contains($col, 'distance')) ? 2 : 0;
            $isId = $col === 'rang' || str_starts_with($col, 'id') || str_starts_with($col, 'reference');
            return [
                'html' => $isId ? e($val) : e(self::number($val, $decimals)),
                'sort' => $val,
                'num'  => !$isId,
            ];
        }

        return ['html' => e($val), 'sort' => mb_strtolower($val), 'num' => false];
    }

    /** Valeur brute pour l'export CSV (dates lisibles, booléens en clair). */
    public static function csv(string $col, ?string $val): string
    {
        if ($val === null) {
            return '';
        }
        return match ($col) {
            'dateheuredepart', 'dateheureretour' => self::dateTime($val),
            'dateintervention', 'dateadhesion', 'datemiseenservice' => self::date($val),
            'dureeintervention', 'duree_totale_indisponibilite' => self::interval($val),
            'terminee' => in_array($val, ['t', 'true', '1'], true) ? 'Terminée' : 'En cours',
            'etatvelo' => self::stateLabel($val),
            default => $val,
        };
    }
}
