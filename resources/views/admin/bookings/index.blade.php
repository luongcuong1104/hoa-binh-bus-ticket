@extends('layouts.admin')

@section('title', 'Quản lý vé & Bán vé - Bến Xe Hòa Bình')
@section('page-title', 'Quản lý vé & Bán vé tại quầy')

@section('admin-content')
<div class="space-y-4" x-data="{ showCounterModal: false, selectedTripSeats: [] }">

    {{-- Thông báo lỗi --}}
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 rounded-xl p-3 text-xs text-red-700 font-medium flex items-center">
            <i class="fa-solid fa-circle-xmark mr-2 text-sm"></i> {{ session('error') }}
        </div>
    @endif

    <!-- Top Action & Filter Bar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form action="{{ route('admin.bookings') }}" method="GET" class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
            <input type="text" name="search" value="{{ $search }}" placeholder="Tìm mã đơn, tên, SĐT..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500">
            <select name="payment_status" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500">
                <option value="">-- Trạng thái thanh toán --</option>
                <option value="paid" {{ $paymentStatus == 'paid' ? 'selected' : '' }}>Đã thu</option>
                <option value="pending" {{ $paymentStatus == 'pending' ? 'selected' : '' }}>Chờ thu</option>
                <option value="cancelled" {{ $paymentStatus == 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm">Lọc</button>
                @if(!empty($search) || !empty($paymentStatus))
                    <a href="{{ route('admin.bookings') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs text-center">Xóa</a>
                @endif
            </div>
        </form>

        <button @click="showCounterModal = true" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 whitespace-nowrap self-start sm:self-auto">
            <i class="fa-solid fa-cash-register"></i>
            <span>Bán vé tại quầy</span>
        </button>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-500 border-b border-slate-200 uppercase tracking-wider text-[11px] bg-slate-50/75">
                        <th class="py-2.5 px-3 rounded-l-lg">Mã đơn</th>
                        <th class="py-2.5 px-3">Hành khách</th>
                        <th class="py-2.5 px-3">Tuyến & Giờ</th>
                        <th class="py-2.5 px-3">Ghế</th>
                        <th class="py-2.5 px-3">Tổng tiền</th>
                        <th class="py-2.5 px-3">Kênh bán</th>
                        <th class="py-2.5 px-3">Trạng thái</th>
                        <th class="py-2.5 px-3 text-right rounded-r-lg">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600">
                    @forelse($bookings as $b)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-2.5 px-3 font-mono font-bold text-blue-600">
                                {{ $b->booking_code }}
                                @if($b->created_at)
                                    <span class="block text-[10px] font-sans font-medium text-slate-500 mt-0.5">{{ $b->created_at->format('H:i - d/m/Y') }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="text-slate-900 block font-bold truncate max-w-[120px]">{{ $b->passenger_name }}</span>
                                <span class="text-[10px] text-slate-500 font-mono">{{ $b->passenger_phone }}</span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="font-medium text-slate-800">{{ $b->trip->route->origin }} ➔ {{ $b->trip->route->destination }}</span>
                                <span class="block text-[10px] text-slate-500">{{ $b->trip->departure_time->format('H:i d/m') }}</span>
                            </td>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">
                                {{ $b->tickets->pluck('tripSeat.seat_code')->implode(', ') ?: '—' }}
                            </td>
                            <td class="py-2.5 px-3 font-bold text-sky-700">{{ number_format($b->total_amount) }} đ</td>
                            <td class="py-2.5 px-3">
                                @if($b->isCounterBooking())
                                    <span class="px-2 py-0.5 rounded bg-[#DFD9C8] text-[#5C4632] text-[10px] font-bold">
                                        Tại quầy • {{ $b->counterStaff()?->full_name ?? 'NV quầy' }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-[#F9F8F4] border border-[#DFD9C8] text-slate-700 text-[10px] font-bold">
                                        Khách đặt
                                    </span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">
                                <form action="{{ route('admin.bookings.status', $b->id) }}" method="POST" class="flex items-center gap-1">
                                    @csrf
                                    <select name="payment_status" class="bg-slate-50 border border-slate-300 rounded text-[11px] px-1.5 py-0.5 text-slate-700 focus:bg-white focus:outline-none">
                                        <option value="paid" {{ $b->payment_status == 'paid' ? 'selected' : '' }}>Đã thu</option>
                                        <option value="pending" {{ $b->payment_status == 'pending' ? 'selected' : '' }}>Chờ thu</option>
                                        <option value="cancelled" {{ $b->payment_status == 'cancelled' ? 'selected' : '' }}>Hủy</option>
                                    </select>
                                    <button type="submit" class="px-2 py-0.5 rounded bg-blue-600 hover:bg-blue-700 text-white font-bold text-[10px]">Lưu</button>
                                </form>
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                <a href="{{ route('booking.ticket', $b->booking_code) }}" target="_blank" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[10px] border border-slate-200 inline-block">
                                    In vé
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-6 text-slate-400">Không có vé nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-3 border-t border-slate-100 mt-3">
            {{ $bookings->links() }}
        </div>
    </div>

    <!-- Modal Bán vé tại quầy -->
    <div x-show="showCounterModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.outside="showCounterModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl text-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-1.5">
                    <i class="fa-solid fa-cash-register text-emerald-600"></i>
                    <span>Bán vé tại quầy cho hành khách</span>
                </h3>
                <button @click="showCounterModal = false" class="text-slate-400 hover:text-slate-700 text-base">✕</button>
            </div>

            <form action="{{ route('admin.bookings.counter') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Chuyến xe khởi hành <span class="text-red-500">*</span></label>
                    <select name="trip_id" required class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 text-xs">
                        <option value="">-- Chọn chuyến xe --</option>
                        @foreach($trips as $t)
                            <option value="{{ $t->id }}">
                                #{{ $t->id }} | {{ $t->route->origin }} ➔ {{ $t->route->destination }} ({{ $t->departure_time->format('H:i d/m') }}) - {{ number_format($t->ticket_price) }}đ
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Họ tên hành khách <span class="text-red-500">*</span></label>
                        <input type="text" name="passenger_name" required placeholder="Nguyễn Văn A" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 text-xs">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Số điện thoại <span class="text-red-500">*</span></label>
                        <input type="tel" name="passenger_phone" required placeholder="0912345678" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Mã ghế (VD: A01, A02...) <span class="text-red-500">*</span></label>
                    <input type="text" name="seat_code" required placeholder="A01" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-slate-800 text-xs font-mono uppercase">
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="showCounterModal = false" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold">Hủy</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Thu tiền & Xuất vé</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
