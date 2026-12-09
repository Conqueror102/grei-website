@props(['icon', 'title', 'subtitle', 'href' => null, 'order' => 0])
@if ($href)
    <a href="{{ $href }}" class="hero-card-item hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white transition-colors" style="--i: {{ $order }}">
@else
    <div class="hero-card-item" style="--i: {{ $order }}">
@endif
        <i class="ph-duotone ph-{{ $icon }}"></i>
        <span><b>{{ $title }}</b><span>{{ $subtitle }}</span></span>
@if ($href)</a>@else</div>@endif
