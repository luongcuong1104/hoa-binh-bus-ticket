@props(['class' => 'w-4 h-4'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
    <!-- 3 chữ Z ngủ phía trên bên trái -->
    <g transform="rotate(-15 18 16)" fill="currentColor">
        <!-- Z lớn -->
        <path d="M11 14H22V17L15.2 22.5H22V25.5H10.5V22.5L17.3 17H11V14Z"/>
        <!-- Z nhỏ phía trên -->
        <path d="M14 4H21V6L16.5 9.8H21V11.8H13.8V9.8L18.3 6H14V4Z"/>
        <!-- Z nhỏ bên phải -->
        <path d="M23 9H29.5V11L25.3 14.5H29.5V16.3H22.8V14.5L27 11H23V9Z"/>
    </g>

    <!-- Đầu giường bên trái & thanh đỡ đầu -->
    <path d="M3 30C3 28 4.6 26.5 6.5 26.5C8.4 26.5 10 28 10 30V41H22V48H10V57.5C10 59.4 8.4 61 6.5 61C4.6 61 3 59.4 3 57.5V30Z" fill="currentColor"/>

    <!-- Đầu người nằm -->
    <circle cx="17.5" cy="35.5" r="5" fill="currentColor"/>

    <!-- Phần chăn bên trái (trước vạch trắng) -->
    <rect x="22" y="34" width="3.5" height="19" fill="currentColor"/>

    <!-- Phần chăn chính & chân giường bên phải (có khoảng hở dọc tạo vạch sọc chăn) -->
    <path d="M29 34H54C58.5 34 61 36.8 61 41.5V57.5C61 59.4 59.4 61 57.5 61C55.6 61 54 59.4 54 57.5V53H29V34Z" fill="currentColor"/>
</svg>
