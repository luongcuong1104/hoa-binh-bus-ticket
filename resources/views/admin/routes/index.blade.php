@extends('layouts.admin')

@section('title', 'Quản Lý Tuyến Đường - Bến Xe Hòa Bình')
@section('page-title', 'Quản Lý Tuyến Đường')

@section('admin-content')
<div class="space-y-4" x-data="{
    showAddModal: false,
    showEditModal: false,
    showDeleteModal: false,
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
                    <span>Dữ liệu nhập vào chưa hợp lệ:</span>
                </div>
                <ul class="list-disc list-inside pl-1 text-[11px] text-rose-700">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">Danh sách tuyến đường</h2>

            @if(auth()->user()->isAdmin())
            <button @click="showAddModal = true" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 self-start sm:self-auto">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Thêm tuyến</span>
            </button>
            @endif
        </div>

        <!-- Filter / Search Form -->
        <form method="GET" action="{{ route('admin.routes') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 mt-3 pt-3 border-t border-slate-100 text-xs">
            <div class="sm:col-span-2">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Tìm điểm đi, điểm đến..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <div class="flex items-center gap-1.5">
                <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-slate-800 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="">-- Trạng thái --</option>
                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Hoạt động</option>
                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Tạm dừng</option>
                </select>

                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-bold whitespace-nowrap">
                    Lọc
                </button>

                @if(!empty($search) || ($status !== null && $status !== ''))
                    <a href="{{ route('admin.routes') }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold whitespace-nowrap" title="Bỏ lọc">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Routes Grid Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($routes as $r)
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between hover:border-slate-300 hover:shadow-md transition-all duration-200">
                <div>
                    <!-- Header -->
                    <div class="flex items-center justify-between pb-3.5 border-b border-slate-100 mb-3.5">
                        <span class="text-xs font-mono font-bold text-slate-500 flex items-center gap-1.5">
                            <i class="fa-solid fa-hashtag text-[10px] text-blue-600"></i> TUYẾN #{{ $r->id }}
                        </span>

                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ (int)$r->status === 1 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ (int)$r->status === 1 ? 'bg-emerald-500' : 'bg-rose-500' }} mr-1"></span>
                            {{ (int)$r->status === 1 ? 'Hoạt động' : 'Tạm dừng' }}
                        </span>
                    </div>

                    <!-- Destination Banner -->
                    <div class="mb-4">
                        <div class="flex items-center space-x-2 text-slate-900 font-black text-base">
                            <span class="text-blue-600">{{ $r->origin }}</span>
                            <i class="fa-solid fa-arrow-right text-xs text-slate-400"></i>
                            <span class="text-indigo-600">{{ $r->destination }}</span>
                        </div>
                    </div>

                    <!-- Details Stats -->
                    <div class="grid grid-cols-3 gap-2 py-2 mb-3 bg-slate-50 rounded-xl p-2.5 text-center text-xs">
                        <div>
                            <span class="text-[10px] text-slate-400 block font-bold">CỰ LY</span>
                            <span class="font-bold text-slate-800 text-sm">{{ $r->distance_km }} km</span>
                        </div>
                        <div class="border-x border-slate-200">
                            <span class="text-[10px] text-slate-400 block font-bold">THỜI GIAN</span>
                            <span class="font-bold text-slate-800 text-sm">{{ round($r->duration_minutes / 60, 1) }}h ({{ $r->duration_minutes }}p)</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block font-bold">CHUYẾN</span>
                            <span class="font-bold text-blue-600 text-sm">{{ $r->trips_count }}</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-1">
                        <span class="text-slate-500 font-medium">Giá vé cơ sở niêm yết:</span>
                        <span class="font-bold text-emerald-600 text-sm">{{ number_format($r->base_price, 0, ',', '.') }} đ</span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-1.5 mt-4">
                    @if(auth()->user()->isAdmin())
                    <button @click="openEdit({{ $r->toJson() }})" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-600 font-bold text-xs transition-colors flex items-center gap-1">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Sửa</span>
                    </button>

                    <button @click="openDelete({{ $r->toJson() }})" class="p-1 px-2 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 font-bold text-xs transition-colors" title="Xóa tuyến">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200/80 p-12 text-center text-xs text-slate-500">
                <i class="fa-solid fa-route text-4xl text-slate-300 mb-3 block"></i>
                <p class="font-bold text-sm text-slate-700">Chưa tìm thấy tuyến đường nào</p>
                <p class="mt-1">Thử thay đổi bộ lọc hoặc thêm tuyến đường mới.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($routes->hasPages())
        <div class="mt-4">
            {{ $routes->appends(request()->query())->links() }}
        </div>
    @endif

    <!-- ================= MODAL: THÊM TUYẾN ĐƯỜNG ================= -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.outside="showAddModal = false" class="bg-white border border-slate-200 rounded-3xl p-6 max-w-lg w-full shadow-2xl text-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-plus"></i>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-900">Thêm Tuyến Đường Mới</h3>
                </div>
                <button @click="showAddModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form action="{{ route('admin.routes.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Điểm đi <span class="text-rose-500">*</span></label>
                        <input type="text" name="origin" required placeholder="VD: Hòa Bình" value="Hòa Bình" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Điểm đến <span class="text-rose-500">*</span></label>
                        <input type="text" name="destination" required placeholder="VD: Hà Nội (Mỹ Đình)" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Cự ly (km) <span class="text-rose-500">*</span></label>
                        <input type="number" name="distance_km" value="75" required min="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Thời gian chạy (phút) <span class="text-rose-500">*</span></label>
                        <input type="number" name="duration_minutes" value="120" required min="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Giá vé cơ sở (VNĐ) <span class="text-rose-500">*</span></label>
                        <input type="number" name="base_price" value="100000" step="5000" min="0" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold text-emerald-600">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Trạng thái khai thác <span class="text-rose-500">*</span></label>
                        <select name="status" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                            <option value="1">Đang khai thác</option>
                            <option value="0">Tạm dừng khai thác</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
                    <button type="button" @click="showAddModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors">Hủy</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold shadow-md shadow-blue-500/20 transition-all">Lưu Tuyến Đường</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: CHỈNH SỬA TUYẾN ĐƯỜNG ================= -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.outside="showEditModal = false" class="bg-white border border-slate-200 rounded-3xl p-6 max-w-lg w-full shadow-2xl text-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-900">Cập Nhật Tuyến Đường</h3>
                </div>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form :action="'{{ url('/admin/routes') }}/' + editData.id" method="POST" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Điểm đi <span class="text-rose-500">*</span></label>
                        <input type="text" name="origin" x-model="editData.origin" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Điểm đến <span class="text-rose-500">*</span></label>
                        <input type="text" name="destination" x-model="editData.destination" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Cự ly (km) <span class="text-rose-500">*</span></label>
                        <input type="number" name="distance_km" x-model="editData.distance_km" required min="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Thời gian chạy (phút) <span class="text-rose-500">*</span></label>
                        <input type="number" name="duration_minutes" x-model="editData.duration_minutes" required min="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Giá vé cơ sở (VNĐ) <span class="text-rose-500">*</span></label>
                        <input type="number" name="base_price" x-model="editData.base_price" step="5000" min="0" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs font-bold text-emerald-600">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px] mb-1">Trạng thái khai thác <span class="text-rose-500">*</span></label>
                        <select name="status" x-model="editData.status" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 focus:outline-none focus:border-blue-500 focus:bg-white text-xs">
                            <option value="1">Đang khai thác</option>
                            <option value="0">Tạm dừng khai thác</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors">Hủy</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold shadow-md shadow-blue-500/20 transition-all">Lưu Cập Nhật</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: XÁC NHẬN XÓA TUYẾN ĐƯỜNG ================= -->
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.outside="showDeleteModal = false" class="bg-white border border-slate-200 rounded-3xl p-6 max-w-md w-full shadow-2xl text-xs space-y-4">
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
                <button type="button" @click="showDeleteModal = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition-colors">Hủy Bỏ</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold shadow-md shadow-rose-600/20 transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                    <span>Xác Nhận Xóa</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
