@extends('layouts.main')

@section('title', 'Sửa Thông Tin Hành Khách #' . $booking->booking_code)
@section('page-title', 'Sửa Thông Tin Hành Khách')

@section('content')
<div class="py-6 sm:py-8 px-4 sm:px-6">
    <div class="w-full bg-white rounded-3xl border-2 border-sky-200 shadow-lg overflow-hidden">
        <div class="modal-header-sky-pink px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/90 text-sky-600 flex items-center justify-center shadow-xs border border-sky-200">
                    <i class="fa-solid fa-user-pen"></i>
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-black text-slate-900">Sửa thông tin hành khách</h1>
                    <p class="text-xs font-semibold text-slate-600 mt-0.5">
                        Đơn đặt vé <span class="font-mono font-bold text-sky-700">#{{ $booking->booking_code }}</span>
                    </p>
                </div>
            </div>
        </div>

        <form action="{{ route('booking.passenger.update', $booking->booking_code) }}" method="POST" class="p-6 space-y-5">
            @csrf
            @method('PATCH')

            <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-xs text-slate-700 flex items-start gap-2.5">
                <i class="fa-solid fa-circle-info text-sky-600 mt-0.5"></i>
                <span>Nếu bạn đặt vé hộ người thân hoặc nhập nhầm thông tin liên hệ, bạn có thể cập nhật lại họ tên và số điện thoại hành khách tại đây.</span>
            </div>

            <div>
                <label for="passenger_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Họ và tên hành khách <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-sky-500 text-sm">
                        <i class="fa-solid fa-user"></i>
                    </span>
                    <input id="passenger_name" name="passenger_name" type="text" required maxlength="100"
                        value="{{ old('passenger_name', $booking->passenger_name) }}"
                        placeholder="Nhập họ và tên hành khách"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-sky-200 rounded-xl text-sm font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent transition-all">
                </div>
                @error('passenger_name')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="passenger_phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Số điện thoại <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-sky-500 text-sm">
                        <i class="fa-solid fa-phone"></i>
                    </span>
                    <input id="passenger_phone" name="passenger_phone" type="tel" required maxlength="15"
                        value="{{ old('passenger_phone', $booking->passenger_phone) }}"
                        placeholder="Ví dụ: 0912345678"
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-sky-200 rounded-xl text-sm font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent transition-all">
                </div>
                @error('passenger_phone')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-sky-100">
                <a href="{{ route('booking.ticket', $booking->booking_code) }}"
                    class="px-4 py-2.5 rounded-xl border border-sky-200 bg-white hover:bg-sky-50 text-xs font-bold text-slate-700 transition-colors">
                    Hủy
                </a>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl btn-sky-pink text-xs font-bold text-white shadow-sm inline-flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Lưu thay đổi</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection