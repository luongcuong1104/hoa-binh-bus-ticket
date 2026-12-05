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
        vehicle_type: 'Xe giường nằm phổ thông',
        total_seats: 34,
        status: 1
    },
    deleteData: {
        id: '',
        license_plate: ''
    },
    seatData: {
        id: '',
        license_plate: '',
        selected_template: 'Xe giường nằm phổ thông',
        total_seats: 34,
        floors: 2,
        activeFloorTab: 1,
        seat_codes: ''
    },
    resolveTemplate(vehicleType, totalSeats = null, floors = null) {
        const lower = (vehicleType || '').toLowerCase();
        let matched = this.vehicleTemplates.find(t => t.name === vehicleType);
        if (!matched) {
            if (lower.includes('cabin')) matched = this.vehicleTemplates.find(t => t.name === 'Xe giường nằm cabin');
            else if (lower.includes('giường')) matched = this.vehicleTemplates.find(t => t.name === 'Xe giường nằm phổ thông');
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
            seat_codes: 'Ghế 1, Ghế 2, Ghế 3, Ghế 4, Ghế 5, Ghế 6, Ghế 7, Ghế 8, Ghế 9, Ghế 10, Ghế 11, Ghế 12, Ghế 13, Ghế 14, Ghế 15'
        },
        {
            name: 'Xe ghế ngồi 29 chỗ',
            desc: '[Tài xế] | 6 hàng ghế 2-2 [1..24] | Hàng cuối 5 ghế [25..29]',
            floors: 1,
            total_seats: 29,
            icon: 'fa-couch',
            badge: 'Ghế ngồi 29 chỗ',
            seat_codes: Array.from({length: 29}, (_, i) => String(i + 1)).join(', ')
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
            name: 'Xe giường nằm phổ thông',
            desc: '6 hàng 3 dãy Trái | Giữa | Phải: A1..A15 + WC, A17, A18 (Tầng trên B1..B15 + WC, B17, B18)',
            floors: 2,
            total_seats: 34,
            icon: 'fa-bed',
            badge: 'Giường nằm 34 chỗ',
            seat_codes: Array.from({length: 15}, (_, i) => 'A' + (i + 1)).concat(['A17', 'A18'])
                .concat(Array.from({length: 15}, (_, i) => 'B' + (i + 1))).concat(['B17', 'B18']).join(', ')
        },
        {
            name: 'Xe giường nằm cabin',
            desc: 'Phòng riêng: Tầng 1 (1..11 + WC) | Tầng 2 (12..22)',
            floors: 2,
            total_seats: 22,
            icon: 'fa-door-closed',
            badge: 'Cabin phòng riêng',
            seat_codes: Array.from({length: 22}, (_, i) => String(i + 1)).join(', ')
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
        let half = Math.ceil(list.length / 2);
        return floorNum === 1 ? list.slice(0, half) : list.slice(half);
    }
}">
    <!-- Top Action & Search Bar -->
    <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm">
        @if(session('error'))
        <div class="mb-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="mb-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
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

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">Danh sách xe khách & Sơ đồ ghế</h2>

            @if(auth()->user()->isAdmin())
            <button @click="showAddModal = true" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 self-start sm:self-auto cursor-pointer">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Thêm xe mới</span>
            </button>
            @endif
        </div>

        <!-- Filter / Search Form -->
        <form method="GET" action="{{ route('admin.operators') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 mt-3 pt-3 border-t border-slate-100 text-xs">
            <div class="sm:col-span-2">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Tìm biển số xe, loại xe..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <div class="flex items-center gap-1.5">
                <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">-- Trạng thái --</option>
                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Hoạt động</option>
                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Tạm dừng</option>
                </select>

                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold whitespace-nowrap cursor-pointer">
                    Lọc
                </button>

                @if(!empty($search) || ($status !== null && $status !== ''))
                <a href="{{ route('admin.operators') }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold whitespace-nowrap" title="Bỏ lọc">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Vehicles Grid Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($vehicles as $v)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between hover:border-slate-300 hover:shadow-md transition-all duration-200">
            <div>
                <!-- Header -->
                <div class="flex items-start justify-between pb-3.5 border-b border-slate-100 mb-3.5 gap-2">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-blue-600 flex items-center justify-center font-bold text-sm">
                            <i class="fa-solid fa-bus-simple"></i>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-sm text-slate-900 font-mono">{{ $v->license_plate }}</h3>
                            <span class="text-[11px] text-slate-500">{{ $v->vehicle_type }}</span>
                        </div>
                    </div>

                    <div>
                        @if((int)$v->status === 1)
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[10px] inline-flex items-center">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span> Hoạt động
                        </span>
                        @else
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 font-bold text-[10px] inline-flex items-center">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1"></span> Tạm dừng
                        </span>
                        @endif
                    </div>
                </div>

                <!-- Specs -->
                <div class="grid grid-cols-3 gap-2 py-2 mb-3 bg-slate-50 rounded-xl p-2.5 text-center text-xs">
                    <div>
                        <span class="text-[10px] text-slate-400 block font-bold">TỔNG SỐ GHẾ</span>
                        <span class="font-bold text-slate-800 text-sm">{{ $v->total_seats }}</span>
                    </div>
                    <div class="border-x border-slate-200">
                        <span class="text-[10px] text-slate-400 block font-bold">SỐ TẦNG</span>
                        <span class="font-bold text-slate-800 text-sm">{{ $v->floors }} tầng</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block font-bold">CHUYẾN XE</span>
                        <span class="font-bold text-blue-600 text-sm">{{ $v->trips_count }}</span>
                    </div>
                </div>

                <div class="text-[11px] text-slate-500 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span>Sơ đồ ghế mẫu:</span>
                        <span class="font-mono font-bold text-slate-700">{{ $v->seat_templates_count }} vị trí</span>
                    </div>

                    <!-- Hiển thị ngắn danh sách mã ghế nếu có -->
                    @if($v->seatTemplates && $v->seatTemplates->isNotEmpty())
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-100 text-[10px] font-mono text-slate-600 truncate" title="{{ $v->seatTemplates->pluck('seat_code')->implode(', ') }}">
                        <span class="font-bold text-blue-600">Mã ghế:</span> {{ $v->seatTemplates->take(10)->pluck('seat_code')->implode(', ') }}{{ $v->seatTemplates->count() > 10 ? '...' : '' }}
                    </div>
                    @endif
                </div>
            </div>

            <!-- Actions -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between mt-4">
                <span class="text-[11px] text-slate-400 font-mono">#{{ $v->id }}</span>

                @if(auth()->user()->isAdmin())
                <div class="flex items-center space-x-1.5">
                    <!-- Nút Cập nhật thông tin & sơ đồ xe -->
                    <button @click="openEdit({{ $v->toJson() }})" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition-colors flex items-center gap-1.5 cursor-pointer" title="Cập nhật thông tin & sơ đồ ghế">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Cập nhật</span>
                    </button>

                    <!-- Nút Xóa xe -->
                    <button @click="openDelete({{ $v->toJson() }})" class="p-1.5 px-2.5 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 font-bold text-xs transition-colors cursor-pointer" title="Xóa xe">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-200/80 p-12 text-center text-xs text-slate-500">
            <i class="fa-solid fa-bus text-4xl text-slate-300 mb-3 block"></i>
            <p class="font-bold text-sm text-slate-700">Chưa tìm thấy phương tiện xe nào</p>
            <p class="mt-1">Thử thay đổi bộ lọc tìm kiếm hoặc thêm xe mới vào hệ thống.</p>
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

            <form action="{{ route('admin.operators.store') }}" method="POST" class="space-y-3.5" x-data="{ addSeats: 34, addFloors: 2 }">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Biển số xe <span class="text-rose-500">*</span></label>
                        <input type="text" name="license_plate" required placeholder="VD: 28B-012.34" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 uppercase font-mono font-bold focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Loại xe <span class="text-rose-500">*</span></label>
                        <select name="vehicle_type" @change="
                            if ($el.value === 'Xe ghế ngồi 16 chỗ') { addSeats = 15; addFloors = 1; }
                            else if ($el.value === 'Xe ghế ngồi 29 chỗ') { addSeats = 29; addFloors = 1; }
                            else if ($el.value === 'Xe ghế ngồi 45 chỗ') { addSeats = 45; addFloors = 1; }
                            else if ($el.value === 'Xe giường nằm phổ thông') { addSeats = 34; addFloors = 2; }
                            else if ($el.value === 'Xe giường nằm cabin') { addSeats = 22; addFloors = 2; }
                            else if ($el.value === 'Xe limosin 9 chỗ') { addSeats = 9; addFloors = 1; }
                        " required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold">
                            <option value="Xe ghế ngồi 16 chỗ">Xe ghế ngồi 16 chỗ</option>
                            <option value="Xe ghế ngồi 29 chỗ">Xe ghế ngồi 29 chỗ</option>
                            <option value="Xe ghế ngồi 45 chỗ">Xe ghế ngồi 45 chỗ</option>
                            <option value="Xe giường nằm phổ thông" selected>Xe giường nằm phổ thông</option>
                            <option value="Xe giường nằm cabin">Xe giường nằm hạng sang</option>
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
                                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Loại xe (Tự động chọn sơ đồ) <span class="text-rose-500">*</span></label>
                                <select name="vehicle_type" x-model="editData.vehicle_type" @change="onEditTypeChange($el.value)" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold">
                                    <option value="Xe ghế ngồi 16 chỗ">Xe ghế ngồi 16 chỗ</option>
                                    <option value="Xe ghế ngồi 29 chỗ">Xe ghế ngồi 29 chỗ</option>
                                    <option value="Xe ghế ngồi 45 chỗ">Xe ghế ngồi 45 chỗ</option>
                                    <option value="Xe giường nằm phổ thông">Xe giường nằm phổ thông</option>
                                    <option value="Xe giường nằm cabin">Xe giường nằm hạng sang</option>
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

                        <div class="p-3 rounded-xl bg-blue-50/80 border border-blue-200 text-blue-800 text-[11px] leading-relaxed">
                            <i class="fa-solid fa-wand-magic-sparkles text-blue-600 mr-1"></i>
                            Khi bạn chọn <strong>Loại xe</strong>, hệ thống tự động chọn sẵn sơ đồ ghế tương ứng bên cạnh và đồng bộ lại CSDL khi lưu.
                        </div>
                    </div>

                    <!-- Cột Phải: Khu vực xem trước mặt bằng sơ đồ tự động -->
                    <div class="w-full md:w-7/12 flex flex-col bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                        <div class="flex items-center justify-between px-4 py-2.5 border-b border-slate-200 bg-slate-50 flex-shrink-0">
                            <div class="flex items-center space-x-2">
                                <span class="font-extrabold text-slate-800 text-xs">Sơ đồ tương ứng:</span>
                                <span class="px-2.5 py-0.5 rounded-md bg-blue-100 text-blue-800 font-bold text-[11px]" x-text="seatData.selected_template === 'Xe giường nằm cabin' ? 'Xe giường nằm hạng sang' : seatData.selected_template"></span>
                            </div>

                            <div x-show="parseInt(seatData.floors) === 2" class="flex rounded-lg bg-slate-200 p-0.5 text-[10px] font-bold">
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
                            <!-- Bố cục trực quan riêng cho Xe 29 chỗ -->
                            <template x-if="seatData.selected_template === 'Xe ghế ngồi 29 chỗ'">
                                <div class="w-full max-w-sm mx-auto bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-md space-y-2.5">
                                    <!-- Đầu xe: [ Tài xế ] bên trái và [ Ghế 3 ] [ Ghế 4 ] cùng khoang trước -->
                                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200">
                                        <div class="flex-1 h-10 rounded-xl bg-slate-100 border border-slate-300 text-center font-bold text-slate-700 text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                                            <i class="fa-solid fa-dharmachakra text-slate-700 text-xs"></i>
                                            <span>Tài xế</span>
                                        </div>
                                        <div class="w-7"></div>
                                        <div class="flex-1 flex gap-1.5">
                                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1.5 font-sans font-bold text-xs text-slate-800 shadow-2xs hover:bg-sky-100 transition-all">
                                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                                <span>3</span>
                                            </div>
                                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1.5 font-sans font-bold text-xs text-slate-800 shadow-2xs hover:bg-sky-100 transition-all">
                                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                                <span>4</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Thân xe: Dãy ghế bên trái - Mũi tên lối đi - Dãy ghế bên phải -->
                                    <div class="flex items-stretch gap-2">
                                        <!-- Dãy bên trái (6 hàng) -->
                                        <div class="flex-1 flex flex-col justify-between gap-2">
                                            @php
                                            $rows29_left = [[1, 2], [5, 6], [9, 10], [13, 14], [17, 18], [21, 22]];
                                            @endphp
                                            @foreach($rows29_left as $pair)
                                            <div class="flex gap-1.5">
                                                <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1.5 font-sans font-bold text-xs text-slate-800 shadow-2xs hover:bg-sky-100 transition-all">
                                                    <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                                    <span>{{ $pair[0] }}</span>
                                                </div>
                                                <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1.5 font-sans font-bold text-xs text-slate-800 shadow-2xs hover:bg-sky-100 transition-all">
                                                    <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                                    <span>{{ $pair[1] }}</span>
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>

                                        <!-- Mũi tên lối đi từ trên xuống dưới -->
                                        <div class="w-7 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                                            <svg class="w-4 h-full max-h-48" viewBox="0 0 24 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M12 4V112M12 112L5 104M12 112L19 104" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>

                                        <!-- Dãy bên phải (5 hàng ghế + Lối lên xuống giữa 7,8 và 11,12) -->
                                        <div class="flex-1 flex flex-col justify-between gap-2">
                                            @php
                                            $rows29_right = [[7, 8], [11, 12], [15, 16], [19, 20], [23, 24]];
                                            @endphp
                                            @foreach($rows29_right as $idx => $pair)
                                            @if($idx === 1)
                                            <div class="h-10 rounded-xl bg-emerald-100 border border-emerald-400 text-emerald-800 text-[10px] font-extrabold flex items-center justify-center gap-1 shadow-2xs">
                                                <i class="fa-solid fa-door-open text-emerald-700"></i>
                                                <span>Lối lên xuống</span>
                                            </div>
                                            @endif
                                            <div class="flex gap-1.5">
                                                <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1.5 font-sans font-bold text-xs text-slate-800 shadow-2xs hover:bg-sky-100 transition-all">
                                                    <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                                    <span>{{ $pair[0] }}</span>
                                                </div>
                                                <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1.5 font-sans font-bold text-xs text-slate-800 shadow-2xs hover:bg-sky-100 transition-all">
                                                    <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                                    <span>{{ $pair[1] }}</span>
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Hàng cuối cùng: Băng 5 ghế liền nhau đồng màu -->
                                    <div class="pt-2.5 border-t-2 border-slate-200">
                                        <div class="flex gap-1.5">
                                            @for($s = 25; $s <= 29; $s++)
                                                <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs hover:bg-sky-100 transition-all">
                                                <x-bus.seat-icon class="w-3.5 h-3.5 text-sky-600" />
                                                <span>{{ $s }}</span>
                                        </div>
                                        @endfor
                                    </div>
                                </div>
                        </div>
                        </template>

                        <!-- Bố cục trực quan cho Xe ghế ngồi 45 chỗ (Flat 2D Schematic) -->
                        <template x-if="seatData.selected_template === 'Xe ghế ngồi 45 chỗ'">
                            <div class="w-full max-w-sm mx-auto bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-md space-y-2.5">
                                <!-- Khoang đầu: Tài xế & Lối lên xuống rõ ràng (không kính chắn gió) -->
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200">
                                    <div class="px-3 h-10 rounded-xl bg-slate-100 border border-slate-300 text-center font-bold text-slate-700 text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                                        <i class="fa-solid fa-dharmachakra text-slate-700 text-xs"></i>
                                        <span>Tài xế</span>
                                    </div>
                                    <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3.5 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                                        <i class="fa-solid fa-door-open text-emerald-700"></i>
                                        <span>Lối lên xuống</span>
                                    </div>
                                </div>

                                <!-- 10 hàng ghế 2-2 và mũi tên lối đi ở giữa -->
                                <div class="space-y-2">
                                    <div class="flex items-stretch gap-2">
                                        <!-- Cột Trái -->
                                        <div class="flex-1 space-y-1.5">
                                            @for($r = 0; $r < 10; $r++)
                                                <div class="flex gap-1.5">
                                                <div class="flex-1 h-9 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs transition-all">
                                                    <x-bus.seat-icon class="w-3.5 h-3.5 text-sky-600" />
                                                    <span>{{ $r * 4 + 1 }}</span>
                                                </div>
                                                <div class="flex-1 h-9 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs transition-all">
                                                    <x-bus.seat-icon class="w-3.5 h-3.5 text-sky-600" />
                                                    <span>{{ $r * 4 + 2 }}</span>
                                                </div>
                                        </div>
                                        @endfor
                                    </div>

                                    <!-- Mũi tên lối đi từ trên xuống dưới -->
                                    <div class="w-7 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                                        <svg class="w-4 h-full max-h-64" viewBox="0 0 24 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M12 4V152M12 152L5 144M12 152L19 144" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </div>

                                    <!-- Cột Phải -->
                                    <div class="flex-1 space-y-1.5">
                                        @for($r = 0; $r < 10; $r++)
                                            <div class="flex gap-1.5">
                                            <div class="flex-1 h-9 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs transition-all">
                                                <x-bus.seat-icon class="w-3.5 h-3.5 text-sky-600" />
                                                <span>{{ $r * 4 + 3 }}</span>
                                            </div>
                                            <div class="flex-1 h-9 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs transition-all">
                                                <x-bus.seat-icon class="w-3.5 h-3.5 text-sky-600" />
                                                <span>{{ $r * 4 + 4 }}</span>
                                            </div>
                                    </div>
                                    @endfor
                                </div>
                            </div>

                            <!-- Hàng cuối 5 ghế (41 - 45) đồng màu -->
                            <div class="pt-2 border-t-2 border-slate-200">
                                <div class="flex gap-1.5">
                                    @for($s = 41; $s <= 45; $s++)
                                        <div class="flex-1 h-9 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs transition-all">
                                        <x-bus.seat-icon class="w-3.5 h-3.5 text-sky-600" />
                                        <span>{{ $s }}</span>
                                </div>
                                @endfor
                            </div>
                    </div>
            </div>
        </div>
        </template>

        <!-- Bố cục trực quan cho Xe giường nằm phổ thông (Flat 2D Architectural Floor Plan 40-bed) -->
        <template x-if="seatData.selected_template === 'Xe giường nằm phổ thông'">
            <div class="w-full max-w-sm mx-auto bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-md space-y-2.5">
                <!-- Khoang đầu: Tài xế & Lối lên xuống rõ ràng (không kính chắn gió) -->
                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-200">
                    <div class="px-3 h-10 rounded-xl bg-slate-100 border border-slate-300 text-center font-bold text-slate-700 text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                        <i class="fa-solid fa-dharmachakra text-slate-700 text-xs"></i>
                        <span x-text="seatData.activeFloorTab === 2 ? 'Khoang trên' : 'Tài xế'"></span>
                    </div>
                    <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3.5 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                        <i class="fa-solid fa-door-open text-emerald-700"></i>
                        <span x-text="seatData.activeFloorTab === 2 ? 'Lối lên cầu thang' : 'Lối lên xuống'"></span>
                    </div>
                </div>

                <!-- Thân xe: 3 Dãy Giường Đơn (6 hàng giống nhau, vị trí cuối bên trái là WC) và 2 Mũi tên lối đi -->
                <div class="flex items-stretch gap-1.5">
                    <!-- Dãy Giường Trái (5 hàng giường + hàng cuối là WC) -->
                    <div class="flex-1 space-y-2">
                        <template x-for="r in [0, 1, 2, 3, 4]" :key="'left-' + r">
                            <div class="h-12 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 p-1 flex flex-col justify-center gap-0.5 items-center shadow-2xs transition-all">
                                <x-bus.bed-icon class="w-4 h-4 text-sky-600" />
                                <span class="font-sans font-bold text-xs text-slate-800"
                                    x-text="(seatData.activeFloorTab === 2 ? 'B' : 'A') + (r * 3 + 1)"></span>
                            </div>
                        </template>
                        <!-- Ghế cuối cùng bên tay trái đổi thành WC -->
                        <div class="h-12 rounded-xl border-2 border-dashed border-slate-300 bg-slate-100 p-1 flex flex-col justify-center gap-0.5 items-center text-slate-500 font-bold text-[10px] select-none">
                            <i class="fa-solid fa-restroom text-sm text-slate-600"></i>
                            <span>WC</span>
                        </div>
                    </div>

                    <!-- Mũi tên lối đi 1 -->
                    <div class="w-5 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                        <svg class="w-3.5 h-full max-h-52" viewBox="0 0 24 140" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 4V132M12 132L5 124M12 132L19 124" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>

                    <!-- Dãy Giường Giữa (6 hàng đơn) -->
                    <div class="flex-1 space-y-2">
                        <template x-for="r in [0, 1, 2, 3, 4, 5]" :key="'mid-' + r">
                            <div class="h-12 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 p-1 flex flex-col justify-center gap-0.5 items-center shadow-2xs transition-all">
                                <x-bus.bed-icon class="w-4 h-4 text-sky-600" />
                                <span class="font-sans font-bold text-xs text-slate-800"
                                    x-text="(seatData.activeFloorTab === 2 ? 'B' : 'A') + (r * 3 + 2)"></span>
                            </div>
                        </template>
                    </div>

                    <!-- Mũi tên lối đi 2 -->
                    <div class="w-5 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                        <svg class="w-3.5 h-full max-h-52" viewBox="0 0 24 140" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 4V132M12 132L5 124M12 132L19 124" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>

                    <!-- Dãy Giường Phải (6 hàng đơn) -->
                    <div class="flex-1 space-y-2">
                        <template x-for="r in [0, 1, 2, 3, 4, 5]" :key="'right-' + r">
                            <div class="h-12 rounded-xl border border-sky-300 bg-sky-50 hover:bg-sky-100 p-1 flex flex-col justify-center gap-0.5 items-center shadow-2xs transition-all">
                                <x-bus.bed-icon class="w-4 h-4 text-sky-600" />
                                <span class="font-sans font-bold text-xs text-slate-800"
                                    x-text="(seatData.activeFloorTab === 2 ? 'B' : 'A') + (r * 3 + 3)"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <!-- Bố cục trực quan cho Xe giường nằm cabin VIP (Phòng riêng VIP màu vàng) -->
        <template x-if="seatData.selected_template === 'Xe giường nằm cabin'">
            <div class="w-full max-w-sm mx-auto bg-white p-4 rounded-3xl border-2 border-amber-300 shadow-md space-y-2.5">
                <!-- Khoang đầu: Tài xế & Lối lên xuống rõ ràng (không kính chắn gió) -->
                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-amber-200">
                    <div class="px-3 h-10 rounded-xl bg-slate-100 border border-slate-300 text-center font-bold text-slate-700 text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                        <i class="fa-solid fa-dharmachakra text-slate-700 text-xs"></i>
                        <span x-text="seatData.activeFloorTab === 2 ? 'Khoang trên' : 'Tài xế'"></span>
                    </div>
                    <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3.5 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                        <i class="fa-solid fa-door-open text-emerald-700"></i>
                        <span x-text="seatData.activeFloorTab === 2 ? 'Lối lên cầu thang' : 'Lối lên xuống'"></span>
                    </div>
                </div>

                <!-- Thân xe: 2 cột Cabin + Mũi tên lối đi ở giữa -->
                <div class="flex items-stretch gap-2">
                    <!-- Cột Cabin Trái (1, 3, 5, 7, 9, 11) -->
                    <div class="flex-1 space-y-2">
                        @foreach([1, 3, 5, 7, 9, 11] as $num)
                        <div class="h-12 rounded-xl border-2 border-amber-400 bg-amber-50 hover:bg-amber-100 px-2 flex items-center justify-center gap-1.5 shadow-2xs transition-all">
                            <x-bus.bed-icon class="w-4 h-4 text-amber-600" />
                            <span class="font-sans font-bold text-xs text-amber-950"
                                x-text="seatData.activeFloorTab === 2 ? '{{ $num + 11 }}' : '{{ $num }}'"></span>
                        </div>
                        @endforeach
                    </div>

                    <!-- Mũi tên lối đi từ trên xuống dưới -->
                    <div class="w-7 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                        <svg class="w-4 h-full max-h-52" viewBox="0 0 24 140" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 4V132M12 132L5 124M12 132L19 124" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>

                    <!-- Cột Cabin Phải (2, 4, 6, 8, 10 + WC) -->
                    <div class="flex-1 space-y-2">
                        @foreach([2, 4, 6, 8, 10] as $num)
                        <div class="h-12 rounded-xl border-2 border-amber-400 bg-amber-50 hover:bg-amber-100 px-2 flex items-center justify-center gap-1.5 shadow-2xs transition-all">
                            <x-bus.bed-icon class="w-4 h-4 text-amber-600" />
                            <span class="font-sans font-bold text-xs text-amber-950"
                                x-text="seatData.activeFloorTab === 2 ? '{{ $num + 11 }}' : '{{ $num }}'"></span>
                        </div>
                        @endforeach

                        <!-- Phòng WC cuối bên phải -->
                        <div class="h-12 rounded-xl border-2 border-dashed border-slate-300 bg-slate-100 flex items-center justify-center gap-1.5 text-[10px] font-bold text-slate-500 select-none">
                            <i class="fa-solid fa-restroom text-slate-600"></i>
                            <span>WC</span>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Bố cục trực quan cho Xe limosin 9 chỗ (Flat 2D 9-seater VIP Limousine van) -->
        <template x-if="seatData.selected_template === 'Xe limosin 9 chỗ'">
            <div class="w-full max-w-sm mx-auto bg-amber-50/40 p-4 rounded-3xl border-2 border-amber-300 shadow-md space-y-2.5">
                <!-- Khoang lái: [ Tài xế ] bằng kích thước [ Ghế 1 ] [ Ghế 2 ] (không kính chắn gió) -->
                <div class="flex items-center gap-1.5 pb-2.5 border-b border-amber-200">
                    <div class="flex-1 h-10 rounded-xl bg-slate-100 border border-slate-300 text-center font-bold text-slate-700 text-xs flex items-center justify-center gap-1 shadow-2xs">
                        <i class="fa-solid fa-dharmachakra text-slate-700 text-xs"></i>
                        <span>Tài xế</span>
                    </div>
                    <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                        <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                        <span>1</span>
                    </div>
                    <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                        <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                        <span>2</span>
                    </div>
                </div>

                <!-- Lối lên xuống rõ nét -->
                <div class="flex justify-end">
                    <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3.5 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                        <i class="fa-solid fa-door-open text-emerald-700"></i>
                        <span>Lối lên xuống</span>
                    </div>
                </div>

                <!-- 2 hàng ghế VIP giữa + Mũi tên lối đi dọc -->
                <div class="flex items-stretch gap-2">
                    <div class="flex-1 space-y-2">
                        @foreach([3, 5] as $num)
                        <div class="h-12 rounded-xl border-2 border-amber-400 bg-amber-50 hover:bg-amber-100 px-2.5 flex items-center justify-center gap-1.5 shadow-2xs transition-all">
                            <x-bus.seat-icon class="w-4 h-4 text-amber-600" />
                            <span class="font-sans font-bold text-xs text-amber-950">{{ $num }}</span>
                        </div>
                        @endforeach
                    </div>

                    <!-- Mũi tên lối đi từ trên xuống dưới -->
                    <div class="w-7 flex flex-col items-center justify-center py-2 rounded-xl bg-white/80 border border-dashed border-amber-300 select-none text-amber-500" title="Lối đi">
                        <svg class="w-4 h-full max-h-24" viewBox="0 0 24 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 4V72M12 72L5 64M12 72L19 64" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>

                    <div class="flex-1 space-y-2">
                        @foreach([4, 6] as $num)
                        <div class="h-12 rounded-xl border-2 border-amber-400 bg-amber-50 hover:bg-amber-100 px-2.5 flex items-center justify-center gap-1.5 shadow-2xs transition-all">
                            <x-bus.seat-icon class="w-4 h-4 text-amber-600" />
                            <span class="font-sans font-bold text-xs text-amber-950">{{ $num }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Băng 3 ghế cuối đồng màu -->
                <div class="pt-2 border-t-2 border-amber-200">
                    <div class="flex gap-1.5">
                        @foreach([7, 8, 9] as $num)
                        <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                            <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                            <span>{{ $num }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </template>

        <!-- Bố cục trực quan cho Xe ghế ngồi 16 chỗ (Flat 2D 16-seater Transit / Minibus) -->
        <template x-if="seatData.selected_template === 'Xe ghế ngồi 16 chỗ'">
            <div class="w-full max-w-sm mx-auto bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-md space-y-2">
                <!-- Khoang trước (không kính chắn gió): [ Tài xế ] [ Ghế 1 ] [ Ghế 2 ] kích thước bằng nhau -->
                <div class="flex items-center gap-1.5 pb-2.5 border-b border-slate-200">
                    <div class="flex-1 h-10 rounded-xl bg-slate-100 border border-slate-300 text-center font-bold text-slate-700 text-xs flex items-center justify-center gap-1 shadow-2xs">
                        <i class="fa-solid fa-dharmachakra text-slate-700 text-xs"></i>
                        <span>Tài xế</span>
                    </div>

                    <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                        <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                        <span>1</span>
                    </div>
                    <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                        <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                        <span>2</span>
                    </div>
                </div>

                <!-- Lối lên xuống rõ nét -->
                <div class="flex justify-end">
                    <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3.5 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                        <i class="fa-solid fa-door-open text-emerald-700"></i>
                        <span>Lối lên xuống</span>
                    </div>
                </div>

                <!-- Khoang hành khách: 3 hàng giữa + Mũi tên lối đi từ trên xuống dưới -->
                <div class="flex items-stretch gap-2">
                    <div class="flex-1 space-y-2">
                        <!-- Hàng 2: [Ghế 3][Ghế 4][Ghế 5] -->
                        <div class="flex gap-1.5">
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>3</span>
                            </div>
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>4</span>
                            </div>
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>5</span>
                            </div>
                        </div>

                        <!-- Hàng 3: [Ghế 6][Ghế 7][Ghế 8] -->
                        <div class="flex gap-1.5">
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>6</span>
                            </div>
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>7</span>
                            </div>
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>8</span>
                            </div>
                        </div>

                        <!-- Hàng 4: [Ghế 9][Ghế 10][Ghế 11] -->
                        <div class="flex gap-1.5">
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>9</span>
                            </div>
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>10</span>
                            </div>
                            <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                                <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                                <span>11</span>
                            </div>
                        </div>
                    </div>

                    <!-- Mũi tên lối đi từ trên xuống dưới -->
                    <div class="w-11 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                        <svg class="w-5 h-full max-h-24" viewBox="0 0 24 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 4V72M12 72L5 64M12 72L19 64" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                </div>

                <!-- Hàng cuối 4 ghế liền đồng màu với các ghế trên [Ghế 12][Ghế 13][Ghế 14][Ghế 15] -->
                <div class="pt-2 border-t-2 border-slate-200">
                    <div class="flex gap-1.5">
                        <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                            <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                            <span>12</span>
                        </div>
                        <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                            <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                            <span>13</span>
                        </div>
                        <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                            <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                            <span>14</span>
                        </div>
                        <div class="flex-1 h-10 rounded-xl border border-sky-300 bg-sky-50 flex items-center justify-center gap-1 font-sans font-bold text-xs text-slate-800 shadow-2xs">
                            <x-bus.seat-icon class="w-4 h-4 text-sky-600" />
                            <span>15</span>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Bố cục lưới cho các loại xe khác nếu có -->
        <template x-if="seatData.selected_template !== 'Xe ghế ngồi 29 chỗ' && seatData.selected_template !== 'Xe ghế ngồi 45 chỗ' && seatData.selected_template !== 'Xe giường nằm phổ thông' && seatData.selected_template !== 'Xe giường nằm cabin' && seatData.selected_template !== 'Xe limosin 9 chỗ' && seatData.selected_template !== 'Xe ghế ngồi 16 chỗ'">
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
                                :class="parseInt(seatData.floors) === 2 ? 'fa-bed' : 'fa-couch'"></i>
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