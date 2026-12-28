@extends('layouts.admin')

@section('title', 'Quản lý Chuyến xe - Bến Xe Hòa Bình')
@section('page-title', 'Quản lý lịch trình chuyến xe')

@section('admin-content')
@php
    $defaultDuration = (int) ($routes->first()->duration_minutes ?? 120);
    $defaultArrivalClock = \Carbon\Carbon::createFromFormat('H:i', '07:30')->addMinutes($defaultDuration)->format('H:i');
    $firstTripGroup = collect($groupPaginator->items())->first();
    $initialTripMap = $firstTripGroup ? ($tripGroupMapPayloads[$firstTripGroup->key] ?? null) : null;
@endphp
<script>
window.tripManager = function () {
    return {
        showAddModal: false,
        showEditModal: false,
        showDeleteModal: false,
        showBulkModal: false,
        routeDropdownOpen: false,
        routeSearch: '',
        vehicleDropdownOpen: false,
        vehicleSearch: '',
        scheduleConfirmed: false,
        busyVehicles: {},
        checkingVehicles: false,
        bulkFormError: '',
        bulkData: {
            start_date: '{{ date('Y-m-d') }}',
            end_date: '{{ date('Y-m-d', strtotime('+6 days')) }}',
            route_id: '',
            vehicle_id: '',
            departure_clock: '',
            action_type: 'cancel'
        },
        routesData: @json($routes->keyBy('id')),
        vehiclesData: @json($vehicles->keyBy('id')),
        groupMaps: @js($tripGroupMapPayloads ?? []),
        selectedMapKey: @js($firstTripGroup?->key ?? ''),
        mapTripData: @js($initialTripMap),
        addData: {
            route_id: '',
            vehicle_id: '',
            schedule_mode: 'single',
            single_date: '{{ date('Y-m-d') }}',
            single_clock: '',
            single_arrival_clock: '',
            start_date: '{{ date('Y-m-d') }}',
            end_date: '{{ date('Y-m-d', strtotime('+6 days')) }}',
            departure_clock: '',
            arrival_clock: '',
            ticket_price: '',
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

        formatLocalDatetime(d) {
            const pad = n => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
        },

        applySelectedMap(detail) {
            if (!detail) return;
            if (detail.key) {
                this.selectedMapKey = detail.key;
            }
            if (detail.payload) {
                this.mapTripData = detail.payload;
            }
        },

        selectGroupMap(groupKey) {
            const payload = this.groupMaps ? this.groupMaps[groupKey] : null;
            window.dispatchEvent(new CustomEvent('hb-select-trip-map', {
                detail: { key: groupKey, payload }
            }));
        },

        selectDailyTripMap(item) {
            if (item && item.map_payload) {
                window.dispatchEvent(new CustomEvent('hb-select-trip-map', {
                    detail: { key: 'trip-' + item.id, payload: item.map_payload }
                }));
            }
        },

        onRouteChange() {
            const r = this.routesData[this.addData.route_id];
            if (r && r.base_price) {
                this.addData.ticket_price = parseInt(r.base_price);
            }
            this.resetScheduleConfirmation();
            this.onSingleClockChange();
            this.onRangeClockChange();
        },

        openAddModal() {
            this.addFormError = '';
            this.routeDropdownOpen = false;
            this.routeSearch = '';
            this.vehicleDropdownOpen = false;
            this.vehicleSearch = '';
            this.scheduleConfirmed = false;
            this.showAddModal = true;
        },

        selectedRouteLabel() {
            const r = this.routesData[this.addData.route_id];
            if (!r) return '-- Chọn tuyến đường --';
            return `${r.origin} ➔ ${r.destination} (${r.distance_km} km • ~${r.duration_minutes}p)`;
        },

        selectRoute(id) {
            this.addData.route_id = String(id);
            this.routeDropdownOpen = false;
            this.routeSearch = '';
            this.onRouteChange();
        },

        filteredRoutes() {
            const list = Object.values(this.routesData || {});
            const q = (this.routeSearch || '').trim().toLowerCase();
            if (!q) return list;
            return list.filter(r =>
                (`${r.origin} ${r.destination}`).toLowerCase().includes(q)
            );
        },

        selectedVehicleLabel() {
            const v = this.vehiclesData[this.addData.vehicle_id];
            if (!v) return '-- Chọn xe khách còn trống --';
            return `${v.license_plate} — ${v.vehicle_type} (${v.total_seats} chỗ)`;
        },

        selectVehicle(id) {
            if (this.isVehicleBusy(id)) return;
            this.addData.vehicle_id = String(id);
            this.vehicleDropdownOpen = false;
            this.vehicleSearch = '';
        },

        filteredVehicles() {
            const list = Object.values(this.vehiclesData || {});
            const q = (this.vehicleSearch || '').trim().toLowerCase();
            if (!q) return list;
            return list.filter(v =>
                (`${v.license_plate} ${v.vehicle_type}`).toLowerCase().includes(q)
            );
        },

        formatPrice(val) {
            return new Intl.NumberFormat('vi-VN').format(parseInt(val || 0)) + 'đ';
        },

        resetScheduleConfirmation() {
            this.scheduleConfirmed = false;
            this.vehicleDropdownOpen = false;
            this.vehicleSearch = '';
            this.addData.vehicle_id = '';
            this.busyVehicles = {};
        },

        isStep2Visible() {
            return Boolean(this.addData.route_id);
        },

        canConfirmSchedule() {
            if (!this.isStep2Visible()) return false;
            if (this.addData.schedule_mode === 'single') {
                return Boolean(this.addData.single_date && this.addData.single_clock);
            }
            const days = this.rangeDaysCount();
            return Boolean(this.addData.start_date && this.addData.end_date && this.addData.departure_clock && days >= 1 && days <= 730);
        },

        confirmSchedule() {
            if (!this.canConfirmSchedule()) return;
            this.addFormError = '';
            this.scheduleConfirmed = true;
            this.refreshBusyVehicles();
        },

        isReadyForVehicleSelection() {
            return this.scheduleConfirmed && this.canConfirmSchedule();
        },

        isStep4Visible() {
            return this.isReadyForVehicleSelection() && Boolean(this.addData.vehicle_id) && !this.isVehicleBusy(this.addData.vehicle_id);
        },

        isVehicleBusy(vehicleId) {
            return Boolean(this.busyVehicles[String(vehicleId)]);
        },

        firstAvailableVehicleId() {
            const ids = Object.keys(this.vehiclesData || {});
            for (const id of ids) {
                if (!this.isVehicleBusy(id)) {
                    return id;
                }
            }
            return '';
        },

        async refreshBusyVehicles() {
            if (!this.isReadyForVehicleSelection()) {
                this.busyVehicles = {};
                return;
            }
            this.checkingVehicles = true;
            try {
                const params = new URLSearchParams({
                    schedule_mode: this.addData.schedule_mode,
                    route_id: this.addData.route_id || ''
                });
                if (this.addData.schedule_mode === 'range') {
                    params.set('start_date', this.addData.start_date || '');
                    params.set('end_date', this.addData.end_date || '');
                    params.set('departure_clock', this.addData.departure_clock || '');
                    params.set('arrival_clock', this.addData.arrival_clock || '');
                } else {
                    params.set('single_date', this.addData.single_date || '');
                    params.set('single_clock', this.addData.single_clock || '');
                    params.set('single_arrival_clock', this.addData.single_arrival_clock || '');
                }

                const res = await fetch(`{{ route('admin.trips.checkVehicles') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                this.busyVehicles = data.busy || {};

                if (this.addData.vehicle_id && this.isVehicleBusy(this.addData.vehicle_id)) {
                    this.addData.vehicle_id = '';
                }
            } catch (e) {
                console.error(e);
            } finally {
                this.checkingVehicles = false;
            }
        },

        singleRouteDuration() {
            const r = this.routesData[this.addData.route_id];
            return r && r.duration_minutes ? parseInt(r.duration_minutes) : 120;
        },

        computeArrivalClock(clock) {
            if (!clock) return '';
            const [hh, mm] = clock.split(':').map(Number);
            if (isNaN(hh) || isNaN(mm)) return '';
            const wrapped = (hh * 60 + mm + this.singleRouteDuration()) % (24 * 60);
            const pad = n => String(n).padStart(2, '0');
            return `${pad(Math.floor(wrapped / 60))}:${pad(wrapped % 60)}`;
        },

        syncFlatpickrClock(inputName, value) {
            this.$nextTick(() => {
                const inp = document.querySelector(`input[name="${inputName}"]`);
                if (inp && inp._flatpickr) {
                    inp._flatpickr.setDate(value || null, false);
                }
            });
        },

        onSingleClockChange() {
            this.resetScheduleConfirmation();
            const computed = this.computeArrivalClock(this.addData.single_clock);
            if (computed) {
                this.addData.single_arrival_clock = computed;
                this.syncFlatpickrClock('single_arrival_clock', computed);
            }
        },

        onRangeClockChange() {
            this.resetScheduleConfirmation();
            const computed = this.computeArrivalClock(this.addData.departure_clock);
            if (computed) {
                this.addData.arrival_clock = computed;
                this.syncFlatpickrClock('arrival_clock', computed);
            }
        },

        rangeDaysCount() {
            if (!this.addData.start_date || !this.addData.end_date) return 0;
            const start = new Date(this.addData.start_date + 'T00:00:00');
            const end = new Date(this.addData.end_date + 'T00:00:00');
            if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return 0;
            return Math.floor((end - start) / 86400000) + 1;
        },

        addFormError: '',

        validateAddForm(event) {
            this.addFormError = '';
            if (this.addData.schedule_mode === 'single') {
                if (!this.addData.single_date || !this.addData.single_clock) {
                    this.addFormError = 'Vui lòng chọn đầy đủ Ngày khởi hành và Giờ xuất phát.';
                    event.preventDefault();
                    return false;
                }
            } else {
                if (!this.addData.start_date || !this.addData.end_date) {
                    this.addFormError = 'Vui lòng chọn đầy đủ Từ ngày và Đến ngày.';
                    event.preventDefault();
                    return false;
                }
                if (this.rangeDaysCount() <= 0) {
                    this.addFormError = 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.';
                    event.preventDefault();
                    return false;
                }
                if (this.rangeDaysCount() > 730) {
                    this.addFormError = 'Khoảng ngày tối đa là 730 ngày cho mỗi lần tạo.';
                    event.preventDefault();
                    return false;
                }
                if (!this.addData.departure_clock) {
                    this.addFormError = 'Vui lòng nhập giờ xuất bến mỗi ngày.';
                    event.preventDefault();
                    return false;
                }
            }
            if (!this.addData.route_id) {
                this.addFormError = 'Vui lòng chọn tuyến đường.';
                event.preventDefault();
                return false;
            }
            if (this.addData.ticket_price === '' || isNaN(Number(this.addData.ticket_price)) || Number(this.addData.ticket_price) < 0) {
                this.addFormError = 'Vui lòng nhập giá vé hợp lệ.';
                event.preventDefault();
                return false;
            }
            if (!this.addData.vehicle_id || this.isVehicleBusy(this.addData.vehicle_id)) {
                this.addFormError = 'Vui lòng chọn xe khách còn trống trong khung giờ này.';
                event.preventDefault();
                return false;
            }
            return true;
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
        },

        bulkDaysCount() {
            if (!this.bulkData.start_date || !this.bulkData.end_date) return 0;
            const start = new Date(this.bulkData.start_date + 'T00:00:00');
            const end = new Date(this.bulkData.end_date + 'T00:00:00');
            if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return 0;
            return Math.floor((end - start) / 86400000) + 1;
        },

        clearBulkClock() {
            this.bulkData.departure_clock = '';
            this.syncFlatpickrClock('bulk_departure_clock_dummy', null);
            const inp = document.getElementById('bulk-departure-clock');
            if (inp && inp._flatpickr) {
                inp._flatpickr.clear();
            }
        },

        validateBulkForm(event) {
            this.bulkFormError = '';
            if (!this.bulkData.start_date || !this.bulkData.end_date) {
                this.bulkFormError = 'Vui lòng chọn đầy đủ Từ ngày và Đến ngày.';
                event.preventDefault();
                return false;
            }
            if (this.bulkDaysCount() <= 0) {
                this.bulkFormError = 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.';
                event.preventDefault();
                return false;
            }
            return true;
        },

        openBulkForGroup(routeId, vehicleId, clock, startDate, endDate) {
            this.bulkFormError = '';
            this.bulkData.route_id = String(routeId);
            this.bulkData.vehicle_id = String(vehicleId);
            this.bulkData.departure_clock = clock;
            this.bulkData.start_date = startDate;
            this.bulkData.end_date = endDate;
            this.bulkData.action_type = 'cancel';
            this.showBulkModal = true;
            this.$nextTick(() => {
                this.syncFlatpickrClock('departure_clock', clock);
                const startInp = document.querySelector('#bulk-modal-form input[name="start_date"]');
                const endInp = document.querySelector('#bulk-modal-form input[name="end_date"]');
                const clockInp = document.getElementById('bulk-departure-clock');
                if (startInp && startInp._flatpickr) startInp._flatpickr.setDate(startDate, false);
                if (endInp && endInp._flatpickr) endInp._flatpickr.setDate(endDate, false);
                if (clockInp && clockInp._flatpickr) clockInp._flatpickr.setDate(clock, false);
            });
        }
    };
};

window.tripGroup = function (cfg) {
    return {
        expanded: false,
        loading: false,
        loaded: false,
        items: [],
        total: 0,
        hasMore: false,
        nextPage: 1,
        async toggle() {
            this.expanded = !this.expanded;
            if (this.expanded && !this.loaded) {
                await this.loadPage(1);
            }
        },
        async loadPage(page) {
            this.loading = true;
            try {
                const params = new URLSearchParams({
                    route_id: cfg.routeId,
                    vehicle_id: cfg.vehicleId,
                    departure_clock: cfg.clock,
                    page: String(page)
                });
                if (cfg.status) params.set('status', cfg.status);
                if (cfg.date) params.set('date', cfg.date);

                const res = await fetch(`{{ route('admin.trips.groupDays') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) throw new Error('Fetch failed');
                const data = await res.json();
                this.items = page === 1 ? data.items : this.items.concat(data.items);
                this.total = data.total;
                this.hasMore = data.has_more;
                this.nextPage = data.next_page;
                this.loaded = true;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        }
    };
};
</script>
<div class="space-y-4" x-data="tripManager()" @hb-select-trip-map.window="applySelectedMap($event.detail)">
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

    <style>
        @keyframes tripFadeUp {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .trip-row-anim {
            animation: tripFadeUp 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background-color 0.15s ease, border-color 0.15s ease;
        }
        .trip-row-anim:hover {
            transform: translateY(-1px);
        }
    </style>

    <!-- Thanh lọc gọn gàng & Nút thêm chuyến -->
    <div class="bg-white rounded-2xl border border-[#DFD9C8] p-3.5 shadow-2xs">
        <form method="GET" action="{{ route('admin.trips') }}" class="flex flex-wrap items-center gap-2.5">
            <!-- Tìm kiếm -->
            <div class="relative flex-1 min-w-[200px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Tìm tuyến đường, biển số xe..."
                       class="w-full h-10 pl-9 pr-3 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
            </div>

            <!-- Tuyến đường -->
            <div class="relative w-full sm:w-52">
                <i class="fa-solid fa-route absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <select name="route_id" aria-label="Lọc theo tuyến đường"
                        class="w-full h-10 pl-8 pr-7 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                    <option value="">Tất cả tuyến đường</option>
                    @foreach($routes as $r)
                        <option value="{{ $r->id }}" {{ ($routeId ?? '') == $r->id ? 'selected' : '' }}>{{ $r->origin }} ➔ {{ $r->destination }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Trạng thái -->
            <div class="relative w-full sm:w-44">
                <i class="fa-solid fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <select name="status" aria-label="Trạng thái chuyến"
                        class="w-full h-10 pl-8 pr-7 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                    <option value="">Tất cả trạng thái</option>
                    <option value="open" {{ ($status ?? '') === 'open' ? 'selected' : '' }}>Mở bán</option>
                    <option value="departed" {{ ($status ?? '') === 'departed' ? 'selected' : '' }}>Đã xuất bến</option>
                    <option value="completed" {{ ($status ?? '') === 'completed' ? 'selected' : '' }}>Đã hoàn thành</option>
                    <option value="cancelled" {{ ($status ?? '') === 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
                </select>
            </div>

            <!-- Ngày -->
            <div class="relative w-full sm:w-44">
                <i class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-[#5C4632] text-xs pointer-events-none" aria-hidden="true"></i>
                <input type="date" name="date" value="{{ $date ?? '' }}" aria-label="Ngày khởi hành"
                       class="w-full h-10 pl-8 pr-2.5 bg-white border border-[#DFD9C8] rounded-xl text-[13px] font-semibold text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
            </div>

            <!-- Nút hành động -->
            <div class="flex items-center gap-2 ml-auto">
                <button type="submit"
                        class="h-10 px-4 rounded-xl btn-sky font-bold text-[13px] shadow-2xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i>
                    <span>Lọc</span>
                </button>
                <a href="{{ route('admin.trips') }}" title="Đặt lại bộ lọc" aria-label="Đặt lại bộ lọc"
                   class="h-10 w-10 rounded-xl border border-[#DFD9C8] bg-[#F3F0E6] hover:bg-[#E7E2D2] text-[#5C4632] flex items-center justify-center transition-colors">
                    <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                </a>
                @if(auth()->user()->isAdmin())
                    <button type="button" @click="showBulkModal = true"
                            class="h-10 px-3.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-[13px] shadow-2xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-ban text-xs" aria-hidden="true"></i>
                        <span>Ngừng chạy</span>
                    </button>
                    <button type="button" @click="openAddModal()"
                            class="h-10 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-[13px] shadow-2xs transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                        <span>Thêm chuyến</span>
                    </button>
                @endif
            </div>
        </form>
    </div>

    <!-- Danh sách chuyến xe (8/12 trái) + Mini Map Lộ trình (4/12 phải) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#DFD9C8] shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#DFD9C8] flex items-center justify-between gap-2" style="background-color: #E7E2D2;">
                <div>
                    <h2 class="text-sm font-black text-[#5C4632] uppercase tracking-wide">Danh sách chuyến xe</h2>
                    <p class="text-[11px] text-slate-600">Bấm chọn chuyến hoặc từng ngày để xem lộ trình ở khung phụ bên phải</p>
                </div>
            </div>

            <div class="p-3 space-y-2.5 bg-white">
                @forelse($groupPaginator as $idx => $g)
                    <div x-data="tripGroup({
                             routeId: {{ $g->route_id }},
                             vehicleId: {{ $g->vehicle_id }},
                             clock: '{{ $g->departure_clock }}',
                             status: '{{ $status ?? '' }}',
                             date: '{{ $date ?? '' }}'
                         })"
                         :class="selectedMapKey === @js($g->key) ? 'border-sky-500 ring-2 ring-sky-200 shadow-sm' : 'border-sky-300 hover:border-sky-400'"
                         class="rounded-xl border bg-white overflow-hidden transition-all">
                        <!-- Dòng tóm tắt 1 chuyến (gộp tất cả các ngày) -->
                        <div @click="selectGroupMap(@js($g->key))"
                             class="px-4 py-3 bg-white hover:bg-sky-50/70 transition-colors grid grid-cols-12 items-center gap-3 cursor-pointer">
                            <!-- Giờ chạy -->
                            <div class="col-span-4 sm:col-span-2 flex items-center gap-2">
                                <div class="px-2.5 py-1.5 rounded-xl bg-sky-100 border border-sky-300 text-center min-w-[64px]">
                                    <div class="font-mono font-black text-sky-800 text-sm leading-none">{{ $g->departure_clock }}</div>
                                    <div class="text-[10px] font-bold text-slate-600 mt-1">➔ {{ $g->arrival_clock }}</div>
                                </div>
                            </div>

                            <!-- Tuyến đường & Xe -->
                            <div class="col-span-8 sm:col-span-4 min-w-0">
                                <div class="font-extrabold text-slate-900 text-[13px] truncate">
                                    {{ $g->route->origin }} <span class="text-sky-600">➔</span> {{ $g->route->destination }}
                                </div>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-300 text-slate-800 font-mono font-bold text-[11px]">
                                        {{ $g->vehicle->license_plate }}
                                    </span>
                                    <span class="text-[11px] text-slate-500 font-medium truncate">{{ $g->vehicle->vehicle_type }}</span>
                                </div>
                            </div>

                            <!-- Khoảng ngày chạy & số lượng ngày -->
                            <div class="col-span-12 sm:col-span-3">
                                <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <i class="fa-regular fa-calendar text-sky-600 text-[11px]"></i>
                                    @if($g->min_date === $g->max_date)
                                        <span>{{ $g->min_date_human }}</span>
                                    @else
                                        <span>{{ $g->min_date_human }} ➔ {{ $g->max_date_human }}</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-1 mt-1">
                                    <span class="px-1.5 py-0.5 rounded-md bg-sky-50 border border-sky-200 text-sky-800 font-bold text-[10px]">
                                        {{ $g->total_days }} ngày
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-[10px]">
                                        Mở: {{ $g->open_days }}
                                    </span>
                                    @if($g->cancelled_days > 0)
                                        <span class="px-1.5 py-0.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 font-bold text-[10px]">
                                            Hủy: {{ $g->cancelled_days }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Giá vé + Thao tác nhóm -->
                            <div class="col-span-12 sm:col-span-3 flex flex-wrap items-center justify-between sm:justify-end gap-1.5">
                                <span class="font-mono font-black text-sky-700 text-[13px] whitespace-nowrap mr-1">
                                    {{ number_format($g->ticket_price, 0, ',', '.') }}đ
                                </span>
                                <div class="flex items-center gap-1.5">
                                    @if(auth()->user()->isAdmin())
                                        <button type="button"
                                                @click.stop="openBulkForGroup({{ $g->route_id }}, {{ $g->vehicle_id }}, '{{ $g->departure_clock }}', '{{ $g->min_date }}', '{{ $g->max_date }}')"
                                                title="Ngừng chạy / Hủy hàng loạt chuyến này"
                                                class="px-2 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 border border-rose-200 text-rose-700 hover:text-white font-bold text-[11px] transition-colors flex items-center gap-1 cursor-pointer whitespace-nowrap">
                                            <i class="fa-solid fa-ban text-[10px]"></i>
                                            <span>Ngừng</span>
                                        </button>
                                    @endif
                                    <button type="button"
                                            @click.stop="selectGroupMap(@js($g->key)); toggle()"
                                            class="px-2.5 py-1.5 rounded-lg bg-sky-100 hover:bg-sky-200 border border-sky-300 text-sky-900 font-bold text-[11px] transition-colors flex items-center gap-1 cursor-pointer whitespace-nowrap">
                                        <span>Các ngày</span>
                                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200"
                                           :class="expanded ? 'rotate-180' : ''"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Chi tiết từng ngày của chuyến (tải lười khi bấm mở) -->
                        <div x-show="expanded" x-cloak class="border-t border-sky-200 bg-sky-50 p-3 space-y-2">
                            <template x-if="loading && items.length === 0">
                                <div class="py-6 text-center text-xs font-semibold text-sky-700">
                                    <i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Đang tải danh sách các ngày chạy...
                                </div>
                            </template>

                            <template x-for="item in items" :key="item.id">
                                <div @click.stop="selectDailyTripMap(item)"
                                     :class="selectedMapKey === ('trip-' + item.id) ? 'border-sky-500 ring-1 ring-sky-300 bg-sky-50' : 'border-sky-200 bg-white hover:border-sky-400'"
                                     class="rounded-xl border px-3.5 py-2.5 grid grid-cols-12 items-center gap-2 text-xs cursor-pointer transition-all">
                                    <div class="col-span-5 sm:col-span-4 flex items-center gap-2">
                                        <span class="font-mono font-black text-slate-900" x-text="item.date_label"></span>
                                        <span class="text-[11px] text-slate-500 font-semibold hidden sm:inline" x-text="'(' + item.weekday_label + ')'"></span>
                                    </div>

                                    <div class="col-span-3 sm:col-span-2 font-mono font-bold text-sky-700">
                                        <span x-text="item.dep_clock"></span> ➔ <span x-text="item.arr_clock"></span>
                                    </div>

                                    <div class="col-span-4 sm:col-span-2">
                                        <span class="font-bold"
                                              :class="item.available_seats_count > 0 ? 'text-emerald-700' : 'text-rose-600'"
                                              x-text="item.available_seats_count > 0 ? ('Còn ' + item.available_seats_count + '/' + item.total_seats) : 'Hết chỗ'"></span>
                                    </div>

                                    <div class="col-span-6 sm:col-span-2">
                                        <span x-show="item.status === 'open'" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Mở bán</span>
                                        <span x-show="item.status === 'departed'" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Đã xuất bến</span>
                                        <span x-show="item.status === 'completed'" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-teal-50 text-teal-700 border border-teal-200">Đã hoàn thành</span>
                                        <span x-show="item.status === 'cancelled'" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Đã hủy</span>
                                    </div>

                                    <div class="col-span-6 sm:col-span-2 flex items-center justify-end gap-1.5">
                                        @if(auth()->user()->isAdmin())
                                            <button type="button" @click.stop="openEdit(item)" title="Sửa ngày này"
                                                    class="w-7 h-7 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                                                <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                                            </button>
                                            <button type="button" @click.stop="openDelete(item)" title="Xóa ngày này"
                                                    class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </template>

                            <template x-if="hasMore">
                                <div class="pt-1 text-center">
                                    <button type="button" @click.stop="loadPage(nextPage)" :disabled="loading"
                                            class="px-4 py-1.5 rounded-lg bg-white hover:bg-sky-100 border border-sky-300 text-sky-800 font-bold text-xs cursor-pointer transition-colors">
                                        <span x-show="!loading">Xem thêm ngày (<span x-text="items.length + '/' + total"></span>)</span>
                                        <span x-show="loading"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Đang tải...</span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                @empty
                    <div class="py-12 px-4 text-center bg-white rounded-xl border border-slate-200">
                        <i class="fa-regular fa-calendar-xmark text-3xl mb-2 text-slate-300 block"></i>
                        <div class="text-sm font-bold text-slate-700">Chưa có chuyến xe nào phù hợp</div>
                        <p class="text-xs text-slate-500 mt-0.5">Thử thay đổi từ khóa hoặc bộ lọc tìm kiếm.</p>
                    </div>
                @endforelse
            </div>

            @if($groupPaginator->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
                    {{ $groupPaginator->links() }}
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
                <div class="w-10 h-10 rounded-xl bg-[#F3F0E6] border border-[#DFD9C8] text-[#5C4632] shadow-2xs flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-location-dot text-sm"></i>
                </div>
            </div>

            <div x-show="mapTripData">
                <x-trip-journey-map alpineTripExpr="mapTripData" :mini="true" mapHeightClass="h-64 lg:h-72" />
            </div>
            <div x-show="!mapTripData" class="h-64 lg:h-72 rounded-2xl bg-white/80 border border-sky-200 flex flex-col items-center justify-center text-center text-slate-500 text-xs">
                <i class="fa-solid fa-map text-xl mb-1.5 text-sky-300"></i>
                <span>Chưa có chuyến xe</span>
            </div>
        </div>
    </div>

    <!-- Modal 1: Thêm Chuyến Xe Mới -->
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
                 class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">
                <!-- Header -->
                <div class="px-6 py-3.5 modal-header-sky-pink flex items-center justify-between flex-shrink-0">
                    <h3 class="text-base font-black tracking-wide">Thêm chuyến xe mới</h3>
                    <button type="button" @click="showAddModal = false" aria-label="Đóng"
                            class="w-8 h-8 rounded-lg text-slate-700 hover:text-slate-950 hover:bg-black/10 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form action="{{ route('admin.trips.store') }}" method="POST" @submit="validateAddForm($event)" class="flex flex-col flex-1 min-h-0">
                    @csrf
                    <div class="flex-1 overflow-y-auto min-h-0 flex flex-col justify-between">
                        <div class="p-5 space-y-3.5 text-sm">
                        <template x-if="addFormError">
                            <div class="p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-700 text-xs font-bold flex items-center gap-2">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="addFormError"></span>
                            </div>
                        </template>
                        <!-- 1. Tuyến đường (Custom Dropdown Xanh Da Trời & Trắng) -->
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2"
                             @click.outside="routeDropdownOpen = false"
                             @keydown.escape.stop="routeDropdownOpen = false">
                            <label class="block text-[13px] font-bold text-slate-800">1. Tuyến đường <span class="text-rose-500">*</span></label>
                            <input type="hidden" name="route_id" :value="addData.route_id">

                            <div class="relative">
                                <button type="button"
                                        @click="routeDropdownOpen = !routeDropdownOpen"
                                        :aria-expanded="routeDropdownOpen.toString()"
                                        class="w-full h-10 pl-3 pr-3 bg-white border-2 rounded-xl text-[13px] font-semibold flex items-center justify-between gap-2 transition-all cursor-pointer"
                                        :class="routeDropdownOpen ? 'border-sky-500 ring-2 ring-sky-200' : 'border-sky-300 hover:border-sky-400'">
                                    <span class="truncate" :class="addData.route_id ? 'text-slate-900 font-bold' : 'text-slate-400'" x-text="selectedRouteLabel()"></span>
                                    <i class="fa-solid fa-chevron-down text-xs text-sky-700 transition-transform duration-150 flex-shrink-0"
                                       :class="routeDropdownOpen ? 'rotate-180' : ''"></i>
                                </button>

                                <div x-show="routeDropdownOpen" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     class="absolute left-0 right-0 mt-1.5 z-50 bg-white rounded-2xl border-2 border-sky-400 shadow-2xl overflow-hidden">
                                    <!-- Header tìm kiếm nhanh -->
                                    <div class="p-2.5 bg-[#F3F0E6] border-b border-[#DFD9C8]">
                                        <div class="relative">
                                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-700 text-xs pointer-events-none"></i>
                                            <input type="text" x-model="routeSearch" placeholder="Tìm nhanh điểm đi hoặc điểm đến..."
                                                   class="w-full h-9 pl-8 pr-3 bg-white border border-sky-300 rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500">
                                        </div>
                                    </div>

                                    <!-- Danh sách tuyến -->
                                    <div class="max-h-60 overflow-y-auto p-1.5 space-y-1 bg-white">
                                        <template x-for="r in filteredRoutes()" :key="r.id">
                                            <button type="button"
                                                    @click="selectRoute(r.id)"
                                                    class="w-full px-3 py-2.5 rounded-xl text-left flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                                    :class="String(addData.route_id) === String(r.id) ? 'bg-[#F3F0E6] text-[#5C4632] border border-[#DFD9C8]' : 'hover:bg-[#F9F8F4] text-slate-800'">
                                                <div class="min-w-0">
                                                    <div class="text-[13px] font-extrabold truncate">
                                                        <span x-text="r.origin"></span>
                                                        <span class="mx-1 text-[#5C4632]">➔</span>
                                                        <span x-text="r.destination"></span>
                                                    </div>
                                                    <div class="text-[11px] font-semibold mt-0.5 text-slate-500"
                                                         x-text="r.distance_km + ' km • ~' + r.duration_minutes + ' phút'"></div>
                                                </div>
                                                <span class="px-2 py-0.5 rounded-lg font-mono font-black text-xs flex-shrink-0"
                                                      :class="String(addData.route_id) === String(r.id) ? 'bg-[#DFD9C8] text-[#5C4632]' : 'bg-[#F9F8F4] text-[#5C4632] border border-[#DFD9C8]'"
                                                      x-text="formatPrice(r.base_price)"></span>
                                            </button>
                                        </template>
                                        <template x-if="filteredRoutes().length === 0">
                                            <div class="py-4 text-center text-xs text-slate-400 font-semibold">
                                                Không tìm thấy tuyến đường phù hợp
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Hình thức lịch chạy -->
                        <div class="rounded-xl bg-sky-50 border border-sky-200 overflow-hidden">
                            <input type="hidden" name="schedule_mode" :value="addData.schedule_mode">
                            <div class="pl-3.5 pr-1.5 py-1.5 bg-white border-b border-sky-200 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[13px] font-bold text-slate-800">2. Hình thức lịch chạy</span>
                                <div class="inline-flex bg-sky-50 p-0.5 rounded-lg border border-sky-200 text-xs font-bold">
                                    <button type="button" @click="addData.schedule_mode = 'single'; resetScheduleConfirmation()"
                                            :class="addData.schedule_mode === 'single' ? 'btn-sky-pink text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                            class="px-3 py-1 rounded-md transition-all cursor-pointer">
                                        Một ngày
                                    </button>
                                    <button type="button" @click="addData.schedule_mode = 'range'; onRangeClockChange()"
                                            :class="addData.schedule_mode === 'range' ? 'btn-sky-pink text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                            class="px-3 py-1 rounded-md transition-all cursor-pointer">
                                        Khoảng ngày
                                    </button>
                                </div>
                            </div>

                            <div class="p-3.5 space-y-3">

                            <!-- Chế độ 1 ngày -->
                            <div x-show="addData.schedule_mode === 'single'" class="space-y-3">
                                <div>
                                    <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Ngày khởi hành <span class="text-rose-500">*</span></label>
                                    <input type="date" name="single_date" x-model="addData.single_date" @change="resetScheduleConfirmation()" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}"
                                           class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giờ khởi hành <span class="text-rose-500">*</span></label>
                                        <input type="time" name="single_clock" x-model="addData.single_clock" @change="onSingleClockChange()"
                                               class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    </div>
                                    <div>
                                        <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giờ cập bến dự kiến</label>
                                        <input type="time" name="single_arrival_clock" x-model="addData.single_arrival_clock" @change="resetScheduleConfirmation()"
                                               class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    </div>
                                </div>
                            </div>

                            <!-- Chế độ khoảng ngày (Hoạt động từ ngày ... đến ngày ...) -->
                            <div x-show="addData.schedule_mode === 'range'" x-cloak class="space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Từ ngày <span class="text-rose-500">*</span></label>
                                        <input type="date" name="start_date" x-model="addData.start_date" @change="resetScheduleConfirmation()" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}"
                                               class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    </div>
                                    <div>
                                        <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Đến ngày <span class="text-rose-500">*</span></label>
                                        <input type="date" name="end_date" x-model="addData.end_date" @change="resetScheduleConfirmation()" value="{{ date('Y-m-d', strtotime('+6 days')) }}" min="{{ date('Y-m-d') }}"
                                               class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giờ khởi hành <span class="text-rose-500">*</span></label>
                                        <input type="time" name="departure_clock" x-model="addData.departure_clock" @change="onRangeClockChange()"
                                               class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    </div>
                                    <div>
                                        <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giờ cập bến dự kiến</label>
                                        <input type="time" name="arrival_clock" x-model="addData.arrival_clock" @change="resetScheduleConfirmation()"
                                               class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    </div>
                                </div>

                                <div class="px-3 py-2 rounded-xl bg-white border border-sky-200 text-xs font-semibold text-slate-700 flex items-center gap-2">
                                    <i class="fa-solid fa-calendar-week text-sky-600"></i>
                                    <span x-show="rangeDaysCount() > 0">
                                        Sẽ tự động tạo lịch chạy hàng ngày lúc <strong class="text-sky-700" x-text="addData.departure_clock"></strong> trong <strong class="text-sky-600" x-text="rangeDaysCount() + ' ngày'"></strong> (tối đa 730 ngày/lần).
                                    </span>
                                    <span x-show="rangeDaysCount() <= 0" class="text-rose-600">
                                        Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.
                                    </span>
                                </div>
                            </div>

                            <!-- Nút Xác nhận lịch chạy của Mục 2 -->
                            <div class="pt-2 border-t border-sky-200 flex items-center justify-between gap-2">
                                <span x-show="scheduleConfirmed" class="text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Đã xác nhận lịch chạy</span>
                                </span>
                                <span x-show="!scheduleConfirmed" class="text-[11px] font-semibold text-slate-500">
                                    Chọn ngày, giờ rồi bấm xác nhận để chọn xe
                                </span>
                                <button type="button"
                                        @click="confirmSchedule()"
                                        :disabled="!canConfirmSchedule()"
                                        :class="canConfirmSchedule() ? 'btn-sky cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                        class="px-3.5 py-1.5 rounded-xl font-bold text-xs flex items-center gap-1.5 transition-all">
                                    <i class="fa-solid fa-check text-[11px]"></i>
                                    <span x-text="scheduleConfirmed ? 'Cập nhật lại xe trống' : 'Xác nhận lịch chạy'"></span>
                                </button>
                            </div>
                            </div>
                        </div>

                        <!-- 3. Phương tiện xe khách (Custom Dropdown giống chọn Tuyến đường) -->
                        <div x-show="isReadyForVehicleSelection()" x-cloak x-transition
                             @click.outside="vehicleDropdownOpen = false"
                             @keydown.escape.stop="vehicleDropdownOpen = false"
                             class="p-3.5 rounded-xl bg-sky-50 border-2 border-sky-300 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <label class="block text-[13px] font-bold text-slate-900">3. Phương tiện xe khách <span class="text-rose-500">*</span></label>
                                <span x-show="checkingVehicles" class="text-[11px] font-semibold text-sky-700">
                                    <i class="fa-solid fa-spinner fa-spin mr-1"></i>Đang kiểm tra xe trống...
                                </span>
                                <span x-show="!checkingVehicles" class="text-[11px] font-semibold text-slate-500">
                                    <span class="text-emerald-700 font-bold" x-text="Math.max(0, Object.keys(vehiclesData).length - Object.keys(busyVehicles).length)"></span>/<span x-text="Object.keys(vehiclesData).length"></span> xe sẵn sàng
                                </span>
                            </div>

                            <input type="hidden" name="vehicle_id" :value="addData.vehicle_id">

                            <div class="relative">
                                <button type="button"
                                        @click="vehicleDropdownOpen = !vehicleDropdownOpen"
                                        :aria-expanded="vehicleDropdownOpen.toString()"
                                        class="w-full h-10 pl-3 pr-3 bg-white border-2 rounded-xl text-[13px] font-semibold flex items-center justify-between gap-2 transition-all cursor-pointer"
                                        :class="vehicleDropdownOpen ? 'border-sky-500 ring-2 ring-sky-200' : 'border-sky-300 hover:border-sky-400'">
                                    <span class="truncate" :class="addData.vehicle_id ? 'text-slate-900 font-bold' : 'text-slate-400'" x-text="selectedVehicleLabel()"></span>
                                    <i class="fa-solid fa-chevron-down text-xs text-sky-700 transition-transform duration-150 flex-shrink-0"
                                       :class="vehicleDropdownOpen ? 'rotate-180' : ''"></i>
                                </button>

                                <div x-show="vehicleDropdownOpen" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     class="absolute left-0 right-0 mt-1.5 z-50 bg-white rounded-2xl border-2 border-sky-400 shadow-2xl overflow-hidden">
                                    <!-- Header tìm kiếm nhanh -->
                                    <div class="p-2.5 bg-[#F3F0E6] border-b border-[#DFD9C8]">
                                        <div class="relative">
                                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-sky-700 text-xs pointer-events-none"></i>
                                            <input type="text" x-model="vehicleSearch" placeholder="Tìm nhanh biển số hoặc loại xe..."
                                                   class="w-full h-9 pl-8 pr-3 bg-white border border-sky-300 rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500">
                                        </div>
                                    </div>

                                    <!-- Danh sách xe -->
                                    <div class="max-h-60 overflow-y-auto p-1.5 space-y-1 bg-white">
                                        <template x-for="v in filteredVehicles()" :key="v.id">
                                            <button type="button"
                                                    @click="selectVehicle(v.id)"
                                                    :disabled="isVehicleBusy(v.id)"
                                                    class="w-full px-3 py-2.5 rounded-xl text-left flex items-center justify-between gap-2 transition-colors"
                                                    :class="isVehicleBusy(v.id)
                                                        ? 'bg-rose-50/70 border border-rose-200 cursor-not-allowed'
                                                        : (String(addData.vehicle_id) === String(v.id)
                                                            ? 'bg-[#F3F0E6] text-[#5C4632] border border-[#DFD9C8] cursor-pointer'
                                                            : 'hover:bg-[#F9F8F4] text-slate-800 cursor-pointer')">
                                                <div class="min-w-0">
                                                    <div class="text-[13px] font-extrabold truncate flex items-center gap-1.5">
                                                        <span class="font-mono" :class="isVehicleBusy(v.id) ? 'text-slate-500 line-through' : ''" x-text="v.license_plate"></span>
                                                        <span class="text-slate-400">—</span>
                                                        <span :class="isVehicleBusy(v.id) ? 'text-slate-500 font-semibold' : ''" x-text="v.vehicle_type + ' (' + v.total_seats + ' chỗ)'"></span>
                                                    </div>
                                                    <template x-if="isVehicleBusy(v.id)">
                                                        <div class="text-[11px] font-bold text-rose-600 mt-0.5"
                                                             x-text="busyVehicles[String(v.id)]?.label || 'Không chọn được'"></div>
                                                    </template>
                                                </div>

                                                <template x-if="isVehicleBusy(v.id)">
                                                    <span class="px-2 py-0.5 rounded-lg bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] flex-shrink-0">
                                                        Không chọn được
                                                    </span>
                                                </template>
                                                <template x-if="!isVehicleBusy(v.id)">
                                                    <span class="px-2 py-0.5 rounded-lg font-bold text-[11px] flex-shrink-0"
                                                          :class="String(addData.vehicle_id) === String(v.id)
                                                              ? 'bg-[#DFD9C8] text-[#5C4632]'
                                                              : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                                                          x-text="String(addData.vehicle_id) === String(v.id) ? 'Đã chọn' : 'Sẵn sàng'"></span>
                                                </template>
                                            </button>
                                        </template>
                                        <template x-if="filteredVehicles().length === 0">
                                            <div class="py-4 text-center text-xs text-slate-400 font-semibold">
                                                Không tìm thấy xe phù hợp
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <template x-if="Object.keys(busyVehicles).length >= Object.keys(vehiclesData).length && !checkingVehicles">
                                <p class="text-xs font-bold text-rose-600 flex items-center gap-1.5">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                    <span>Tất cả xe đều trùng lịch trong khung giờ này. Vui lòng đổi giờ hoặc ngày khác.</span>
                                </p>
                            </template>
                        </div>

                        <!-- 4. Giá vé & Trạng thái -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">4. Giá vé (VNĐ) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <i class="fa-solid fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-sky-600 text-xs pointer-events-none"></i>
                                    <input type="number" name="ticket_price" x-model="addData.ticket_price" min="0" step="5000" required
                                           placeholder="Chọn tuyến để gợi ý giá"
                                           class="w-full h-10 pl-8 pr-3 bg-white border border-slate-300 rounded-xl text-sm font-mono font-black text-sky-600 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Trạng thái</label>
                                <select name="status" x-model="addData.status"
                                        class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    <option value="open">Mở bán</option>
                                    <option value="departed">Đã xuất bến</option>
                                    <option value="cancelled">Đã hủy</option>
                                </select>
                            </div>
                        </div>
                        </div>

                        <!-- Footer (sticky bên trong vùng cuộn để thẳng mép với nội dung bên trên) -->
                        <div class="sticky bottom-0 z-10 px-5 py-3.5 bg-sky-100 border-t border-sky-300 flex items-center justify-end gap-2.5 flex-shrink-0">
                            <button type="button" @click="showAddModal = false"
                                    class="px-4 py-2.5 rounded-xl border border-sky-300 bg-white hover:bg-sky-50 font-bold text-sm text-slate-700 transition-colors cursor-pointer">
                                Hủy
                            </button>
                            <button type="submit"
                                    class="px-5 py-2.5 rounded-xl btn-sky font-black text-sm shadow-md shadow-sky-500/20 flex items-center gap-2 transition-all active:scale-95 cursor-pointer">
                                <i class="fa-solid fa-check text-xs"></i>
                                <span>Xác nhận thêm chuyến</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- Modal 2: Cập Nhật Chuyến Xe -->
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
                 class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full shadow-2xl overflow-hidden">
                <!-- Header -->
                <div class="px-6 py-4 modal-header-sky-pink flex items-center justify-between">
                    <h3 class="text-base font-black tracking-wide">Cập nhật chuyến #<span x-text="editData.id"></span></h3>
                    <button type="button" @click="showEditModal = false" aria-label="Đóng"
                            class="w-8 h-8 rounded-lg text-slate-700 hover:text-slate-950 hover:bg-black/10 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form :action="'{{ url('/admin/trips') }}/' + editData.id" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="p-6 space-y-4 text-sm max-h-[75vh] overflow-y-auto">
                        <!-- Tuyến & Xe -->
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Tuyến đường <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <i class="fa-solid fa-route absolute left-3 top-1/2 -translate-y-1/2 text-sky-600 text-xs pointer-events-none"></i>
                                    <select name="route_id" x-model="editData.route_id" required
                                            class="w-full h-10 pl-8 pr-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                                        @foreach($routes as $r)
                                            <option value="{{ $r->id }}">{{ $r->origin }} ➔ {{ $r->destination }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Phương tiện xe khách <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <i class="fa-solid fa-bus absolute left-3 top-1/2 -translate-y-1/2 text-sky-600 text-xs pointer-events-none"></i>
                                    <select name="vehicle_id" x-model="editData.vehicle_id" required
                                            class="w-full h-10 pl-8 pr-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-all">
                                        @foreach($vehicles as $v)
                                            <option value="{{ $v->id }}">{{ $v->license_plate }} — {{ $v->vehicle_type }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <template x-if="editData.has_bookings">
                                    <p class="text-xs font-semibold text-amber-700 mt-1.5 flex items-center gap-1.5">
                                        <i class="fa-solid fa-triangle-exclamation"></i>
                                        <span>Chuyến đã có khách đặt — không thể đổi sang xe khác.</span>
                                    </p>
                                </template>
                            </div>
                        </div>

                        <!-- Thời gian chạy -->
                        <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giờ khởi hành <span class="text-rose-500">*</span></label>
                                <input type="datetime-local" name="departure_time" x-model="editData.departure_time" required
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giờ đến dự kiến <span class="text-rose-500">*</span></label>
                                <input type="datetime-local" name="arrival_time" x-model="editData.arrival_time" required
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                        </div>

                        <!-- Giá vé & Trạng thái -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Giá vé (VNĐ) <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <i class="fa-solid fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-sky-600 text-xs pointer-events-none"></i>
                                    <input type="number" name="ticket_price" x-model="editData.ticket_price" min="0" step="5000" required
                                           class="w-full h-10 pl-8 pr-3 bg-white border border-slate-300 rounded-xl text-sm font-mono font-black text-sky-600 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Trạng thái <span class="text-rose-500">*</span></label>
                                <select name="status" x-model="editData.status" required
                                        class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                    <option value="open">Mở bán</option>
                                    <option value="departed">Đã xuất bến</option>
                                    <option value="completed">Đã hoàn thành</option>
                                    <option value="cancelled">Đã hủy</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                        <button type="button" @click="showEditModal = false"
                                class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 font-bold text-sm text-slate-700 transition-colors cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl btn-sky-pink font-black text-sm shadow-md shadow-sky-500/20 flex items-center gap-2 transition-all active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-floppy-disk text-xs"></i>
                            <span>Lưu cập nhật</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- Modal 3: Xóa Chuyến Xe -->
    <template x-teleport="body">
        <div x-show="showDeleteModal" x-cloak
             @keydown.escape.window="showDeleteModal = false"
             @click.self="showDeleteModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm">
            <div class="bg-white rounded-2xl border border-slate-200 max-w-sm w-full p-6 shadow-2xl text-xs space-y-4">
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
    </template>

    <!-- Modal 4: Ngừng chạy / Hủy chuyến hàng loạt -->
    <template x-teleport="body">
        <div x-show="showBulkModal" x-cloak
             @keydown.escape.window="showBulkModal = false"
             @click.self="showBulkModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm">
            <div x-show="showBulkModal"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">
                <!-- Header -->
                <div class="px-6 py-3.5 modal-header-sky-pink flex items-center justify-between flex-shrink-0">
                    <h3 class="text-base font-black tracking-wide">Ngừng chạy / Hủy chuyến hàng loạt</h3>
                    <button type="button" @click="showBulkModal = false" aria-label="Đóng"
                            class="w-8 h-8 rounded-lg text-slate-700 hover:text-slate-950 hover:bg-black/10 flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form id="bulk-modal-form" action="{{ route('admin.trips.bulkAction') }}" method="POST" @submit="validateBulkForm($event)" class="flex flex-col flex-1 min-h-0">
                    @csrf
                    <div class="p-5 space-y-3.5 text-sm flex-1 overflow-y-auto min-h-0">
                        <template x-if="bulkFormError">
                            <div class="p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-700 text-xs font-bold flex items-center gap-2">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <span x-text="bulkFormError"></span>
                            </div>
                        </template>

                        <!-- Khoảng ngày ngừng chạy -->
                        <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Từ ngày <span class="text-rose-500">*</span></label>
                                    <input type="date" name="start_date" x-model="bulkData.start_date" value="{{ date('Y-m-d') }}"
                                           class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                </div>
                                <div>
                                    <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Đến ngày <span class="text-rose-500">*</span></label>
                                    <input type="date" name="end_date" x-model="bulkData.end_date" value="{{ date('Y-m-d', strtotime('+6 days')) }}"
                                           class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                </div>
                            </div>
                            <div class="text-xs font-semibold text-slate-700 flex items-center gap-2">
                                <i class="fa-solid fa-calendar-xmark text-rose-600"></i>
                                <span x-show="bulkDaysCount() > 0">
                                    Áp dụng cho <strong class="text-sky-700" x-text="bulkDaysCount() + ' ngày'"></strong> đã chọn.
                                </span>
                                <span x-show="bulkDaysCount() <= 0" class="text-rose-600">
                                    Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.
                                </span>
                            </div>
                        </div>

                        <!-- Phạm vi áp dụng -->
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Tuyến đường</label>
                                    <select name="route_id" x-model="bulkData.route_id"
                                            class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                        <option value="">Tất cả tuyến đường</option>
                                        @foreach($routes as $r)
                                            <option value="{{ $r->id }}">{{ $r->origin }} ➔ {{ $r->destination }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[13px] font-bold text-slate-800 mb-1.5">Phương tiện xe</label>
                                    <select name="vehicle_id" x-model="bulkData.vehicle_id"
                                            class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                                        <option value="">Tất cả xe khách</option>
                                        @foreach($vehicles as $v)
                                            <option value="{{ $v->id }}">{{ $v->license_plate }} — {{ $v->vehicle_type }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-[13px] font-bold text-slate-800">Giờ khởi hành (tùy chọn)</label>
                                    <button type="button" x-show="bulkData.departure_clock" @click="clearBulkClock()"
                                            class="text-[11px] font-bold text-sky-700 hover:underline cursor-pointer">
                                        Áp dụng mọi khung giờ
                                    </button>
                                </div>
                                <input id="bulk-departure-clock" type="time" name="departure_clock" x-model="bulkData.departure_clock"
                                       placeholder="Để trống để áp dụng tất cả khung giờ"
                                       class="w-full h-10 px-3 bg-white border border-slate-300 rounded-xl text-[13px] font-semibold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                            </div>
                        </div>

                        <!-- Hình thức xử lý -->
                        <div class="space-y-2">
                            <label class="block text-[13px] font-bold text-slate-800">Hình thức xử lý</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition-colors"
                                       :class="bulkData.action_type === 'cancel' ? 'border-sky-500 bg-sky-50' : 'border-slate-200 bg-white'">
                                    <input type="radio" name="action_type" value="cancel" x-model="bulkData.action_type" class="mt-0.5 text-sky-600 focus:ring-sky-500">
                                    <div>
                                        <div class="text-xs font-extrabold text-slate-900">Chuyển sang Đã hủy</div>
                                        <div class="text-[11px] text-slate-500">Ngừng mở bán nhưng vẫn giữ lịch sử chuyến.</div>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition-colors"
                                       :class="bulkData.action_type === 'delete' ? 'border-rose-500 bg-rose-50' : 'border-slate-200 bg-white'">
                                    <input type="radio" name="action_type" value="delete" x-model="bulkData.action_type" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                                    <div>
                                        <div class="text-xs font-extrabold text-slate-900">Xóa hẳn khỏi lịch</div>
                                        <div class="text-[11px] text-slate-500">Gỡ bỏ hoàn toàn các chuyến trống chưa bán.</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-start gap-2">
                            <i class="fa-solid fa-shield-halved text-amber-600 mt-0.5"></i>
                            <span>Hệ thống chỉ xử lý các chuyến <strong>chưa có khách đặt/giữ chỗ</strong>. Các chuyến đã có vé đặt sẽ được giữ nguyên an toàn.</span>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-3.5 bg-sky-100 border-t border-sky-300 flex items-center justify-end gap-2.5 flex-shrink-0">
                        <button type="button" @click="showBulkModal = false"
                                class="px-4 py-2.5 rounded-xl border border-sky-300 bg-white hover:bg-sky-50 font-bold text-sm text-slate-700 transition-colors cursor-pointer">
                            Hủy
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-sm shadow-md flex items-center gap-2 transition-all active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-ban text-xs"></i>
                            <span>Xác nhận ngừng chạy</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
