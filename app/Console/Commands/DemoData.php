<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Datos de demostración en Barcelona (#34). Separado de `db:seed` y nunca en
 * producción. Solo para enseñarlo antes de tener datos de verdad: `make demo` borra
 * todos los datos (`migrate:fresh --seed`) y lo llama; aquí solo se crea (#245).
 */
class DemoData extends Command
{
    protected $signature = 'zbooks:demo';

    protected $description = 'Crea la demostración en Barcelona sobre una base de datos recién creada (make demo)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->components->error('La demo nunca se crea en producción.');

            return self::FAILURE;
        }

        if (User::where('email', 'like', '%@'.DemoSeeder::DOMAIN)->exists()) {
            $this->components->error('Ya hay una demo. `make demo` borra todos los datos y la crea de cero.');

            return self::FAILURE;
        }

        DB::transaction(fn () => $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]));

        $this->components->info('Demo lista. Todas las personas entran con la contraseña «'.DemoSeeder::PASSWORD.'». Qué enseña cada una:');
        $this->components->twoColumnDetail('<fg=gray>Persona</>', '<fg=gray>Caso</>');
        foreach (DemoSeeder::GUIDE as $username => $case) {
            $this->components->twoColumnDetail($username, $case);
        }

        return self::SUCCESS;
    }
}
