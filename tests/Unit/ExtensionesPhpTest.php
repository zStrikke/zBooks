<?php

/*
| Extensiones de PHP (#189): cada `ext-*` que pide una dependencia tiene que estar
| en la imagen de Docker y en la CI. Si no, `composer install` falla en Docker,
| aunque en la CI pase porque setup-php trae algunas por defecto.
*/

/** @return list<string> las extensiones que piden composer.json y composer.lock */
function requiredExtensions(): array
{
    $root = dirname(__DIR__, 2);
    $lock = json_decode((string) file_get_contents($root.'/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
    $json = json_decode((string) file_get_contents($root.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $requires = [$json['require'] ?? [], $json['require-dev'] ?? []];
    foreach ([...$lock['packages'], ...$lock['packages-dev']] as $package) {
        $requires[] = $package['require'] ?? [];
    }
    $extensions = preg_grep('/^ext-/', array_keys(array_merge(...$requires)));

    return array_values(array_unique(array_map(fn (string $e): string => substr($e, 4), $extensions)));
}

/** Las que vienen con PHP compilado de serie: no hace falta instalarlas */
const BUNDLED = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'iconv', 'json', 'libxml', 'mbstring', 'openssl', 'pcre', 'pdo', 'phar', 'session', 'simplexml', 'sodium', 'spl', 'tokenizer', 'xml', 'xmlreader', 'xmlwriter', 'zlib', 'random', 'reflection', 'standard', 'date'];

it('la imagen de Docker instala todas las extensiones que piden las dependencias', function () {
    $dockerfile = (string) file_get_contents(dirname(__DIR__, 2).'/docker/php/Dockerfile');

    foreach (array_diff(requiredExtensions(), BUNDLED) as $extension) {
        expect($dockerfile)->toMatch('/install-php-extensions[^&]*\b'.$extension.'\b/s', "Falta «{$extension}» en docker/php/Dockerfile");
    }
});

it('la CI declara todas las extensiones que piden las dependencias', function () {
    $ci = (string) file_get_contents(dirname(__DIR__, 2).'/.github/workflows/ci.yml');
    preg_match('/PHP_EXTENSIONS:\s*(.+)/', $ci, $match);

    expect(array_diff(requiredExtensions(), BUNDLED))->each->toBeIn(array_map('trim', explode(',', $match[1] ?? '')));
});

it('encuentra las extensiones que piden las dependencias', function () {
    // Si la lectura dejara de encontrarlas, los dos tests de arriba pasarían sin comprobar nada
    expect(requiredExtensions())->toContain('sockets');
});
