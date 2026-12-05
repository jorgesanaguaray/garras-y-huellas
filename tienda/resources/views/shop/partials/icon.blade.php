<svg class="icon {{ $class ?? '' }}" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
    @case('paw')
        <ellipse cx="6" cy="8" rx="2" ry="2.8" fill="currentColor" stroke="none" transform="rotate(-25 6 8)"/><ellipse cx="11" cy="5" rx="2" ry="2.8" fill="currentColor" stroke="none"/><ellipse cx="17" cy="7" rx="2" ry="2.8" fill="currentColor" stroke="none" transform="rotate(25 17 7)"/><ellipse cx="21" cy="12" rx="1.8" ry="2.5" fill="currentColor" stroke="none" transform="rotate(35 21 12)"/><path d="M5 18c0-3 4-7 7-7s7 4 7 7c0 4-5 2-7 2s-7 2-7-2Z" fill="currentColor" stroke="none"/>
        @break
    @case('cart') <circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M2 3h3l3 12h12l2-9H6"/> @break
    @case('search') <circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/> @break
    @case('user') <circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/> @break
    @case('arrow') <path d="M4 12h15m-6-6 6 6-6 6"/> @break
    @case('back') <path d="M20 12H5m6-6-6 6 6 6"/> @break
    @case('check') <path d="m5 12 4 4L19 6"/> @break
    @case('package') <path d="m12 3 9 5v9l-9 5-9-5V8l9-5Zm0 10 9-5M12 13 3 8m9 5v9M7.5 5.5l9 5v4"/> @break
    @case('lock') <rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/> @break
    @case('heart') <path d="M20.8 4.6a5.4 5.4 0 0 0-7.6 0L12 5.8l-1.2-1.2a5.4 5.4 0 0 0-7.6 7.6L12 21l8.8-8.8a5.4 5.4 0 0 0 0-7.6Z"/> @break
    @case('grid') <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/> @break
    @case('mail') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/> @break
    @case('trash') <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/> @break
    @case('card') <rect x="2" y="4" width="20" height="16" rx="3"/><path d="M2 9h20M6 16h4"/> @break
    @case('logout') <path d="M9 4H4v16h5m5-12 4 4-4 4m-5-4h12"/> @break
    @default <circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/>
@endswitch
</svg>
