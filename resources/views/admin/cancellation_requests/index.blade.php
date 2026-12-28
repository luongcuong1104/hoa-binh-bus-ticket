@extends('layouts.admin')

@section('title', 'Yêu Cầu Hủy Đơn & Hoàn Tiền - Bến Xe Hòa Bình')
@section('page-title', 'Yêu Cầu Hủy Đơn & Hoàn Tiền')

@section('admin-content')
<div class="space-y-4" x-data="cancellationRequestsApp()">
    <!-- Thanh tiêu đề & bộ lọc trạng thái -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-white border border-[#DFD9C8] rounded-2xl p-3.5 shadow-2xs">
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            @php
                $tabs = [
                    'pending' => ['label' => 'Chờ duyệt', 'count' => $counts['pending'] ?? 0, 'active' => 'bg-amber-500 text-white border-amber-500'],
                    'approved' => ['label' => 'Đã hoàn tiền', 'count' => $counts['approved'] ?? 0, 'active' => 'bg-emerald-600 text-white border-emerald-600'],
                    'rejected' => ['label' => 'Từ chối', 'count' => $counts['rejected'] ?? 0, 'active' => 'bg-rose-600 text-white border-rose-600'],
                    'all' => ['label' => 'Tất cả', 'count' => $counts['all'] ?? 0, 'active' => 'bg-[#DFD9C8] text-[#5C4632] border-[#DFD9C8]'],
                ];
            @endphp
            @foreach($tabs as $key => $tabMeta)
                <a href="{{ route('admin.cancellation_requests.index', ['status' => $key, 'search' => $search]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border font-bold transition-colors {{ ($status ?? 'pending') === $key ? $tabMeta['active'] : 'bg-[#F9F8F4] border-[#DFD9C8] text-slate-600 hover:bg-[#F3F0E6]' }}">
                    <span>{{ $tabMeta['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ ($status ?? 'pending') === $key ? ($key === 'all' ? 'bg-white/80 text-[#5C4632]' : 'bg-white/25 text-white') : 'bg-white text-slate-600 border border-slate-200' }}">
                        {{ $tabMeta['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.cancellation_requests.index') }}" method="GET" class="flex items-center gap-2 text-xs">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative flex-1 sm:flex-none">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Mã đơn, SĐT, lý do..."
                       class="h-10 pl-9 pr-3 rounded-xl border border-[#DFD9C8] bg-white focus:border-[#5C4632] focus:outline-none w-full sm:w-56 text-[13px] font-semibold text-slate-800 placeholder-slate-400">
            </div>
            <button type="submit" class="h-10 px-4 rounded-xl btn-sky font-bold text-[13px] shadow-2xs transition-all flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-filter text-xs"></i>
                <span>Lọc</span>
            </button>
            <a href="{{ route('admin.cancellation_requests.index') }}" title="Đặt lại bộ lọc" aria-label="Đặt lại bộ lọc"
               class="h-10 w-10 rounded-xl border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] flex items-center justify-center transition-colors">
                <i class="fa-solid fa-rotate-left text-xs"></i>
            </a>
        </form>
    </div>

    <!-- Danh sách yêu cầu -->
    @if($requests->isEmpty())
        <div class="py-14 px-4 text-center max-w-md mx-auto">
            <h3 class="text-base font-bold text-slate-900">Không có yêu cầu hủy đơn nào</h3>
            <p class="text-xs text-slate-500 mt-1.5">Chưa có yêu cầu hủy đơn phù hợp với bộ lọc hiện tại.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($requests as $req)
                @php
                    $booking = $req->booking;
                    $trip = $booking?->trip;
                    $route = $trip?->route;
                    $vehicle = $trip?->vehicle;
                    $seatCodes = $booking?->tickets?->map(fn($t) => $t->tripSeat?->seat_code)->filter()->implode(', ');
                @endphp
                <div class="bg-white rounded-2xl border border-[#DFD9C8] hover:border-[#8C6D4F] p-4 shadow-2xs transition-colors">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <!-- Thông tin bên trái -->
                        <div class="space-y-2 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-[#F3F0E6] border border-[#DFD9C8] text-[#5C4632] font-mono font-black text-xs">
                                    #{{ $booking?->booking_code ?? '---' }}
                                </span>
                                @if($req->status === 'pending')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold" style="background-color: #FEF3C7; color: #B45309; border: 1px solid #FCD34D;">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: #F59E0B;"></span>
                                        Chờ xét duyệt
                                    </span>
                                @elseif($req->status === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold" style="background-color: #ECFDF5; color: #047857; border: 1px solid #6EE7B7;">
                                        <i class="fa-solid fa-circle-check text-[10px]"></i>
                                        Đã duyệt hoàn tiền ({{ $req->refundMethodLabel() }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold" style="background-color: #FFF1F2; color: #BE123C; border: 1px solid #FDA4AF;">
                                        <i class="fa-solid fa-circle-xmark text-[10px]"></i>
                                        Đã từ chối
                                    </span>
                                @endif
                                <span class="text-[11px] text-slate-400">
                                    Gửi lúc: {{ $req->created_at?->format('H:i - d/m/Y') }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl p-3">
                                <div>
                                    <div class="text-[10px] font-bold text-slate-400 uppercase">Hành khách & Đơn vé</div>
                                    <div class="font-bold text-slate-900 mt-0.5">
                                        {{ $booking?->passenger_name ?? $req->user?->full_name }}
                                        <span class="font-mono text-sky-700 ml-1">({{ $booking?->passenger_phone ?? $req->user?->phone }})</span>
                                    </div>
                                    <div class="text-slate-600 mt-0.5">
                                        Ghế: <strong class="font-mono text-slate-800">{{ $seatCodes ?: '---' }}</strong>
                                        • Tiền vé: <strong class="font-mono text-sky-700">{{ number_format((float) ($booking?->total_amount ?? 0), 0, ',', '.') }}đ</strong>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-slate-400 uppercase">Chuyến xe</div>
                                    <div class="font-bold text-slate-900 mt-0.5">
                                        {{ $route?->origin ?? '---' }} ➔ {{ $route?->destination ?? '---' }}
                                    </div>
                                    <div class="text-slate-600 mt-0.5">
                                        Khởi hành: <strong>{{ $trip?->departure_time ? \Carbon\Carbon::parse($trip->departure_time)->format('H:i d/m/Y') : '---' }}</strong>
                                        • Xe <span class="font-mono font-bold">{{ $vehicle?->license_plate ?? '---' }}</span>
                                        @if($vehicle?->assistant_phone)
                                            (Lơ xe: <span class="font-mono">{{ $vehicle->assistant_phone }}</span>)
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="text-xs space-y-1">
                                <div class="text-slate-700">
                                    <strong class="text-slate-900">Lý do khách hàng:</strong> {{ $req->reason }}
                                </div>
                                @if($req->refund_method)
                                    <div class="text-slate-700">
                                        <strong class="text-slate-900">Hình thức nhận hoàn tiền:</strong>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $req->refund_method === 'bank_transfer' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                            {{ $req->refundMethodLabel() }}
                                        </span>
                                    </div>
                                @endif
                                @if($req->refund_bank_info)
                                    <div class="text-sky-800 bg-sky-50 border border-sky-200 rounded-lg px-2.5 py-1.5 inline-block">
                                        <i class="fa-solid fa-building-columns mr-1"></i>
                                        <strong>Tài khoản ngân hàng:</strong> {{ $req->refund_bank_info }}
                                    </div>
                                @endif
                                @if($req->status !== 'pending')
                                    <div class="text-[11px] text-slate-600 pt-1 border-t border-slate-100">
                                        <span>Xử lý bởi: <strong>{{ $req->reviewer?->full_name ?? 'Admin' }}</strong> ({{ $req->reviewed_at?->format('H:i d/m/Y') }})</span>
                                        @if($req->status === 'approved')
                                            • Số tiền hoàn: <strong class="text-emerald-700 font-mono">{{ number_format((float) $req->refund_amount, 0, ',', '.') }}đ</strong>
                                        @endif
                                        @if($req->admin_note)
                                            • Ghi chú: <em>{{ $req->admin_note }}</em>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Hành động bên phải -->
                        @if($req->status === 'pending')
                            <div class="flex lg:flex-col items-center lg:items-end gap-2 flex-shrink-0">
                                <button type="button"
                                        @click="openApproveModal({{ $req->id }}, '{{ $booking?->booking_code }}', {{ (int) ($booking?->total_amount ?? 0) }}, @js($req->refund_bank_info ?? ''), @js($req->refund_method ?? 'bank_transfer'))"
                                        class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer">
                                    <i class="fa-solid fa-check"></i>
                                    <span>Duyệt & Hoàn tiền</span>
                                </button>
                                <button type="button"
                                        @click="openRejectModal({{ $req->id }}, '{{ $booking?->booking_code }}')"
                                        class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5 cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                    <span>Từ chối</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $requests->links() }}
        </div>
    @endif

    <!-- Modal Duyệt & Hoàn tiền -->
    <div x-show="showApproveModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-xs">
        <div @click.outside="showApproveModal = false" class="bg-white rounded-2xl border border-emerald-200 shadow-2xl max-w-md w-full p-5 space-y-3 text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-money-bill-transfer text-emerald-600"></i>
                    <span>Duyệt hủy đơn #<span x-text="approveData.bookingCode"></span></span>
                </h3>
                <button type="button" @click="showApproveModal = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <div x-show="approveData.bankInfo" class="p-2.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-900">
                <div class="text-[10px] font-bold uppercase text-sky-700">Thông tin tài khoản khách gửi:</div>
                <div class="font-semibold mt-0.5" x-text="approveData.bankInfo"></div>
            </div>

            <form :action="'{{ url('/admin/cancellation-requests') }}/' + approveData.id + '/approve'" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">
                        Phương thức hoàn tiền <span class="text-rose-500">*</span>
                    </label>
                    <select name="refund_method" x-model="approveData.refundMethod" required class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-sky-500 focus:outline-none px-3 py-2 text-xs font-bold text-slate-800">
                        <option value="bank_transfer">Chuyển khoản ngân hàng</option>
                        <option value="cash_counter">Trả tiền mặt tại quầy</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">
                        Số tiền hoàn (VNĐ) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" name="refund_amount" x-model="approveData.amount" min="0" step="1000" required
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-sky-500 focus:outline-none px-3 py-2 text-xs font-mono font-bold text-slate-900">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">
                        Ghi chú quản trị viên
                    </label>
                    <textarea name="admin_note" rows="2" maxlength="500"
                              placeholder="Ví dụ: Đã chuyển khoản hoàn 100% giá vé / Đã hẹn khách nhận tiền mặt tại quầy..."
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-sky-500 focus:outline-none px-3 py-2 text-xs text-slate-800"></textarea>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="showApproveModal = false" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Hủy</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs cursor-pointer">Xác nhận hoàn tiền</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Từ chối -->
    <div x-show="showRejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-xs">
        <div @click.outside="showRejectModal = false" class="bg-white rounded-2xl border border-rose-200 shadow-2xl max-w-md w-full p-5 space-y-3 text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-ban text-rose-600"></i>
                    <span>Từ chối yêu cầu đơn #<span x-text="rejectData.bookingCode"></span></span>
                </h3>
                <button type="button" @click="showRejectModal = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form :action="'{{ url('/admin/cancellation-requests') }}/' + rejectData.id + '/reject'" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">
                        Lý do từ chối <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="admin_note" rows="3" required minlength="3" maxlength="500"
                              placeholder="Nhập lý do từ chối để thông báo tới khách hàng..."
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:outline-none px-3 py-2 text-xs text-slate-800"></textarea>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="showRejectModal = false" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer">Đóng</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-xs cursor-pointer">Xác nhận từ chối</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function cancellationRequestsApp() {
    return {
        showApproveModal: false,
        showRejectModal: false,
        approveData: { id: null, bookingCode: '', amount: 0, bankInfo: '', refundMethod: 'bank_transfer' },
        rejectData: { id: null, bookingCode: '' },

        openApproveModal(id, bookingCode, amount, bankInfo, refundMethod = 'bank_transfer') {
            this.approveData = { id, bookingCode, amount, bankInfo, refundMethod: refundMethod || 'bank_transfer' };
            this.showApproveModal = true;
        },
        openRejectModal(id, bookingCode) {
            this.rejectData = { id, bookingCode };
            this.showRejectModal = true;
        }
    }
}
</script>
@endsection
