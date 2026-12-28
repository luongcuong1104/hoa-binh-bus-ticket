<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tickets:mark-departed-used')->everyMinute();

Artisan::command('trips:notify-lifecycle', function () {
    \App\Models\Trip::syncLifecycleStatuses(true);
    \App\Models\Ticket::markDepartedTicketsAsUsed(true);
})->purpose('Đồng bộ trạng thái chuyến xe/vé và gửi thông báo hành trình');

Schedule::command('trips:notify-lifecycle')->everyMinute();
