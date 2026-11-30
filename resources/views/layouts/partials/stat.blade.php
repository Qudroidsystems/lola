{{-- @include('layouts.partials.stat', ['label' => '', 'value' => '', 'icon' => 'ri-...', 'accent' => 'teal|sky|green|amber|rose|violet', 'change' => null, 'hint' => null, 'href' => null]) --}}
@php $tag = !empty($href) ? 'a' : 'div'; @endphp
<{{ $tag }} @if(!empty($href)) href="{{ $href }}" @endif class="cb-stat accent-{{ $accent ?? 'teal' }} d-block text-decoration-none">
    <div class="stat-accent"></div>
    <div class="stat-label text-uppercase fw-semibold" style="letter-spacing:.4px">{{ $label }}</div>
    <div class="stat-value">{{ $value }}</div>
    @if(isset($change) && $change !== null)
        <div class="stat-label">
            <span class="badge {{ $change >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                <i class="{{ $change >= 0 ? 'ri-arrow-up-line' : 'ri-arrow-down-line' }}"></i> {{ number_format(abs($change), 1) }}%
            </span>
            <span class="ms-1">{{ $hint ?? 'vs previous period' }}</span>
        </div>
    @elseif(!empty($hint))
        <div class="stat-label">{{ $hint }}</div>
    @endif
    @isset($icon)<i class="{{ $icon }} stat-ico"></i>@endisset
</{{ $tag }}>
