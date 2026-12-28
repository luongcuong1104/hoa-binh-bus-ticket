@extends('layouts.admin')

@section('title', 'Quản Lý Xe & Sơ Đồ Ghế - Bến Xe Hòa Bình')
@section('page-title', 'Quản Lý Xe & Sơ Đồ Ghế')

@section('admin-content')
<div class="space-y-4" x-data="{
    showAddModal: false,
    showEditModal: false,
    showDeleteModal: false,
    editData: {
        id: '',
        license_plate: '',
        assistant_phone: '',
        vehicle_type: 'Xe giường nằm 40 chỗ',
        total_seats: 40,
        status: 1
    },
    deleteData: {
        id: '',
        license_plate: ''
    },
    seatData: {
        id: '',
        license_plate: '',
        selected_template: 'Xe giường nằm 40 chỗ',
        total_seats: 40,
        floors: 2,
        activeFloorTab: 1,
        seat_codes: ''
    },
    resolveTemplate(vehicleType, totalSeats = null, floors = null) {
        const lower = (vehicleType || '').toLowerCase();
        let matched = this.vehicleTemplates.find(t => t.name === vehicleType);
        if (!matched) {
            if (lower.includes('giường') || lower.includes('cabin')) matched = this.vehicleTemplates.find(t => t.name === 'Xe giường nằm 40 chỗ');
            else if (lower.includes('limosin') || lower.includes('limousine')) matched = this.vehicleTemplates.find(t => t.name === 'Xe limosin 9 chỗ');
            else if (lower.includes('16')) matched = this.vehicleTemplates.find(t => t.name === 'Xe ghế ngồi 16 chỗ');
            else if (lower.includes('29')) matched = this.vehicleTemplates.find(t => t.name === 'Xe ghế ngồi 29 chỗ');
            else if (lower.includes('45')) matched = this.vehicleTemplates.find(t => t.name === 'Xe ghế ngồi 45 chỗ');
            else if (totalSeats && floors) {
                matched = this.vehicleTemplates.find(t => t.total_seats === totalSeats && t.floors === floors);
            }
        }
        return matched || this.vehicleTemplates[3];
    },
    openEdit(vehicle) {
        const matched = this.resolveTemplate(vehicle.vehicle_type, vehicle.total_seats, vehicle.floors);
        const codes = (vehicle.seat_templates && vehicle.seat_templates.length > 0)
            ? vehicle.seat_templates.map(s => s.seat_code)
            : matched.seat_codes.split(', ');

        this.editData = {
            id: vehicle.id,
            license_plate: vehicle.license_plate,
            assistant_phone: vehicle.assistant_phone || '',
            vehicle_type: matched.name,
            total_seats: vehicle.total_seats,
            status: vehicle.status
        };
        this.seatData = {
            id: vehicle.id,
            license_plate: vehicle.license_plate,
            selected_template: matched.name,
            total_seats: matched.total_seats,
            floors: matched.floors,
            activeFloorTab: 1,
            seat_codes: codes.join(', ')
        };
        this.showEditModal = true;
    },
    onEditTypeChange(typeName) {
        const tpl = this.resolveTemplate(typeName);
        this.editData.vehicle_type = tpl.name;
        this.editData.total_seats = tpl.total_seats;
        this.seatData.selected_template = tpl.name;
        this.seatData.total_seats = tpl.total_seats;
        this.seatData.floors = tpl.floors;
        this.seatData.activeFloorTab = 1;
        this.seatData.seat_codes = tpl.seat_codes;
    },
    openDelete(vehicle) {
        this.deleteData = {
            id: vehicle.id,
            license_plate: vehicle.license_plate
        };
        this.showDeleteModal = true;
    },
    vehicleTemplates: [
        {
            name: 'Xe ghế ngồi 16 chỗ',
            desc: '[Tài xế] [Ghế 1-2] | 3 hàng giữa 3 ghế [3..11] | Hàng cuối 4 ghế [12..15]',
            floors: 1,
            total_seats: 15,
            icon: 'fa-van-shuttle',
            badge: 'Ghế ngồi 16 chỗ',
            seat_codes: '1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15'
        },
        {
            name: 'Xe ghế ngồi 29 chỗ',
            desc: '[Tài xế] & [Lối lên xuống] | 7 hàng ghế 2-2 [1..28]',
            floors: 1,
            total_seats: 28,
            icon: 'fa-chair',
            badge: 'Ghế ngồi 29 chỗ',
            seat_codes: Array.from({length: 28}, (_, i) => String(i + 1)).join(', ')
        },
        {
            name: 'Xe ghế ngồi 45 chỗ',
            desc: '[Tài xế] (Cửa trước) | 10 hàng ghế 2-2 [1..40] | Hàng cuối 5 ghế [41..45]',
            floors: 1,
            total_seats: 45,
            icon: 'fa-bus',
            badge: 'Ghế ngồi 45 chỗ',
            seat_codes: Array.from({length: 45}, (_, i) => String(i + 1)).join(', ')
        },
        {
            name: 'Xe giường nằm 40 chỗ',
            desc: '2 Tầng song song, 40 giường: Tầng 1 (20 giường lẻ A1..C11) | Tầng 2 (20 giường chẵn A2..C12)',
            floors: 2,
            total_seats: 40,
            icon: 'fa-bed',
            badge: 'Giường nằm 40 chỗ',
            seat_codes: 'A1, B1, C1, A3, B3, C3, A5, B5, C5, A7, B7, C7, A9, B9, C9, A11, A13, B11, C13, C11, A2, B2, C2, A4, B4, C4, A6, B6, C6, A8, B8, C8, A10, B10, C10, A12, A14, B12, C14, C12'
        },
        {
            name: 'Xe limosin 9 chỗ',
            desc: '[Tài xế] [1-2] | 4 ghế giữa [3..6] | Băng 3 ghế cuối [7..9]',
            floors: 1,
            total_seats: 9,
            icon: 'fa-crown',
            badge: 'Limousine 9 chỗ',
            seat_codes: '1, 2, 3, 4, 5, 6, 7, 8, 9'
        }
    ],
    applyTemplate(tpl) {
        this.seatData.selected_template = tpl.name;
        this.seatData.vehicle_type = tpl.name;
        this.seatData.total_seats = tpl.total_seats;
        this.seatData.floors = tpl.floors;
        this.seatData.activeFloorTab = 1;
        this.seatData.seat_codes = tpl.seat_codes;
    },
    getSeatList() {
        if (!this.seatData.seat_codes) return [];
        return this.seatData.seat_codes.split(/[,\s]+/).map(s => s.trim().toUpperCase()).filter(s => s.length > 0);
    },
    getFloorSeats(floorNum) {
        let list = this.getSeatList();
        if (parseInt(this.seatData.floors) === 1) {
            return floorNum === 1 ? list : [];
        }
        const hasAB = list.some(s => s.startsWith('A')) && list.some(s => s.startsWith('B'));
        if (hasAB) {
            return list.filter(s => s.startsWith(floorNum === 1 ? 'A' : 'B'));
        }
        let half = Math.ceil(list.length / 2);
        return floorNum === 1 ? list.slice(0, half) : list.slice(half);
    }
}">
    <style>
        @keyframes vehicleSlideIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .vehicle-row-card {
            animation: vehicleSlideIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }
        .vehicle-row-card:hover {
            transform: translateY(-2px);
        }
    </style>

    @if(session('error'))
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5 text-rose-700">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Dữ liệu chưa hợp lệ:</span>
            </div>
            <ul class="list-disc list-inside pl-1 text-[11px] text-rose-700">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Thanh Lọc Gọn Gàng -->
    <div class="bg-white rounded-2xl border border-[#DFD9C8] p-3.5 shadow-2xs">
        <form method="GET" action="{{ route('admin.operators') }}" class="flex flex-wrap items-center gap-2.5">
            <!-- Tìm kiếm -->
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Tìm biển số xe, loại xe..."
                       class="w-full h-10 pl-9 pr-3 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
            </div>

            <!-- Trạng thái -->
            <div class="relative w-full sm:w-48">
                <i class="fa-solid fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <select name="status" aria-label="Trạng thái xe"
                        class="w-full h-10 pl-8 pr-7 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                    <option value="">Tất cả trạng thái</option>
                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Hoạt động</option>
                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Tạm dừng</option>
                </select>
            </div>

            <!-- Nút hành động -->
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit"
                        class="h-10 px-4 rounded-xl btn-sky font-bold text-[13px] shadow-2xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                    <span>Lọc</span>
                </button>
                <a href="{{ route('admin.operators') }}" title="Đặt lại bộ lọc" aria-label="Đặt lại bộ lọc"
                   class="h-10 w-10 rounded-xl border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                </a>
                @if(auth()->user()->isAdmin())
                    <button type="button" @click="showAddModal = true"
                            class="h-10 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-[13px] shadow-2xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                        <span>Thêm xe mới</span>
                    </button>
                @endif
            </div>
        </form>
    </div>

    <!-- Danh sách xe theo chiều ngang -->
    <div class="bg-white rounded-2xl border border-[#DFD9C8] shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#DFD9C8] flex items-center justify-between gap-2" style="background-color: #E7E2D2;">
            <h2 class="text-sm font-black text-[#5C4632] uppercase tracking-wide">Danh sách phương tiện</h2>
            <span class="px-2.5 py-0.5 rounded-lg bg-white border border-[#DFD9C8] text-[#5C4632] font-bold text-xs">
                {{ $vehicles->total() }} xe
            </span>
        </div>
        <div class="p-3 space-y-2.5 bg-white">
            @forelse($vehicles as $idx => $v)
                @php
                    $isActive = (int) $v->status === 1;
                    $previewSeats = $v->seatTemplates ? $v->seatTemplates->take(5) : collect();
                    $extraSeats = max(($v->seat_templates_count ?? 0) - 5, 0);
                @endphp
                <div style="animation-delay: {{ min($idx * 30, 240) }}ms"
                     class="vehicle-row-card group bg-white rounded-xl border border-slate-200 hover:border-sky-300 hover:shadow-md px-4 py-3.5 grid grid-cols-12 items-center gap-3">
                    <!-- Biển số & Loại xe -->
                    <div class="col-span-12 sm:col-span-5 lg:col-span-4 flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center text-base flex-shrink-0">
                            <i class="fa-solid fa-bus-simple"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-black text-slate-900 text-sm tracking-wide">{{ $v->license_plate }}</span>
                                <span class="text-[11px] font-mono text-slate-400">#{{ $v->id }}</span>
                            </div>
                            <div class="text-xs font-semibold text-slate-600 truncate mt-0.5">{{ $v->vehicle_type }}</div>
                            @if($v->assistant_phone)
                                <div class="text-[11px] font-bold text-sky-700 flex items-center gap-1 mt-0.5">
                                    <i class="fa-solid fa-phone text-[10px]"></i>
                                    <span>Lơ xe: <span class="font-mono">{{ $v->assistant_phone }}</span></span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Thông số ghế / tầng / chuyến -->
                    <div class="col-span-6 sm:col-span-4 lg:col-span-3 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-800 font-bold text-xs">
                            <x-bus.seat-icon class="w-3.5 h-3.5 text-sky-600 flex-shrink-0" />
                            <span>{{ $v->total_seats }} ghế</span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs">
                            <i class="fa-solid fa-layer-group text-slate-500 text-[11px]"></i>
                            <span>{{ $v->floors }} tầng</span>
                        </span>
                    </div>

                    <!-- Sơ đồ mã ghế trực quan -->
                    <div class="col-span-6 sm:col-span-3 lg:col-span-3 hidden md:flex flex-wrap items-center gap-1">
                        @if($previewSeats->isNotEmpty())
                            @foreach($previewSeats as $seat)
                                <span class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-700 font-mono font-bold text-[11px]">
                                    {{ $seat->seat_code }}
                                </span>
                            @endforeach
                            @if($extraSeats > 0)
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono font-bold text-[11px]">
                                    +{{ $extraSeats }}
                                </span>
                            @endif
                        @else
                            <span class="text-xs text-slate-400 italic">Chưa có sơ đồ</span>
                        @endif
                    </div>

                    <!-- Trạng thái & Thao tác -->
                    <div class="col-span-12 lg:col-span-2 flex items-center justify-end gap-2">
                        @if($isActive)
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-xs inline-flex items-center gap-1.5 whitespace-nowrap">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Hoạt động
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs inline-flex items-center gap-1.5 whitespace-nowrap">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                Tạm dừng
                            </span>
                        @endif

                        @if(auth()->user()->isAdmin())
                            <button type="button" @click="openEdit({{ $v->toJson() }})" title="Cập nhật xe & sơ đồ ghế"
                                    class="w-8 h-8 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-600 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                                <i class="fa-solid fa-pen-to-square text-xs"></i>
                            </button>
                            <button type="button" @click="openDelete({{ $v->toJson() }})" title="Xóa xe"
                                    class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center bg-white rounded-xl border border-slate-200">
                    <i class="fa-solid fa-bus text-3xl text-slate-300 mb-2 block"></i>
                    <div class="text-sm font-bold text-slate-700">Chưa tìm thấy phương tiện xe nào</div>
                    <p class="text-xs text-slate-500 mt-0.5">Thử thay đổi bộ lọc hoặc thêm xe mới vào hệ thống.</p>
                </div>
            @endforelse
        </div>

    <!-- Pagination -->
    @if($vehicles->hasPages())
    <div class="mt-4">
        {{ $vehicles->appends(request()->query())->links() }}
    </div>
    @endif

    <!-- ================= MODAL: THÊM XE MỚI (Bảng 1) ================= -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.outside="showAddModal = false" class="bg-white border border-slate-200 rounded-3xl p-6 max-w-lg w-full shadow-2xl text-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-plus"></i>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-900">Thêm Xe Mới Vào Hệ Thống</h3>
                </div>
                <button @click="showAddModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form action="{{ route('admin.operators.store') }}" method="POST" class="space-y-3.5" x-data="{ addSeats: 40, addFloors: 2 }">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Biển số xe <span class="text-rose-500">*</span></label>
                        <input type="text" name="license_plate" required placeholder="VD: 28B-012.34" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 uppercase font-mono font-bold focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Số điện thoại lơ xe</label>
                        <input type="text" name="assistant_phone" placeholder="VD: 0912345678" maxlength="20" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 font-mono font-bold focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Loại xe <span class="text-rose-500">*</span></label>
                        <select name="vehicle_type" @change="
                            if ($el.value === 'Xe ghế ngồi 16 chỗ') { addSeats = 15; addFloors = 1; }
                            else if ($el.value === 'Xe ghế ngồi 29 chỗ') { addSeats = 28; addFloors = 1; }
                            else if ($el.value === 'Xe ghế ngồi 45 chỗ') { addSeats = 45; addFloors = 1; }
                            else if ($el.value === 'Xe giường nằm 40 chỗ') { addSeats = 40; addFloors = 2; }
                            else if ($el.value === 'Xe limosin 9 chỗ') { addSeats = 9; addFloors = 1; }
                        " required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold">
                            <option value="Xe ghế ngồi 16 chỗ">Xe ghế ngồi 16 chỗ</option>
                            <option value="Xe ghế ngồi 29 chỗ">Xe ghế ngồi 29 chỗ</option>
                            <option value="Xe ghế ngồi 45 chỗ">Xe ghế ngồi 45 chỗ</option>
                            <option value="Xe giường nằm 40 chỗ" selected>Xe giường nằm 40 chỗ</option>
                            <option value="Xe limosin 9 chỗ">Xe limosin 9 chỗ</option>
                        </select>
                    </div>

                    <input type="hidden" name="total_seats" :value="addSeats">
                    <input type="hidden" name="floors" :value="addFloors">

                    <div class="sm:col-span-2 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 flex items-center justify-between text-xs text-slate-600">
                        <span>Quy cách tự động theo loại xe:</span>
                        <span><strong class="text-slate-800" x-text="addSeats + ' chỗ'"></strong> • <strong class="text-slate-800" x-text="addFloors + ' tầng'"></strong></span>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Trạng thái hoạt động <span class="text-rose-500">*</span></label>
                        <select name="status" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                            <option value="1">Đang hoạt động</option>
                            <option value="0">Tạm dừng bảo dưỡng</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
                    <button type="button" @click="showAddModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors cursor-pointer">Hủy</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold shadow-md shadow-blue-500/20 transition-all cursor-pointer">Thêm mới</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: CẬP NHẬT THÔNG TIN & SƠ ĐỒ GHẾ XE ================= -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-sm overflow-hidden">
        <div @click.outside="showEditModal = false" class="bg-white border border-slate-200 rounded-3xl shadow-2xl text-xs w-full max-w-4xl h-[88vh] flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-3.5 border-b border-slate-100 bg-white flex-shrink-0">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold shadow-sm">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <span>Cập Nhật Thông Tin & Sơ Đồ Xe:</span>
                            <span class="px-2.5 py-0.5 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 font-mono text-xs font-bold" x-text="editData.license_plate"></span>
                        </h3>
                    </div>
                </div>
                <button @click="showEditModal = false" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <!-- Body: 2 Cột (Trái: Thông tin xe, Phải: Sơ đồ tự động theo loại xe) -->
            <div class="flex-1 overflow-hidden p-4 sm:p-6 bg-slate-50/60">
                <form id="editVehicleForm" :action="'{{ url('/admin/operators') }}/' + editData.id" method="POST" class="h-full flex flex-col md:flex-row gap-5">
                    @csrf
                    @method('PUT')

                    <!-- Cột Trái: Form Thông tin xe -->
                    <div class="w-full md:w-5/12 flex flex-col justify-between bg-white p-5 rounded-2xl border border-slate-200 overflow-y-auto space-y-4">
                        <div class="space-y-3.5">
                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Biển số xe <span class="text-rose-500">*</span></label>
                                <input type="text" name="license_plate" x-model="editData.license_plate" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 uppercase font-mono font-bold text-xs focus:outline-none focus:border-blue-500 focus:bg-white">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Số điện thoại lơ xe</label>
                                <input type="text" name="assistant_phone" x-model="editData.assistant_phone" placeholder="VD: 0912345678" maxlength="20" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 font-mono font-bold text-xs focus:outline-none focus:border-blue-500 focus:bg-white">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Loại xe (Tự động chọn sơ đồ) <span class="text-rose-500">*</span></label>
                                <select name="vehicle_type" x-model="editData.vehicle_type" @change="onEditTypeChange($el.value)" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold">
                                    <option value="Xe ghế ngồi 16 chỗ">Xe ghế ngồi 16 chỗ</option>
                                    <option value="Xe ghế ngồi 29 chỗ">Xe ghế ngồi 29 chỗ</option>
                                    <option value="Xe ghế ngồi 45 chỗ">Xe ghế ngồi 45 chỗ</option>
                                    <option value="Xe giường nằm 40 chỗ">Xe giường nằm 40 chỗ</option>
                                    <option value="Xe limosin 9 chỗ">Xe limosin 9 chỗ</option>
                                </select>
                            </div>

                            <input type="hidden" name="total_seats" :value="editData.total_seats">
                            <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 flex items-center justify-between text-xs text-slate-600">
                                <span>Số ghế / Số tầng:</span>
                                <strong class="text-slate-800" x-text="editData.total_seats + ' chỗ • ' + seatData.floors + ' tầng'"></strong>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Trạng thái hoạt động <span class="text-rose-500">*</span></label>
                                <select name="status" x-model="editData.status" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-semibold">
                                    <option value="1">Đang hoạt động</option>
                                    <option value="0">Tạm dừng hoạt động</option>
                                </select>
                            </div>
                        </div>

                    </div>

                    <!-- Cột Phải: Khu vực xem trước mặt bằng sơ đồ tự động -->
                    <div class="w-full md:w-7/12 flex flex-col bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                        <div class="flex items-center justify-between px-4 py-2.5 border-b border-slate-200 bg-slate-50 flex-shrink-0">
                            <div class="flex items-center space-x-2">
                                <span class="font-extrabold text-slate-800 text-xs">Sơ đồ tương ứng:</span>
                                <span class="px-2.5 py-0.5 rounded-md bg-blue-100 text-blue-800 font-bold text-[11px]" x-text="seatData.selected_template"></span>
                            </div>

                            <div x-show="parseInt(seatData.floors) === 2 && seatData.selected_template !== 'Xe giường nằm 40 chỗ'" class="flex rounded-lg bg-slate-200 p-0.5 text-[10px] font-bold">
                                <button type="button" @click="seatData.activeFloorTab = 1"
                                    class="px-2.5 py-1 rounded-md transition-all cursor-pointer"
                                    :class="seatData.activeFloorTab === 1 ? 'bg-white text-blue-700 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-slate-900'">
                                    Tầng 1 (<span x-text="getFloorSeats(1).length"></span>)
                                </button>
                                <button type="button" @click="seatData.activeFloorTab = 2"
                                    class="px-2.5 py-1 rounded-md transition-all cursor-pointer"
                                    :class="seatData.activeFloorTab === 2 ? 'bg-white text-blue-700 shadow-2xs font-extrabold' : 'text-slate-600 hover:text-slate-900'">
                                    Tầng 2 (<span x-text="getFloorSeats(2).length"></span>)
                                </button>
                            </div>
                        </div>

                        <div class="p-4 overflow-y-auto flex-1">
                            <!-- Bố cục trực quan riêng cho Xe 29 chỗ (7 hàng 2-2: 1..28) -->
                            <template x-if="seatData.selected_template === 'Xe ghế ngồi 29 chỗ'">
                                <div class="w-fit mx-auto bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-md space-y-2.5">
                                    <!-- Khoang đầu: Icon tài xế & Cửa lên xuống -->
                                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200">
                                        <div class="w-[86px] h-10 flex items-center justify-center" title="Tài xế">
                                            <i class="fa-solid fa-dharmachakra text-slate-800 text-xl"></i>
                                        </div>
                                        <div class="h-10 text-[10px] font-extrabold text-slate-900 bg-white border border-slate-300 px-2.5 rounded-xl flex items-center justify-center gap-1 shadow-2xs whitespace-nowrap">
                                            <i class="fa-solid fa-door-open text-slate-800 text-[10px]"></i>
                                            <span>Lối lên xuống</span>
                                        </div>
                                    </div>

                                    <!-- Thân xe: 7 hàng ghế 2-2 & Mũi tên lối đi ở giữa -->
                                    <div class="grid grid-cols-[auto_28px_auto] gap-x-2 items-stretch">
                                        <!-- Dãy Trái (phía sau Tài xế - 7 hàng) -->
                                        <div class="flex flex-col justify-between gap-2">
                                            @php
                                            $rows29_left = [[4, 3], [8, 7], [12, 11], [16, 15], [20, 19], [24, 23], [28, 27]];
                                            @endphp
                                            @foreach($rows29_left as $pair)
                                            <div class="flex gap-1.5">
                                                <div class="w-10 h-10 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs hover:bg-[#F3F0E6] transition-all">
                                                    <span>{{ $pair[0] }}</span>
                                                </div>
                                                <div class="w-10 h-10 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs hover:bg-[#F3F0E6] transition-all">
                                                    <span>{{ $pair[1] }}</span>
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>

                                        <!-- Khoảng trống lối đi -->
                                        <div class="w-7" aria-hidden="true"></div>

                                        <!-- Dãy Phải (phía sau Lối lên xuống - 7 hàng) -->
                                        <div class="flex flex-col justify-between gap-2">
                                            @php
                                            $rows29_right = [[2, 1], [6, 5], [10, 9], [14, 13], [18, 17], [22, 21], [26, 25]];
                                            @endphp
                                            @foreach($rows29_right as $pair)
                                            <div class="flex gap-1.5">
                                                <div class="w-10 h-10 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs hover:bg-[#F3F0E6] transition-all">
                                                    <span>{{ $pair[0] }}</span>
                                                </div>
                                                <div class="w-10 h-10 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs hover:bg-[#F3F0E6] transition-all">
                                                    <span>{{ $pair[1] }}</span>
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </template>

                        <!-- Bố cục trực quan cho Xe ghế ngồi 45 chỗ (Flat 2D Schematic) -->
                        <template x-if="seatData.selected_template === 'Xe ghế ngồi 45 chỗ'">
                            <div class="w-fit mx-auto bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-md space-y-2.5">
                                <!-- Khoang đầu: Icon tài xế & Cửa lên xuống -->
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200">
                                    <div class="w-[78px] h-9 flex items-center justify-center" title="Tài xế">
                                        <i class="fa-solid fa-dharmachakra text-slate-800 text-xl"></i>
                                    </div>
                                    <div class="h-9 text-[10px] font-extrabold text-slate-900 bg-white border border-slate-300 px-2.5 rounded-xl flex items-center justify-center gap-1 shadow-2xs whitespace-nowrap">
                                        <i class="fa-solid fa-door-open text-slate-800 text-[10px]"></i>
                                        <span>Lối lên xuống</span>
                                    </div>
                                </div>

                                <!-- 10 hàng ghế 2-2 và mũi tên lối đi ở giữa (thẳng hàng 5 cột) -->
                                <div class="space-y-2">
                                    <div class="grid grid-cols-5 gap-1.5 items-stretch">
                                        <!-- Cột Trái (cột 1-2) -->
                                        <div class="col-span-2 flex flex-col gap-1.5">
                                            @for($r = 0; $r < 10; $r++)
                                                <div class="grid grid-cols-2 gap-1.5">
                                                    <div class="w-9 h-9 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                                                        <span>{{ $r * 4 + 1 }}</span>
                                                    </div>
                                                    <div class="w-9 h-9 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                                                        <span>{{ $r * 4 + 2 }}</span>
                                                    </div>
                                                </div>
                                            @endfor
                                        </div>

                                        <!-- Khoảng trống lối đi cột 3 -->
                                        <div aria-hidden="true"></div>

                                        <!-- Cột Phải (cột 4-5) -->
                                        <div class="col-span-2 flex flex-col gap-1.5">
                                            @for($r = 0; $r < 10; $r++)
                                                <div class="grid grid-cols-2 gap-1.5">
                                                    <div class="w-9 h-9 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                                                        <span>{{ $r * 4 + 3 }}</span>
                                                    </div>
                                                    <div class="w-9 h-9 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                                                        <span>{{ $r * 4 + 4 }}</span>
                                                    </div>
                                                </div>
                                            @endfor
                                        </div>
                                    </div>

                                    <!-- Hàng cuối 5 ghế (41 - 45) thẳng hàng 5 cột -->
                                    <div>
                                        <div class="grid grid-cols-5 gap-1.5">
                                            @for($s = 41; $s <= 45; $s++)
                                                <div class="w-9 h-9 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                                                    <span>{{ $s }}</span>
                                                </div>
                                            @endfor
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

        <!-- Bố cục trực quan cho Xe giường nằm 40 chỗ (2 tầng hiển thị song song) -->
        <template x-if="seatData.selected_template === 'Xe giường nằm 40 chỗ'">
            @php
                $previewSleeper40F1 = [
                    ['A1', null, 'B1', null, 'C1'],
                    ['A3', null, 'B3', null, 'C3'],
                    ['A5', null, 'B5', null, 'C5'],
                    ['A7', null, 'B7', null, 'C7'],
                    ['A9', null, 'B9', null, 'C9'],
                    ['A11', 'A13', 'B11', 'C13', 'C11'],
                ];
                $previewSleeper40F2 = [
                    ['A2', null, 'B2', null, 'C2'],
                    ['A4', null, 'B4', null, 'C4'],
                    ['A6', null, 'B6', null, 'C6'],
                    ['A8', null, 'B8', null, 'C8'],
                    ['A10', null, 'B10', null, 'C10'],
                    ['A12', 'A14', 'B12', 'C14', 'C12'],
                ];
            @endphp
            <div class="w-full max-w-xl mx-auto grid grid-cols-1 sm:grid-cols-2 gap-3 items-stretch">
                <!-- Tầng 1 -->
                <div class="bg-white p-3 rounded-2xl border-2 border-slate-300 shadow-sm space-y-2.5">
                    <div class="relative flex items-center justify-center pb-2 border-b border-slate-200 min-h-[28px]">
                        <i class="fa-solid fa-dharmachakra text-slate-700 text-base absolute left-0.5" title="Tài xế"></i>
                        <span class="font-extrabold text-slate-800 text-sm">Tầng 1</span>
                    </div>
                    <div class="space-y-1.5">
                        @foreach($previewSleeper40F1 as $row)
                            <div class="grid grid-cols-5 gap-1">
                                @foreach($row as $code)
                                    @if($code === null)
                                        <div></div>
                                    @else
                                        <div class="w-full h-[56px] rounded-md border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] px-0.5 pt-1.5 pb-1 flex flex-col items-center justify-between font-sans font-extrabold text-[11px] text-slate-800 shadow-2xs transition-all">
                                            <span class="leading-none mt-1">{{ $code }}</span>
                                            <span class="w-[78%] h-[10px] rounded-[3px] bg-[#5C4632]/50"></span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Tầng 2 -->
                <div class="bg-white p-3 rounded-2xl border-2 border-slate-300 shadow-sm space-y-2.5">
                    <div class="flex items-center justify-center pb-2 border-b border-slate-200 min-h-[28px]">
                        <span class="font-extrabold text-slate-800 text-sm">Tầng 2</span>
                    </div>
                    <div class="space-y-1.5">
                        @foreach($previewSleeper40F2 as $row)
                            <div class="grid grid-cols-5 gap-1">
                                @foreach($row as $code)
                                    @if($code === null)
                                        <div></div>
                                    @else
                                        <div class="w-full h-[56px] rounded-md border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] px-0.5 pt-1.5 pb-1 flex flex-col items-center justify-between font-sans font-extrabold text-[11px] text-slate-800 shadow-2xs transition-all">
                                            <span class="leading-none mt-1">{{ $code }}</span>
                                            <span class="w-[78%] h-[10px] rounded-[3px] bg-[#5C4632]/50"></span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </template>

        <!-- Bố cục trực quan cho Xe limosin 9 chỗ (Bỏ nền vàng, giữ chữ VIP vàng ở góc) -->
        <template x-if="seatData.selected_template === 'Xe limosin 9 chỗ'">
            <div class="w-fit mx-auto bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-md space-y-2.5">
                <div class="flex justify-end -mb-1">
                    <span class="text-xs font-black tracking-widest text-amber-500 uppercase select-none">VIP</span>
                </div>
                <!-- Khoang lái: Icon tài xế + [ Ghế 1 ] [ Ghế 2 ] thẳng hàng 3 cột -->
                <div class="grid grid-cols-3 gap-2.5 pb-2.5 border-b border-slate-200">
                    <div class="w-11 h-11 flex items-center justify-center" title="Tài xế">
                        <i class="fa-solid fa-dharmachakra text-slate-800 text-xl"></i>
                    </div>
                    <div class="w-11 h-11 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                        <span>1</span>
                    </div>
                    <div class="w-11 h-11 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                        <span>2</span>
                    </div>
                </div>

                <!-- Lối lên xuống -->
                <div class="flex justify-end">
                    <div class="text-[10px] font-extrabold text-slate-900 bg-white border border-slate-300 px-2.5 py-1 rounded-full flex items-center gap-1 shadow-2xs">
                        <i class="fa-solid fa-door-open text-slate-800"></i>
                        <span>Lối lên xuống</span>
                    </div>
                </div>

                <!-- 2 hàng ghế giữa + Mũi tên lối đi dọc thẳng hàng 3 cột -->
                <div class="grid grid-cols-3 gap-2.5 items-stretch">
                    <div class="flex flex-col gap-2.5">
                        @foreach([3, 5] as $num)
                        <div class="w-11 h-11 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center shadow-2xs transition-all">
                            <span class="font-sans font-extrabold text-xs text-slate-800">{{ $num }}</span>
                        </div>
                        @endforeach
                    </div>

                    <!-- Khoảng trống lối đi ở cột giữa -->
                    <div aria-hidden="true"></div>

                    <div class="flex flex-col gap-2.5">
                        @foreach([4, 6] as $num)
                        <div class="w-11 h-11 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center shadow-2xs transition-all">
                            <span class="font-sans font-extrabold text-xs text-slate-800">{{ $num }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Băng 3 ghế cuối đồng màu thẳng hàng 3 cột -->
                <div>
                    <div class="grid grid-cols-3 gap-2.5">
                        @foreach([7, 8, 9] as $num)
                        <div class="w-11 h-11 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                            <span>{{ $num }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </template>

        <!-- Bố cục trực quan cho Xe ghế ngồi 16 chỗ (Flat 2D 16-seater Transit / Minibus) -->
        <template x-if="seatData.selected_template === 'Xe ghế ngồi 16 chỗ'">
            <div class="w-fit mx-auto bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-md space-y-2.5">
                <!-- Khoang trước: Icon tài xế (2 cột) + [ Ghế 1 ] [ Ghế 2 ] thẳng hàng 4 cột -->
                <div class="grid grid-cols-4 gap-2 pb-2.5 border-b border-slate-200">
                    <div class="col-span-2 h-10 flex items-center justify-center" title="Tài xế">
                        <i class="fa-solid fa-dharmachakra text-slate-800 text-xl"></i>
                    </div>
                    <div class="w-10 h-10 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                        <span>1</span>
                    </div>
                    <div class="w-10 h-10 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                        <span>2</span>
                    </div>
                </div>

                <!-- Lối lên xuống -->
                <div class="flex justify-end">
                    <div class="text-[10px] font-extrabold text-slate-900 bg-white border border-slate-300 px-2.5 py-1 rounded-full flex items-center gap-1 shadow-2xs">
                        <i class="fa-solid fa-door-open text-slate-800"></i>
                        <span>Lối lên xuống</span>
                    </div>
                </div>

                <!-- Khoang hành khách: 3 hàng giữa (cột 1-3) + Mũi tên lối đi (cột 4) thẳng hàng 4 cột -->
                <div class="grid grid-cols-4 gap-2 items-stretch">
                    <div class="col-span-3 flex flex-col gap-2">
                        @foreach([[3, 4, 5], [6, 7, 8], [9, 10, 11]] as $row)
                            <div class="grid grid-cols-3 gap-2">
                                @foreach($row as $num)
                                    <div class="w-10 h-10 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                                        <span>{{ $num }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <!-- Khoảng trống lối đi cột 4 -->
                    <div aria-hidden="true"></div>
                </div>

                <!-- Hàng cuối 4 ghế [12][13][14][15] thẳng hàng 4 cột -->
                <div>
                    <div class="grid grid-cols-4 gap-2">
                        @for($num = 12; $num <= 15; $num++)
                            <div class="w-10 h-10 rounded-xl border-[1.5px] border-[#DFD9C8] bg-[#F9F8F4] hover:bg-[#F3F0E6] flex items-center justify-center font-sans font-extrabold text-xs text-slate-800 shadow-2xs transition-all">
                                <span>{{ $num }}</span>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </template>

        <!-- Bố cục lưới cho các loại xe khác nếu có -->
        <template x-if="seatData.selected_template !== 'Xe ghế ngồi 29 chỗ' && seatData.selected_template !== 'Xe ghế ngồi 45 chỗ' && seatData.selected_template !== 'Xe giường nằm 40 chỗ' && seatData.selected_template !== 'Xe limosin 9 chỗ' && seatData.selected_template !== 'Xe ghế ngồi 16 chỗ'">
            <div>
                <!-- Đầu xe -->
                <div class="flex items-center justify-between pb-2 border-b border-slate-100 text-[10px] text-slate-400 font-semibold mb-2">
                    <span class="flex items-center gap-1 text-slate-600 font-bold">
                        <i class="fa-solid fa-dharmachakra text-xs text-slate-700"></i> Vô lăng
                    </span>
                    <span class="text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded text-[9px] font-bold uppercase">Cửa lên</span>
                </div>

                <!-- Lưới vị trí ghế -->
                <div class="grid grid-cols-4 sm:grid-cols-5 md:grid-cols-6 gap-2 p-1">
                    <template x-for="(code, idx) in getFloorSeats(seatData.activeFloorTab || 1)" :key="idx">
                        <div class="py-2 px-1 rounded-lg border border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100 flex flex-col items-center justify-center transition-all">
                            <i class="fa-solid text-indigo-500 text-xs mb-1"
                                :class="parseInt(seatData.floors) === 2 ? 'fa-bed' : 'fa-chair'"></i>
                            <span class="font-mono font-bold text-xs text-indigo-900 leading-tight" x-text="code"></span>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
</form>
</div>

<!-- Modal Footer (Cố định ở dưới) -->
<div class="px-6 py-3.5 border-t border-slate-100 bg-white flex items-center justify-between flex-shrink-0">
    <span class="text-xs text-slate-500 font-medium">
        Tổng: <strong class="text-slate-900" x-text="editData.total_seats + ' chỗ'"></strong> (<span class="text-blue-600 font-bold" x-text="seatData.floors + ' tầng'"></span>)
    </span>

    <div class="flex items-center space-x-2.5">
        <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors cursor-pointer text-xs">
            Hủy
        </button>
        <button type="submit"
            form="editVehicleForm"
            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold shadow-sm transition-all cursor-pointer flex items-center gap-1.5 text-xs">
            <i class="fa-solid fa-check text-xs"></i>
            <span>Lưu cập nhật & Sơ đồ</span>
        </button>
    </div>
</div>
</div>
</div>

<!-- ================= MODAL: XÁC NHẬN XÓA XE (Bảng 3) ================= -->
<div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
    <div @click.outside="showDeleteModal = false" class="bg-white border border-slate-200 rounded-3xl p-6 max-w-md w-full shadow-2xl text-xs space-y-4">
        <div class="flex items-center space-x-3 text-rose-600">
            <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-center text-lg">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Xác Nhận Xóa Xe Khách</h3>
                <p class="text-[11px] text-slate-500">Quy định an toàn dữ liệu chuyến xe</p>
            </div>
        </div>

        <p class="text-slate-600 leading-relaxed">
            Bạn có chắc chắn muốn xóa xe khách biển số <strong class="text-slate-900 font-mono" x-text="deleteData.license_plate"></strong>?
        </p>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-amber-800 text-[11px] leading-relaxed">
            <i class="fa-solid fa-circle-info mr-1 text-amber-600"></i> Điều kiện: Xe không được phân công cho chuyến xe đang mở bán hoặc sắp khởi hành.
        </div>

        <form :action="'{{ url('/admin/operators') }}/' + deleteData.id" method="POST" class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
            @csrf
            @method('DELETE')
            <button type="button" @click="showDeleteModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors cursor-pointer">Hủy</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold shadow-md shadow-rose-600/20 transition-all flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-trash-can text-xs"></i>
                <span>Xác nhận</span>
            </button>
        </form>
    </div>
</div>

</div>
@endsection