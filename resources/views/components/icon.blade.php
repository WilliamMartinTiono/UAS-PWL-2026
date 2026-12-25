@props(['name'])
<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('home') <path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/> @break
        @case('pos') <rect x="4" y="3" width="16" height="7" rx="1.5"/><path d="M4 10h16l1 9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M8 14h.01M12 14h.01M16 14h.01M9 17.5h6"/> @break
        @case('box') <path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/> @break
        @case('cart') <circle cx="9" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/><path d="M2 3h3l2.6 12h11L21 7H6"/> @break
        @case('receipt') <path d="M5 3v18l2.3-1.5L9.7 21l2.3-1.5 2.3 1.5 2.4-1.5L19 21V3z"/><path d="M9 8h6M9 12h6"/> @break
        @case('wallet') <path d="M19 7V5a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H5a2 2 0 0 1-2-2V6"/><path d="M17 14h.01"/> @break
        @case('chart') <path d="M4 4v16h16"/><path d="M9 16v-5M13.5 16V7M18 16v-3"/> @break
        @case('layers') <path d="m12 3 9 5-9 5-9-5z"/><path d="m3 12.5 9 5 9-5"/><path d="m3 17 9 5 9-5" opacity=".5"/> @break
        @case('users') <circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('settings') <path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/> @break
        @case('menu') <path d="M4 7h16M4 12h16M4 17h16"/> @break
        @case('check') <circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.7 2.7L16 9.5"/> @break
        @case('alert') <circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5h.01"/> @break
    @endswitch
</svg>
