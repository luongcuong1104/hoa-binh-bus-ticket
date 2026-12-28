@extends('layouts.main')

@section('title', 'Cổng Thanh Toán Trực Tuyến - Đơn Vé #' . $booking->booking_code)

@section('content')
<div class="py-6 sm:py-8" x-data="paymentTimer({{ max(0, \Carbon\Carbon::now()->diffInSeconds($booking->expired_at, false)) }})">
    <div class="w-full px-4 sm:px-6">
        <x-ui.step-progress :currentStep="3" />

        <!-- Header -->
        <div class="bg-white rounded-3xl text-slate-900 border border-slate-200 p-6 sm:p-8 shadow-sm mb-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-200">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 rounded-2xl bg-[#F3F0E6] border border-[#DFD9C8] flex items-center justify-center text-slate-800 text-2xl">
                        <i class="fa-solid fa-credit-card"></i>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 font-semibold block">Cổng thanh toán điện tử VNPay / VietQR</span>
                        <h1 class="text-lg font-bold text-slate-900">Xác nhận thanh toán trực tuyến</h1>
                    </div>
                </div>

                <div class="text-right">
                    <span class="text-[11px] text-slate-500 block">Thời gian giữ chỗ còn:</span>
                    <span class="text-xl font-mono font-bold text-amber-700" x-text="timeLeftFormatted"></span>
                </div>
            </div>

            <!-- Booking brief -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-4 text-xs">
                <div>
                    <span class="text-slate-500 block">Mã đơn đặt vé:</span>
                    <strong class="text-sm font-mono font-bold text-slate-900">{{ $booking->booking_code }}</strong>
                </div>
                <div>
                    <span class="text-slate-500 block">Hành trình:</span>
                    <strong class="text-slate-900">{{ $booking->trip->route->origin }} ➔ {{ $booking->trip->route->destination }}</strong>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <span class="text-slate-500 block">Số tiền thanh toán:</span>
                    <strong class="text-base font-bold text-slate-900">{{ number_format($booking->total_amount, 0, ',', '.') }} đ</strong>
                </div>
            </div>
        </div>

        <!-- Payment Card Container -->
        <div class="bg-white rounded-3xl border border-sky-200 shadow-xl p-6 sm:p-8 space-y-6">
            <div class="text-center space-y-2">
                <span class="text-xs font-semibold text-sky-600">Thanh toán an toàn qua cổng VNPay</span>
                <h2 class="text-base font-bold text-slate-900">Chuyển hướng sang cổng thanh toán điện tử VNPay</h2>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Hệ thống đang tạm khóa các vị trí ghế <strong class="text-sky-700 font-mono">({{ $booking->tickets->map(fn($t) => $t->tripSeat?->seat_code)->join(', ') }})</strong> trong 15 phút.
                </p>
            </div>

            <!-- VNPay Gateway Summary Box -->
            <div class="p-5 bg-sky-100 rounded-2xl border border-sky-300 space-y-3">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500 font-medium">Cổng thanh toán:</span>
                    <span class="font-extrabold text-sky-700 flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-halved"></i> VNPAY Sandbox (ATM / QR / Thẻ nội địa)
                    </span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500 font-medium">Mã giao dịch (TxnRef):</span>
                    <span class="font-mono font-bold text-slate-900">{{ $booking->booking_code }}</span>
                </div>
                <div class="flex items-center justify-between text-xs pt-2 border-t border-sky-200">
                    <span class="text-slate-600 font-bold">Tổng số tiền thanh toán:</span>
                    <span class="font-mono font-black text-base text-sky-700">{{ number_format($booking->total_amount, 0, ',', '.') }} đ</span>
                </div>

                @if(app()->environment('local'))
                    <div class="mt-2 p-3 rounded-xl bg-sky-50 border border-sky-200 text-[11px] text-sky-900 space-y-1">
                        <div class="font-bold flex items-center gap-1.5">
                            <i class="fa-solid fa-credit-card text-sky-600"></i>
                            <span>Thẻ test VNPay Sandbox (Ngân hàng NCB):</span>
                        </div>
                        <div class="font-mono">Số thẻ: <strong>9704198526191432198</strong> • Chủ thẻ: <strong>NGUYEN VAN A</strong></div>
                        <div class="font-mono">Ngày phát hành: <strong>07/15</strong> • OTP: <strong>123456</strong></div>
                    </div>
                @endif
            </div>

            <!-- Actions -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <form action="{{ route('booking.vnpay.redirect', $booking->booking_code) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-3.5 rounded-xl btn-sky-pink text-white font-extrabold text-xs shadow-lg shadow-sky-500/25 transition-all flex items-center justify-center space-x-2 cursor-pointer">
                        <i class="fa-solid fa-up-right-from-square text-sm"></i>
                        <span>Thanh Toán Qua Cổng VNPay</span>
                    </button>
                </form>

                <form action="{{ route('booking.payment.process', $booking->booking_code) }}" method="POST">
                    @csrf
                    <button type="submit" name="action" value="cancel" data-confirm="Bạn có chắc muốn hủy thanh toán? Ghế sẽ được mở trống ngay lập tức." data-confirm-variant="danger" class="w-full py-3.5 rounded-xl bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-600 font-bold text-xs transition-colors flex items-center justify-center space-x-2 border border-slate-200 cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                        <span>Hủy Thanh Toán (Mở khóa ghế)</span>
                    </button>
                </form>
            </div>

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
