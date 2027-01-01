<?php

use App\Support\Integrations\ErpExchange;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('exchange:run', function (ErpExchange $exchange) {
    $this->line(ErpExchange::configured() ? 'Передано записей: ' . $exchange->run() : 'ERP не подключена');
})->purpose('Передать в ERP новые данные и повторить неудачные отправки');

Schedule::command('exchange:run')->everyMinute();
