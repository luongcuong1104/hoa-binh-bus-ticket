@props(['trip', 'compact' => false])

@php
    $tripSeats = $trip->tripSeats->keyBy('seat_code');
    $vType = mb_strtolower($trip->vehicle->vehicle_type ?? '');

    $findSeat = function ($c1, $c2 = null, $c3 = null) use ($tripSeats) {
        if ($s = $tripSeats->get($c1)) return $s;
        if ($c2 && ($s = $tripSeats->get($c2))) return $s;
        if ($c3 && ($s = $tripSeats->get($c3))) return $s;
        if ($c3 && ($s = $tripSeats->get("Ghế {$c3}"))) return $s;
        return null;
    };

    $isSleeper40 = str_contains($vType, 'giường') && !str_contains($vType, 'cabin');
    $isCabinVIP = str_contains($vType, 'cabin');
    $isLimousine9 = str_contains($vType, 'limosin') || str_contains($vType, 'limousine');
    $isSeat29 = str_contains($vType, '29');
    $isSeat45 = str_contains($vType, '45');
    $isSeat16 = str_contains($vType, '16');

    $btnHeight = $compact ? 'h-9' : 'h-12';
    $seatText = $compact ? 'text-xs' : 'text-xs';
@endphp

<div class="w-full {{ $compact ? 'max-w-[360px]' : 'max-w-[440px]' }} mx-auto">
    <!-- ========================================== -->
    <!-- 1. XE GIƯỜNG NẰM 40 CHỖ (2 TẦNG)           -->
    <!-- ========================================== -->
    @if($isSleeper40)
        <div class="w-full bg-white p-3 sm:p-4 rounded-3xl border-2 border-slate-300 shadow-sm space-y-2">
            <!-- Khoang đầu: Tài xế & Lối lên xuống rõ ràng (không kính chắn gió) -->
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">
                <div class="px-3 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl bg-slate-100 border border-slate-300 font-bold text-slate-700 {{ $seatText }} flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-dharmachakra text-xs"></i>
                    <span x-text="activeFloorTab === 2 ? 'Khoang trên' : 'Tài xế'">Tài xế</span>
                </div>
                <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-door-open text-emerald-700"></i>
                    <span x-text="activeFloorTab === 2 ? 'Lối lên cầu thang' : 'Lối lên xuống'">Lối lên xuống</span>
                </div>
            </div>

            <div class="flex items-stretch gap-1.5 sm:gap-2">
                @foreach([1, 2, 3] as $colOffset)
                    <div class="flex-1 space-y-1.5">
                        @for($r = 0; $r < 6; $r++)
                            @if($r === 5 && $colOffset === 1)
                                <!-- Ghế cuối cùng bên tay trái đổi thành WC -->
                                <div class="w-full {{ $btnHeight }} rounded-xl border-2 border-dashed border-slate-300 bg-slate-100 flex {{ $compact ? 'flex-row gap-1' : 'flex-col justify-center gap-0.5' }} items-center justify-center text-slate-500 font-bold text-[10px] select-none">
                                    <i class="fa-solid fa-restroom {{ $compact ? 'text-xs' : 'text-sm' }} text-slate-600"></i>
                                    <span>WC</span>
                                </div>
                            @else
                                @php
                                    $num = $r * 3 + $colOffset;
                                    $numPad = str_pad($num, 2, '0', STR_PAD_LEFT);
                                    $s1 = $findSeat("A{$numPad}", "A{$num}", (string) $num);
                                    $s2 = $findSeat("B{$numPad}", "B{$num}", (string) ($num + 20));
                                @endphp
                                <div x-show="activeFloorTab === 1">
                                    @if($s1)
                                        <button type="button" @click="toggleSeat('{{ $s1->seat_code }}', '{{ $s1->status }}')"
                                                :class="getSeatClass('{{ $s1->seat_code }}', '{{ $s1->status }}', false)"
                                                @disabled($s1->status !== 'available')
                                                class="w-full {{ $btnHeight }} rounded-xl border px-1 flex {{ $compact ? 'flex-row gap-1' : 'flex-col justify-center gap-0.5' }} items-center justify-center font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                            <x-bus.bed-icon class="{{ $compact ? 'w-3.5 h-3.5' : 'w-4 h-4' }} flex-shrink-0" ::class="getSeatIconClass('{{ $s1->seat_code }}', '{{ $s1->status }}', false)" />
                                            <span>{{ $s1->seat_code }}</span>
                                        </button>
                                    @endif
                                </div>
                                <div x-show="activeFloorTab === 2" style="display: none;">
                                    @if($s2)
                                        <button type="button" @click="toggleSeat('{{ $s2->seat_code }}', '{{ $s2->status }}')"
                                                :class="getSeatClass('{{ $s2->seat_code }}', '{{ $s2->status }}', false)"
                                                @disabled($s2->status !== 'available')
                                                class="w-full {{ $btnHeight }} rounded-xl border px-1 flex {{ $compact ? 'flex-row gap-1' : 'flex-col justify-center gap-0.5' }} items-center justify-center font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                            <x-bus.bed-icon class="{{ $compact ? 'w-3.5 h-3.5' : 'w-4 h-4' }} flex-shrink-0" ::class="getSeatIconClass('{{ $s2->seat_code }}', '{{ $s2->status }}', false)" />
                                            <span>{{ $s2->seat_code }}</span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        @endfor
                    </div>

                    @if($colOffset < 3)
                        <!-- Mũi tên lối đi từ trên xuống dưới -->
                        <div class="w-4 sm:w-5 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                            <svg class="w-3.5 h-full max-h-52" viewBox="0 0 24 140" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 4V132M12 132L5 124M12 132L19 124" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

    <!-- ========================================== -->
    <!-- 2. XE GHẾ NGỒI 29 CHỖ                      -->
    <!-- ========================================== -->
    @elseif($isSeat29)
        <div class="w-full bg-white p-3 sm:p-4 rounded-3xl border-2 border-slate-300 shadow-sm space-y-2">
            <!-- Khoang đầu: [ Tài xế ] bên trái và [ Ghế 3 ] [ Ghế 4 ] bên phải -->
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">
                <div class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl bg-slate-100 border border-slate-300 font-bold text-slate-700 {{ $seatText }} flex items-center justify-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-dharmachakra text-xs"></i> <span>Tài xế</span>
                </div>
                <div class="w-7"></div>
                <div class="flex-1 flex gap-1">
                    @foreach([3, 4] as $num)
                        @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                        @if($seat)
                            <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                    :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                    @disabled($seat->status !== 'available')
                                    class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                                <span>{{ $seat->seat_code }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="flex items-stretch gap-2">
                <!-- Dãy Trái (6 hàng) -->
                <div class="flex-1 flex flex-col justify-between gap-1.5">
                    @foreach([[1, 2], [5, 6], [9, 10], [13, 14], [17, 18], [21, 22]] as $pair)
                        <div class="flex gap-1">
                            @foreach($pair as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <!-- Mũi tên lối đi từ trên xuống dưới -->
                <div class="w-7 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                    <svg class="w-4 h-full max-h-48" viewBox="0 0 24 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 4V112M12 112L5 104M12 112L19 104" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <!-- Dãy Phải (5 hàng ghế + 1 ô Lối lên xuống ở giữa 7,8 và 11,12) -->
                <div class="flex-1 flex flex-col justify-between gap-1.5">
                    @foreach([[7, 8], [11, 12], [15, 16], [19, 20], [23, 24]] as $idx => $pair)
                        @if($idx === 1)
                            <div class="{{ $compact ? 'h-8' : 'h-10' }} rounded-xl bg-emerald-100 border border-emerald-400 text-emerald-800 text-[10px] font-extrabold flex items-center justify-center gap-1 shadow-2xs">
                                <i class="fa-solid fa-door-open text-emerald-700"></i>
                                <span>Lối lên xuống</span>
                            </div>
                        @endif
                        <div class="flex gap-1">
                            @foreach($pair as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Hàng cuối 5 ghế đồng màu -->
            <div class="pt-2 border-t-2 border-slate-200 flex gap-1">
                @for($num = 25; $num <= 29; $num++)
                    @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-0.5 font-bold text-[10px] transition-all cursor-pointer disabled:cursor-not-allowed">
                            <x-bus.seat-icon class="w-3 h-3 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                            <span>{{ $seat->seat_code }}</span>
                        </button>
                    @endif
                @endfor
            </div>
        </div>

    <!-- ========================================== -->
    <!-- 3. XE CABIN VIP (2 TẦNG + WC)              -->
    <!-- ========================================== -->
    @elseif($isCabinVIP)
        <div class="w-full bg-white p-3 sm:p-4 rounded-3xl border-2 border-amber-300 shadow-sm space-y-2">
            <!-- Khoang đầu: Tài xế & Lối lên xuống rõ ràng (không kính chắn gió) -->
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-amber-200">
                <div class="px-3 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl bg-slate-100 border border-slate-300 font-bold text-slate-700 {{ $seatText }} flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-dharmachakra text-xs"></i>
                    <span x-text="activeFloorTab === 2 ? 'Khoang trên' : 'Tài xế'">Tài xế</span>
                </div>
                <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-door-open text-emerald-700"></i>
                    <span x-text="activeFloorTab === 2 ? 'Lối lên cầu thang' : 'Lối lên xuống'">Lối lên xuống</span>
                </div>
            </div>

            <!-- Thân xe: 2 cột Cabin + Mũi tên lối đi ở giữa -->
            <div class="flex items-stretch gap-2">
                <!-- Cột Cabin Trái (1, 3, 5, 7, 9, 11) -->
                <div class="flex-1 space-y-1.5">
                    @foreach([1, 3, 5, 7, 9, 11] as $num)
                        <div x-show="activeFloorTab === 1">
                            @php $s = $findSeat("A" . str_pad($num, 2, '0', STR_PAD_LEFT), "A{$num}", (string) $num); @endphp
                            @if($s)
                                <button type="button" @click="toggleSeat('{{ $s->seat_code }}', '{{ $s->status }}')"
                                        :class="getSeatClass('{{ $s->seat_code }}', '{{ $s->status }}', true)"
                                        @disabled($s->status !== 'available')
                                        class="w-full {{ $btnHeight }} rounded-xl border-2 px-2 flex items-center justify-center gap-1.5 font-bold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                                    <x-bus.bed-icon class="w-4 h-4 flex-shrink-0" ::class="getSeatIconClass('{{ $s->seat_code }}', '{{ $s->status }}', true)" />
                                    <span>{{ $s->seat_code }}</span>
                                </button>
                            @endif
                        </div>
                        <div x-show="activeFloorTab === 2" style="display: none;">
                            @php $s2 = $findSeat("B" . str_pad($num, 2, '0', STR_PAD_LEFT), "B{$num}", (string) ($num + 11)); @endphp
                            @if($s2)
                                <button type="button" @click="toggleSeat('{{ $s2->seat_code }}', '{{ $s2->status }}')"
                                        :class="getSeatClass('{{ $s2->seat_code }}', '{{ $s2->status }}', true)"
                                        @disabled($s2->status !== 'available')
                                        class="w-full {{ $btnHeight }} rounded-xl border-2 px-2 flex items-center justify-center gap-1.5 font-bold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                                    <x-bus.bed-icon class="w-4 h-4 flex-shrink-0" ::class="getSeatIconClass('{{ $s2->seat_code }}', '{{ $s2->status }}', true)" />
                                    <span>{{ $s2->seat_code }}</span>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Mũi tên lối đi từ trên xuống dưới -->
                <div class="w-7 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                    <svg class="w-4 h-full max-h-52" viewBox="0 0 24 140" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 4V132M12 132L5 124M12 132L19 124" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <!-- Cột Cabin Phải (2, 4, 6, 8, 10 + WC) -->
                <div class="flex-1 space-y-1.5">
                    @foreach([2, 4, 6, 8, 10] as $num)
                        <div x-show="activeFloorTab === 1">
                            @php $s = $findSeat("A" . str_pad($num, 2, '0', STR_PAD_LEFT), "A{$num}", (string) $num); @endphp
                            @if($s)
                                <button type="button" @click="toggleSeat('{{ $s->seat_code }}', '{{ $s->status }}')"
                                        :class="getSeatClass('{{ $s->seat_code }}', '{{ $s->status }}', true)"
                                        @disabled($s->status !== 'available')
                                        class="w-full {{ $btnHeight }} rounded-xl border-2 px-2 flex items-center justify-center gap-1.5 font-bold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                                    <x-bus.bed-icon class="w-4 h-4 flex-shrink-0" ::class="getSeatIconClass('{{ $s->seat_code }}', '{{ $s->status }}', true)" />
                                    <span>{{ $s->seat_code }}</span>
                                </button>
                            @endif
                        </div>
                        <div x-show="activeFloorTab === 2" style="display: none;">
                            @php $s2 = $findSeat("B" . str_pad($num, 2, '0', STR_PAD_LEFT), "B{$num}", (string) ($num + 11)); @endphp
                            @if($s2)
                                <button type="button" @click="toggleSeat('{{ $s2->seat_code }}', '{{ $s2->status }}')"
                                        :class="getSeatClass('{{ $s2->seat_code }}', '{{ $s2->status }}', true)"
                                        @disabled($s2->status !== 'available')
                                        class="w-full {{ $btnHeight }} rounded-xl border-2 px-2 flex items-center justify-center gap-1.5 font-bold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                                    <x-bus.bed-icon class="w-4 h-4 flex-shrink-0" ::class="getSeatIconClass('{{ $s2->seat_code }}', '{{ $s2->status }}', true)" />
                                    <span>{{ $s2->seat_code }}</span>
                                </button>
                            @endif
                        </div>
                    @endforeach

                    <!-- Khoang WC cuối bên phải -->
                    <div class="w-full {{ $btnHeight }} rounded-xl border-2 border-dashed border-slate-300 bg-slate-100 flex items-center justify-center gap-1.5 text-[10px] font-bold text-slate-500 select-none">
                        <i class="fa-solid fa-restroom text-slate-600"></i> <span>WC</span>
                    </div>
                </div>
            </div>
        </div>

    <!-- ========================================== -->
    <!-- 4. XE LIMOUSINE 9 CHỖ VIP                  -->
    <!-- ========================================== -->
    @elseif($isLimousine9)
        <div class="w-full bg-amber-50/40 p-3 sm:p-4 rounded-3xl border-2 border-amber-300 shadow-sm space-y-2">
            <!-- Khoang đầu: [ Tài xế ] bằng kích thước [ Ghế 1 ] [ Ghế 2 ] -->
            <div class="flex items-center gap-1.5 pb-2 border-b border-amber-200">
                <div class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl bg-slate-100 border border-slate-300 font-bold text-slate-700 {{ $seatText }} flex items-center justify-center gap-1 shadow-2xs">
                    <i class="fa-solid fa-dharmachakra text-xs"></i> <span>Tài xế</span>
                </div>
                @foreach([1, 2] as $num)
                    @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                            <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                            <span>{{ $seat->seat_code }}</span>
                        </button>
                    @endif
                @endforeach
            </div>

            <!-- Lối lên xuống rõ ràng -->
            <div class="flex justify-end">
                <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-door-open text-emerald-700"></i>
                    <span>Lối lên xuống</span>
                </div>
            </div>

            <!-- 2 hàng ghế VIP giữa + 1 mũi tên lối đi dọc -->
            <div class="flex items-stretch gap-2">
                <div class="flex-1 space-y-1.5">
                    @foreach([3, 5] as $num)
                        @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                        @if($seat)
                            <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                    :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', true)"
                                    @disabled($seat->status !== 'available')
                                    class="w-full {{ $btnHeight }} rounded-xl border-2 px-2 flex items-center justify-center gap-1.5 font-bold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                                <x-bus.seat-icon class="w-4 h-4 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', true)" />
                                <span>{{ $seat->seat_code }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>

                <!-- Mũi tên lối đi từ trên xuống dưới -->
                <div class="w-7 flex flex-col items-center justify-center py-2 rounded-xl bg-white/80 border border-dashed border-amber-300 select-none text-amber-500" title="Lối đi">
                    <svg class="w-4 h-full max-h-24" viewBox="0 0 24 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 4V72M12 72L5 64M12 72L19 64" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <div class="flex-1 space-y-1.5">
                    @foreach([4, 6] as $num)
                        @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                        @if($seat)
                            <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                    :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', true)"
                                    @disabled($seat->status !== 'available')
                                    class="w-full {{ $btnHeight }} rounded-xl border-2 px-2 flex items-center justify-center gap-1.5 font-bold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                                <x-bus.seat-icon class="w-4 h-4 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', true)" />
                                <span>{{ $seat->seat_code }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- Băng cuối 3 ghế (7, 8, 9) -->
            <div class="pt-2 border-t-2 border-amber-200 flex gap-1.5">
                @foreach([7, 8, 9] as $num)
                    @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                            <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                            <span>{{ $seat->seat_code }}</span>
                        </button>
                    @endif
                @endforeach
            </div>
        </div>

    <!-- ========================================== -->
    <!-- 5. XE GHẾ NGỒI 16 CHỖ TRANSIT              -->
    <!-- ========================================== -->
    @elseif($isSeat16)
        <div class="w-full bg-white p-3 sm:p-4 rounded-3xl border-2 border-slate-300 shadow-sm space-y-2">
            <!-- Hàng đầu: [Tài xế] [Ghế 1] [Ghế 2] bằng nhau -->
            <div class="flex items-center gap-1.5 pb-2 border-b border-slate-200">
                <div class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl bg-slate-100 border border-slate-300 font-bold text-slate-700 {{ $seatText }} flex items-center justify-center gap-1 shadow-2xs">
                    <i class="fa-solid fa-dharmachakra text-xs"></i>
                    <span>Tài xế</span>
                </div>
                @foreach([1, 2] as $num)
                    @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                            <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                            <span>{{ $seat->seat_code }}</span>
                        </button>
                    @endif
                @endforeach
            </div>

            <!-- Lối lên xuống rõ ràng -->
            <div class="flex justify-end">
                <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-door-open text-emerald-700"></i>
                    <span>Lối lên xuống</span>
                </div>
            </div>

            <!-- 3 hàng giữa + Mũi tên lối đi từ trên xuống dưới -->
            <div class="flex items-stretch gap-2">
                <div class="flex-1 space-y-1.5">
                    @foreach([[3, 4, 5], [6, 7, 8], [9, 10, 11]] as $row)
                        <div class="flex gap-1.5">
                            @foreach($row as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <!-- Mũi tên lối đi từ trên xuống dưới -->
                <div class="w-10 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi xuống hàng ghế sau">
                    <svg class="w-5 h-full max-h-24" viewBox="0 0 24 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 4V72M12 72L5 64M12 72L19 64" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
            </div>

            <!-- Hàng cuối 4 ghế đồng nhất màu sắc -->
            <div class="pt-2 border-t-2 border-slate-200 flex gap-1.5">
                @for($num = 12; $num <= 15; $num++)
                    @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="flex-1 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                            <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                            <span>{{ $seat->seat_code }}</span>
                        </button>
                    @endif
                @endfor
            </div>
        </div>

    <!-- ========================================== -->
    <!-- 5B. XE GHẾ NGỒI 45 CHỖ                     -->
    <!-- ========================================== -->
    @elseif($isSeat45)
        <div class="w-full bg-white p-3 sm:p-4 rounded-3xl border-2 border-slate-300 shadow-sm space-y-2">
            <!-- Khoang đầu: Tài xế & Lối lên xuống rõ ràng (không kính chắn gió) -->
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">
                <div class="px-3 {{ $compact ? 'h-8' : 'h-10' }} rounded-xl bg-slate-100 border border-slate-300 font-bold text-slate-700 {{ $seatText }} flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-dharmachakra text-xs"></i> <span>Tài xế</span>
                </div>
                <div class="text-[11px] font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-400 px-3 py-1 rounded-full flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-door-open text-emerald-700"></i>
                    <span>Lối lên xuống</span>
                </div>
            </div>

            <div class="flex items-stretch gap-2">
                <!-- Dãy Trái (10 hàng) -->
                <div class="flex-1 space-y-1.5">
                    @for($r = 0; $r < 10; $r++)
                        <div class="flex gap-1">
                            @foreach([$r * 4 + 1, $r * 4 + 2] as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="flex-1 {{ $compact ? 'h-7' : 'h-9' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endfor
                </div>

                <!-- Mũi tên lối đi từ trên xuống dưới -->
                <div class="w-7 flex flex-col items-center justify-center py-2 rounded-xl bg-slate-50 border border-dashed border-slate-200 select-none text-slate-400" title="Lối đi">
                    <svg class="w-4 h-full max-h-64" viewBox="0 0 24 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 4V152M12 152L5 144M12 152L19 144" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <!-- Dãy Phải (10 hàng) -->
                <div class="flex-1 space-y-1.5">
                    @for($r = 0; $r < 10; $r++)
                        <div class="flex gap-1">
                            @foreach([$r * 4 + 3, $r * 4 + 4] as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="flex-1 {{ $compact ? 'h-7' : 'h-9' }} rounded-xl border flex items-center justify-center gap-1 font-bold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <x-bus.seat-icon class="w-3.5 h-3.5 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>

            <!-- Hàng cuối 5 ghế (41 - 45) đồng màu -->
            <div class="pt-2 border-t-2 border-slate-200 flex gap-1">
                @for($num = 41; $num <= 45; $num++)
                    @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="flex-1 {{ $compact ? 'h-7' : 'h-9' }} rounded-xl border flex items-center justify-center gap-0.5 font-bold text-[10px] transition-all cursor-pointer disabled:cursor-not-allowed">
                            <x-bus.seat-icon class="w-3 h-3 flex-shrink-0" ::class="getSeatIconClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)" />
                            <span>{{ $seat->seat_code }}</span>
                        </button>
                    @endif
                @endfor
            </div>
        </div>

    <!-- ========================================== -->
    <!-- 6. LOẠI XE KHÁC: GRID TỔNG QUÁT            -->
    <!-- ========================================== -->
    @else
        <div class="w-full bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-sm">
            <div class="grid grid-cols-4 gap-2">
                @foreach($trip->tripSeats as $seat)
                    <button type="button" @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                            @disabled($seat->status !== 'available')
                            class="{{ $compact ? 'h-8' : 'h-10' }} rounded-xl border flex items-center justify-center font-bold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                        <span>{{ $seat->seat_code }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</div>
