<?php

use App\Books\Zbid;
use App\Books\ZbidGenerator;

/*
| ZBID (#107, ADR-0015): formato, lectura de lo que escribe una persona y colisiones
*/

describe('generar', function () {
    it('da 8 caracteres del alfabeto de Crockford, sin I, L, O ni U', function () {
        $isFree = fn (): bool => false;

        foreach (range(1, 200) as $_) {
            expect((new ZbidGenerator)->generate($isFree)->value)
                ->toHaveLength(8)
                ->toMatch('/^[0-9ABCDEFGHJKMNPQRSTVWXYZ]{8}$/');
        }
    });

    it('es aleatorio: no repite en 500 códigos', function () {
        $generator = new ZbidGenerator;
        $codes = array_map(fn () => $generator->generate(fn (): bool => false)->value, range(1, 500));

        expect(array_unique($codes))->toHaveCount(500);
    })->group('critico');

    it('si el código ya existe, genera otro', function () {
        $sequence = [...array_fill(0, 8, 0), ...array_fill(0, 8, 31)];
        $checked = [];

        $generator = new ZbidGenerator(random: function () use (&$sequence) {
            return array_shift($sequence);
        });

        $zbid = $generator->generate(function (string $code) use (&$checked) {
            $checked[] = $code;

            return $code === '00000000';
        });

        expect($zbid->value)->toBe('ZZZZZZZZ')
            ->and($checked)->toBe(['00000000', 'ZZZZZZZZ']);
    });

    it('tras cinco colisiones seguidas, falla en lugar de seguir probando', function () {
        $attempts = 0;

        $taken = function () use (&$attempts) {
            $attempts++;

            return true;
        };

        expect(fn () => (new ZbidGenerator)->generate($taken))->toThrow(RuntimeException::class);

        expect($attempts)->toBe(ZbidGenerator::MAX_ATTEMPTS);
    });
});

describe('leer lo que escribe una persona', function () {
    it('acepta mayúsculas, minúsculas, guiones y espacios', function (string $typed) {
        expect(Zbid::fromInput($typed)?->value)->toBe('7K3MQ9TD');
    })->with([
        'como en la etiqueta' => '7K3M-Q9TD',
        'en minúsculas' => '7k3m-q9td',
        'sin guion' => '7K3MQ9TD',
        'con espacio' => '7k3m q9td',
        'con espacios de más' => '  7K3M - Q9TD  ',
    ]);

    it('lee la O como 0 y la I o la L como 1', function () {
        expect(Zbid::fromInput('oilo-1234')?->value)->toBe('01101234');
    });

    it('rechaza lo que no es un ZBID', function (string $typed) {
        expect(Zbid::fromInput($typed))->toBeNull();
    })->with([
        'vacío' => '',
        'corto' => '7K3M-Q9T',
        'largo' => '7K3M-Q9TDX',
        'con U' => '7K3M-Q9TU',
        'con símbolos' => '7K3M_Q9TD',
        'con prefijo' => 'ZB-7K3M-Q9TD',
        'con letras acentuadas' => '7K3M-Q9TÁ',
    ]);
});

it('se muestra como XXXX-XXXX y se guarda sin guion', function () {
    $zbid = Zbid::fromInput('7k3mq9td');

    expect($zbid->formatted())->toBe('7K3M-Q9TD')
        ->and((string) $zbid)->toBe('7K3MQ9TD');
});
