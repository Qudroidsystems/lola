@php
    $map = ['success' => ['#ecfdf3', '#15803d'], 'warning' => ['#fff7e6', '#b45309'], 'info' => ['#eef6ff', '#1d4ed8'], 'primary' => ['#eef2ff', '#4338ca'], 'danger' => ['#fef2f2', '#b91c1c'], 'secondary' => ['#f1f5f9', '#475569']];
    [$bg, $fg] = $map[$color] ?? $map['secondary'];
@endphp
<span class="order-status" style="background:{{ $bg }};color:{{ $fg }}">{{ $label }}</span>
