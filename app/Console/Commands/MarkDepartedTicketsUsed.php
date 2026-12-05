<?php

namespace App\Console\Commands;

use App\Models\Ticket;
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
    protected $description = 'Tự động chuyển trạng thái vé đã thanh toán sang đã sử dụng khi đến giờ xe xuất phát';

    /**
     * Thực thi lệnh.
     */
    public function handle(): int
    {
        $updatedCount = Ticket::markDepartedTicketsAsUsed(true);
        $this->info("Đã tự động cập nhật {$updatedCount} vé sang trạng thái đã sử dụng.");

        return self::SUCCESS;
    }
}
