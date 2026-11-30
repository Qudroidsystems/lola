<div class="text-center mb-5">
    <div class="position-relative d-inline-block">
        <div class="avatar-xxl" id="profileAvatarBox">
            @if($user->avatar_url)
                <img src="{{ $user->avatar_url }}" alt="Profile" class="rounded-circle img-thumbnail" id="profilePreview" style="width:150px;height:150px;object-fit:cover;">
            @else
                <div class="avatar-title rounded-circle bg-light text-primary fs-1" style="width:150px;height:150px;line-height:150px;" id="profilePreview">{{ $user->initials }}</div>
            @endif
        </div>
        @if(!empty($uploadable))
        <label for="avatar" class="position-absolute bottom-0 end-0 btn btn-sm btn-icon btn-primary rounded-circle" title="Change picture">
            <i class="ri-camera-line fs-16"></i>
            <input type="file" id="avatar" name="avatar" class="d-none" accept="image/jpeg,image/png,image/webp,image/gif">
        </label>
        @endif
    </div>
    <h4 class="mt-3 mb-1">{{ $user->name }}</h4>
    <p class="text-muted mb-0">{{ $user->email }}</p>
    <div class="mt-2">
        @forelse($user->roles as $role)
            <span class="badge bg-{{ role_color($role->badge) }}-subtle text-{{ role_color($role->badge) }} me-1">{{ $role->name }}</span>
        @empty
            <span class="badge bg-light text-muted">No role</span>
        @endforelse
    </div>
</div>
