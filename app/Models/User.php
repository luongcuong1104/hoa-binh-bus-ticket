<?php

namespace App\Models;

use App\Notifications\VerifyCustomerEmailNotification;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'full_name',
        'email',
        'phone',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'email_verification_code',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => 'integer',
            'email_verified_at' => 'datetime',
            'email_verification_expires_at' => 'datetime',
        ];
    }

    /**
     * Accessor tương thích thuộc tính `name` ánh xạ về `full_name`.
     */
    public function getNameAttribute(): string
    {
        return (string) ($this->full_name ?? $this->username ?? 'Khách hàng');
    }

    /**
     * Sinh mã OTP 6 chữ số ngẫu nhiên có hiệu lực trong 3 phút.
     */
    public function generateEmailVerificationCode(): string
    {
        $code = (string) random_int(100000, 999999);

        $this->forceFill([
            'email_verification_code' => $code,
            'email_verification_expires_at' => Carbon::now()->addMinutes(3),
        ])->save();

        return $code;
    }

    /**
     * Gửi email xác minh chứa cả Mã OTP 6 số và Đường dẫn xác thực.
     */
    public function sendEmailVerificationNotification(): void
    {
        if (empty($this->email)) {
            return;
        }

        $otpCode = $this->generateEmailVerificationCode();
        $this->notify(new VerifyCustomerEmailNotification($otpCode));
    }

    /**
     * Kiểm tra tài khoản có đang hoạt động hay không.
     */
    public function isActive(): bool
    {
        return (int) $this->status === 1;
    }

    /**
     * Kiểm tra quyền Admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Kiểm tra quyền Nhân viên bán vé.
     */
    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    /**
     * Kiểm tra quyền Khách hàng.
     */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Thuộc bộ phận nội bộ (admin hoặc staff).
     */
    public function isInternal(): bool
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    /**
     * Tên nhãn hiển thị vai trò người dùng.
     */
    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Quản trị viên',
            'staff' => 'Nhân viên bán vé',
            default => 'Khách hàng',
        };
    }

    /**
     * Danh sách đơn đặt vé của người dùng.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    /**
     * Danh sách thông báo của người dùng.
     */
    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class, 'user_id');
    }

    /**
     * Danh sách yêu cầu hủy đơn của người dùng.
     */
    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(CancellationRequest::class, 'user_id');
    }
}
