<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Synchronize official external maritime RSS/Atom feeds respectfully every 5 minutes using conditional GET.
Schedule::command('maritime:news-sync')
    ->everyFiveMinutes()
    ->withoutOverlapping(4)
    ->runInBackground();
