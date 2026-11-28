<?php

namespace App\Panel;

use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

/**
 * Pantallas validadas para el panel (#115): las capturas de docs/diseno por
 * versión, emparejadas en móvil y escritorio, con su HTML si existe.
 */
class DesignScreens
{
    /**
     * @return array<string, list<array{screen: string, movil: string|null, escritorio: string|null, otras: list<string>}>> versión → pantallas
     */
    public static function byVersion(): array
    {
        $root = base_path('docs/diseno');
        $versions = [];

        if (! is_dir($root)) {
            return [];
        }

        foreach (Finder::create()->files()->in($root)->path('capturas')->name('*.png')->sortByName() as $file) {
            $version = Str::before($file->getRelativePathname(), '/');
            [$device, $screen] = self::split($file->getFilenameWithoutExtension());
            $versions[$version][$screen] ??= ['screen' => $screen, 'movil' => null, 'escritorio' => null, 'otras' => []];
            $path = 'docs/diseno/'.$file->getRelativePathname();
            $device === null ? $versions[$version][$screen]['otras'][] = $path : $versions[$version][$screen][$device] = $path;
        }

        krsort($versions, SORT_NATURAL);

        return array_map(array_values(...), $versions);
    }

    /**
     * @return array{0: 'movil'|'escritorio'|null, 1: string}
     */
    private static function split(string $name): array
    {
        foreach (['movil', 'escritorio'] as $device) {
            if (str_starts_with($name, $device.'-')) {
                return [$device, Str::after($name, $device.'-')];
            }
        }

        return [null, $name];
    }
}
