<div class="row g-3">
    <div class="col-12"><label class="form-label fw-semibold">Variant name *</label><input name="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Size, Colour, Metal"></div>
    <div class="col-12"><label class="form-label fw-semibold">Options</label><input name="values" class="form-control" value="{{ old('values') }}" placeholder="Comma separated, e.g. S, M, L, XL"><div class="form-text">Removing an option here deletes it.</div></div>
</div>
