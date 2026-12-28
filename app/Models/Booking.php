<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'bookings';

    public $timestamps = true;

    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_CANCELLED,
        self::STATUS_EXPIRED,
    ];

    protected $fillable = [
        'booking_code',
        'user_id',
        'trip_id',
        'passenger_name',
        'passenger_phone',
        'total_amount',
        'payment_method',
        'payment_status',
        'booked_by',
        'expired_at',
        'created_at',
        'printed_by',
        'printed_at',
        'print_count',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'trip_id' => 'integer',
            'total_amount' => 'decimal:2',
            'expired_at' => 'datetime',
            'created_at' => 'datetime',
            'printed_by' => 'integer',
            'printed_at' => 'datetime',
            'print_count' => 'integer',
        ];
    }

    /**
     * Kiểm tra đơn đặt vé được xuất trực tiếp tại quầy bởi nhân viên/quản trị viên.
     */
    public function isCounterBooking(): bool
    {
        return in_array($this->booked_by, ['staff', 'counter'], true);
    }

    /**
     * Nhân viên / quản trị viên thực hiện bán vé tại quầy (nếu là đơn bán tại quầy).
     */
    public function counterStaff(): ?User
    {
        if (!$this->isCounterBooking()) {
            return null;
        }

        return $this->user;
    }

    /**
     * Chuỗi hiển thị ngắn gọn thông tin nhân viên bán vé tại quầy.
     */
    public function counterStaffDisplay(): string
    {
        $staff = $this->counterStaff();
        if (!$staff) {
            return 'Nhân viên quầy';
        }

        $identifier = $staff->username ?: ($staff->phone ?: null);

        return $identifier
            ? "{$staff->full_name} ({$identifier})"
            : (string) $staff->full_name;
    }

    /**
     * Người dùng sở hữu đơn đặt vé (nếu có).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Nhân viên / quản trị viên thực hiện in vé gần nhất.
     */
    public function printedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    /**
     * Chuyến xe của đơn đặt vé.
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    /**
     * Các vé chi tiết trong đơn đặt vé.
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'booking_id');
    }

    /**
     * Danh sách yêu cầu hủy đơn của đơn đặt vé này.
     */
    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(CancellationRequest::class, 'booking_id');
    }

    /**
     * Yêu cầu hủy đơn mới nhất (nếu có).
     */
    public function latestCancellationRequest(): HasOne
    {
        return $this->hasOne(CancellationRequest::class, 'booking_id')->latestOfMany();
    }
}
