{{-- Shared add/edit modal. @include('layouts.partials.crud-modal', ['id' => 'tagModal', 'title' => 'Tag', 'action' => route('tag.store'), 'fields' => 'tag.fields', 'files' => false]) --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered {{ $size ?? '' }}">
        <div class="modal-content border-0">
            <form method="POST" action="{{ old('_action', $action) }}" @if(!empty($files)) enctype="multipart/form-data" @endif>
                @csrf
                <input type="hidden" name="_method" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_modal" value="{{ $id }}">
                <div class="modal-header bg-light p-3">
                    <h5 class="modal-title">{{ $title }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include($fields)
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="ri-save-3-line me-1"></i> Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
