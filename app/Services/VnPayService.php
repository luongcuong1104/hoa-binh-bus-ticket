<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;

class VnPayService
{
    /**
     * Tạo URL chuyển hướng sang cổng thanh toán VNPay (chuẩn v2.1.0, HMAC-SHA512).
     */
    public function createPaymentUrl(Booking $booking, string $ipAddress, string $returnUrl): string
    {
        $tmnCode = (string) config('services.vnpay.tmn_code');
        $hashSecret = (string) config('services.vnpay.hash_secret');
        $vnpUrl = (string) config('services.vnpay.url');

        if ($tmnCode === '' || $hashSecret === '' || $vnpUrl === '') {
            throw new \RuntimeException('Chưa cấu hình đầy đủ thông tin kết nối VNPay.');
        }

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $expireAt = $booking->expired_at
            ? $booking->expired_at->copy()->timezone('Asia/Ho_Chi_Minh')
            : $now->copy()->addMinutes(15);

        if ($expireAt->lessThanOrEqualTo($now)) {
            $expireAt = $now->copy()->addMinutes(5);
        }

        $normalizedIp = ($ipAddress === '::1' || $ipAddress === '') ? '127.0.0.1' : $ipAddress;

        $inputData = [
            'vnp_Version' => '2.1.0',
            'vnp_TmnCode' => $tmnCode,
            'vnp_Amount' => (int) round((float) $booking->total_amount) * 100,
            'vnp_Command' => 'pay',
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => $normalizedIp,
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Thanh toan ve xe ' . $booking->booking_code,
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_TxnRef' => $booking->booking_code,
            'vnp_ExpireDate' => $expireAt->format('YmdHis'),
        ];

        ksort($inputData);

        $hashDataParts = [];
        $queryParts = [];
        foreach ($inputData as $key => $value) {
            $encodedKey = urlencode((string) $key);
            $encodedValue = urlencode((string) $value);
            $hashDataParts[] = $encodedKey . '=' . $encodedValue;
            $queryParts[] = $encodedKey . '=' . $encodedValue;
        }

        $hashData = implode('&', $hashDataParts);
        $vnpSecureHash = hash_hmac('sha512', $hashData, $hashSecret);

        return $vnpUrl . '?' . implode('&', $queryParts) . '&vnp_SecureHash=' . $vnpSecureHash;
    }

    /**
     * Kiểm tra tính toàn vẹn chữ ký HMAC-SHA512 do VNPay trả về.
     */
    public function verifySignature(array $params): bool
    {
        $hashSecret = (string) config('services.vnpay.hash_secret');
        $secureHash = (string) ($params['vnp_SecureHash'] ?? '');

        if ($hashSecret === '' || $secureHash === '') {
            return false;
        }

        $vnpData = [];
        foreach ($params as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'vnp_') && !in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true)) {
                $vnpData[$key] = (string) $value;
            }
        }

        ksort($vnpData);

        $hashParts = [];
        foreach ($vnpData as $key => $value) {
            $hashParts[] = urlencode($key) . '=' . urlencode($value);
        }

        $expectedHash = hash_hmac('sha512', implode('&', $hashParts), $hashSecret);

        return hash_equals(strtolower($expectedHash), strtolower($secureHash));
    }
}
