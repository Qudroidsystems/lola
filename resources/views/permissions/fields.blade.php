<div class="row g-3">
    <div class="col-12"><label class="form-label fw-semibold">Permission name *</label><input name="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Refund orders"><div class="form-text">Start with a verb, like the others: View, Create, Update, Delete, Manage…</div></div>
    <div class="col-12"><label class="form-label fw-semibold">Group</label><input name="title" class="form-control" value="{{ old('title') }}" placeholder="e.g. Orders" list="permGroups"><datalist id="permGroups">@foreach(($groups ?? []) as $g)<option value="{{ $g }}">@endforeach</datalist></div>
</div>
