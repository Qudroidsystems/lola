<div class="row g-3">
    <div class="col-md-4 text-center">
        <label class="d-block" style="cursor:pointer">
            <img data-preview data-default="{{ asset('admin-theme/images/placeholder.svg') }}" src="{{ asset('admin-theme/images/placeholder.svg') }}" class="img-fluid rounded-3 border" style="aspect-ratio:1;object-fit:cover;width:100%" alt="">
            <span class="small text-muted d-block mt-1"><i class="ri-upload-2-line"></i> Cover image</span>
            <span class="small text-muted d-block">JPG, PNG or WebP · max {{ \App\Support\Uploads::maxLabel() }}</span>
            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none" onchange="if (window.lolaUpload.check(this)) this.closest('label').querySelector('img').src = URL.createObjectURL(this.files[0])">
        </label>
    </div>
    <div class="col-md-8">
        <label class="form-label fw-semibold">Name *</label>
        <input name="name" class="form-control mb-2" value="{{ old('name') }}" required maxlength="120">
        <label class="form-label fw-semibold">Status *</label>
        <select name="status" class="form-select mb-2"><option value="published">Published</option><option value="unpublished">Hidden</option></select>
        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="cat_featured"><label class="form-check-label" for="cat_featured">Feature on home page</label></div>
    </div>
    <div class="col-12"><label class="form-label fw-semibold">Short description</label><textarea name="description" rows="2" class="form-control" maxlength="250">{{ old('description') }}</textarea></div>
    <div class="col-12"><label class="form-label fw-semibold">Meta title</label><input name="meta_tag_title" class="form-control" value="{{ old('meta_tag_title') }}"></div>
</div>
