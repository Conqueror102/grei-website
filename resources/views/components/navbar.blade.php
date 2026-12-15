@php
    $link = 'hover:text-[#666666] transition-colors whitespace-nowrap shrink-0 cursor-pointer py-1 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#111111]';
    $item = 'block w-full text-left px-4 py-2 text-[13px] text-[#525252] hover:text-[#111111] hover:bg-black/[0.04] transition-colors';
    $active = fn ($p) => request()->routeIs($p) ? 'text-[#111111] underline underline-offset-[6px] decoration-1' : '';
@endphp
{{-- Zenith Navbar --}}
<header data-glass-header class="gr-glass sticky top-0 w-full z-40">
    <div class="max-w-[1320px] mx-auto px-6 md:px-12 h-20 flex items-center justify-between gap-8">
        {{-- Zone 1: brand (GREI mark + stacked wordmark, Zenith style) --}}
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 shrink-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#111111]" aria-label="GREI Group Home">
            <img src="{{ asset('images/brand/grei-mark-dark-tight.png') }}" alt="" class="h-9 w-auto" width="152" height="160">
            <span class="inline-flex flex-col font-bold uppercase tracking-[-0.04em] leading-[0.86] text-[15px] text-[#111111] whitespace-nowrap">
                <span>GREI</span>
                <span>GROUP</span>
            </span>
        </a>

        {{-- Zone 2: primary navigation --}}
        <nav aria-label="Primary Navigation" class="hidden md:flex items-center gap-7 text-[13px] font-medium text-[#1F1F1F]">
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle aria-expanded="false" class="inline-flex items-center gap-1 {{ $link }} {{ $active('real-estate.*') }} {{ $active('sell-rent') }}">
                    <span>Real Estate</span>
                    <i class="ph-duotone ph-caret-down text-[14px]"></i>
                </button>
                <div data-dropdown-menu hidden class="absolute left-0 top-full mt-3 w-52 gr-glass-menu shadow-[0_12px_32px_rgba(0,0,0,0.08)] py-1.5 z-50">
                    <a href="{{ route('real-estate.index') }}" class="{{ $item }} !text-[#111111]">All Properties</a>
                    <a href="{{ route('real-estate.index', ['category' => 'residential']) }}" class="{{ $item }}">Residential</a>
                    <a href="{{ route('real-estate.index', ['category' => 'commercial']) }}" class="{{ $item }}">Commercial</a>
                    <a href="{{ route('real-estate.index', ['category' => 'land']) }}" class="{{ $item }}">Land</a>
                    <div class="my-1 border-t border-[#F0F0F0]"></div>
                    <a href="{{ route('real-estate.index', ['type' => 'investment']) }}" class="{{ $item }} !text-[#111111] font-medium">Investment Opportunities</a>
                    <a href="{{ route('sell-rent') }}" class="{{ $item }} {{ $active('sell-rent') }}">Sell &amp; Rent</a>
                </div>
            </div>

            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle aria-expanded="false" class="inline-flex items-center gap-1 {{ $link }} {{ $active('interiors.*') }}">
                    <span>Interiors</span>
                    <i class="ph-duotone ph-caret-down text-[14px]"></i>
                </button>
                <div data-dropdown-menu hidden class="absolute left-0 top-full mt-3 w-56 gr-glass-menu shadow-[0_12px_32px_rgba(0,0,0,0.08)] py-1.5 z-50">
                    <a href="{{ route('interiors.index') }}" class="{{ $item }} !text-[#111111]">Services</a>
                    <a href="{{ route('interiors.index') }}#portfolio" class="{{ $item }}">Portfolio</a>
                    <a href="{{ route('interiors.index') }}#start" class="{{ $item }}">Start a Project</a>
                </div>
            </div>

            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-toggle aria-expanded="false" class="inline-flex items-center gap-1.5 {{ $link }} {{ $active('stays.*') }}">
                    <span>Stays</span><span class="bg-[#111111] text-white text-[10px] font-medium px-1.5 py-[2px] rounded-[2px] leading-none">New</span><i class="ph-duotone ph-caret-down text-[14px]"></i>
                </button>
                <div data-dropdown-menu hidden class="absolute left-0 top-full mt-3 w-52 gr-glass-menu shadow-[0_12px_32px_rgba(0,0,0,0.08)] py-1.5 z-50">
                    <a href="{{ route('stays.index') }}" class="{{ $item }}">Explore Stays</a>
                    <a href="{{ route('stays.list-property') }}" class="{{ $item }}">List your property</a>
                </div>
            </div>
            <a href="{{ route('about') }}" class="{{ $link }} {{ $active('about') }}">Company</a>
            <a href="{{ route('contact') }}" class="{{ $link }} {{ $active('contact') }}">Contact</a>
        </nav>

        {{-- Mobile navigation control --}}
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" data-mobile-toggle aria-expanded="false" aria-label="Open navigation menu" class="zr-burger md:hidden inline-flex items-center justify-center w-10 h-10 border border-white/70 bg-white/45 rounded-[2px] cursor-pointer">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    {{-- Mobile drawer --}}
    <div data-mobile-menu hidden class="md:hidden border-t border-white/60 bg-white/55 px-6 py-4 space-y-3">
        <a href="{{ route('real-estate.index') }}" class="block w-full text-left py-2 text-[14px] font-medium text-[#111111]">Real Estate</a>
        <a href="{{ route('sell-rent') }}" class="block w-full text-left py-2 text-[14px] font-medium text-[#111111]">Sell &amp; Rent</a>
        <a href="{{ route('interiors.index') }}" class="block w-full text-left py-2 text-[14px] font-medium text-[#111111]">Interiors</a>
        <a href="{{ route('stays.index') }}" class="flex items-center gap-2 w-full text-left py-2 text-[14px] font-medium text-[#111111]">
            <span>Stays</span><span class="bg-[#111111] text-white text-[10px] font-medium px-1.5 py-[2px] rounded-[2px]">New</span>
        </a>
        <div class="pl-4 space-y-2">
            <a href="{{ route('stays.index') }}" class="block py-1 text-[13px] text-[#525252]">Explore Stays</a>
            <a href="{{ route('stays.list-property') }}" class="block py-1 text-[13px] text-[#525252]">List your property</a>
        </div>
        <a href="{{ route('about') }}" class="block w-full text-left py-2 text-[14px] font-medium text-[#111111]">Company</a>
        <a href="{{ route('contact') }}" class="block w-full text-left py-2 text-[14px] font-medium text-[#111111]">Contact</a>
    </div>
</header>
