@extends('layouts.master')
@section('title', 'Stock movements')
@section('content')
@include('layouts.partials.hero', [
    'title' => 'Stock movements', 'icon' => 'ri-archive-stack-line',
    'subtitle' => 'Every change to stock — sales, cancellations, restocks and manual adjustments.',
    'actions' => '<button class="cb-hero-btn" data-bs-toggle="modal" data-bs-target="#adjustModal"><i class="ri-add-line"></i> Adjust stock</button>',
])
<div class="cb-card">
    <form class="cb-toolbar" method="GET">
        <select name="product" class="cb-select" onchange="this.form.submit()" style="max-width:320px">
            <option value="">All products</option>
            @foreach($products as $p)<option value="{{ $p->id }}" @selected(request('product') == $p->id)>{{ $p->name }} ({{ $p->stock }})</option>@endforeach
        </select>
        <select name="type" class="cb-select" onchange="this.form.submit()">
            <option value="">In &amp; out</option>
            <option value="Addition" @selected(request('type') === 'Addition')>Stock in</option>
            <option value="Reduction" @selected(request('type') === 'Reduction')>Stock out</option>
        </select>
        @if(request()->hasAny(['product', 'type']))<a href="{{ route('stocks.index') }}" class="action-btn btn-more">Reset</a>@endif
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Product</th><th class="text-end">Change</th><th>Reason</th><th>By</th><th class="text-end">Now in stock</th></tr></thead>
            <tbody>
            @forelse($movements as $m)
                <tr>
                    <td class="small text-muted">{{ $m->created_at->format('d M Y, H:i') }}</td>
                    <td>@if($m->product)<div class="d-flex align-items-center gap-2"><img src="{{ $m->product->image_url }}" class="thumb-sm" alt=""><a href="{{ route('product.edit', $m->product_id) }}" class="fw-medium text-body">{{ $m->product->name }}</a></div>@else<span class="text-muted">Deleted product</span>@endif</td>
                    <td class="text-end fw-semibold {{ $m->quantity >= 0 ? 'text-success' : 'text-danger' }}">{{ $m->quantity >= 0 ? '+' : '' }}{{ $m->quantity }}</td>
                    <td class="small">{{ $m->reason }}</td>
                    <td class="small text-muted">{{ $m->user->name ?? 'System' }}</td>
                    <td class="text-end">{{ $m->product->stock ?? '—' }}</td>
                </tr>
            @empty
                <tr data-empty><td colspan="6">@include('layouts.partials.empty', ['icon' => 'ri-archive-stack-line', 'title' => 'No stock movements yet'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($movements->hasPages())<div class="p-3 border-top">{{ $movements->links() }}</div>@endif
</div>

<div class="modal fade" id="adjustModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0" method="POST" action="{{ route('stocks.store') }}">
            @csrf
            <input type="hidden" name="_modal" value="adjustModal">
            <div class="modal-header bg-light p-3"><h5 class="modal-title">Adjust stock</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12"><label class="form-label fw-semibold">Product *</label>
                    <select name="product_id" class="form-select" required><option value="">Choose…</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(old('product_id', request('product')) == $p->id)>{{ $p->name }} — {{ $p->stock }} in stock</option>@endforeach</select>
                </div>
                <div class="col-5"><label class="form-label fw-semibold">Change *</label><input type="number" name="quantity" class="form-control" value="{{ old('quantity') }}" required placeholder="+10 or -2"></div>
                <div class="col-7"><label class="form-label fw-semibold">Reason *</label><input name="reason" class="form-control" value="{{ old('reason') }}" required placeholder="Restock, damaged, stock count…"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
        </form>
    </div>
</div>
@endsection
