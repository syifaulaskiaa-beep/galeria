<?php

use Illuminate\Support\Facades\Schedule;

// Scheduler: jalankan `php artisan schedule:work` (lokal) atau cron `* * * * * php artisan schedule:run` (server).
Schedule::command('galeria:process')->everyMinute()->withoutOverlapping();
