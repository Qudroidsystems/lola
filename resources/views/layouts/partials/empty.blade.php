<div class="empty-state">
    <i class="{{ $icon ?? 'ri-inbox-line' }}"></i>
    <h6>{{ $title ?? 'Nothing here yet' }}</h6>
    <p>{{ $text ?? '' }}</p>
    @isset($action){!! $action !!}@endisset
</div>
