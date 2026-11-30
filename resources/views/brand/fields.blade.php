<div class="row g-3">
    <div class="col-12"><label class="form-label fw-semibold">Brand name *</label><input name="name" class="form-control" value="{{ old('name') }}" required maxlength="120"></div>
    <div class="col-12"><label class="form-label fw-semibold">Slug</label><input name="slug" class="form-control" value="{{ old('slug') }}" placeholder="Generated from the name if left blank"></div>
    <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea></div>
</div>
