<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Validation générique pilotée par les définitions de champs (catalogues).
 *
 * Champ : name, label, type (text|email|tel|number|decimal|hours|date|select), required, min, max, maxlength,
 *         options (clé d'un jeu d'options ou tableau valeur => libellé), fallback (valeur si vide), column.
 * Résultat : valeurs nettoyées indexées par colonne SQL (null si vide) + erreurs indexées par nom de champ.
 */
final class Validator
{
    /**
     * @param list<array<string,mixed>> $fields
     * @param array<string,string> $input
     * @param array<string,list<array{id:string,label:string}>> $optionSets
     * @return array{0:array<string,mixed>,1:array<string,string>}
     */
    public static function validate(array $fields, array $input, array $optionSets = []): array
    {
        $values = [];
        $errors = [];

        foreach ($fields as $f) {
            $name = (string) $f['name'];
            $column = (string) ($f['column'] ?? $name);
            $raw = trim((string) ($input[$name] ?? ''));
            $required = (bool) ($f['required'] ?? false);

            if ($raw === '' && isset($f['fallback'])) {
                $raw = (string) $f['fallback'];
            }
            if ($raw === '') {
                if ($required) {
                    $errors[$name] = 'Ce champ est obligatoire.';
                }
                $values[$column] = null;
                continue;
            }

            $type = (string) ($f['type'] ?? 'text');
            $error = null;
            $value = $raw;

            switch ($type) {
                case 'email':
                    if (!filter_var($raw, FILTER_VALIDATE_EMAIL)) {
                        $error = 'Adresse e-mail invalide.';
                    }
                    break;

                case 'number':
                    $int = filter_var($raw, FILTER_VALIDATE_INT);
                    if ($int === false) {
                        $error = 'Entrez un nombre entier.';
                    } else {
                        $error = self::range((float) $int, $f);
                        $value = (int) $int;
                    }
                    break;

                case 'decimal':
                case 'hours':
                    $norm = str_replace(',', '.', $raw);
                    if (!is_numeric($norm)) {
                        $error = 'Entrez un nombre (ex. 3.5).';
                    } else {
                        $error = self::range((float) $norm, $f);
                        $value = $type === 'hours' ? $norm . ' hours' : $norm;
                    }
                    break;

                case 'date':
                    $d = \DateTime::createFromFormat('Y-m-d', $raw);
                    if (!$d || $d->format('Y-m-d') !== $raw) {
                        $error = 'Date invalide.';
                    } elseif (($f['max'] ?? null) === 'today' && $raw > date('Y-m-d')) {
                        $error = 'La date ne peut pas être dans le futur.';
                    }
                    break;

                case 'select':
                    $allowed = array_map(static fn($o) => (string) $o['id'], self::options($f, $optionSets));
                    if (!in_array($raw, $allowed, true)) {
                        $error = 'Choix invalide.';
                    }
                    break;

                default:
                    if (isset($f['maxlength']) && mb_strlen($raw) > (int) $f['maxlength']) {
                        $error = 'Maximum ' . (int) $f['maxlength'] . ' caractères.';
                    }
            }

            if ($error !== null) {
                $errors[$name] = $error;
                $values[$column] = null;
            } else {
                $values[$column] = $value;
            }
        }

        return [$values, $errors];
    }

    /**
     * Valeurs initiales d'un formulaire (clé "default" des champs ; 'today' = date du jour).
     * @param list<array<string,mixed>> $fields
     * @return array<string,string>
     */
    public static function defaults(array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            if (isset($f['default'])) {
                $out[(string) $f['name']] = $f['default'] === 'today' ? date('Y-m-d') : (string) $f['default'];
            }
        }
        return $out;
    }

    /**
     * Options d'un champ select, normalisées.
     * @return list<array{id:string,label:string,data?:array<string,string>,disabled?:bool}>
     */
    public static function options(array $field, array $optionSets): array
    {
        $opts = $field['options'] ?? [];
        if (is_string($opts)) {
            return $optionSets[$opts] ?? [];
        }
        $out = [];
        foreach ($opts as $value => $label) {
            $out[] = ['id' => (string) $value, 'label' => (string) $label];
        }
        return $out;
    }

    private static function range(float $v, array $f): ?string
    {
        if (isset($f['min']) && is_numeric($f['min']) && $v < (float) $f['min']) {
            return 'Minimum : ' . $f['min'] . '.';
        }
        if (isset($f['max']) && is_numeric($f['max']) && $v > (float) $f['max']) {
            return 'Maximum : ' . $f['max'] . '.';
        }
        return null;
    }
}
