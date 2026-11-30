@extends('layouts.master')
@section('title', $product->exists ? 'Edit ' . $product->name : 'Add product')

@php
    $sel = fn ($rel, $field) => old($field, $product->exists ? $product->{$rel}->pluck('id')->all() : []);
    $chk = fn ($field) => old($field, $product->{$field}) ? 'checked' : '';
@endphp

@section('content')
@include('layouts.partials.hero', [
    'title' => $product->exists ? $product->name : 'Add a product',
    'subtitle' => $product->exists ? 'SKU ' . $product->sku . ' · last updated ' . $product->updated_at?->diffForHumans() : 'Fill in the details below. Fields marked * are required.',
    'icon' => 'ri-t-shirt-2-line',
    'back' => route('product.index'),
    'backLabel' => 'Products',
    'actions' => $product->exists ? '<a href="' . route('shop.show', $product) . '" target="_blank" class="cb-hero-btn"><i class="ri-external-link-line"></i> View in shop</a>' : '',
])

@if($product->exists && $product->trashed())
    <div class="cb-banner warning d-flex flex-wrap align-items-center gap-2">
        <i class="ri-archive-line"></i>
        <div class="flex-grow-1"><b>This product is archived.</b> It's hidden from the shop and the product list because it has past orders. Restore it to edit or sell it again.</div>
        <form method="POST" action="{{ route('product.restore', $product->id) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-warning"><i class="ri-arrow-go-back-line"></i> Restore product</button></form>
    </div>
@endif

<form method="POST" action="{{ $product->exists ? route('product.update', $product) : route('product.store') }}" enctype="multipart/form-data" id="productForm">
    @csrf
    @if($product->exists) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-information-line"></i> Basics</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Product name *</label>
                        <input name="product_name" class="form-control @error('product_name') is-invalid @enderror" value="{{ old('product_name', $product->name) }}" required maxlength="255">
                        @error('product_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" rows="7" class="form-control" placeholder="Materials, fit, size guide, care instructions…">{{ old('description', strip_tags((string) $product->description, '<b><strong><i><em><ul><ol><li><p><br>')) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-image-2-line"></i> Images</h5></div>
                <div class="cb-card-body">
                    <div class="row g-3 align-items-start">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Main image {{ $product->exists ? '' : '*' }}</label>
                            <label class="d-block border rounded-3 p-2 text-center" style="cursor:pointer;border-style:dashed!important">
                                <img id="thumbPreview" src="{{ $product->exists ? $product->image_url : asset('admin-theme/images/placeholder.svg') }}" class="img-fluid rounded-3" style="aspect-ratio:1;object-fit:cover;width:100%" alt="">
                                <span class="small text-muted d-block mt-2"><i class="ri-upload-2-line"></i> Click to {{ $product->exists ? 'replace' : 'upload' }}</span>
                                <input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" onchange="previewThumb(this)" {{ $product->exists ? '' : 'required' }}>
                            </label>
                            <div class="text-danger small mt-1" id="thumbError">@error('thumbnail'){{ $message }}@enderror</div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Gallery</label>
                            @if($product->exists && $product->images->count())
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    @foreach($product->images as $img)
                                        <label class="position-relative" title="Tick to remove">
                                            <img src="{{ product_image($img->path) }}" class="thumb-md" alt="">
                                            <span class="position-absolute top-0 end-0 m-1 bg-white rounded px-1"><input type="checkbox" class="form-check-input m-0" name="remove_images[]" value="{{ $img->id }}"></span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="small text-muted">Tick an image to remove it when you save.</p>
                            @endif
                            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="form-control" onchange="previewGallery(this)">
                            <div class="form-text">Up to 10 images · JPG, PNG, WebP or GIF · max {{ \App\Support\Uploads::maxLabel() }} each. Large photos are resized automatically. New images are added to the gallery.</div>
                            <div class="text-danger small mt-1" id="galleryError"></div>
                            <div id="galleryPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                            @error('images.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            @error('images')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            @error('upload')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-price-tag-3-line"></i> Pricing</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Regular price *</label>
                        <div class="input-group"><span class="input-group-text">{{ \App\Support\Store::symbol() }}</span>
                            <input type="number" step="0.01" min="0" name="price" id="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $product->base_price) }}" required>
                        </div>
                        @error('price')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Sale price</label>
                        <div class="input-group"><span class="input-group-text">{{ \App\Support\Store::symbol() }}</span>
                            <input type="number" step="0.01" min="0" name="sale_price" id="sale_price" class="form-control @error('sale_price') is-invalid @enderror" value="{{ old('sale_price', $product->sale_price) }}" placeholder="Leave blank if not on sale">
                        </div>
                        <div class="form-text" id="discountHint"></div>
                        @error('sale_price')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Cost price <i class="ri-lock-line text-muted" title="Never shown to customers"></i></label>
                        <div class="input-group"><span class="input-group-text">{{ \App\Support\Store::symbol() }}</span>
                            <input type="number" step="0.01" min="0" name="cost_price" class="form-control" value="{{ old('cost_price', $product->cost_price) }}">
                        </div>
                        <div class="form-text">Used for profit in reports.</div>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" name="on_sale" id="on_sale" value="1" {{ $chk('on_sale') }}>
                            <label class="form-check-label" for="on_sale">Show “Sale” badge in the shop</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-archive-line"></i> Inventory</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-md-4"><label class="form-label fw-semibold">SKU *</label><input name="sku" class="form-control @error('sku') is-invalid @enderror" value="{{ old('sku', $product->sku ?: 'LL-' . strtoupper(\Illuminate\Support\Str::random(6))) }}" required>@error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Barcode</label><input name="barcode" class="form-control" value="{{ old('barcode', $product->barcode) }}"></div>
                    <div class="col-md-2"><label class="form-label fw-semibold">In stock *</label><input type="number" min="0" name="stock" class="form-control @error('stock') is-invalid @enderror" value="{{ old('stock', $product->stock) }}" required></div>
                    <div class="col-md-2"><label class="form-label fw-semibold">Alert at</label><input type="number" min="0" name="stock_alert" class="form-control" value="{{ old('stock_alert', $product->stock_alert) }}"></div>
                    @if(!empty($movements) && $movements->count())
                        <div class="col-12">
                            <div class="small fw-semibold text-muted text-uppercase mb-2">Recent stock movements</div>
                            <div class="table-responsive"><table class="table table-sm mb-0">
                                @foreach($movements as $m)
                                    <tr><td class="small text-muted">{{ $m->created_at->format('d M Y H:i') }}</td><td class="small">{{ $m->reason }}</td><td class="small text-end {{ $m->quantity >= 0 ? 'text-success' : 'text-danger' }}">{{ $m->quantity >= 0 ? '+' : '' }}{{ $m->quantity }}</td><td class="small text-muted">{{ $m->user->name ?? 'System' }}</td></tr>
                                @endforeach
                            </table></div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-search-eye-line"></i> Search engine (optional)</h5></div>
                <div class="cb-card-body row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold">Meta title</label><input name="meta_title" class="form-control" value="{{ old('meta_title', $product->meta_tag_title) }}"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Meta keywords</label><input name="meta_tag_keywords" class="form-control" value="{{ old('meta_tag_keywords', $product->meta_tag_keywords) }}"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Meta description</label><textarea name="meta_tag_description" rows="2" class="form-control">{{ old('meta_tag_description', $product->meta_tag_description) }}</textarea></div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="cb-card position-sticky" style="top:90px;z-index:1">
                <div class="cb-card-header"><h5><i class="ri-eye-line"></i> Visibility</h5></div>
                <div class="cb-card-body">
                    <label class="form-label fw-semibold">Status *</label>
                    <select name="status" class="form-select mb-3">
                        <option value="published" @selected(strtolower(old('status', $product->status)) === 'published')>Published — visible in shop</option>
                        <option value="draft" @selected(strtolower(old('status', $product->status)) === 'draft')>Draft — hidden</option>
                    </select>
                    <div class="form-check form-switch mb-2"><input type="checkbox" class="form-check-input" name="is_featured" id="is_featured" value="1" {{ $chk('is_featured') }}><label class="form-check-label" for="is_featured">Featured on home page</label></div>
                    <div class="form-check form-switch mb-3"><input type="checkbox" class="form-check-input" name="is_new" id="is_new" value="1" {{ $chk('is_new') }}><label class="form-check-label" for="is_new">Mark as “New”</label></div>
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary btn-lg" name="after" value="edit"><i class="ri-save-3-line me-1"></i> {{ $product->exists ? 'Save changes' : 'Create product' }}</button>
                        @unless($product->exists)<button class="btn btn-soft-primary" name="after" value="new">Create &amp; add another</button>@endunless
                    </div>
                </div>
            </div>

            <div class="cb-card">
                <div class="cb-card-header"><h5><i class="ri-folders-line"></i> Organisation</h5></div>
                <div class="cb-card-body">
                    <label class="form-label fw-semibold">Categories *</label>
                    <div class="border rounded-3 p-2 mb-1 @error('category') border-danger @enderror" style="max-height:200px;overflow:auto">
                        @forelse($categories as $c)
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="category[]" value="{{ $c->id }}" id="cat{{ $c->id }}" @checked(in_array($c->id, $sel('categories', 'category')))><label class="form-check-label" for="cat{{ $c->id }}">{{ $c->name }}</label></div>
                        @empty
                            <p class="small text-muted mb-0">No categories yet. <a href="{{ route('category.index') }}">Create one</a>.</p>
                        @endforelse
                    </div>
                    @error('category')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

                    <label class="form-label fw-semibold mt-3">Brand</label>
                    <select name="brand[]" class="form-select" multiple size="3">
                        @foreach($brands as $b)<option value="{{ $b->id }}" @selected(in_array($b->id, $sel('brands', 'brand')))>{{ $b->name }}</option>@endforeach
                    </select>

                    <label class="form-label fw-semibold mt-3">Tags</label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($tags as $t)
                            <input type="checkbox" class="btn-check" name="selected_tag_ids[]" value="{{ $t->id }}" id="tag{{ $t->id }}" autocomplete="off" @checked(in_array($t->id, $sel('tags', 'selected_tag_ids')))>
                            <label class="btn btn-sm btn-outline-secondary rounded-pill" for="tag{{ $t->id }}">{{ $t->name }}</label>
                        @endforeach
                        @if($tags->isEmpty())<span class="small text-muted">No tags. <a href="{{ route('tag.index') }}">Add tags</a>.</span>@endif
                    </div>

                    <label class="form-label fw-semibold mt-3">Unit</label>
                    <select name="unit[]" class="form-select" multiple size="3">
                        @foreach($units as $u)<option value="{{ $u->id }}" @selected(in_array($u->id, $sel('units', 'unit')))>{{ $u->name }}</option>@endforeach
                    </select>

                    <label class="form-label fw-semibold mt-3">Store / warehouse</label>
                    <select name="warehouses[]" class="form-select" multiple size="3">
                        @foreach($stores as $s)<option value="{{ $s->id }}" @selected(in_array($s->id, $sel('warehouses', 'warehouses')))>{{ $s->name }}</option>@endforeach
                    </select>
                    <div class="form-text">Hold Ctrl / ⌘ to pick more than one.</div>

                    <div class="row g-2 mt-2">
                        <div class="col-6"><label class="form-label fw-semibold small">Tax %</label><input type="number" step="0.01" min="0" max="100" name="tax" class="form-control form-control-sm" value="{{ old('tax', $product->tax) }}"></div>
                        <div class="col-6"><label class="form-label fw-semibold small">VAT %</label><input type="number" step="0.01" min="0" max="100" name="vat_amount" class="form-control form-control-sm" value="{{ old('vat_amount', $product->vat_amount) }}"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
var UPLOAD_MAX = {{ \App\Support\Uploads::maxKilobytes() * 1024 }}, UPLOAD_MAX_LABEL = @json(\App\Support\Uploads::maxLabel()),
    POST_MAX = {{ \App\Support\Uploads::postMaxBytes() }}, UPLOAD_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
// Check photos in the browser first, so nobody waits for an upload that the server will refuse.
function badUpload(f) {
    if (UPLOAD_TYPES.indexOf(f.type) === -1) {
        return /hei[cf]/i.test(f.name + f.type)
            ? f.name + ' is an iPhone HEIC photo. Please convert it to JPG first (or set Camera → Formats → Most Compatible).'
            : f.name + ' is not a JPG, PNG, WebP or GIF image.';
    }
    if (f.size > UPLOAD_MAX) return f.name + ' is ' + (f.size / 1048576).toFixed(1) + ' MB — the limit is ' + UPLOAD_MAX_LABEL + ' per photo.';
    return null;
}
function previewThumb(input) {
    var err = document.getElementById('thumbError'); err.textContent = '';
    var f = input.files && input.files[0];
    if (!f) return;
    var bad = badUpload(f);
    if (bad) { err.textContent = bad; input.value = ''; return; }
    document.getElementById('thumbPreview').src = URL.createObjectURL(f);
}
function previewGallery(input) {
    var box = document.getElementById('galleryPreview'), err = document.getElementById('galleryError');
    box.innerHTML = ''; err.textContent = '';
    var files = Array.from(input.files || []), problems = files.map(badUpload).filter(Boolean);
    if (files.length > 10) problems.push('Please choose at most 10 photos at a time.');
    if (problems.length) { err.innerHTML = problems.join('<br>'); input.value = ''; return; }
    files.forEach(function (f) {
        var img = document.createElement('img'); img.src = URL.createObjectURL(f); img.className = 'thumb-md'; box.appendChild(img);
    });
}
document.getElementById('productForm').addEventListener('submit', function (e) {
    var total = 0;
    this.querySelectorAll('input[type=file]').forEach(function (i) { Array.from(i.files || []).forEach(function (f) { total += f.size; }); });
    if (POST_MAX && total > POST_MAX * 0.95) {
        e.preventDefault();
        document.getElementById('galleryError').textContent = 'These photos add up to ' + (total / 1048576).toFixed(1) + ' MB, more than the server accepts in one save (' + (POST_MAX / 1048576).toFixed(0) + ' MB). Save with fewer photos, then add the rest.';
        document.getElementById('galleryError').scrollIntoView({behavior: 'smooth', block: 'center'});
    }
});
(function () {
    var price = document.getElementById('price'), sale = document.getElementById('sale_price'), hint = document.getElementById('discountHint');
    function upd() {
        var p = parseFloat(price.value), s = parseFloat(sale.value);
        if (p > 0 && s > 0 && s < p) { hint.textContent = Math.round((1 - s / p) * 100) + '% off'; hint.className = 'form-text text-success'; }
        else if (s >= p && s > 0) { hint.textContent = 'Sale price must be lower than the regular price'; hint.className = 'form-text text-danger'; }
        else { hint.textContent = ''; }
    }
    price.addEventListener('input', upd); sale.addEventListener('input', upd); upd();
})();
</script>
@endpush
