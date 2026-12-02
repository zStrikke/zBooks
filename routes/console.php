<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Perdido a los 12 meses (#225): lo ejecuta el servicio `scheduler` de Docker. Nunca dos
// a la vez ni en dos servidores (el bloqueo va en la caché, en Redis)
Schedule::command('zbooks:mark-lost')->daily()->withoutOverlapping()->onOneServer();
