@extends('layouts.master')
@section('title', 'Point of sale')

@push('styles')
<style>
    .pos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; max-height: calc(100vh - 330px); overflow: auto; padding: 2px; }
    .pos-item { border: 1px solid var(--cb-border); border-radius: 12px; background: var(--cb-surface); padding: 8px; text-align: left; cursor: pointer; transition: transform .12s, box-shadow .12s, border-color .12s; }
    .pos-item:hover { transform: translateY(-2px); box-shadow: var(--cb-shadow-hover); border-color: var(--cb-teal); }
    .pos-item img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 9px; background: var(--cb-surface-2); }
    .pos-item .n { font-size: 12.5px; font-weight: 600; margin-top: 6px; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .pos-cart { max-height: calc(100vh - 520px); min-height: 120px; overflow: auto; }
    .pos-line { display: flex; align-items: center; gap: 8px; padding: 8px 0; border-bottom: 1px dashed var(--cb-border); }
    .pos-line .qty { width: 64px; }
</style>
@endpush

@section('content')
@include('layouts.partials.hero', [
    'title' => 'Point of sale', 'icon' => 'ri-store-3-line',
    'subtitle' => 'Ring up in-store sales. Stock updates instantly and the sale counts in your reports.',
    'pills' => ['<i class="ri-calendar-check-line"></i> Today: ' . $todayStats['count'] . ' sales · ' . money($todayStats['total'])],
])

<div class="row g-3">
    <div class="col-xl-8">
        <div class="cb-card mb-0">
            <div class="cb-toolbar">
                <div class="cb-search"><i class="ri-search-line"></i><input type="search" id="posSearch" placeholder="Search name or SKU — or scan a barcode" autofocus></div>
                <select id="posCat" class="cb-select"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
            </div>
            <div class="cb-card-body">
                <div class="pos-grid" id="posGrid">
                    @forelse($products as $p)
                        <button type="button" class="pos-item" data-id="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $p->price }}" data-stock="{{ $p->stock }}" data-search="{{ strtolower($p->name . ' ' . $p->sku . ' ' . $p->barcode) }}" data-cats=",{{ $p->categories->pluck('id')->implode(',') }},">
                            <img src="{{ $p->image_url }}" alt="" loading="lazy">
                            <div class="n">{{ $p->name }}</div>
                            <div class="d-flex justify-content-between align-items-center mt-1"><span class="fw-bold small">{{ money($p->price) }}</span><span class="badge bg-light text-body">{{ $p->stock }}</span></div>
                        </button>
                    @empty
                        <div class="text-muted">No products in stock.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="cb-card mb-3">
            <div class="cb-card-header"><h5><i class="ri-shopping-cart-2-line"></i> Current sale</h5><button class="btn btn-sm btn-ghost-danger" id="posClear">Clear</button></div>
            <div class="cb-card-body">
                <div class="pos-cart" id="posCart"><p class="text-muted small text-center my-4" id="posEmpty">Tap a product to add it.</p></div>
                <div class="kv mt-2"><span>Subtotal</span><span class="money" id="posSub">{{ money(0) }}</span></div>
                <div class="kv"><span>Discount</span><span><input type="number" min="0" step="0.01" id="posDiscount" class="form-control form-control-sm text-end" style="width:110px" value="0"></span></div>
                @if(\App\Support\Store::taxRate() > 0)<div class="kv"><span>Tax ({{ \App\Support\Store::taxRate() }}%)</span><span class="money" id="posTax">{{ money(0) }}</span></div>@endif
                <div class="kv fs-5 fw-bold"><span class="text-body">Total</span><span class="money" id="posTotal">{{ money(0) }}</span></div>

                <div class="row g-2 mt-2">
                    <div class="col-6"><input id="posName" class="form-control form-control-sm" placeholder="Customer name"></div>
                    <div class="col-6"><input id="posPhone" class="form-control form-control-sm" placeholder="Phone"></div>
                </div>
                <div class="btn-group w-100 mt-3" role="group">
                    <input type="radio" class="btn-check" name="posChannel" id="chCash" value="cash" checked><label class="btn btn-outline-primary" for="chCash"><i class="ri-money-dollar-box-line"></i> Cash</label>
                    <input type="radio" class="btn-check" name="posChannel" id="chCard" value="card"><label class="btn btn-outline-primary" for="chCard"><i class="ri-bank-card-line"></i> Card</label>
                    <input type="radio" class="btn-check" name="posChannel" id="chTransfer" value="transfer"><label class="btn btn-outline-primary" for="chTransfer"><i class="ri-exchange-funds-line"></i> Transfer</label>
                </div>
                <button class="btn btn-success btn-lg w-100 mt-3" id="posCharge" disabled><i class="ri-check-double-line me-1"></i> Complete sale</button>
            </div>
        </div>
        <div class="cb-card mb-0">
            <div class="cb-card-header"><h5><i class="ri-history-line"></i> Recent sales</h5></div>
            <div class="cb-card-body">
                @forelse($recent as $o)
                    <div class="kv"><span><a href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a> · {{ $o->created_at->format('H:i') }}</span><span class="money fw-semibold">{{ money($o->total) }}</span></div>
                @empty
                    <p class="text-muted small mb-0">No POS sales yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var sym = Lola.currency, tax = {{ (float) \App\Support\Store::taxRate() }};
    var cart = {};
    var fmt = function (v) { return sym + Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var $ = function (id) { return document.getElementById(id); };

    function filter() {
        var q = $('posSearch').value.toLowerCase().trim(), c = $('posCat').value;
        document.querySelectorAll('.pos-item').forEach(function (b) {
            var ok = (!q || b.dataset.search.indexOf(q) > -1) && (!c || b.dataset.cats.indexOf(',' + c + ',') > -1);
            b.style.display = ok ? '' : 'none';
        });
    }
    $('posSearch').addEventListener('input', filter);
    $('posCat').addEventListener('change', filter);
    $('posSearch').addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        var visible = Array.from(document.querySelectorAll('.pos-item')).filter(function (b) { return b.style.display !== 'none'; });
        if (visible.length === 1) { add(visible[0]); this.value = ''; filter(); }
    });

    function add(btn) {
        var id = btn.dataset.id, stock = +btn.dataset.stock;
        var line = cart[id] || { id: id, name: btn.dataset.name, price: +btn.dataset.price, stock: stock, qty: 0 };
        if (line.qty >= stock) { Lola.toast('warning', 'Only ' + stock + ' in stock'); return; }
        line.qty++; cart[id] = line; render();
    }
    document.querySelectorAll('.pos-item').forEach(function (b) { b.addEventListener('click', function () { add(b); }); });

    function render() {
        var box = $('posCart'), ids = Object.keys(cart), sub = 0;
        box.innerHTML = ids.length ? '' : '<p class="text-muted small text-center my-4">Tap a product to add it.</p>';
        ids.forEach(function (id) {
            var l = cart[id]; sub += l.price * l.qty;
            var row = document.createElement('div'); row.className = 'pos-line';
            row.innerHTML = '<div class="flex-grow-1 min-w-0"><div class="fw-medium text-truncate small"></div><div class="text-muted small">' + fmt(l.price) + '</div></div>' +
                '<input type="number" min="1" max="' + l.stock + '" class="form-control form-control-sm qty" value="' + l.qty + '">' +
                '<span class="money small fw-semibold" style="min-width:80px;text-align:right">' + fmt(l.price * l.qty) + '</span>' +
                '<button class="btn btn-sm btn-ghost-danger px-2" aria-label="Remove"><i class="ri-close-line"></i></button>';
            row.querySelector('.fw-medium').textContent = l.name;
            row.querySelector('input').addEventListener('change', function () {
                var v = Math.max(1, Math.min(l.stock, parseInt(this.value, 10) || 1)); l.qty = v; render();
            });
            row.querySelector('button').addEventListener('click', function () { delete cart[id]; render(); });
            box.appendChild(row);
        });
        var disc = Math.min(Math.max(parseFloat($('posDiscount').value) || 0, 0), sub);
        var t = Math.round((sub - disc) * tax) / 100;
        $('posSub').textContent = fmt(sub);
        if ($('posTax')) $('posTax').textContent = fmt(t);
        $('posTotal').textContent = fmt(sub - disc + t);
        $('posCharge').disabled = !ids.length;
    }
    $('posDiscount').addEventListener('input', render);
    $('posClear').addEventListener('click', function () { cart = {}; render(); });

    $('posCharge').addEventListener('click', function () {
        var btn = this;
        Lola.confirm({ title: 'Complete sale for ' + $('posTotal').textContent + '?', icon: 'question', confirmButtonColor: '#16a34a', confirmButtonText: 'Complete sale' }).then(function (ok) {
            if (!ok) return;
            btn.disabled = true;
            Lola.request('{{ route('pos.store') }}', 'POST', {
                items: Object.values(cart).map(function (l) { return { product_id: l.id, quantity: l.qty }; }),
                name: $('posName').value, phone: $('posPhone').value,
                channel: document.querySelector('input[name=posChannel]:checked').value,
                discount: parseFloat($('posDiscount').value) || 0
            }).then(function (d) {
                Swal.fire({ icon: 'success', title: 'Sale recorded', text: d.message, showCancelButton: true, confirmButtonText: 'Print receipt', cancelButtonText: 'New sale' })
                    .then(function (r) { if (r.isConfirmed) window.open(d.receipt_url, '_blank'); location.reload(); });
            }).catch(function (e) { btn.disabled = false; Lola.toast('error', e.message); });
        });
    });
})();
</script>
@endpush
