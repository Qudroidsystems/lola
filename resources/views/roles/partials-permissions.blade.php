{{-- Grouped permission checkboxes. Needs $permissions (grouped) and $checked (array of ids). --}}
<div class="row g-3">
    @foreach($permissions as $group => $perms)
        <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold text-capitalize">{{ str_replace(['_', '-'], ' ', $group) }}</span>
                    <button type="button" class="btn btn-link btn-sm p-0" onclick="this.closest('.border').querySelectorAll('input[type=checkbox]').forEach(function(c){c.checked=true})">All</button>
                </div>
                @foreach($perms as $p)
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="permission[]" value="{{ $p->id }}" id="{{ $prefix ?? 'p' }}{{ $p->id }}" @checked(in_array($p->id, $checked))><label class="form-check-label small" for="{{ $prefix ?? 'p' }}{{ $p->id }}">{{ $p->name }}</label></div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
