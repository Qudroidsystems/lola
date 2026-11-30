<div class="row g-3">
    <div class="col-8"><label class="form-label fw-semibold">Name *</label><input name="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Piece, Pair, Set"></div>
    <div class="col-4"><label class="form-label fw-semibold">Short</label><input name="abbreviation" class="form-control" value="{{ old('abbreviation') }}" maxlength="20" placeholder="pcs"></div>
    <div class="col-12"><label class="form-label fw-semibold">Description</label><input name="description" class="form-control" value="{{ old('description') }}" maxlength="255"></div>
</div>
