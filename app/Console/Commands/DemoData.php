<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Datos de demostración en Barcelona (#34). Separado de `db:seed` y nunca en
 * producción. Se puede repetir: rehace la demo sin tocar lo demás.
 */
class DemoData extends Command
{
    protected $signature = 'zbooks:demo';

    protected $description = 'Crea (o rehace) los datos de demostración en Barcelona';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->components->error('La demo nunca se crea en producción.');

            return self::FAILURE;
        }

        DB::transaction(fn () => $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]));

        $this->components->info('Demo lista. Entra como demo_ana (ana@'.DemoSeeder::DOMAIN.') con la contraseña «'.DemoSeeder::PASSWORD.'»: su zona está en Gràcia.');
        $this->components->bulletList([
            '«Libros cerca»: '.route('books.nearby'),
            'El viaje más largo: «La sombra del viento», de Barcelona a Perpiñán.',
        ]);

        return self::SUCCESS;
    }
}
