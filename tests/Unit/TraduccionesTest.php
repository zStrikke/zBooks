<?php

/*
| Web traducible (#43, ADR-0011): los textos se escriben en inglés con __() y
| cada uno necesita su traducción al español. Este test falla si alguno no la tiene.
*/

/**
 * Textos de __('…') y @lang('…') en las vistas y el código de la app.
 *
 * @return array<string, list<string>> texto => ficheros donde aparece
 */
function translatableTexts(): array
{
    $texts = [];
    $pattern = '/(?:__|@lang)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/';
    $root = dirname(__DIR__, 2);

    foreach (['resources/views', 'app'] as $folder) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$folder));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            preg_match_all($pattern, (string) file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);
            foreach ($matches as $c) {
                $text = stripslashes($c[1] !== '' ? $c[1] : ($c[2] ?? ''));
                $texts[$text][] = str_replace($root.'/', '', $file->getPathname());
            }
        }
    }

    return $texts;
}

it('cada texto de la web tiene su traducción al español', function () {
    $root = dirname(__DIR__, 2);
    /** @var array<string, string> $spanish */
    $spanish = json_decode((string) file_get_contents($root.'/lang/es.json'), true, flags: JSON_THROW_ON_ERROR);

    $untranslated = [];
    foreach (translatableTexts() as $text => $files) {
        // Claves de fichero (validation.required, auth.failed…): viven en lang/es/<fichero>.php
        if (preg_match('/^([a-z_]+)\.([a-z_.]+)$/', $text, $m) === 1) {
            $group = $root.'/lang/es/'.$m[1].'.php';
            $exists = is_file($group) && data_get(require $group, $m[2]) !== null;
        } else {
            $exists = array_key_exists($text, $spanish);
        }

        if (! $exists) {
            $untranslated[] = "«{$text}» (".implode(', ', array_unique($files)).')';
        }
    }

    expect($untranslated)->toBe([], "Faltan en lang/es.json:\n".implode("\n", $untranslated));
})->group('critico');

it('encuentra los textos de las vistas', function () {
    // Si el patrón dejara de encontrar textos, el test de arriba pasaría sin comprobar nada
    expect(translatableTexts())->toHaveKeys(['My account', 'How it works', 'Member file']);
});
