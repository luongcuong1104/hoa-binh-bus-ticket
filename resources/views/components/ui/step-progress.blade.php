@props(['currentStep' => 1])

@php
    $steps = [
        1 => ['label' => 'Tìm chuyến', 'icon' => 'fa-magnifying-glass'],
        2 => ['label' => 'Chọn ghế', 'icon' => 'fa-couch'],
        3 => ['label' => 'Thanh toán', 'icon' => 'fa-credit-card'],
        4 => ['label' => 'Vé điện tử', 'icon' => 'fa-ticket'],
    ];
@endphp

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 px-4 py-3 shadow-xs mb-4">
    <div class="max-w-3xl mx-auto flex items-center justify-between">
        @foreach($steps as $num => $step)
            @php
                $isCompleted = $num < $currentStep;
                $isCurrent = $num === $currentStep;
            @endphp
            <div class="flex items-center {{ $num < 4 ? 'flex-1' : '' }}">
                <div class="flex items-center gap-2 flex-shrink-0">
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-xs font-black transition-all
                        {{ $isCompleted ? 'bg-emerald-500 text-white shadow-sm shadow-emerald-500/30' : ($isCurrent ? 'bg-[#DFD9C8] text-[#5C4632] ring-4 ring-[#F3F0E6] shadow-md' : 'bg-[#F9F8F4] text-slate-400 border border-[#DFD9C8]') }}">
                        @if($isCompleted)
                            <i class="fa-solid fa-check text-[11px]"></i>
                        @else
                            <i class="fa-solid {{ $step['icon'] }} text-[11px]"></i>
                        @endif
                    </div>
                    <span class="text-xs font-bold hidden sm:inline
                        {{ $isCompleted ? 'text-emerald-600' : ($isCurrent ? 'text-[#5C4632]' : 'text-slate-400') }}">
                        {{ $step['label'] }}
                    </span>
                </div>

                @if($num < 4)
                    <div class="flex-1 h-0.5 mx-2 sm:mx-3 rounded-full {{ $isCompleted ? 'bg-emerald-400' : 'bg-slate-200 dark:bg-slate-800' }}"></div>
                @endif
            </div>
        @endforeach
    </div>
</div>
