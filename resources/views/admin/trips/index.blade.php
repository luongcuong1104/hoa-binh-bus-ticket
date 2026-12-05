@extends('layouts.admin')

@section('title', 'Quản lý Chuyến xe - Bến Xe Hòa Bình')
@section('page-title', 'Quản lý lịch trình chuyến xe')

@section('admin-content')
<div class="space-y-4" x-data="{
    showAddModal: false,
    showEditModal: false,
    showDeleteModal: false,
    routesData: {{ json_encode($routes->keyBy('id')) }},
    vehiclesData: {{ json_encode($vehicles->keyBy('id')) }},
    addData: {
        route_id: '{{ $routes->first()->id ?? '' }}',
        vehicle_id: '{{ $vehicles->first()->id ?? '' }}',
        departure_time: '',
        arrival_time: '',
        ticket_price: '{{ $routes->first()->base_price ?? 100000 }}',
        status: 'open'
    },
    editData: { 
        id: '', 
        route_id: '', 
        vehicle_id: '', 
        departure_time: '', 
        arrival_time: '', 
        ticket_price: 100000, 
        status: 'open',
        route_name: '',
        vehicle_name: '',
        has_bookings: false
    },
    deleteData: { 
        id: '',
        route_name: '',
        departure_time: '',
        vehicle_plate: '',
        booked_count: 0
    },
    
    // Tự động tính giờ đến và gợi ý giá vé khi chọn tuyến đường (Thêm mới)
    onRouteChange() {
        let r = this.routesData[this.addData.route_id];
        if (r) {
            if (r.base_price) {
                this.addData.ticket_price = parseInt(r.base_price);
            }
            if (this.addData.departure_time && r.duration_minutes) {
                let dep = new Date(this.addData.departure_time);
                if (!isNaN(dep.getTime())) {
                    dep.setMinutes(dep.getMinutes() + parseInt(r.duration_minutes));
                    this.addData.arrival_time = dep.toISOString().slice(0, 16);
                }
            }
        }
    },

    onDepChange() {
        let r = this.routesData[this.addData.route_id];
        if (r && this.addData.departure_time && r.duration_minutes) {
            let dep = new Date(this.addData.departure_time);
            if (!isNaN(dep.getTime())) {
                dep.setMinutes(dep.getMinutes() + parseInt(r.duration_minutes));
                this.addData.arrival_time = dep.toISOString().slice(0, 16);
            }
        }
    },

    openEdit(t) {
        this.editData = {
            id: t.id,
            route_id: t.route_id,
            vehicle_id: t.vehicle_id,
            departure_time: t.departure_time_formatted,
            arrival_time: t.arrival_time_formatted,
            ticket_price: t.ticket_price,
            status: t.status,
            route_name: t.route_name,
            vehicle_name: t.vehicle_name,
            has_bookings: t.has_bookings
        };
        this.showEditModal = true;
    },

    openDelete(t) {
        this.deleteData = { 
            id: t.id,
            route_name: t.route_name,
            departure_time: t.departure_time_human,
            vehicle_plate: t.vehicle_plate,
            booked_count: t.booked_count
        };
        this.showDeleteModal = true;
    }
}">
    {{-- Thông báo lỗi --}}
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-700 font-medium flex items-center shadow-xs">
            <i class="fa-solid fa-circle-xmark text-rose-600 mr-2 text-base"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-700 shadow-xs">
            <div class="font-bold mb-1 flex items-center gap-1.5">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Dữ liệu nhập không hợp lệ, vui lòng kiểm tra lại:</span>
            </div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header & Thao tác tìm kiếm / Lọc chuyến xe -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-calendar-check text-blue-600"></i>
                    <span>Danh sách lịch trình chuyến xe</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Quản lý điều hành xuất bến, giá vé và điều phối xe khách</p>
            </div>

            @if(auth()->user()->isAdmin())
            <button @click="showAddModal = true" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 flex items-center gap-2 transition-all cursor-pointer">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Thêm chuyến xe mới</span>
            </button>
            @endif
        </div>

        <!-- Thanh lọc & tìm kiếm -->
        <form method="GET" action="{{ route('admin.trips') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-3 border-t border-slate-100 text-xs">
            <div class="relative">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Tìm tuyến, biển số xe..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-blue-500 transition-all">
            </div>

            <div>
                <select name="route_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Tất cả tuyến đường --</option>
                    @foreach($routes as $r)
                        <option value="{{ $r->id }}" {{ ($routeId ?? '') == $r->id ? 'selected' : '' }}>{{ $r->origin }} ➔ {{ $r->destination }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="open" {{ ($status ?? '') === 'open' ? 'selected' : '' }}>Đang mở bán (Open)</option>
                    <option value="departed" {{ ($status ?? '') === 'departed' ? 'selected' : '' }}>Đã xuất bến (Departed)</option>
                    <option value="cancelled" {{ ($status ?? '') === 'cancelled' ? 'selected' : '' }}>Đã hủy chuyến (Cancelled)</option>
                </select>
            </div>

            <div class="flex items-center gap-2 lg:col-span-2">
                <input type="date" name="date" value="{{ $date ?? '' }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500">

                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold whitespace-nowrap shadow-xs cursor-pointer">
                    <i class="fa-solid fa-filter mr-1"></i> Lọc
                </button>

                @if(!empty($search) || !empty($routeId) || !empty($status) || !empty($date))
                    <a href="{{ route('admin.trips') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold whitespace-nowrap" title="Bỏ lọc">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Bảng danh sách chuyến xe -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-slate-500 border-b border-slate-200 uppercase tracking-wider text-[11px] bg-slate-50/80">
                        <th class="py-3 px-3.5 rounded-l-xl">Mã chuyến</th>
                        <th class="py-3 px-3.5">Tuyến đường</th>
                        <th class="py-3 px-3.5">Phương tiện</th>
                        <th class="py-3 px-3.5">Lịch trình xuất bến</th>
                        <th class="py-3 px-3.5">Giá vé</th>
                        <th class="py-3 px-3.5">Chỗ trống</th>
                        <th class="py-3 px-3.5">Trạng thái</th>
                        <th class="py-3 px-3.5 text-right rounded-r-xl">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-600">
                    @forelse($trips as $t)
                        @php
                            $availableCount = $t->tripSeats->where('status', 'available')->count();
                            $bookedCount = $t->tripSeats->whereIn('status', ['booked', 'locked'])->count();
                            $totalSeats = $t->tripSeats->count();
                            $hasBookings = $bookedCount > 0 || $t->bookings->whereIn('payment_status', ['paid', 'pending'])->count() > 0;
                            
                            $payload = [
                                'id' => $t->id,
                                'route_id' => $t->route_id,
                                'route_name' => $t->route->origin . ' ➔ ' . $t->route->destination,
                                'vehicle_id' => $t->vehicle_id,
                                'vehicle_name' => $t->vehicle->license_plate . ' (' . $t->vehicle->vehicle_type . ')',
                                'vehicle_plate' => $t->vehicle->license_plate,
                                'departure_time_formatted' => $t->departure_time->format('Y-m-d\TH:i'),
                                'departure_time_human' => $t->departure_time->format('H:i - d/m/Y'),
                                'arrival_time_formatted' => $t->arrival_time->format('Y-m-d\TH:i'),
                                'ticket_price' => (float)$t->ticket_price,
                                'status' => $t->status,
                                'has_bookings' => $hasBookings,
                                'booked_count' => $bookedCount,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-3.5 font-mono font-bold text-slate-800">
                                #{{ $t->id }}
                            </td>
                            <td class="py-3 px-3.5 font-bold text-slate-900">
                                <span class="flex items-center gap-1.5 text-slate-800">
                                    <span>{{ $t->route->origin }}</span>
                                    <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                                    <span>{{ $t->route->destination }}</span>
                                </span>
                                <span class="text-[10px] text-slate-400 font-normal block mt-0.5">
                                    {{ $t->route->distance_km }} km ~ {{ round($t->route->duration_minutes / 60, 1) }}h
                                </span>
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                <span class="font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-lg text-xs inline-block">
                                    {{ $t->vehicle->license_plate }}
                                </span>
                                <span class="text-[11px] text-slate-500 font-medium block mt-0.5">
                                    {{ $t->vehicle->vehicle_type }} ({{ $t->vehicle->floors }} tầng)
                                </span>
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                    <i class="fa-regular fa-clock text-blue-600"></i>
                                    <span>{{ $t->departure_time->format('H:i - d/m/Y') }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400 flex items-center gap-1 mt-0.5">
                                    <i class="fa-solid fa-flag-checkered text-[10px]"></i>
                                    <span>Đến: {{ $t->arrival_time->format('H:i - d/m/Y') }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-3.5 font-black text-emerald-700 whitespace-nowrap">
                                {{ number_format($t->ticket_price) }} đ
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-bold {{ $availableCount > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                    {{ $availableCount }}/{{ $totalSeats }} ghế
                                </span>
                            </td>
                            <td class="py-3 px-3.5 whitespace-nowrap">
                                @if($t->status === 'open')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-300 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Mở bán
                                    </span>
                                @elseif($t->status === 'departed')
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 inline-flex items-center gap-1">
                                        <i class="fa-solid fa-van-shuttle text-[10px]"></i> Đã xuất bến
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 inline-flex items-center gap-1">
                                        <i class="fa-solid fa-ban text-[10px]"></i> Đã hủy
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3.5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('trips.show', $t->id) }}" target="_blank" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors" title="Xem sơ đồ & đặt vé">
                                        <i class="fa-solid fa-couch text-xs"></i>
                                    </a>

                                    @if(auth()->user()->isAdmin())
                                    <button type="button" @click="openEdit({{ json_encode($payload) }})" class="p-2 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white transition-colors cursor-pointer" title="Cập nhật">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>

                                    <button type="button" @click="openDelete({{ json_encode($payload) }})" class="p-2 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition-colors cursor-pointer" title="Xóa chuyến">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10 text-slate-400">
                                <i class="fa-regular fa-calendar-xmark text-3xl mb-2 text-slate-300 block"></i>
                                Không tìm thấy chuyến xe nào phù hợp.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4 border-t border-slate-100 mt-4">
            {{ $trips->links() }}
        </div>
    </div>

    <!-- Modal 1: Thêm Chuyến Xe Mới (Bảng 1) -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showAddModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl text-xs space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-plus"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Thêm chuyến xe mới</h3>
                        <p class="text-[11px] text-slate-400">Tạo lịch trình & tự động khởi tạo sơ đồ ghế</p>
                    </div>
                </div>
                <button type="button" @click="showAddModal = false" class="text-slate-400 hover:text-slate-600 text-sm cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form action="{{ route('admin.trips.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tuyến đường <span class="text-red-500">*</span></label>
                    <select name="route_id" x-model="addData.route_id" @change="onRouteChange()" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                        @foreach($routes as $r)
                            <option value="{{ $r->id }}">{{ $r->origin }} ➔ {{ $r->destination }} ({{ $r->distance_km }} km, ~{{ $r->duration_minutes }} phút)</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Phương tiện xe khách <span class="text-red-500">*</span></label>
                    <select name="vehicle_id" x-model="addData.vehicle_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->license_plate }} — {{ $v->vehicle_type }} ({{ $v->total_seats }} chỗ, {{ $v->floors }} tầng)</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giờ khởi hành <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="departure_time" x-model="addData.departure_time" @change="onDepChange()" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giờ đến dự kiến</label>
                        <input type="datetime-local" name="arrival_time" x-model="addData.arrival_time" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium" placeholder="Tự động tính nếu để trống">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giá vé (VNĐ) <span class="text-red-500">*</span></label>
                        <input type="number" name="ticket_price" x-model="addData.ticket_price" min="0" step="5000" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Trạng thái</label>
                        <select name="status" x-model="addData.status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                            <option value="open">Mở bán (Open)</option>
                            <option value="departed">Đã xuất bến (Departed)</option>
                            <option value="cancelled">Đã hủy (Cancelled)</option>
                        </select>
                    </div>
                </div>

                <div class="bg-blue-50/70 border border-blue-200/60 rounded-xl p-3 text-[11px] text-blue-900 flex items-start gap-2">
                    <i class="fa-solid fa-circle-info text-blue-600 mt-0.5"></i>
                    <span>Hệ thống sẽ tự động kiểm tra trùng lặp lịch xe chạy và khởi tạo danh sách ghế dựa theo sơ đồ của xe đã chọn.</span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
                    <button type="button" @click="showAddModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700 cursor-pointer">
                        Hủy
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md shadow-blue-500/20 cursor-pointer">
                        Thêm mới
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Cập Nhật Chuyến Xe (Bảng 2) -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showEditModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl text-xs space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Cập nhật chuyến xe #<span x-text="editData.id"></span></h3>
                        <p class="text-[11px] text-slate-400">Chỉnh sửa giờ khởi hành, xe, giá vé và trạng thái</p>
                    </div>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 text-sm cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="'{{ url('/admin/trips') }}/' + editData.id" method="POST" class="space-y-3.5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tuyến đường <span class="text-red-500">*</span></label>
                    <select name="route_id" x-model="editData.route_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                        @foreach($routes as $r)
                            <option value="{{ $r->id }}">{{ $r->origin }} ➔ {{ $r->destination }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Phương tiện xe khách <span class="text-red-500">*</span></label>
                    <select name="vehicle_id" x-model="editData.vehicle_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->license_plate }} — {{ $v->vehicle_type }}</option>
                        @endforeach
                    </select>
                    <template x-if="editData.has_bookings">
                        <p class="text-[11px] text-amber-600 mt-1 flex items-center gap-1">
                            <i class="fa-solid fa-triangle-exclamation"></i> Chuyến này đã có vé đặt, việc đổi xe có thể bị hệ thống chặn để bảo vệ vé khách hàng.
                        </p>
                    </template>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giờ khởi hành <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="departure_time" x-model="editData.departure_time" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giờ đến dự kiến <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="arrival_time" x-model="editData.arrival_time" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Giá vé (VNĐ) <span class="text-red-500">*</span></label>
                        <input type="number" name="ticket_price" x-model="editData.ticket_price" min="0" step="5000" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Trạng thái <span class="text-red-500">*</span></label>
                        <select name="status" x-model="editData.status" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 font-medium">
                            <option value="open">Mở bán (Open)</option>
                            <option value="departed">Đã xuất bến (Departed)</option>
                            <option value="cancelled">Đã hủy (Cancelled)</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700 cursor-pointer">
                        Hủy
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-md shadow-blue-500/20 cursor-pointer">
                        Lưu cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 3: Xóa Chuyến Xe (Bảng 3) -->
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="showDeleteModal = false" class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl text-xs space-y-4 animate-in fade-in zoom-in-95 duration-150">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center font-bold text-base flex-shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Xác nhận xóa chuyến xe</h3>
                    <p class="text-[11px] text-slate-400">Thao tác này sẽ gỡ bỏ chuyến khỏi hệ thống</p>
                </div>
            </div>

            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-100 space-y-1.5 text-slate-700">
                <div class="flex justify-between">
                    <span class="text-slate-400">Mã chuyến:</span>
                    <strong class="font-mono text-slate-900" x-text="'#' + deleteData.id"></strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Tuyến đường:</span>
                    <span class="font-medium text-slate-900 text-right" x-text="deleteData.route_name"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Xuất bến:</span>
                    <span class="font-medium text-slate-900" x-text="deleteData.departure_time"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Biển số xe:</span>
                    <span class="font-bold text-blue-700" x-text="deleteData.vehicle_plate"></span>
                </div>
            </div>

            <template x-if="deleteData.booked_count > 0">
                <div class="bg-rose-50 border border-rose-200 text-rose-700 p-2.5 rounded-xl text-[11px] flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                    <span>Chuyến này đã có vé đặt/giữ chỗ (<strong x-text="deleteData.booked_count"></strong> ghế). Hệ thống sẽ từ chối xóa!</span>
                </div>
            </template>

            <form :action="'{{ url('/admin/trips') }}/' + deleteData.id" method="POST" class="flex justify-end gap-2.5 pt-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="showDeleteModal = false" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700 cursor-pointer">
                    Hủy
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-md shadow-rose-500/20 cursor-pointer">
                    Xác nhận xóa
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
