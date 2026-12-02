<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Datos de demostración en Barcelona (#34). Separado de `db:seed` y nunca en
 * producción. Solo para enseñarlo antes de tener datos de verdad: con `--fresh`
 * (`make demo`) borra antes todos los datos con `migrate:fresh --seed` (#245).
 */
class DemoData extends Command
{
    protected $signature = 'zbooks:demo {--fresh : Borra antes todos los datos (migrate:fresh --seed)}';

    protected $description = 'Crea la demostración en Barcelona; con --fresh, borra antes todos los datos';

    public function handle(): int
    {
        $refusal = $this->refusal();
        if ($refusal !== null) {
            $this->components->error($refusal);

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        }

        DB::transaction(fn () => $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]));
        $this->guide();

        return self::SUCCESS;
    }

    /** Por qué no se crea: nunca en producción (antes de borrar nada) ni encima de otra demo */
    private function refusal(): ?string
    {
        if (app()->isProduction()) {
            return 'La demo nunca se crea en producción.';
        }

        if (! $this->option('fresh') && User::where('email', 'like', '%@'.DemoSeeder::DOMAIN)->exists()) {
            return 'Ya hay una demo. `make demo` borra todos los datos y la crea de cero.';
        }

        return null;
    }

    private function guide(): void
    {
        $this->components->info('Demo lista. Todas las personas entran con la contraseña «'.DemoSeeder::PASSWORD.'». Qué enseña cada una:');
        $this->components->twoColumnDetail('<fg=gray>Persona</>', '<fg=gray>Caso</>');
        foreach (DemoSeeder::GUIDE as $username => $case) {
            $this->components->twoColumnDetail($username, $case);
        }
    }
}
