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

    $isSleeper40 = str_contains($vType, 'giường');
    $isLimousine9 = str_contains($vType, 'limosin') || str_contains($vType, 'limousine');
    $isSeat29 = str_contains($vType, '29');
    $isSeat45 = str_contains($vType, '45');
    $isSeat16 = str_contains($vType, '16');

    $btnHeight = $compact ? 'h-9' : 'h-12';
    $sqSeat = $compact ? 'w-10 h-10' : 'w-11 h-11';
    $sqSeat45 = $compact ? 'w-9 h-9' : 'w-10 h-10';
    $seatText = $compact ? 'text-xs' : 'text-xs';
    $cardBoxClass = $compact
        ? 'w-fit mx-auto bg-white p-3 rounded-3xl border border-slate-300 shadow-2xs space-y-2'
        : 'w-fit mx-auto bg-white p-3 sm:p-4 rounded-3xl border-2 border-slate-300 shadow-sm space-y-2';
@endphp

<div class="w-full {{ $isSleeper40 ? ($compact ? 'max-w-[440px]' : 'max-w-[560px]') : ($compact ? 'max-w-[360px]' : 'max-w-[440px]') }} mx-auto">
    <!-- ========================================== -->
    <!-- 1. XE GIƯỜNG NẰM 40 CHỖ (2 TẦNG SONG SONG) -->
    <!-- ========================================== -->
    @if($isSleeper40)
        @php
            $sleeper40Floor1 = [
                ['A1', null, 'B1', null, 'C1'],
                ['A3', null, 'B3', null, 'C3'],
                ['A5', null, 'B5', null, 'C5'],
                ['A7', null, 'B7', null, 'C7'],
                ['A9', null, 'B9', null, 'C9'],
                ['A11', 'A13', 'B11', 'C13', 'C11'],
            ];
            $sleeper40Floor2 = [
                ['A2', null, 'B2', null, 'C2'],
                ['A4', null, 'B4', null, 'C4'],
                ['A6', null, 'B6', null, 'C6'],
                ['A8', null, 'B8', null, 'C8'],
                ['A10', null, 'B10', null, 'C10'],
                ['A12', 'A14', 'B12', 'C14', 'C12'],
            ];
            $bedBoxH = $compact ? 'h-[48px]' : 'h-[58px]';
            $bedText = $compact ? 'text-[10px]' : 'text-xs';
        @endphp
        <div class="grid grid-cols-2 gap-2 sm:gap-3 items-stretch">
            <!-- Tầng 1 -->
            <div class="bg-white {{ $compact ? 'p-2' : 'p-3' }} rounded-2xl border border-slate-300 shadow-2xs space-y-2">
                <div class="relative flex items-center justify-center pb-1.5 border-b border-slate-200 min-h-[26px]">
                    <i class="fa-solid fa-dharmachakra text-slate-700 {{ $compact ? 'text-sm' : 'text-base' }} absolute left-0.5" title="Tài xế"></i>
                    <span class="font-extrabold text-slate-800 {{ $compact ? 'text-xs' : 'text-sm' }}">Tầng 1</span>
                </div>

                <div class="space-y-1.5">
                    @foreach($sleeper40Floor1 as $row)
                        <div class="grid grid-cols-5 gap-1">
                            @foreach($row as $code)
                                @if($code === null)
                                    <div></div>
                                @else
                                    @php $seat = $findSeat($code); @endphp
                                    @if($seat)
                                        <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                                @disabled($seat->status !== 'available')
                                                class="w-full {{ $bedBoxH }} rounded-md border-[1.5px] px-0.5 pt-1.5 pb-1 flex flex-col items-center justify-between font-extrabold {{ $bedText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                            <span class="leading-none mt-1">{{ $seat->seat_code }}</span>
                                            <span :class="isBooked('{{ $seat->status }}') ? 'bg-slate-400/50' : 'bg-[#5C4632]/50'" class="w-[78%] h-[10px] rounded-[3px]"></span>
                                        </button>
                                    @else
                                        <div></div>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Tầng 2 -->
            <div class="bg-white {{ $compact ? 'p-2' : 'p-3' }} rounded-2xl border border-slate-300 shadow-2xs space-y-2">
                <div class="flex items-center justify-center pb-1.5 border-b border-slate-200 min-h-[26px]">
                    <span class="font-extrabold text-slate-800 {{ $compact ? 'text-xs' : 'text-sm' }}">Tầng 2</span>
                </div>

                <div class="space-y-1.5">
                    @foreach($sleeper40Floor2 as $row)
                        <div class="grid grid-cols-5 gap-1">
                            @foreach($row as $code)
                                @if($code === null)
                                    <div></div>
                                @else
                                    @php $seat = $findSeat($code); @endphp
                                    @if($seat)
                                        <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                                @disabled($seat->status !== 'available')
                                                class="w-full {{ $bedBoxH }} rounded-md border-[1.5px] px-0.5 pt-1.5 pb-1 flex flex-col items-center justify-between font-extrabold {{ $bedText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                            <span class="leading-none mt-1">{{ $seat->seat_code }}</span>
                                            <span :class="isBooked('{{ $seat->status }}') ? 'bg-slate-400/50' : 'bg-[#5C4632]/50'" class="w-[78%] h-[10px] rounded-[3px]"></span>
                                        </button>
                                    @else
                                        <div></div>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    <!-- ========================================== -->
    <!-- 2. XE GHẾ NGỒI 29 CHỖ (7 HÀNG 2-2: 01-28)  -->
    <!-- ========================================== -->
    @elseif($isSeat29)
        <div class="{{ $cardBoxClass }}">
            <!-- Khoang đầu: Icon tài xế & Cửa lên xuống -->
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">
                <div class="{{ $compact ? 'w-[86px] h-9' : 'w-[94px] h-10' }} flex items-center justify-center" title="Tài xế">
                    <i class="fa-solid fa-dharmachakra text-slate-800 {{ $compact ? 'text-lg' : 'text-xl' }}"></i>
                </div>
                <div class="{{ $compact ? 'h-9' : 'h-10' }} text-[10px] font-extrabold text-slate-900 bg-white border border-slate-300 px-2.5 rounded-xl flex items-center justify-center gap-1 shadow-2xs whitespace-nowrap">
                    <i class="fa-solid fa-door-open text-slate-800 text-[10px]"></i>
                    <span>Lối lên xuống</span>
                </div>
            </div>

            <div class="grid grid-cols-[auto_28px_auto] gap-x-2 items-stretch">
                <!-- Dãy Trái (phía sau Tài xế - 7 hàng): 4-3, 8-7, 12-11, 16-15, 20-19, 24-23, 28-27 -->
                <div class="flex flex-col justify-between gap-2">
                    @foreach([[4, 3], [8, 7], [12, 11], [16, 15], [20, 19], [24, 23], [28, 27]] as $pair)
                        <div class="flex gap-1.5">
                            @foreach($pair as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="{{ $sqSeat }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <!-- Khoảng trống lối đi -->
                <div class="w-7" aria-hidden="true"></div>

                <!-- Dãy Phải (phía sau Lối lên xuống - 7 hàng): 2-1, 6-5, 10-9, 14-13, 18-17, 22-21, 26-25 -->
                <div class="flex flex-col justify-between gap-2">
                    @foreach([[2, 1], [6, 5], [10, 9], [14, 13], [18, 17], [22, 21], [26, 25]] as $pair)
                        <div class="flex gap-1.5">
                            @foreach($pair as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="{{ $sqSeat }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    <!-- ========================================== -->
    <!-- 3. XE LIMOUSINE 9 CHỖ VIP                  -->
    <!-- ========================================== -->
    @elseif($isLimousine9)
        <div class="{{ $cardBoxClass }}">
            <div class="flex justify-end -mb-1">
                <span class="text-xs font-black tracking-widest text-amber-500 uppercase select-none">VIP</span>
            </div>
            <!-- Khoang đầu: Icon tài xế & [ Ghế 1 ] [ Ghế 2 ] thẳng hàng 3 cột -->
            <div class="grid grid-cols-3 gap-2.5 pb-2 border-b border-slate-200">
                <div class="{{ $compact ? 'w-11 h-11' : 'w-12 h-12' }} flex items-center justify-center" title="Tài xế">
                    <i class="fa-solid fa-dharmachakra text-slate-800 {{ $compact ? 'text-lg' : 'text-xl' }}"></i>
                </div>
                @foreach([1, 2] as $num)
                    @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="{{ $compact ? 'w-11 h-11' : 'w-12 h-12' }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                            <span>{{ $seat->seat_code }}</span>
                        </button>
                    @endif
                @endforeach
            </div>

            <!-- Lối lên xuống -->
            <div class="flex justify-end">
                <div class="text-[10px] font-extrabold text-slate-900 bg-white border border-slate-300 px-2.5 py-1 rounded-full flex items-center gap-1 shadow-2xs">
                    <i class="fa-solid fa-door-open text-slate-800"></i>
                    <span>Lối lên xuống</span>
                </div>
            </div>

            <!-- 2 hàng ghế giữa + 1 mũi tên lối đi dọc thẳng hàng 3 cột -->
            <div class="grid grid-cols-3 gap-2.5 items-stretch">
                <div class="flex flex-col gap-2.5">
                    @foreach([3, 5] as $num)
                        @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                        @if($seat)
                            <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                    :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                    @disabled($seat->status !== 'available')
                                    class="{{ $compact ? 'w-11 h-11' : 'w-12 h-12' }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                                <span>{{ $seat->seat_code }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>

                <!-- Khoảng trống lối đi ở cột giữa -->
                <div aria-hidden="true"></div>

                <div class="flex flex-col gap-2.5">
                    @foreach([4, 6] as $num)
                        @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                        @if($seat)
                            <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                    :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                    @disabled($seat->status !== 'available')
                                    class="{{ $compact ? 'w-11 h-11' : 'w-12 h-12' }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold text-xs transition-all cursor-pointer disabled:cursor-not-allowed">
                                <span>{{ $seat->seat_code }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- Băng cuối 3 ghế (7, 8, 9) thẳng hàng 3 cột -->
            <div class="grid grid-cols-3 gap-2.5">
                @foreach([7, 8, 9] as $num)
                    @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="{{ $compact ? 'w-11 h-11' : 'w-12 h-12' }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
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
        <div class="{{ $cardBoxClass }}">
            <!-- Hàng đầu: Icon tài xế (2 cột) + [Ghế 1] [Ghế 2] thẳng hàng 4 cột -->
            <div class="grid grid-cols-4 gap-2 pb-2 border-b border-slate-200">
                <div class="col-span-2 {{ $compact ? 'h-10' : 'h-11' }} flex items-center justify-center" title="Tài xế">
                    <i class="fa-solid fa-dharmachakra text-slate-800 {{ $compact ? 'text-lg' : 'text-xl' }}"></i>
                </div>
                @foreach([1, 2] as $num)
                    @php $seat = $findSeat("A0{$num}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="{{ $sqSeat }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                            <span>{{ $seat->seat_code }}</span>
                        </button>
                    @endif
                @endforeach
            </div>

            <!-- Lối lên xuống -->
            <div class="flex justify-end">
                <div class="text-[10px] font-extrabold text-slate-900 bg-white border border-slate-300 px-2.5 py-1 rounded-full flex items-center gap-1 shadow-2xs">
                    <i class="fa-solid fa-door-open text-slate-800"></i>
                    <span>Lối lên xuống</span>
                </div>
            </div>

            <!-- 3 hàng giữa (cột 1-3) + Mũi tên lối đi (cột 4) thẳng hàng 4 cột -->
            <div class="grid grid-cols-4 gap-2 items-stretch">
                <div class="col-span-3 flex flex-col gap-2">
                    @foreach([[3, 4, 5], [6, 7, 8], [9, 10, 11]] as $row)
                        <div class="grid grid-cols-3 gap-2">
                            @foreach($row as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="{{ $sqSeat }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <!-- Khoảng trống lối đi cột 4 -->
                <div aria-hidden="true"></div>
            </div>

            <!-- Hàng cuối 4 ghế thẳng hàng 4 cột -->
            <div class="grid grid-cols-4 gap-2">
                @for($num = 12; $num <= 15; $num++)
                    @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="{{ $sqSeat }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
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
        <div class="{{ $cardBoxClass }}">
            <!-- Khoang đầu: Icon tài xế & Cửa lên xuống -->
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">
                <div class="{{ $compact ? 'w-[78px] h-9' : 'w-[86px] h-10' }} flex items-center justify-center" title="Tài xế">
                    <i class="fa-solid fa-dharmachakra text-slate-800 {{ $compact ? 'text-lg' : 'text-xl' }}"></i>
                </div>
                <div class="{{ $compact ? 'h-9' : 'h-10' }} text-[10px] font-extrabold text-slate-900 bg-white border border-slate-300 px-2.5 rounded-xl flex items-center justify-center gap-1 shadow-2xs whitespace-nowrap">
                    <i class="fa-solid fa-door-open text-slate-800 text-[10px]"></i>
                    <span>Lối lên xuống</span>
                </div>
            </div>

            <div class="grid grid-cols-5 gap-1.5 items-stretch">
                <!-- Dãy Trái (10 hàng, cột 1-2) -->
                <div class="col-span-2 flex flex-col gap-1.5">
                    @for($r = 0; $r < 10; $r++)
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach([$r * 4 + 1, $r * 4 + 2] as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="{{ $sqSeat45 }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endfor
                </div>

                <!-- Khoảng trống lối đi cột 3 (thẳng hàng ghế 43) -->
                <div aria-hidden="true"></div>

                <!-- Dãy Phải (10 hàng, cột 4-5) -->
                <div class="col-span-2 flex flex-col gap-1.5">
                    @for($r = 0; $r < 10; $r++)
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach([$r * 4 + 3, $r * 4 + 4] as $num)
                                @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                                @if($seat)
                                    <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                            :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                            @disabled($seat->status !== 'available')
                                            class="{{ $sqSeat45 }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
                                        <span>{{ $seat->seat_code }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>

            <!-- Hàng cuối 5 ghế (41 - 45) thẳng hàng 5 cột -->
            <div class="grid grid-cols-5 gap-1.5">
                @for($num = 41; $num <= 45; $num++)
                    @php $numPad = str_pad($num, 2, '0', STR_PAD_LEFT); $seat = $findSeat("A{$numPad}", "A{$num}", (string) $num); @endphp
                    @if($seat)
                        <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
                                :class="getSeatClass('{{ $seat->seat_code }}', '{{ $seat->status }}', false)"
                                @disabled($seat->status !== 'available')
                                class="{{ $sqSeat45 }} rounded-xl border-[1.5px] flex items-center justify-center font-extrabold {{ $seatText }} transition-all cursor-pointer disabled:cursor-not-allowed">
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
        <div class="{{ $compact ? 'w-full' : 'w-full bg-white p-4 rounded-3xl border-2 border-slate-300 shadow-sm' }}">
            <div class="grid grid-cols-4 gap-2">
                @foreach($trip->tripSeats as $seat)
                    <button type="button" data-seat-btn @click="toggleSeat('{{ $seat->seat_code }}', '{{ $seat->status }}')"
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
