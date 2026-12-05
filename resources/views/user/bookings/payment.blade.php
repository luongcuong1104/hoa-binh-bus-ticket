@extends('layouts.main')

@section('title', 'Cổng Thanh Toán Trực Tuyến - Đơn Vé #' . $booking->booking_code)

@section('content')
<div class="bg-slate-100 py-10" x-data="paymentTimer({{ max(0, \Carbon\Carbon::now()->diffInSeconds($booking->expired_at, false)) }})">
    <div class="max-w-2xl mx-auto px-4 sm:px-6">
        <x-ui.step-progress :currentStep="3" />

        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-blue-800 rounded-3xl text-white p-6 sm:p-8 shadow-xl mb-6">
            <div class="flex items-center justify-between pb-4 border-b border-white/10">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur flex items-center justify-center text-white text-2xl">
                        <i class="fa-solid fa-credit-card"></i>
                    </div>
                    <div>
                        <span class="text-xs text-blue-300 font-semibold block">Cổng thanh toán điện tử VNPay / VietQR</span>
                        <h1 class="text-lg font-bold">Xác nhận thanh toán trực tuyến</h1>
                    </div>
                </div>

                <div class="text-right">
                    <span class="text-[11px] text-blue-200 block">Thời gian giữ chỗ còn:</span>
                    <span class="text-xl font-mono font-bold text-amber-400" x-text="timeLeftFormatted"></span>
                </div>
            </div>

            <!-- Booking brief -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-4 text-xs">
                <div>
                    <span class="text-blue-300 block">Mã đơn đặt vé:</span>
                    <strong class="text-sm font-mono font-bold text-white">{{ $booking->booking_code }}</strong>
                </div>
                <div>
                    <span class="text-blue-300 block">Hành trình:</span>
                    <strong class="text-white">{{ $booking->trip->route->origin }} ➔ {{ $booking->trip->route->destination }}</strong>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <span class="text-blue-300 block">Số tiền thanh toán:</span>
                    <strong class="text-base font-bold text-amber-300">{{ number_format($booking->total_amount, 0, ',', '.') }} đ</strong>
                </div>
            </div>
        </div>

        <!-- Payment Card Container -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-xl p-6 sm:p-8 space-y-6">
            <div class="text-center space-y-2">
                <span class="text-xs font-semibold text-blue-600">Thanh toán an toàn bảo mật</span>
                <h2 class="text-base font-bold text-slate-900">Quét mã VietQR hoặc xác nhận thanh toán</h2>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Hệ thống đang tạm khóa các vị trí ghế <strong class="text-rose-600 font-mono">({{ $booking->tickets->map(fn($t) => $t->tripSeat?->seat_code)->join(', ') }})</strong> trong 15 phút.
                </p>
            </div>

            <!-- QR Code Box -->
            <div class="flex flex-col items-center justify-center p-6 bg-slate-50 rounded-2xl border border-slate-200/80">
                <div class="p-3 bg-white rounded-2xl border border-slate-200 shadow-sm mb-3">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode('THANHTOAN_' . $booking->booking_code . '_' . $booking->total_amount) }}" alt="VietQR" class="w-44 h-44 rounded-xl">
                </div>
                <span class="text-xs font-mono font-bold text-slate-800">Mã giao dịch: {{ $booking->booking_code }}</span>
                <span class="text-[11px] text-slate-400 mt-0.5">Mở App ngân hàng bất kỳ để quét mã thanh toán</span>
            </div>

            <!-- Simulating Actions -->
            <form action="{{ route('booking.payment.process', $booking->booking_code) }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <button type="submit" name="action" value="success" class="w-full py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-lg shadow-emerald-500/25 transition-all flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-circle-check text-sm"></i>
                        <span>Xác Nhận Thanh Toán Thành Công</span>
                    </button>

                    <button type="submit" name="action" value="cancel" data-confirm="Bạn có chắc muốn hủy thanh toán? Ghế sẽ được mở trống ngay lập tức." data-confirm-variant="danger" class="w-full py-3.5 rounded-xl bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 font-bold text-xs transition-colors flex items-center justify-center space-x-2 border border-slate-200">
                        <i class="fa-solid fa-xmark text-sm"></i>
                        <span>Hủy Thanh Toán (Mở khóa ghế)</span>
                    </button>
                </div>
            </form>

            <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 text-[11px] leading-relaxed">
                <i class="fa-solid fa-circle-info mr-1 text-amber-600"></i>
                <strong>Quy định 15 phút:</strong> Nếu không hoàn tất thanh toán trong vòng 15 phút, hệ thống sẽ tự động hủy đơn và chuyển ghế về trạng thái <em>"Trống"</em> để hành khách khác có thể đặt.
            </div>
        </div>
    </div>
</div>

<script>
    function paymentTimer(totalSeconds) {
        return {
            seconds: totalSeconds,
            timer: null,

            init() {
                this.timer = setInterval(() => {
                    if (this.seconds > 0) {
                        this.seconds--;
                    } else {
                        clearInterval(this.timer);
                        alert('Thời gian giữ chỗ 15 phút đã hết. Giao dịch sẽ tự động bị hủy.');
                        window.location.reload();
                    }
                }, 1000);
            },

            get timeLeftFormatted() {
                const m = Math.floor(this.seconds / 60);
                const s = this.seconds % 60;
                return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            }
        };
    }
</script>
@endsection
