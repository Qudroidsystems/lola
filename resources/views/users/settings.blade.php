@extends('layouts.master')
@section('title', 'Profile Settings')
@section('content')
@include('users.partials.profile-head', ['heading' => 'Settings', 'tabs' => [
    'personalDetails' => ['ri-user-settings-line', 'Personal Details'],
    'security'        => ['ri-lock-password-line', 'Security'],
]])
@php $isMe = $user->id === auth()->id(); @endphp

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="ri-error-warning-line me-2"></i>
    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<div class="card">
    <div class="card-body">
        <div class="tab-content">

            <div class="tab-pane active" id="personalDetails" role="tabpanel">
                @include('users.partials.profile-avatar', ['uploadable' => true])
                <form action="{{ route('profile.update-info') }}" method="POST">
                    @csrf
                    <input type="hidden" name="id" value="{{ $user->id }}">
                    @php $nameParts = explode(' ', $user->name, 2); @endphp
                    <div class="row g-3">
                        <div class="col-12"><h5 class="mb-3 border-bottom pb-2">Personal Information</h5></div>
                        <div class="col-md-6">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="fname" class="form-control" value="{{ old('fname', $userbio?->firstname ?? $nameParts[0]) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="lname" class="form-control" value="{{ old('lname', $userbio?->lastname ?? ($nameParts[1] ?? '')) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Other Names</label>
                            <input type="text" name="oname" class="form-control" value="{{ old('oname', $userbio?->othernames) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $userbio?->phone ?? $user->phone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Select…</option>
                                @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('gender', $userbio?->gender) === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Marital Status</label>
                            <select name="maritalstatus" class="form-select">
                                <option value="">Select…</option>
                                @foreach(['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed'] as $v => $l)
                                <option value="{{ $v }}" @selected(old('maritalstatus', $userbio?->maritalstatus) === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nationality</label>
                            <input type="text" name="nationality" class="form-control" value="{{ old('nationality', $userbio?->nationality) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="dob" class="form-control" value="{{ old('dob', $userbio?->dob ? \Illuminate\Support\Carbon::parse($userbio->dob)->format('Y-m-d') : '') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="3">{{ old('address', $userbio?->address) }}</textarea>
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i> Update Personal Info</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="tab-pane" id="security" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6 mb-4">
                        <div class="card border h-100">
                            <div class="card-header bg-light"><h5 class="card-title mb-0"><i class="ri-mail-line me-2"></i>Update Email</h5></div>
                            <div class="card-body">
                                <form id="updateEmailForm">
                                    @csrf
                                    <input type="hidden" name="userid" value="{{ $user->id }}">
                                    <div class="mb-3"><label class="form-label">Current Email</label><input type="email" class="form-control" value="{{ $user->email }}" readonly id="currentEmail"></div>
                                    <div class="mb-3"><label class="form-label">New Email *</label><input type="email" name="emailaddress" class="form-control" required></div>
                                    <div class="mb-3"><label class="form-label">Confirm New Email *</label><input type="email" name="emailaddress_confirmation" class="form-control" required></div>
                                    @if($user->google_id)<div class="alert alert-warning small"><i class="ri-google-fill me-1"></i> This account signs in with Google. After changing the email, Google sign-in still works for the same Google account.</div>@endif
                                    <button type="submit" class="btn btn-primary"><span class="spinner-border spinner-border-sm d-none me-1"></span> Update Email</button>
                                </form>
                                <div id="emailMessage" class="mt-3"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-4">
                        <div class="card border h-100">
                            <div class="card-header bg-light"><h5 class="card-title mb-0"><i class="ri-lock-line me-2"></i>Change Password</h5></div>
                            <div class="card-body">
                                <form id="updatePasswordForm">
                                    @csrf
                                    <input type="hidden" name="userid" value="{{ $user->id }}">
                                    @if($isMe)
                                    <div class="mb-3"><label class="form-label">Current Password *</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
                                    @else
                                    <div class="alert alert-info small"><i class="ri-information-line me-1"></i> You are setting a new password for {{ $user->name }}. Let them know what it is.</div>
                                    @endif
                                    <div class="mb-3"><label class="form-label">New Password *</label><input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
                                    <div class="mb-3"><label class="form-label">Confirm Password *</label><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
                                    <div class="alert alert-info small"><i class="ri-information-line me-2"></i> Minimum 8 characters</div>
                                    <button type="submit" class="btn btn-primary"><span class="spinner-border spinner-border-sm d-none me-1"></span> Update Password</button>
                                </form>
                                <div id="passwordMessage" class="mt-3"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const USER_ID = {{ (int) $user->id }};
    const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

    function post(url, body) {
        return fetch(url, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json().catch(() => ({ success: false, message: 'Request failed (' + r.status + ')' })).then(d => {
                if (!r.ok && d.errors) d.message = Object.values(d.errors).flat().join(' ');
                if (!r.ok && d.success === undefined) d.success = false;
                return d;
            }));
    }
    function note(el, ok, msg) {
        el.innerHTML = `<div class="alert alert-${ok ? 'success' : 'danger'} alert-dismissible fade show"><i class="ri-${ok ? 'check' : 'error-warning'}-line me-2"></i>${esc(msg)}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
    }

    // Avatar upload
    document.getElementById('avatar')?.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        if (!window.lolaUpload.check(this)) return;
        const fd = new FormData(); fd.append('avatar', file); fd.append('id', USER_ID);
        Swal.fire({ title: 'Uploading...', html: 'Please wait while we upload the picture', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        post({!! json_encode(route('profile.update-avatar')) !!}, fd).then(data => {
            Swal.close();
            if (!data.success) { Swal.fire('Error!', data.message || 'Failed to upload picture', 'error'); return; }
            const box = document.getElementById('profileAvatarBox');
            box.innerHTML = '<img src="" alt="Profile" class="rounded-circle img-thumbnail" id="profilePreview" style="width:150px;height:150px;object-fit:cover;">';
            box.querySelector('img').src = data.avatar_url + '?t=' + Date.now();
            Swal.fire({ icon: 'success', title: 'Success!', text: data.message, timer: 2000, showConfirmButton: false });
        }).catch(() => { Swal.close(); Swal.fire('Error!', 'Network error occurred. Please try again.', 'error'); });
    });

    function bind(formId, url, msgId, onOk) {
        document.getElementById(formId)?.addEventListener('submit', function (e) {
            e.preventDefault();
            const form = this, btn = form.querySelector('button[type="submit"]'), spinner = btn.querySelector('.spinner-border'), msg = document.getElementById(msgId);
            btn.disabled = true; spinner?.classList.remove('d-none');
            post(url, new FormData(form)).then(data => {
                note(msg, !!data.success, data.message || (data.success ? 'Saved' : 'Something went wrong'));
                if (data.success) { onOk && onOk(form); form.reset(); Swal.fire({ icon: 'success', title: 'Success!', text: data.message, timer: 2000, showConfirmButton: false }); }
            }).catch(() => note(msg, false, 'Request failed. Please try again.'))
              .finally(() => { btn.disabled = false; spinner?.classList.add('d-none'); });
        });
    }
    bind('updateEmailForm', {!! json_encode(route('profile.update-email')) !!}, 'emailMessage', form => {
        document.getElementById('currentEmail').value = form.emailaddress.value;
    });
    bind('updatePasswordForm', {!! json_encode(route('profile.update-password')) !!}, 'passwordMessage');
})();
</script>
@endpush
