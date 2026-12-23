<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Throwable;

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

        try {
            $this->seed();
        } catch (Throwable $e) {
            $this->components->error('La demo se ha quedado a medias. `make demo` borra todos los datos y la crea de cero.');

            throw $e;
        }
        $this->guide();

        return self::SUCCESS;
    }

    /**
     * Sin una transacción alrededor: los eventos de dominio esperarían a confirmarla y
     * saldrían todos al final, con la hora de ahora. Y en síncrono, sin la cola (#272),
     * solo mientras dura. Si falla, lo que ya estuviera creado se queda.
     */
    private function seed(): void
    {
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);
        try {
            $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        } finally {
            config(['queue.default' => $queue]);
        }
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
        $this->components->info('Cualquiera descarga su ficha de socio para imprimir en Mi cuenta. Unos libros traen ISBN y portada; otros, los datos a mano.');
    }
}
