@props(['name', 'size' => 24])
<svg {{ $attributes->merge(['class' => 'icon']) }} width="{{ $size }}" height="{{ $size }}"
    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true">
    @switch($name)
        @case('home')
            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z" />
        @break

        @case('wallet')
            <path d="M20 8V5a2 2 0 0 0-2-2H6a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h14V8H6a2 2 0 0 1 0-4" />
            <path d="M20 12h-5v5h5M16 14.5h.01" />
        @break

        @case('history')
            <rect x="5" y="3" width="14" height="18" rx="3" />
            <path d="M9 8h6M9 12h6M9 16h3" />
        @break

        @case('chart')
            <path d="M4 3v17h17M8 15v-4m5 4V6m5 9V9" />
        @break

        @case('user')
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21v-2a8 8 0 0 1 16 0v2" />
        @break

        @case('arrow-down')
            <path d="M12 4v14m-5-5 5 5 5-5M5 20h14" />
        @break

        @case('arrow-up')
            <path d="M12 18V4m-5 5 5-5 5 5M5 20h14" />
        @break

        @case('transfer')
            <path d="M4 7h16m-4-4 4 4-4 4M20 17H4m4-4-4 4 4 4" />
        @break

        @case('chevron')
            <path d="m9 5 7 7-7 7" />
        @break

        @case('arrow-right')
            <path d="M4 12h16m-6-6 6 6-6 6" />
        @break

        @case('eye')
            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7S2 12 2 12Z" />
            <circle cx="12" cy="12" r="3" />
        @break

        @case('eye-off')
            <path
                d="m3 3 18 18M10.6 5.1 12 5c7 0 10 7 10 7a17 17 0 0 1-3 4M6.3 6.3A19 19 0 0 0 2 12s3 7 10 7c2 0 3.8-.6 5.3-1.7M10 10a3 3 0 0 0 4 4" />
        @break

        @case('shield')
            <path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6Z" />
            <path d="m8 12 3 3 5-6" />
        @break

        @case('help')
            <circle cx="12" cy="12" r="9" />
            <path d="M9.5 9a2.5 2.5 0 0 1 5 0c0 2-2.5 2-2.5 4m0 3h.01" />
        @break

        @case('logout')
            <path d="M9 4H4v16h5m0-8h12m-4-4 4 4-4 4" />
        @break

        @case('search')
            <circle cx="10.5" cy="10.5" r="6.5" />
            <path d="m16 16 5 5" />
        @break

        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="3" />
            <path d="M7 3v4m10-4v4M3 11h18m-14 4h3m4 0h3" />
        @break

        @case('close')
            <path d="m6 6 12 12M6 18 18 6" />
        @break

        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="3" />
            <path d="m3 7 9 6 9-6" />
        @break

        @case('lock')
            <rect x="5" y="10" width="14" height="11" rx="3" />
            <path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2" />
        @break

        @case('spark')
            <path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5Z" />
        @break

        @case('check')
            <path d="m5 12 4 4L19 6" />
        @break

        @case('bank')
            <path d="m3 8 9-5 9 5H3Zm0 13h18M5 11v6m7-6v6m7-6v6M3 18h18" />
        @break
    @endswitch
</svg>
