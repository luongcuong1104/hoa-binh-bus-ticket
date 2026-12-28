@extends('layouts.main')

@section('title', 'Xác Nhận Đặt Vé & Thanh Toán - Bến Xe Hòa Bình')

@section('content')
<div class="py-6 sm:py-8">
    <div class="w-full px-4 sm:px-6">
        <!-- Breadcrumb -->
        <nav class="flex text-xs text-slate-500 mb-4 space-x-2">
            <a href="{{ route('home') }}" class="hover:text-sky-600">Trang chủ</a>
            <span>/</span>
            <a href="{{ route('trips.show', $trip->id) }}" class="hover:text-sky-600">Chọn ghế</a>
            <span>/</span>
            <span class="text-slate-800 font-semibold">Xác nhận thông tin & Thanh toán</span>
        </nav>

        <x-ui.step-progress :currentStep="3" />

        <form action="{{ route('booking.store') }}" method="POST">
            @csrf
            <input type="hidden" name="trip_id" value="{{ $trip->id }}">
            <input type="hidden" name="seats" value="{{ $seatCodesParam }}">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left 2 Cols: Passenger Info & Payment Method -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Passenger Info Card -->
                    <div class="bg-white rounded-2xl border border-sky-200 p-6 shadow-sm">
                        <h2 class="text-base font-bold text-slate-900 pb-4 border-b border-sky-100 flex items-center">
                            <span class="w-7 h-7 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center text-xs font-bold mr-2">1</span>
                            Thông tin hành khách đi xe
                        </h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">
                                    Họ và tên hành khách <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="passenger_name" required value="{{ auth()->check() ? auth()->user()->full_name : old('passenger_name') }}" placeholder="Ví dụ: Nguyễn Văn A" class="w-full bg-white border border-sky-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-sky-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">
                                    Số điện thoại liên hệ <span class="text-rose-500">*</span>
                                </label>
                                <input type="tel" name="passenger_phone" required value="{{ auth()->check() ? auth()->user()->phone : old('passenger_phone') }}" placeholder="Ví dụ: 0912345678" class="w-full bg-white border border-sky-300 rounded-xl px-3.5 py-2.5 text-sm font-medium focus:ring-2 focus:ring-sky-500">
                                <span class="text-[11px] text-slate-400 mt-1 block">Tài xế / Nhà xe sẽ gọi số này trước giờ xuất bến.</span>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method Card -->
                    <div class="bg-white rounded-2xl border border-sky-200 p-6 shadow-sm">
                        <h2 class="text-base font-bold text-slate-900 pb-4 border-b border-sky-100 flex items-center">
                            <span class="w-7 h-7 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center text-xs font-bold mr-2">2</span>
                            Phương thức thanh toán
                        </h2>

                        <div class="space-y-3 mt-4" x-data="{ method: 'online' }">
                            <!-- Online QR -->
                            <label @click="method = 'online'"
                                   :class="method === 'online' ? 'bg-[#DFD9C8] border-transparent shadow-[0_6px_14px_-3px_rgba(92,70,50,0.28)]' : 'bg-white border-[#DFD9C8] hover:bg-[#F9F8F4]'"
                                   class="flex items-start p-4 rounded-xl border transition-all cursor-pointer">
                                <input type="radio" name="payment_method" value="online" x-model="method" checked class="mt-1 accent-[#5C4632] text-[#5C4632] focus:ring-[#5C4632]">
                                <div class="ml-3">
                                    <span class="block text-sm font-bold text-[#5C4632]">Thanh toán trực tuyến (Cổng thanh toán điện tử)</span>
                                    <p class="text-xs text-slate-600 mt-0.5">Tạm giữ ghế 15 phút, chuyển sang cổng thanh toán VietQR / Thẻ. Vé phát hành ngay khi thanh toán thành công.</p>
                                </div>
                            </label>

                            <!-- Pay at counter -->
                            <label @click="method = 'counter'"
                                   :class="method === 'counter' ? 'bg-[#DFD9C8] border-transparent shadow-[0_6px_14px_-3px_rgba(92,70,50,0.28)]' : 'bg-white border-[#DFD9C8] hover:bg-[#F9F8F4]'"
                                   class="flex items-start p-4 rounded-xl border transition-all cursor-pointer">
                                <input type="radio" name="payment_method" value="counter" x-model="method" class="mt-1 accent-[#5C4632] text-[#5C4632] focus:ring-[#5C4632]">
                                <div class="ml-3">
                                    <span class="block text-sm font-bold text-[#5C4632]">Giữ chỗ thanh toán tại quầy</span>
                                    <p class="text-xs text-slate-600 mt-0.5">Lưu đơn "Chờ thanh toán" & tạm giữ ghế trong 2 giờ. Quý khách vui lòng đến quầy vé Bến xe Hòa Bình thanh toán trước thời hạn.</p>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right Col: Ticket & Pricing Overview -->
                <div>
                    <div class="bg-white rounded-2xl border border-sky-200 p-6 shadow-sm sticky top-8">
                        <h3 class="text-base font-bold text-slate-900 pb-3 border-b border-sky-100">
                            Tóm tắt đơn đặt vé
                        </h3>

                        <div class="py-4 border-b border-sky-100 space-y-3 text-xs">
                            <div class="flex justify-between items-start">
                                <span class="text-slate-500">Tuyến xe:</span>
                                <span class="font-bold text-slate-900 text-right">{{ $trip->route->origin }} ➔ {{ $trip->route->destination }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Phương tiện:</span>
                                <span class="font-bold text-slate-800">{{ $trip->vehicle->vehicle_type }} ({{ $trip->vehicle->license_plate }})</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Xuất bến:</span>
                                <span class="font-bold text-sky-700">{{ \Carbon\Carbon::parse($trip->departure_time)->format('H:i - d/m/Y') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Vị trí ghế đã chọn:</span>
                                <span class="font-mono font-bold text-sky-700 text-sm">{{ implode(', ', $seatsArray) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Số lượng:</span>
                                <span class="font-bold text-slate-800">{{ $seatCount }} vé</span>
                            </div>
                        </div>

                        <!-- Price summary -->
                        <div class="py-4 border-b border-sky-100 space-y-2">
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>Đơn giá:</span>
                                <span>{{ number_format($trip->ticket_price, 0, ',', '.') }} đ</span>
                            </div>
                            <div class="flex justify-between items-center pt-2">
                                <span class="text-sm font-bold text-slate-900">Tổng thanh toán:</span>
                                <span class="text-2xl font-black text-sky-700">{{ number_format($totalPrice, 0, ',', '.') }} đ</span>
                            </div>
                        </div>

                        <button type="submit" class="w-full mt-6 py-3.5 rounded-xl btn-sky-pink text-white font-extrabold text-sm shadow-lg shadow-sky-500/25 transition-all flex items-center justify-center space-x-2 cursor-pointer">
                            <i class="fa-solid fa-check-to-slot"></i>
                            <span>Xác Nhận Đặt Vé</span>
                        </button>

                        <div class="mt-4 text-[11px] text-slate-400 text-center leading-relaxed">
                            <i class="fa-solid fa-lock text-slate-400 mr-1"></i> Bằng việc bấm xác nhận, bạn đồng ý với Quy định bán vé và chính sách hoàn hủy của Bến xe Hòa Bình.
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
