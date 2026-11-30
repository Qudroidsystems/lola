<div class="row g-3">
    <div class="col-12"><label class="form-label fw-semibold">Store / warehouse name *</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
    <div class="col-12"><label class="form-label fw-semibold">Location</label><input name="location" class="form-control" value="{{ old('location') }}" placeholder="Address or area"></div>
    <div class="col-6"><label class="form-label fw-semibold">Capacity</label><input type="number" min="0" name="capacity" class="form-control" value="{{ old('capacity', 0) }}"></div>
    <div class="col-6"><label class="form-label fw-semibold">Status *</label>
        <select name="status" class="form-select"><option value="Active" @selected(old('status', 'Active') === 'Active')>Active</option><option value="Inactive" @selected(old('status') === 'Inactive')>Inactive</option></select>
    </div>
</div>
