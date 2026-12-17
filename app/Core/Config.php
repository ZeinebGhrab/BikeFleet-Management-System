<?php

declare(strict_types=1);

namespace App\Core;

/** Lecture des fichiers config/*.php (chacun retourne un tableau). */
final class Config
{
    /** @var array<string,array<string,mixed>> */
    private static array $files = [];
    private static string $dir = '';

    public static function setDirectory(string $dir): void
    {
        self::$dir = rtrim($dir, '/');
    }

    /** Ex. Config::get('app.name', 'VéloMétropole') */
    public static function get(string $key, mixed $default = null): mixed
    {
        [$file, $path] = array_pad(explode('.', $key, 2), 2, null);
        $data = self::load((string) $file);
        if ($path === null) {
            return $data ?: $default;
        }
        foreach (explode('.', $path) as $part) {
            if (!is_array($data) || !array_key_exists($part, $data)) {
                return $default;
            }
            $data = $data[$part];
        }
        return $data;
    }

    public static function exists(string $file): bool
    {
        return is_file(self::$dir . "/{$file}.php");
    }

    private static function load(string $file): array
    {
        if (!isset(self::$files[$file])) {
            $path = self::$dir . "/{$file}.php";
            $data = is_file($path) ? require $path : [];
            self::$files[$file] = is_array($data) ? $data : [];
        }
        return self::$files[$file];
    }
}
