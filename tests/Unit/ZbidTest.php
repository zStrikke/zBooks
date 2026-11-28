<?php

use App\Books\Zbid;
use App\Books\ZbidGenerator;

/*
| ZBID (#107, ADR-0015): formato, lectura de lo que escribe una persona y colisiones
*/

describe('generar', function () {
    it('da 8 caracteres del alfabeto de Crockford, sin I, L, O ni U', function () {
        $libre = fn (): bool => false;

        foreach (range(1, 200) as $_) {
            expect((new ZbidGenerator)->generate($libre)->value)
                ->toHaveLength(8)
                ->toMatch('/^[0-9ABCDEFGHJKMNPQRSTVWXYZ]{8}$/');
        }
    });

    it('es aleatorio: no repite en 500 códigos', function () {
        $generador = new ZbidGenerator;
        $codigos = array_map(fn () => $generador->generate(fn (): bool => false)->value, range(1, 500));

        expect(array_unique($codigos))->toHaveCount(500);
    })->group('critico');

    it('si el código ya existe, genera otro', function () {
        $secuencia = [...array_fill(0, 8, 0), ...array_fill(0, 8, 31)];
        $consultados = [];

        $generador = new ZbidGenerator(random: function () use (&$secuencia) {
            return array_shift($secuencia);
        });

        $zbid = $generador->generate(function (string $codigo) use (&$consultados) {
            $consultados[] = $codigo;

            return $codigo === '00000000';
        });

        expect($zbid->value)->toBe('ZZZZZZZZ')
            ->and($consultados)->toBe(['00000000', 'ZZZZZZZZ']);
    });

    it('tras cinco colisiones seguidas, falla en lugar de seguir probando', function () {
        $intentos = 0;

        $ocupado = function () use (&$intentos) {
            $intentos++;

            return true;
        };

        expect(fn () => (new ZbidGenerator)->generate($ocupado))->toThrow(RuntimeException::class);

        expect($intentos)->toBe(ZbidGenerator::MAX_ATTEMPTS);
    });
});

describe('leer lo que escribe una persona', function () {
    it('acepta mayúsculas, minúsculas, guiones y espacios', function (string $escrito) {
        expect(Zbid::fromInput($escrito)?->value)->toBe('7K3MQ9TD');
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

    it('rechaza lo que no es un ZBID', function (string $escrito) {
        expect(Zbid::fromInput($escrito))->toBeNull();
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
