@php($uid = 'tl-'.uniqid())
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" {{ $attributes->merge(['class' => 'h-9 w-9 shrink-0']) }} aria-hidden="true">
    <defs>
        <linearGradient id="{{ $uid }}-bg" x1="6" y1="3" x2="42" y2="45" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#2b243b"/>
            <stop offset="100%" stop-color="#1b1725"/>
        </linearGradient>
        <linearGradient id="{{ $uid }}-border" x1="6" y1="3" x2="42" y2="45" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#67b9b5"/>
            <stop offset="55%" stop-color="#216869"/>
            <stop offset="100%" stop-color="#3a334a"/>
        </linearGradient>
        <linearGradient id="{{ $uid }}-trend" x1="14" y1="30" x2="34" y2="16" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#216869"/>
            <stop offset="100%" stop-color="#67b9b5"/>
        </linearGradient>
    </defs>

    {{-- Bingkai heksagon berlapis --}}
    <path d="M24 3L42.2 13.5V34.5L24 45L5.8 34.5V13.5Z" fill="url(#{{ $uid }}-bg)" stroke="url(#{{ $uid }}-border)" stroke-width="1.8" stroke-linejoin="round"/>
    <path d="M24 6.5L39.2 15.25V32.75L24 41.5L8.8 32.75V15.25Z" stroke="#dce1de" stroke-opacity="0.14" stroke-width="0.9" stroke-linejoin="round"/>

    {{-- Garis grid dasar --}}
    <path d="M12.5 33.5H35.5" stroke="#dce1de" stroke-opacity="0.22" stroke-width="1" stroke-linecap="round"/>

    {{-- Tiga candlestick --}}
    <line x1="16" y1="24.5" x2="16" y2="32.2" stroke="#8ea09d" stroke-width="1.2" stroke-linecap="round"/>
    <rect x="14.2" y="26.5" width="3.6" height="3.8" rx="0.9" fill="#8ea09d"/>

    <line x1="23.5" y1="19.5" x2="23.5" y2="31.5" stroke="#2f8f8f" stroke-width="1.2" stroke-linecap="round"/>
    <rect x="21.7" y="22.2" width="3.6" height="6.8" rx="0.9" fill="#216869" stroke="#67b9b5" stroke-width="0.6"/>

    <line x1="31" y1="14.8" x2="31" y2="27.5" stroke="#67b9b5" stroke-width="1.2" stroke-linecap="round"/>
    <rect x="29.2" y="17.8" width="3.6" height="6.6" rx="0.9" fill="#67b9b5"/>

    {{-- Garis tren breakout & node --}}
    <path d="M14 29.8L22.5 24.4L27.5 20.8L34.2 15.6" stroke="url(#{{ $uid }}-trend)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="M30.6 15.6H34.2V19.2" stroke="#dce1de" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
    <circle cx="34.2" cy="15.6" r="1.9" fill="#dce1de"/>
</svg>