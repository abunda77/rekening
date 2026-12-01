{{-- No Symbol Icon for Blocked IPs Menu --}}

@props([
    'size' => 24,
])

<svg
    {{ $attributes->merge(['class' => 'icon-no-symbol shrink-0 w-5 h-5 transition-all duration-300']) }}
    data-flux-icon
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 24 24"
    fill="none"
    stroke-width="2"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    data-slot="icon"
>
    <defs>
        <linearGradient id="no-symbol-gradient" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#ef4444" />
            <stop offset="100%" stop-color="#f59e0b" />
        </linearGradient>
    </defs>
    <circle stroke="url(#no-symbol-gradient)" cx="12" cy="12" r="9" />
    <path stroke="url(#no-symbol-gradient)" d="m5.7 5.7 12.6 12.6" />
</svg>
