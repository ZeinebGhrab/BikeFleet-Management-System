<?php

declare(strict_types=1);

namespace App\Core;

/** Accès typé et nettoyé à $_GET / $_POST (toute valeur non scalaire est ignorée). */
final class Request
{
    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function query(string $key, string $default = ''): string
    {
        return self::clean($_GET[$key] ?? null, $default);
    }

    public function post(string $key, string $default = ''): string
    {
        return self::clean($_POST[$key] ?? null, $default);
    }

    /** Valeur POST si présente, sinon GET. */
    public function input(string $key, string $default = ''): string
    {
        return isset($_POST[$key]) ? $this->post($key, $default) : $this->query($key, $default);
    }

    public function queryInt(string $key): ?int
    {
        $v = filter_var($this->query($key), FILTER_VALIDATE_INT);
        return $v === false ? null : (int) $v;
    }

    /** @return array<string,string> toutes les valeurs POST scalaires, nettoyées */
    public function allPost(): array
    {
        $out = [];
        foreach ($_POST as $k => $v) {
            if (is_string($k) && is_scalar($v)) {
                $out[$k] = trim((string) $v);
            }
        }
        return $out;
    }

    private static function clean(mixed $v, string $default): string
    {
        return is_scalar($v) ? trim((string) $v) : $default;
    }
}
