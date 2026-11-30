{{-- Page header in the portal "cb-hero" style.
     @include('layouts.partials.hero', ['title' => '', 'subtitle' => '', 'icon' => 'ri-...', 'back' => url, 'pills' => [], 'actions' => html]) --}}
<div class="cb-hero">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            @isset($back)
                <a href="{{ $back }}" class="cb-back"><i class="ri-arrow-left-line"></i> {{ $backLabel ?? 'Back' }}</a>
            @endisset
            <h1>@isset($icon)<i class="{{ $icon }} me-2 opacity-75"></i>@endisset{{ $title }}</h1>
            @if(!empty($subtitle))<p>{{ $subtitle }}</p>@endif
            @if(!empty($pills))
                <div class="meta-pills">
                    @foreach($pills as $pill)
                        <span class="cb-meta-pill">{!! $pill !!}</span>
                    @endforeach
                </div>
            @endif
        </div>
        @if(!empty($actions))
            <div class="cb-hero-actions">{!! $actions !!}</div>
        @endif
    </div>
</div>
