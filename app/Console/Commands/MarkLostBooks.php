<?php

namespace App\Console\Commands;

use App\Actions\Books\MarkLostBooks as MarkLostBooksAction;
use Illuminate\Console\Command;

/**
 * Perdido a los 12 meses (#225): la tarea programada de cada día (routes/console.php).
 */
class MarkLostBooks extends Command
{
    protected $signature = 'zbooks:mark-lost';

    protected $description = 'Da por perdidos los libros liberados o en manos de un invitado sin noticias en 12 meses';

    public function handle(MarkLostBooksAction $action): int
    {
        $this->components->info(trans_choice(':count book marked as lost|:count books marked as lost', $action->markLost()));

        return self::SUCCESS;
    }
}
