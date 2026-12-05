@extends('layouts.admin')

@section('title', 'Thống Kê Doanh Thu - Bến Xe Hòa Bình')
@section('page-title', 'Báo cáo & Thống kê doanh thu bán vé')

@section('admin-content')
<div class="space-y-5" x-data="{
    periodType: '{{ $periodType ?? 'month' }}',
    showDetailModal: false,
    selectedBooking: null,
    openDetail(b) {
        this.selectedBooking = b;
        this.showDetailModal = true;
    }
}">

    <!-- BỘ LỌC THỜI GIAN & TUYẾN ĐƯỜNG (Tinh giản gọn gàng) -->
    <form method="GET" action="{{ route('admin.dashboard') }}" class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-sm space-y-3 text-xs">
        <input type="hidden" name="period_type" :value="periodType">

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="inline-flex flex-wrap items-center gap-1 bg-slate-100 p-1 rounded-xl">
                <button type="button" @click="periodType = 'day'"
                        :class="periodType === 'day' ? 'bg-orange-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">Ngày</button>
                <button type="button" @click="periodType = 'month'"
                        :class="periodType === 'month' ? 'bg-orange-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">Tháng</button>
                <button type="button" @click="periodType = 'year'"
                        :class="periodType === 'year' ? 'bg-orange-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">Năm</button>
                <button type="button" @click="periodType = 'custom'"
                        :class="periodType === 'custom' ? 'bg-orange-600 text-white font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                        class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">Tùy chọn</button>
            </div>

            <span class="text-[11px] font-bold text-orange-700 bg-orange-50 border border-orange-200 px-3 py-1 rounded-lg">
                {{ $filterTitle }}
            </span>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <div x-show="periodType === 'day'" class="w-full sm:w-44">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Chọn ngày</label>
                <input type="date" name="date" value="{{ $selectedDate ?? date('Y-m-d') }}"
                       class="w-full h-10 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5 text-[13px] leading-normal text-slate-900 focus:bg-white focus:ring-2 focus:ring-orange-500 font-semibold">
            </div>

            <div x-show="periodType === 'month'" class="w-full sm:w-44">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Chọn tháng</label>
                <select name="month" class="w-full h-10 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5 text-[13px] leading-normal text-slate-900 focus:bg-white focus:ring-2 focus:ring-orange-500 font-semibold">
                    @php
                        $currentYear = Carbon\Carbon::now()->year;
                        $selectedMonthVal = $selectedMonth ?? date('Y-m');
                    @endphp
                    @for($m = 12; $m >= 1; $m--)
                        @php
                            $mPad = str_pad($m, 2, '0', STR_PAD_LEFT);
                            $mValue = "{$currentYear}-{$mPad}";
                        @endphp
                        <option value="{{ $mValue }}" {{ $selectedMonthVal === $mValue ? 'selected' : '' }}>
                            Tháng {{ $mPad }}/{{ $currentYear }}
                        </option>
                    @endfor
                </select>
            </div>

            <div x-show="periodType === 'year'" class="w-full sm:w-36">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Chọn năm</label>
                <select name="year" class="w-full h-10 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5 text-[13px] leading-normal text-slate-900 focus:bg-white focus:ring-2 focus:ring-orange-500 font-semibold">
                    @for($y = Carbon\Carbon::now()->year; $y >= Carbon\Carbon::now()->year - 4; $y--)
                        <option value="{{ $y }}" {{ ($selectedYear ?? date('Y')) == $y ? 'selected' : '' }}>Năm {{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div x-show="periodType === 'custom'" class="w-full sm:w-auto grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Từ ngày</label>
                    <input type="date" name="from_date" value="{{ $fromDate ?? '' }}"
                           class="w-full h-10 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5 text-[13px] leading-normal text-slate-900 focus:bg-white focus:ring-2 focus:ring-orange-500 font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Đến ngày</label>
                    <input type="date" name="to_date" value="{{ $toDate ?? '' }}"
                           class="w-full h-10 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5 text-[13px] leading-normal text-slate-900 focus:bg-white focus:ring-2 focus:ring-orange-500 font-semibold">
                </div>
            </div>

            <div class="w-full sm:w-80">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tuyến đường</label>
                <select name="route_id" class="w-full h-10 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5 text-[13px] leading-normal text-slate-900 focus:bg-white focus:ring-2 focus:ring-orange-500 font-semibold">
                    <option value="">Tất cả tuyến đường</option>
                    @foreach($routes as $r)
                        <option value="{{ $r->id }}" {{ ($routeId ?? '') == $r->id ? 'selected' : '' }}>{{ $r->origin }} ➔ {{ $r->destination }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 sm:ml-auto">
                <a href="{{ route('admin.dashboard') }}" class="h-10 w-10 flex-shrink-0 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-600 flex items-center justify-center" title="Đặt lại" aria-label="Đặt lại bộ lọc">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </a>
                <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-[13px] font-bold whitespace-nowrap shadow-sm cursor-pointer">
                    <i class="fa-solid fa-filter mr-1" aria-hidden="true"></i> Lọc
                </button>
            </div>
        </div>
    </form>

    {{-- 4 Thẻ chỉ số tổng quan hệ thống --}}
    <div class="max-w-5xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-2.5">
            <div class="min-w-0">
                <span class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide truncate">Doanh thu trong kỳ</span>
                <div class="text-xl font-black text-slate-900 mt-0.5 leading-tight">
                    {{ number_format($totalPeriodRevenue) }} <small class="text-[11px] font-semibold text-slate-500">đ</small>
                </div>
                <span class="text-[11px] text-emerald-600 font-semibold mt-1 flex items-center gap-1 truncate">
                    <i class="fa-regular fa-calendar text-[10px]"></i> {{ $filterTitle }}
                </span>
            </div>
            <span class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-sack-dollar"></i>
            </span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-2.5">
            <div class="min-w-0">
                <span class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide truncate">Số vé đã thanh toán</span>
                <div class="text-xl font-black text-slate-900 mt-0.5 leading-tight">
                    {{ $totalTicketsSold }} <small class="text-[11px] font-semibold text-slate-500">vé</small>
                </div>
                <span class="text-[11px] text-blue-600 font-semibold mt-1 flex items-center gap-1 truncate">
                    <i class="fa-solid fa-receipt text-[10px]"></i> {{ $totalPeriodBookings }} đơn đặt vé
                </span>
            </div>
            <span class="w-11 h-11 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-ticket"></i>
            </span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-2.5">
            <div class="min-w-0">
                <span class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide truncate">Doanh thu hôm nay</span>
                <div class="text-xl font-black text-slate-900 mt-0.5 leading-tight">
                    {{ number_format($overallStats['today_revenue']) }} <small class="text-[11px] font-semibold text-slate-500">đ</small>
                </div>
                <span class="text-[11px] text-orange-600 font-semibold mt-1 flex items-center gap-1 truncate">
                    <i class="fa-solid fa-bolt text-[10px]"></i> {{ $overallStats['today_bookings'] }} đơn hôm nay
                </span>
            </div>
            <span class="w-11 h-11 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-coins"></i>
            </span>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-2.5">
            <div class="min-w-0">
                <span class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide truncate">Tổng doanh thu lũy kế</span>
                <div class="text-xl font-black text-slate-900 mt-0.5 leading-tight">
                    {{ number_format($overallStats['total_revenue']) }} <small class="text-[11px] font-semibold text-slate-500">đ</small>
                </div>
                <span class="text-[11px] text-indigo-600 font-semibold mt-1 flex items-center gap-1 truncate">
                    <i class="fa-solid fa-route text-[10px]"></i> {{ $overallStats['total_routes'] }} tuyến đường
                </span>
            </div>
            <span class="w-11 h-11 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-lg flex-shrink-0">
                <i class="fa-solid fa-chart-line"></i>
            </span>
        </div>
    </div>

    <!-- KHU VỰC BIỂU ĐỒ & BẢNG DOANH THU THEO TUYẾN ĐƯỜNG (Bước 4) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Biểu đồ cột trực quan (Chart.js) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-chart-column text-orange-600"></i>
                    <span>Biểu đồ doanh thu ({{ $filterTitle }})</span>
                </h3>
                <span class="text-xs font-black text-orange-700 bg-orange-50 px-3 py-1 rounded-lg border border-orange-200">
                    Tổng: {{ number_format($totalPeriodRevenue) }} đ
                </span>
            </div>

            @if($totalPeriodRevenue > 0)
                <div class="relative h-72 w-full">
                    <canvas id="revenueChart"></canvas>
                </div>
                <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const ctx = document.getElementById('revenueChart');
                        if (!ctx || typeof Chart === 'undefined') return;

                        const labels = @json($chartLabels);
                        const values = @json($chartData);

                        const gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 260);
                        gradient.addColorStop(0, '#ea580c');
                        gradient.addColorStop(1, '#fb923c');

                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'Doanh thu',
                                    data: values,
                                    backgroundColor: values.map(v => v > 0 ? gradient : 'rgba(226, 232, 240, 0.5)'),
                                    hoverBackgroundColor: '#c2410c',
                                    borderRadius: 6,
                                    borderSkipped: false,
                                    maxBarThickness: 32,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: {
                                    mode: 'index',
                                    intersect: false,
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: '#0f172a',
                                        titleColor: '#f8fafc',
                                        bodyColor: '#fed7aa',
                                        titleFont: { size: 12, weight: 'bold', family: 'Plus Jakarta Sans, sans-serif' },
                                        bodyFont: { size: 13, weight: 'bold', family: 'Plus Jakarta Sans, sans-serif' },
                                        padding: 10,
                                        cornerRadius: 10,
                                        displayColors: false,
                                        callbacks: {
                                            label: function (context) {
                                                return new Intl.NumberFormat('vi-VN').format(context.parsed.y) + ' đ';
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        grid: { display: false },
                                        border: { color: '#cbd5e1' },
                                        ticks: {
                                            color: '#475569',
                                            font: { size: 11, weight: '600', family: 'Plus Jakarta Sans, sans-serif' },
                                            maxRotation: 0,
                                            autoSkip: true,
                                            maxTicksLimit: 12
                                        }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        border: { display: false },
                                        grid: {
                                            color: '#f1f5f9',
                                            tickLength: 0
                                        },
                                        ticks: {
                                            color: '#64748b',
                                            font: { size: 11, weight: '600', family: 'Plus Jakarta Sans, sans-serif' },
                                            padding: 8,
                                            callback: function (value) {
                                                if (value === 0) return '0 đ';
                                                if (value >= 1000000) return (value / 1000000).toFixed(1).replace('.0', '') + ' tr';
                                                if (value >= 1000) return Math.round(value / 1000) + 'k';
                                                return value + ' đ';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    });
                </script>
            @else
                <div class="py-14 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-orange-50 text-orange-400 flex items-center justify-center mx-auto mb-3 text-2xl">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                    <div class="text-base font-black text-slate-800">Doanh thu: 0 đ</div>
                    <p class="text-xs text-slate-500 font-semibold mt-1">
                        Không có dữ liệu giao dịch trong thời gian này
                    </p>
                </div>
            @endif
        </div>

        <!-- Bảng xếp hạng doanh thu theo tuyến đường -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-route text-amber-600"></i>
                    <span>Doanh thu theo tuyến</span>
                </h3>
                <span class="text-[11px] text-slate-500 font-semibold">{{ count($revenueByRoute) }} tuyến</span>
            </div>

            <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                @forelse($revenueByRoute as $routeItem)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 hover:bg-slate-100/80 transition-colors">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-900">
                            <span class="truncate max-w-[180px]">{{ $routeItem['route_name'] }}</span>
                            <span class="text-emerald-700 font-mono">{{ number_format($routeItem['revenue']) }} đ</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 mt-1">
                            <span>{{ $routeItem['tickets_count'] }} vé đã bán</span>
                            <span>{{ $routeItem['bookings_count'] }} giao dịch</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-10 text-slate-400 text-xs italic">
                        Chưa có giao dịch theo tuyến nào.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- DANH SÁCH CHI TIẾT CÁC GIAO DỊCH VÉ ĐÃ THANH TOÁN (Bước 5 & Bước 6) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-blue-600"></i>
                    <span>Chi tiết danh sách vé đã thanh toán thuộc kỳ thống kê</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Hiển thị các giao dịch hoàn tất thanh toán trong mốc {{ $filterTitle }}</p>
            </div>

            <div class="flex items-center gap-2 text-xs">
                <span class="px-3 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                    Tổng: {{ $periodBookings->count() }} đơn
                </span>
                <span class="px-3 py-1 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 font-bold">
                    {{ $totalTicketsSold }} vé
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-500 bg-slate-50/80 border-b border-slate-200 uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3.5 rounded-l-xl">Mã đơn</th>
                        <th class="py-3 px-3.5">Hành khách</th>
                        <th class="py-3 px-3.5">Tuyến đường & Giờ xuất bến</th>
                        <th class="py-3 px-3.5">Số lượng vé & Ghế</th>
                        <th class="py-3 px-3.5">Phương thức</th>
                        <th class="py-3 px-3.5 font-black">Số tiền</th>
                        <th class="py-3 px-3.5 text-right rounded-r-xl">Chi tiết</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($periodBookings as $b)
                        @php
                            $seatCodes = $b->tickets->map(fn($tk) => $tk->tripSeat?->seat_code)->filter()->implode(', ');
                            $payload = [
                                'booking_code' => $b->booking_code,
                                'passenger_name' => $b->passenger_name,
                                'passenger_phone' => $b->passenger_phone,
                                'origin' => $b->trip?->route?->origin ?? 'N/A',
                                'destination' => $b->trip?->route?->destination ?? 'N/A',
                                'departure_time' => $b->trip?->departure_time?->format('H:i - d/m/Y') ?? 'N/A',
                                'license_plate' => $b->trip?->vehicle?->license_plate ?? 'N/A',
                                'vehicle_type' => $b->trip?->vehicle?->vehicle_type ?? 'N/A',
                                'total_amount' => (float)$b->total_amount,
                                'payment_method' => $b->payment_method === 'online' ? 'Thanh toán trực tuyến' : 'Thanh toán tại quầy',
                                'tickets' => $b->tickets->map(fn($t) => [
                                    'ticket_code' => $t->ticket_code,
                                    'seat_code' => $t->tripSeat?->seat_code ?? 'G',
                                    'price' => (float)$t->price,
                                ])
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-3.5 font-mono font-bold text-blue-700">
                                #{{ $b->booking_code }}
                            </td>
                            <td class="py-3 px-3.5">
                                <div class="font-bold text-slate-900">{{ $b->passenger_name }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">{{ $b->passenger_phone }}</div>
                            </td>
                            <td class="py-3 px-3.5">
                                <div class="font-bold text-slate-800">
                                    {{ $b->trip?->route?->origin }} ➔ {{ $b->trip?->route?->destination }}
                                </div>
                                <div class="text-[11px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                    <i class="fa-regular fa-clock text-blue-600 text-[10px]"></i>
                                    <span>{{ $b->trip?->departure_time?->format('H:i d/m/Y') }}</span>
                                    <span>•</span>
                                    <span class="font-bold text-amber-700">{{ $b->trip?->vehicle?->license_plate }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-3.5">
                                <span class="font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-lg text-xs">
                                    {{ $b->tickets->count() }} vé
                                </span>
                                <span class="font-mono font-bold text-slate-800 ml-1.5 text-xs">
                                    ({{ $seatCodes ?: 'Ghế tự do' }})
                                </span>
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $b->payment_method === 'online' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                    {{ $b->payment_method === 'online' ? 'Trực tuyến' : 'Tại quầy' }}
                                </span>
                            </td>
                            <td class="py-3 px-3.5 font-black text-emerald-700 whitespace-nowrap">
                                {{ number_format($b->total_amount) }} đ
                            </td>
                            <td class="py-3 px-3.5 text-right whitespace-nowrap">
                                <button type="button" @click="openDetail({{ json_encode($payload) }})" class="p-2 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white transition-colors cursor-pointer" title="Xem chi tiết vé">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <i class="fa-regular fa-folder-open text-3xl mb-2 text-slate-300 block"></i>
                                <span class="font-medium">Không có dữ liệu giao dịch trong thời gian này</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL XEM CHI TIẾT GIAO DỊCH VÉ (Bước 6) -->
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showDetailModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl text-xs space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-receipt text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Chi tiết giao dịch vé #<span x-text="selectedBooking?.booking_code"></span></h3>
                        <p class="text-[11px] text-slate-400">Trạng thái: Đã thanh toán thành công</p>
                    </div>
                </div>
                <button type="button" @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <template x-if="selectedBooking">
                <div class="space-y-3.5">
                    <!-- Thông tin hành khách & chuyến xe -->
                    <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-100 grid grid-cols-2 gap-2 text-slate-700">
                        <div>
                            <span class="text-slate-400 block text-[10px]">Hành khách:</span>
                            <strong class="text-slate-900 font-bold" x-text="selectedBooking.passenger_name"></strong>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Số điện thoại:</span>
                            <span class="font-mono font-bold text-slate-900" x-text="selectedBooking.passenger_phone"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Tuyến đường:</span>
                            <span class="font-medium text-slate-900" x-text="selectedBooking.origin + ' ➔ ' + selectedBooking.destination"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Giờ khởi hành:</span>
                            <span class="font-medium text-slate-900" x-text="selectedBooking.departure_time"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Xe phục vụ:</span>
                            <span class="font-bold text-blue-700" x-text="selectedBooking.license_plate + ' (' + selectedBooking.vehicle_type + ')'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">Phương thức:</span>
                            <span class="font-semibold text-emerald-700" x-text="selectedBooking.payment_method"></span>
                        </div>
                    </div>

                    <!-- Danh sách từng vé con -->
                    <div>
                        <h4 class="font-bold text-slate-800 mb-2 flex items-center justify-between">
                            <span>Danh sách vé trong đơn (<span x-text="selectedBooking.tickets?.length || 0"></span> vé):</span>
                            <span class="text-emerald-700 font-black text-sm" x-text="new Intl.NumberFormat('vi-VN').format(selectedBooking.total_amount) + ' đ'"></span>
                        </h4>

                        <div class="space-y-1.5 max-h-48 overflow-y-auto">
                            <template x-for="t in selectedBooking.tickets" :key="t.ticket_code">
                                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                    <div class="flex items-center gap-2">
                                        <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-800 font-mono font-bold flex items-center justify-center text-xs" x-text="t.seat_code"></span>
                                        <div>
                                            <span class="font-mono font-bold text-slate-800 block text-xs" x-text="t.ticket_code"></span>
                                            <span class="text-[10px] text-emerald-600 font-semibold">Vé điện tử hợp lệ</span>
                                        </div>
                                    </div>
                                    <span class="font-bold font-mono text-slate-900" x-text="new Intl.NumberFormat('vi-VN').format(t.price) + ' đ'"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end">
                        <button type="button" @click="showDetailModal = false" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">
                            Đóng
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection
