<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Prediksi kebutuhan dijalankan bulanan dini hari agar tidak mengganggu
 * jam pelayanan (TECH-STACK 7.4).
 */
Schedule::command('prediksi:jalankan')
    ->monthlyOn(1, '01:00')
    ->withoutOverlapping();
