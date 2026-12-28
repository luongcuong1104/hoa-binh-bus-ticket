<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\Trip;
use Illuminate\Console\Command;

class MarkDepartedTicketsUsed extends Command
{
    /**
     * Tên và tham số lệnh Artisan.
     */
    protected $signature = 'tickets:mark-departed-used';

    /**
     * Mô tả lệnh Artisan.
     */
    protected $description = 'Tự động đồng bộ trạng thái chuyến xe (đã xuất bến / đã hoàn thành) và vé (đã lên xe / đã hoàn thành)';

    /**
     * Thực thi lệnh.
     */
    public function handle(): int
    {
        $updatedTrips = Trip::syncLifecycleStatuses(true);
        $updatedTickets = Ticket::markDepartedTicketsAsUsed(true);
        $this->info("Đã đồng bộ {$updatedTrips} chuyến xe và {$updatedTickets} vé.");

        return self::SUCCESS;
    }
}
