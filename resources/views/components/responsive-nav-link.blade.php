@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-[#5C4632] text-start text-base font-medium text-[#5C4632] bg-[#F3F0E6] focus:outline-none focus:text-[#5C4632] focus:bg-[#E7E2D2] focus:border-[#5C4632] transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 hover:text-gray-800 hover:bg-[#F9F8F4] hover:border-[#DFD9C8] focus:outline-none focus:text-gray-800 focus:bg-[#F9F8F4] focus:border-[#DFD9C8] transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
