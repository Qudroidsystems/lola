<div class="row g-3">
    <div class="col-12"><label class="form-label fw-semibold">Permission key *</label><input name="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. order-refund"><div class="form-text">lowercase-with-dashes. The part before the first dash is used as its group.</div></div>
    <div class="col-12"><label class="form-label fw-semibold">Group (optional)</label><input name="title" class="form-control" value="{{ old('title') }}" placeholder="e.g. orders"></div>
</div>
