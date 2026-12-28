@extends('layouts.admin')

@section('title', 'Quản Lý Tuyến Đường - Bến Xe Hòa Bình')
@section('page-title', 'Quản Lý Tuyến Đường')

@section('admin-content')
<div class="space-y-3.5" x-data="{
    showAddModal: false,
    showEditModal: false,
    showDeleteModal: false,
    selectedRouteId: {{ $routes->first()?->id ?? 'null' }},
    mapRouteData: @js($routes->first() ? ($routeMapPayloads[$routes->first()->id] ?? null) : null),
    routeMaps: @js($routeMapPayloads ?? []),
    selectRoute(routeId) {
        this.selectedRouteId = routeId;
        this.mapRouteData = this.routeMaps[routeId] || null;
    },
    editData: {
        id: '',
        origin: '',
        destination: '',
        distance_km: 75,
        duration_minutes: 120,
        base_price: 100000,
        status: 1
    },
    deleteData: {
        id: '',
        origin: '',
        destination: ''
    },
    openEdit(route) {
        this.editData = {
            id: route.id,
            origin: route.origin,
            destination: route.destination,
            distance_km: route.distance_km || 75,
            duration_minutes: route.duration_minutes || 120,
            base_price: route.base_price || 100000,
            status: route.status
        };
        this.showEditModal = true;
    },
    openDelete(route) {
        this.deleteData = {
            id: route.id,
            origin: route.origin,
            destination: route.destination
        };
        this.showDeleteModal = true;
    }
}">
    <style>
        @keyframes routeSlideIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .route-row-card {
            animation: routeSlideIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }
        .route-row-card:hover {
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
                <span>Dữ liệu nhập vào chưa hợp lệ:</span>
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
        <form method="GET" action="{{ route('admin.routes') }}" class="flex flex-wrap items-center gap-2.5">
            <!-- Tìm kiếm -->
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Tìm điểm đi, điểm đến..."
                       class="w-full h-10 pl-9 pr-3 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
            </div>

            <!-- Trạng thái -->
            <div class="relative w-full sm:w-48">
                <i class="fa-solid fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <select name="status" aria-label="Trạng thái tuyến đường"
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
                <a href="{{ route('admin.routes') }}" title="Đặt lại bộ lọc" aria-label="Đặt lại bộ lọc"
                   class="h-10 w-10 rounded-xl border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                </a>
                @if(auth()->user()->isAdmin())
                    <button type="button" @click="showAddModal = true"
                            class="h-10 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-[13px] shadow-2xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                        <span>Thêm tuyến</span>
                    </button>
                @endif
            </div>
        </form>
    </div>

    <!-- Danh sách tuyến đường (8/12 trái) + Mini Map Lộ trình (4/12 phải) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#DFD9C8] shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#DFD9C8] flex items-center justify-between gap-2" style="background-color: #E7E2D2;">
                <div>
                    <h2 class="text-sm font-black text-[#5C4632] uppercase tracking-wide">Danh sách tuyến đường</h2>
                    <p class="text-[11px] text-slate-600">Bấm chọn tuyến bất kỳ để xem lộ trình ở khung phụ bên phải</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-lg bg-white border border-[#DFD9C8] text-[#5C4632] font-bold text-xs flex-shrink-0">
                    {{ $routes->total() }} tuyến
                </span>
            </div>

            <div class="p-3 space-y-2.5 bg-white">
                @forelse($routes as $idx => $r)
                    @php $isActive = (int) $r->status === 1; @endphp
                    <div style="animation-delay: {{ min($idx * 30, 240) }}ms"
                         @click="selectRoute({{ $r->id }})"
                         :class="selectedRouteId === {{ $r->id }} ? 'border-[#DFD9C8] bg-[#F3F0E6] shadow-sm' : 'border-slate-200 bg-white hover:border-[#DFD9C8] hover:shadow-md'"
                         class="route-row-card group rounded-xl border px-4 py-3 grid grid-cols-12 items-center gap-3 cursor-pointer">
                        <!-- Điểm đi ➔ Điểm đến -->
                        <div class="col-span-12 sm:col-span-5 flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl border flex items-center justify-center text-sm flex-shrink-0 transition-all duration-200"
                                 :class="selectedRouteId === {{ $r->id }} ? 'bg-[#DFD9C8] border-[#DFD9C8] text-[#5C4632]' : 'bg-[#F9F8F4] border-[#DFD9C8] text-[#5C4632]'">
                                <i class="fa-solid fa-route"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="font-extrabold text-slate-900 text-sm truncate">
                                    {{ $r->origin }} <span class="text-sky-500">➔</span> {{ $r->destination }}
                                </div>
                                <div class="text-[11px] font-mono text-slate-400 mt-0.5">Tuyến #{{ $r->id }}</div>
                            </div>
                        </div>

                        <!-- Thông số cự ly, thời gian, số chuyến -->
                        <div class="col-span-7 sm:col-span-4 flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-800 font-bold text-xs">
                                <i class="fa-solid fa-road text-sky-600 text-[10px]"></i>
                                <span>{{ $r->distance_km }} km</span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs">
                                <i class="fa-regular fa-clock text-slate-500 text-[10px]"></i>
                                <span>{{ $r->duration_minutes }}p</span>
                            </span>
                        </div>

                        <!-- Giá + Trạng thái + Sửa/Xóa -->
                        <div class="col-span-5 sm:col-span-3 flex items-center justify-end gap-2">
                            <span class="font-mono font-black text-sky-600 text-sm whitespace-nowrap mr-1">
                                {{ number_format($r->base_price, 0, ',', '.') }}đ
                            </span>

                            @if($isActive)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[11px] whitespace-nowrap hidden xl:inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Hoạt động
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[11px] whitespace-nowrap hidden xl:inline-flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    Tạm dừng
                                </span>
                            @endif

                            @if(auth()->user()->isAdmin())
                                <button type="button" @click.stop="openEdit({{ $r->toJson() }})" title="Cập nhật tuyến"
                                        class="w-8 h-8 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-600 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer flex-shrink-0">
                                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                                </button>
                                <button type="button" @click.stop="openDelete({{ $r->toJson() }})" title="Xóa tuyến"
                                        class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition-all active:scale-90 cursor-pointer flex-shrink-0">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-12 px-4 text-center bg-white rounded-xl border border-slate-200">
                        <i class="fa-solid fa-route text-3xl text-slate-300 mb-2 block"></i>
                        <div class="text-sm font-bold text-slate-700">Chưa tìm thấy tuyến đường nào</div>
                        <p class="text-xs text-slate-500 mt-0.5">Thử thay đổi bộ lọc hoặc thêm tuyến đường mới.</p>
                    </div>
                @endforelse
            </div>

            @if($routes->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                    {{ $routes->links() }}
                </div>
            @endif
        </div>

        <!-- Mini Map Lộ trình phụ bên phải (chiếm 4/12 = 1/3) -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-[#DFD9C8] shadow-2xs p-5 space-y-5 lg:sticky lg:top-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-[#5C4632] leading-tight">Lộ trình</h2>
                    <p class="text-xs text-slate-600 font-medium mt-1">Hành trình chi tiết</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-white border border-sky-200 text-sky-600 shadow-2xs flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-location-dot text-sm"></i>
                </div>
            </div>

            <div x-show="mapRouteData">
                <x-trip-journey-map alpineTripExpr="mapRouteData" :mini="true" mapHeightClass="h-64 lg:h-72" />
            </div>
            <div x-show="!mapRouteData" class="h-64 lg:h-72 rounded-2xl bg-white/80 border border-sky-200 flex flex-col items-center justify-center text-center text-slate-500 text-xs">
                <i class="fa-solid fa-map text-xl mb-1.5 text-sky-300"></i>
                <span>Chưa có tuyến đường</span>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: THÊM TUYẾN ĐƯỜNG ================= -->
    <template x-teleport="body">
        <div x-show="showAddModal" x-cloak
             @keydown.escape.window="showAddModal = false"
             @click.self="showAddModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm">
            <div x-show="showAddModal"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden">
                <div class="px-6 py-4 modal-header-sky-pink flex items-center justify-between">
                    <h3 class="text-base font-black tracking-wide">Thêm tuyến đường mới</h3>
                    <button type="button" @click="showAddModal = false" aria-label="Đóng"
                            class="w-8 h-8 rounded-lg text-slate-700 hover:text-slate-950 hover:bg-black/10 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form action="{{ route('admin.routes.store') }}" method="POST">
                    @csrf
                    <div class="p-6 space-y-4 text-sm">
                        <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Điểm đi <span class="text-rose-500">*</span></label>
                                <input type="text" name="origin" required placeholder="VD: Bến xe Hòa Bình" value="Bến xe Hòa Bình"
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-bold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Điểm đến <span class="text-rose-500">*</span></label>
                                <input type="text" name="destination" required placeholder="VD: Hà Nội (Mỹ Đình)"
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-bold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Cự ly (km) <span class="text-rose-500">*</span></label>
                                <input type="number" name="distance_km" value="75" required min="1"
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Thời gian chạy (phút) <span class="text-rose-500">*</span></label>
                                <input type="number" name="duration_minutes" value="120" required min="1"
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giá vé cơ sở (VNĐ) <span class="text-rose-500">*</span></label>
                                <input type="number" name="base_price" value="100000" step="5000" min="0" required
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono font-black text-sky-600 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Trạng thái <span class="text-rose-500">*</span></label>
                                <select name="status" required
                                        class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    <option value="1">Hoạt động</option>
                                    <option value="0">Tạm dừng</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
                        <button type="button" @click="showAddModal = false"
                                class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm transition-colors cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl btn-sky-pink font-black text-sm shadow-md shadow-sky-500/20 transition-all active:scale-95 cursor-pointer">
                            Lưu tuyến đường
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- ================= MODAL: CHỈNH SỬA TUYẾN ĐƯỜNG ================= -->
    <template x-teleport="body">
        <div x-show="showEditModal" x-cloak
             @keydown.escape.window="showEditModal = false"
             @click.self="showEditModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm">
            <div x-show="showEditModal"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden">
                <div class="px-6 py-4 modal-header-sky-pink flex items-center justify-between">
                    <h3 class="text-base font-black tracking-wide">Cập nhật tuyến #<span x-text="editData.id"></span></h3>
                    <button type="button" @click="showEditModal = false" aria-label="Đóng"
                            class="w-8 h-8 rounded-lg text-slate-700 hover:text-slate-950 hover:bg-black/10 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form :action="'{{ url('/admin/routes') }}/' + editData.id" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="p-6 space-y-4 text-sm">
                        <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Điểm đi <span class="text-rose-500">*</span></label>
                                <input type="text" name="origin" x-model="editData.origin" required
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-bold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Điểm đến <span class="text-rose-500">*</span></label>
                                <input type="text" name="destination" x-model="editData.destination" required
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-bold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Cự ly (km) <span class="text-rose-500">*</span></label>
                                <input type="number" name="distance_km" x-model="editData.distance_km" required min="1"
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Thời gian chạy (phút) <span class="text-rose-500">*</span></label>
                                <input type="number" name="duration_minutes" x-model="editData.duration_minutes" required min="1"
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giá vé cơ sở (VNĐ) <span class="text-rose-500">*</span></label>
                                <input type="number" name="base_price" x-model="editData.base_price" step="5000" min="0" required
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-sm font-mono font-black text-sky-600 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Trạng thái <span class="text-rose-500">*</span></label>
                                <select name="status" x-model="editData.status" required
                                        class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    <option value="1">Hoạt động</option>
                                    <option value="0">Tạm dừng</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
                        <button type="button" @click="showEditModal = false"
                                class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-sm transition-colors cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl btn-sky-pink font-black text-sm shadow-md shadow-sky-500/20 transition-all active:scale-95 cursor-pointer">
                            Lưu cập nhật
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- ================= MODAL: XÁC NHẬN XÓA TUYẾN ĐƯỜNG ================= -->
    <template x-teleport="body">
        <div x-show="showDeleteModal" x-cloak
             @keydown.escape.window="showDeleteModal = false"
             @click.self="showDeleteModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 max-w-md w-full shadow-2xl text-xs space-y-4">
                <div class="flex items-center space-x-3 text-rose-600">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Xác Nhận Xóa Tuyến Đường</h3>
                        <p class="text-[11px] text-slate-500">Hành động này không thể hoàn tác</p>
                    </div>
                </div>

                <p class="text-slate-600 leading-relaxed">
                    Bạn có chắc chắn muốn xóa tuyến đường <strong class="text-slate-900" x-text="deleteData.origin + ' ➔ ' + deleteData.destination"></strong>?
                </p>
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-amber-800 text-[11px] leading-relaxed">
                    <i class="fa-solid fa-circle-info mr-1 text-amber-600"></i> Lưu ý: Nếu tuyến đường đang có các chuyến xe liên kết, hệ thống sẽ chặn xóa để bảo vệ an toàn dữ liệu.
                </div>

                <form :action="'{{ url('/admin/routes') }}/' + deleteData.id" method="POST" class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="showDeleteModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors cursor-pointer">Hủy Bỏ</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold shadow-md shadow-rose-600/20 transition-all flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                        <span>Xác Nhận Xóa</span>
                    </button>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
