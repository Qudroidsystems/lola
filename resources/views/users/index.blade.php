@extends('layouts.master')
@section('title', 'User Management')

@push('styles')
<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap');

:root {
    --u-primary:    #1e3a5f;
    --u-accent:     #2563eb;
    --u-indigo:     #4f46e5;
    --u-success:    #16a34a;
    --u-warning:    #d97706;
    --u-danger:     #dc2626;
    --u-muted:      #6b7280;
    --u-border:     #e2e8f0;
    --u-bg:         #f8fafc;
    --u-surface:    #ffffff;
    --u-radius:     12px;
    --u-shadow:     0 2px 8px rgba(0,0,0,.07);
    --u-shadow-lg:  0 8px 32px rgba(0,0,0,.12);
}

*, *::before, *::after { box-sizing: border-box; }


/* ── Keyframes ── */
@keyframes fadeInUp   { from { opacity:0; transform:translateY(18px); } to { opacity:1; transform:translateY(0); } }
@keyframes fadeInDown { from { opacity:0; transform:translateY(-14px);} to { opacity:1; transform:translateY(0); } }
@keyframes slideRight { from { opacity:0; transform:translateX(-20px);} to { opacity:1; transform:translateX(0); } }
@keyframes scaleIn    { from { opacity:0; transform:scale(.92);       } to { opacity:1; transform:scale(1);    } }
@keyframes pulse      { 0%,100%{transform:scale(1);}50%{transform:scale(1.05);} }
@keyframes shimmer    { from{background-position:-200% 0;} to{background-position:200% 0;} }
@keyframes rowIn      { from{opacity:0;transform:translateX(-8px);}to{opacity:1;transform:translateX(0);} }
@keyframes badgePop   { 0%{transform:scale(0.5);}70%{transform:scale(1.15);}100%{transform:scale(1);} }

/* ── Hero ── */
.u-hero {
    background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 55%, #4f46e5 100%);
    border-radius: var(--u-radius);
    padding: 28px 32px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
    animation: fadeInDown .5s ease both;
}
.u-hero::before {
    content:''; position:absolute; top:-70px; right:-70px;
    width:240px; height:240px;
    background:rgba(255,255,255,.06); border-radius:50%;
    animation: pulse 6s ease-in-out infinite;
}
.u-hero::after {
    content:''; position:absolute; bottom:-50px; right:140px;
    width:150px; height:150px;
    background:rgba(255,255,255,.04); border-radius:50%;
}
.u-hero h1 { font-size:22px; font-weight:800; color:#fff; margin:0 0 6px; position:relative; letter-spacing:-.3px; }
.u-hero p  { font-size:13px; color:rgba(255,255,255,.75); margin:0; position:relative; }

/* ── Stat cards ── */
.stat-card {
    background: var(--u-surface);
    border: 1px solid var(--u-border);
    border-radius: var(--u-radius);
    padding: 18px 20px;
    transition: transform .2s, box-shadow .2s;
    animation: fadeInUp .5s ease both;
    position: relative;
    overflow: hidden;
}
.stat-card::before {
    content:''; position:absolute; bottom:0; left:0; right:0; height:3px;
    border-radius:0 0 var(--u-radius) var(--u-radius);
    background: linear-gradient(90deg, var(--u-accent), var(--u-indigo));
    transform: scaleX(0); transform-origin: left;
    transition: transform .3s ease;
}
.stat-card:hover { transform:translateY(-3px); box-shadow:var(--u-shadow-lg); }
.stat-card:hover::before { transform: scaleX(1); }
.stat-card .stat-value { font-size:28px; font-weight:800; color:var(--u-primary); line-height:1; }
.stat-card .stat-label { font-size:12px; color:var(--u-muted); margin-top:5px; font-weight:500; }
.stat-card .stat-icon  { font-size:34px; opacity:.1; float:right; margin-top:-6px; }

/* ── Filter area ── */
.u-filter-card {
    background: var(--u-surface);
    border: 1px solid var(--u-border);
    border-top: 3px solid var(--u-accent);
    border-radius: var(--u-radius);
    padding: 16px 20px;
    animation: fadeInUp .5s .1s ease both;
}
.u-input {
    border: 1.5px solid var(--u-border);
    border-radius: 9px;
    padding: 9px 14px;
    font-size: 13px;
    font-family: inherit;
    transition: border-color .2s, box-shadow .2s;
    width: 100%;
    background: #fff;
}
.u-input:focus { border-color:var(--u-accent); outline:none; box-shadow:0 0 0 3px rgba(37,99,235,.1); }
.u-input-icon-wrap { position:relative; }
.u-input-icon { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:13px; pointer-events:none; }
.u-input-icon-wrap .u-input { padding-left: 34px; }

/* ── Table card ── */
.u-table-card {
    background: var(--u-surface);
    border: 1px solid var(--u-border);
    border-radius: var(--u-radius);
    overflow: hidden;
    box-shadow: var(--u-shadow);
    animation: fadeInUp .5s .15s ease both;
}
.u-table-card .card-header {
    background: var(--u-surface);
    border-bottom: 1px solid var(--u-border);
    padding: 14px 20px;
}
.u-table thead th {
    background: var(--u-primary);
    color: #fff;
    padding: 12px 16px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    white-space: nowrap;
    border: none;
}
.u-table tbody td {
    padding: 11px 16px;
    vertical-align: middle;
    border-bottom: 1px solid var(--u-border);
    font-size: 13px;
    transition: background .12s;
}
.u-table tbody tr {
    animation: rowIn .3s ease both;
}
.u-table tbody tr:hover td { background: #f0f9ff; }
.u-table tbody tr:last-child td { border-bottom: none; }

/* ── Avatar ── */
.u-avatar {
    width: 40px; height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 14px; font-weight: 700; color: #fff;
    border: 2px solid var(--u-border);
    flex-shrink: 0;
    transition: transform .2s;
}
.u-avatar:hover { transform: scale(1.1); }

/* ── Role badges ── */
.u-role-pill {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 10px; border-radius: 20px;
    font-size: 11px; font-weight: 600;
    animation: badgePop .3s ease;
}
.u-role-pill.student  { background:#dbeafe; color:#1e40af; border:1px solid #bfdbfe; }
.u-role-pill.admin    { background:#fce7f3; color:#9d174d; border:1px solid #fbcfe8; }
.u-role-pill.teacher  { background:#d1fae5; color:#065f46; border:1px solid #a7f3d0; }
.u-role-pill.staff    { background:#fef3c7; color:#92400e; border:1px solid #fde68a; }
.u-role-pill.default  { background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; }

/* ── Action buttons ── */
.u-action-btn {
    width: 30px; height: 30px;
    border-radius: 7px;
    display: inline-flex; align-items: center; justify-content: center;
    border: none; cursor: pointer;
    font-size: 13px;
    transition: transform .15s, box-shadow .15s;
    text-decoration: none;
}
.u-action-btn:hover { transform: translateY(-1px); box-shadow: 0 3px 10px rgba(0,0,0,.15); }
.u-action-btn.view   { background:#eff6ff; color:#2563eb; }
.u-action-btn.edit   { background:#f0fdf4; color:#16a34a; }
.u-action-btn.key    { background:#fffbeb; color:#d97706; }
.u-action-btn.del    { background:#fef2f2; color:#dc2626; }

/* ── Top buttons ── */
.u-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 18px; border-radius: 9px;
    font-size: 13px; font-weight: 600;
    border: none; cursor: pointer;
    transition: transform .15s, box-shadow .15s, opacity .15s;
    text-decoration: none;
}
.u-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(0,0,0,.15); opacity: .92; }
.u-btn.primary  { background:linear-gradient(135deg,var(--u-accent),var(--u-indigo)); color:#fff; }
.u-btn.success  { background:linear-gradient(135deg,#16a34a,#15803d); color:#fff; }
.u-btn.warning  { background:linear-gradient(135deg,#d97706,#b45309); color:#fff; }
.u-btn.danger   { background:var(--u-danger); color:#fff; }
.u-btn.ghost    { background:#fff; color:var(--u-primary); border:1.5px solid var(--u-border); }

/* ── Modal redesign ── */
.u-modal .modal-content {
    border: none;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: var(--u-shadow-lg);
    animation: scaleIn .25s ease;
}
.u-modal-hero {
    background: linear-gradient(135deg, #1e3a5f 0%, #2563eb 60%, #4f46e5 100%);
    padding: 22px 28px;
    position: relative; overflow: hidden;
}
.u-modal-hero::before {
    content:''; position:absolute; top:-40px; right:-40px;
    width:140px; height:140px;
    background:rgba(255,255,255,.07); border-radius:50%;
}
.u-modal-hero h5 { color:#fff; font-weight:700; font-size:16px; margin:0; position:relative; }
.u-modal-hero p  { color:rgba(255,255,255,.72); font-size:12px; margin:4px 0 0; position:relative; }
.u-modal-hero .btn-close { position:absolute; top:18px; right:20px; filter:invert(1); opacity:.8; }
.u-modal-body { padding: 22px 24px; background: var(--u-bg); }
.u-modal-footer { padding: 14px 24px; background: var(--u-surface); border-top:1px solid var(--u-border); }

.u-form-label {
    font-size: 11.5px; font-weight: 700; color: var(--u-muted);
    text-transform: uppercase; letter-spacing: .4px;
    display: block; margin-bottom: 5px;
}
.u-form-input {
    width: 100%;
    border: 1.5px solid var(--u-border);
    border-radius: 9px;
    padding: 10px 14px;
    font-size: 13px;
    font-family: inherit;
    background: #fff;
    transition: border-color .2s, box-shadow .2s;
}
.u-form-input:focus { border-color: var(--u-accent); outline:none; box-shadow:0 0 0 3px rgba(37,99,235,.1); }

/* ── Empty state ── */
.u-empty {
    text-align:center; padding:48px 24px; color: var(--u-muted);
}
.u-empty i { font-size:3rem; display:block; margin-bottom:12px; opacity:.3; }

/* ── Loading shimmer ── */
.shimmer {
    background: linear-gradient(90deg,#f0f0f0 25%,#e0e0e0 50%,#f0f0f0 75%);
    background-size: 200% 100%;
    animation: shimmer 1.5s infinite;
    border-radius: 6px;
    height: 16px;
}

/* ── Chart card ── */
.u-chart-card {
    background: var(--u-surface);
    border: 1px solid var(--u-border);
    border-radius: var(--u-radius);
    overflow: hidden;
    box-shadow: var(--u-shadow);
    animation: fadeInUp .5s .05s ease both;
    margin-bottom: 24px;
}
.u-chart-card .chart-header {
    padding: 14px 20px;
    background: var(--u-surface);
    border-bottom: 1px solid var(--u-border);
    font-weight: 700; font-size: 14px; color: var(--u-primary);
    display: flex; align-items: center; gap: 8px;
}

/* ── Stagger animation for rows ── */
.u-table tbody tr:nth-child(1)  { animation-delay: .03s; }
.u-table tbody tr:nth-child(2)  { animation-delay: .06s; }
.u-table tbody tr:nth-child(3)  { animation-delay: .09s; }
.u-table tbody tr:nth-child(4)  { animation-delay: .12s; }
.u-table tbody tr:nth-child(5)  { animation-delay: .15s; }
.u-table tbody tr:nth-child(6)  { animation-delay: .18s; }
.u-table tbody tr:nth-child(7)  { animation-delay: .21s; }
.u-table tbody tr:nth-child(8)  { animation-delay: .24s; }
.u-table tbody tr:nth-child(9)  { animation-delay: .27s; }
.u-table tbody tr:nth-child(10) { animation-delay: .30s; }

/* ── Pagination ── */
.u-pagination {
    display: flex; align-items: center; gap: 4px; flex-wrap: wrap;
}
.u-page-btn {
    min-width: 32px; height: 32px;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 7px; border: 1.5px solid var(--u-border);
    background: #fff; color: var(--u-primary);
    font-size: 12px; font-weight: 600; cursor: pointer;
    transition: all .15s;
    text-decoration: none;
}
.u-page-btn:hover, .u-page-btn.active { background: var(--u-accent); color:#fff; border-color:var(--u-accent); }

</style>
<style>
/* lola: dark-mode friendly surfaces + status pills */
[data-bs-theme=dark] { --u-surface:#1e2432; --u-bg:#171c27; --u-border:#2b3446; --u-primary:#e2e8f0; }
[data-bs-theme=dark] .u-input, [data-bs-theme=dark] .u-form-input { background:#141925; color:#e2e8f0; }
[data-bs-theme=dark] .u-table tbody tr:hover td { background:#202a3b; }
.u-status { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:700; padding:3px 9px; border-radius:20px; }
.u-status.on  { background:#dcfce7; color:#15803d; }
.u-status.off { background:#fee2e2; color:#b91c1c; }
.u-avatar img { width:100%; height:100%; border-radius:50%; object-fit:cover; }
.u-role-pill.c-primary{background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe}
.u-role-pill.c-success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0}
.u-role-pill.c-info{background:#ede9fe;color:#5b21b6;border:1px solid #ddd6fe}
.u-role-pill.c-warning{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.u-role-pill.c-danger{background:#fce7f3;color:#9d174d;border:1px solid #fbcfe8}
.u-role-pill.c-dark{background:#e2e8f0;color:#0f172a;border:1px solid #cbd5e1}
.u-role-pill.c-secondary{background:#f1f5f9;color:#475569;border:1px solid #e2e8f0}
</style>
@endpush

@section('content')
    <div class="row mb-1">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb m-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('users.index') }}" style="color:var(--u-accent)">User Management</a></li>
                    <li class="breadcrumb-item active text-muted">Users</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="u-hero">
        <div class="row align-items-center">
            <div class="col">
                <h1><i class="ri-team-line me-2"></i>User Management</h1>
                <p>Manage staff accounts and what each person can do in the admin. Shoppers are under Customers.</p>
            </div>
            <div class="col-auto d-none d-md-flex gap-2">
                @can('Create user')
                <button type="button" class="u-btn primary" id="openAddUserModalBtn"><i class="bi bi-plus-circle"></i> Add User</button>
                <button type="button" class="u-btn ghost" data-bs-toggle="modal" data-bs-target="#generateStaffTemplateModal"><i class="bi bi-file-earmark-spreadsheet"></i> Staff Template</button>
                <button type="button" class="u-btn success" data-bs-toggle="modal" data-bs-target="#importStaffModal"><i class="bi bi-upload"></i> Import Staff</button>
                @endcan
                @can('View role')
                <a href="{{ route('roles.index') }}" class="u-btn ghost"><i class="bi bi-shield-lock"></i> Roles</a>
                @endcan
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="ri-group-line"></i></div>
                <div class="stat-value">{{ $data->count() }}</div>
                <div class="stat-label">Total Staff</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="ri-user-follow-line"></i></div>
                <div class="stat-value" style="color:var(--u-success)">{{ $active }}</div>
                <div class="stat-label">Active accounts</div>
            </div>
        </div>
        @foreach(array_slice($role_counts, 0, 2, true) as $roleName => $count)
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="ri-shield-user-line"></i></div>
                <div class="stat-value" style="color:var(--u-accent)">{{ $count }}</div>
                <div class="stat-label">{{ $roleName }}</div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="u-chart-card">
        <div class="chart-header">
            <i class="ri-bar-chart-2-line" style="color:var(--u-accent)"></i>
            Users by Role
            @if($neverSignedIn)<span class="ms-auto small text-muted fw-normal">{{ $neverSignedIn }} never signed in</span>@endif
        </div>
        <div class="p-4"><canvas id="usersByRoleChart" height="80"></canvas></div>
    </div>

    <div class="u-filter-card mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="u-form-label">Search</label>
                <div class="u-input-icon-wrap">
                    <i class="bi bi-search u-input-icon"></i>
                    <input type="text" id="liveSearch" class="u-input" placeholder="Name, email…">
                </div>
            </div>
            <div class="col-md-3">
                <label class="u-form-label">Role</label>
                <select id="roleFilter" class="u-input">
                    <option value="">All Roles</option>
                    @foreach (array_keys($role_counts) as $roleName)
                    <option value="{{ strtolower($roleName) }}">{{ $roleName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="u-form-label">Status</label>
                <select id="statusFilter" class="u-input">
                    <option value="">Any status</option>
                    <option value="active">Active</option>
                    <option value="disabled">Disabled</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="button" class="u-btn ghost w-100" id="clearFilters"><i class="bi bi-x-circle"></i> Clear</button>
            </div>
        </div>
    </div>

    <div class="u-table-card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <div class="fw-bold" style="color:var(--u-primary);font-size:14px;">
                <i class="ri-list-check me-2" style="color:var(--u-accent)"></i>Users
                <span id="userCountBadge" class="badge ms-2" style="background:var(--u-accent);font-size:11px;font-weight:600;">{{ $data->count() }}</span>
            </div>
            <div class="d-flex gap-2 align-items-center">
                @can('Delete user')
                <button class="u-btn danger d-none" id="remove-actions" onclick="deleteMultiple()"><i class="ri-delete-bin-2-line"></i> Delete Selected</button>
                @endcan
                @can('Create user')
                <button type="button" class="u-btn primary d-md-none" id="openAddUserModalBtnMobile"><i class="bi bi-plus-circle"></i></button>
                @endcan
            </div>
        </div>

        <div class="table-responsive">
            <table class="table u-table mb-0" id="usersTable">
                <thead>
                    <tr>
                        <th width="40"><input type="checkbox" id="checkAll" style="cursor:pointer;"></th>
                        <th width="50"></th>
                        <th class="sortable" data-key="name">Name <i class="bi bi-chevron-expand ms-1 opacity-50"></i></th>
                        <th class="sortable" data-key="email">Email <i class="bi bi-chevron-expand ms-1 opacity-50"></i></th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="sortable" data-key="login">Last sign in <i class="bi bi-chevron-expand ms-1 opacity-50"></i></th>
                        <th class="sortable" data-key="date">Registered <i class="bi bi-chevron-expand ms-1 opacity-50"></i></th>
                        <th width="130">Actions</th>
                    </tr>
                </thead>
                <tbody id="usersTableBody">
                    @forelse ($data as $key => $user)
                    @php
                        $roleNames = $user->getRoleNames();
                        $avatarColors = ['#667eea','#f093fb','#4facfe','#43e97b','#fa709a','#30cfd0'];
                        $isMe = $user->id === auth()->id();
                        $locked = $user->isSuperAdmin() && !auth()->user()->isSuperAdmin();
                    @endphp
                    <tr data-id="{{ $user->id }}"
                        data-name="{{ strtolower($user->name) }}"
                        data-email="{{ strtolower($user->email) }}"
                        data-roles="{{ strtolower($roleNames->implode(',')) }}"
                        data-status="{{ ($user->is_active ?? true) ? 'active' : 'disabled' }}"
                        data-login="{{ $user->last_login_at ? \Illuminate\Support\Carbon::parse($user->last_login_at)->format('Y-m-d H:i') : '' }}"
                        data-date="{{ $user->created_at?->format('Y-m-d') }}">
                        <td>
                            @unless($isMe || $locked)
                            <input type="checkbox" class="row-check" style="accent-color:var(--u-accent);cursor:pointer;">
                            @endunless
                        </td>
                        <td>
                            <div class="u-avatar" style="background:linear-gradient(135deg,{{ $avatarColors[$key % 6] }} 0%,{{ $avatarColors[($key + 2) % 6] }} 100%)">
                                @if($user->avatar_url)<img src="{{ $user->avatar_url }}" alt="">@else{{ $user->initials }}@endif
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold" style="color:var(--u-primary)">
                                <a href="{{ route('users.show', $user->id) }}" style="color:inherit;text-decoration:none;">{{ $user->name }}</a>
                                @if($isMe)<span class="badge bg-light text-dark ms-1">You</span>@endif
                            </div>
                            @if($user->phone)<div class="small text-muted">{{ $user->phone }}</div>@endif
                        </td>
                        <td><span class="text-muted small">{{ $user->email }}</span></td>
                        <td>
                            @forelse($user->roles as $r)
                                <span class="u-role-pill c-{{ role_color($r->badge) }}"><i class="bi bi-shield-check"></i>{{ $r->name }}</span>
                            @empty
                                <span class="u-role-pill default"><i class="bi bi-dash"></i>No Role</span>
                            @endforelse
                        </td>
                        <td>
                            @if($user->is_active ?? true)<span class="u-status on"><i class="bi bi-circle-fill" style="font-size:6px"></i>Active</span>
                            @else<span class="u-status off"><i class="bi bi-circle-fill" style="font-size:6px"></i>Disabled</span>@endif
                        </td>
                        <td class="text-muted small">{{ $user->last_login_at ? \Illuminate\Support\Carbon::parse($user->last_login_at)->diffForHumans() : 'Never' }}</td>
                        <td class="text-muted small">{{ $user->created_at?->format('d M Y') }}</td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('users.show', $user->id) }}" class="u-action-btn view" title="View"><i class="ph-eye"></i></a>
                                @can('Update user')
                                @unless($locked)
                                <button type="button" class="u-action-btn edit edit-item-btn" title="Edit"
                                    data-id="{{ $user->id }}" data-name="{{ $user->name }}" data-email="{{ $user->email }}"
                                    data-phone="{{ $user->phone }}" data-active="{{ ($user->is_active ?? true) ? 1 : 0 }}"
                                    data-self="{{ $isMe ? 1 : 0 }}" data-roles="{{ $roleNames->implode(',') }}">
                                    <i class="ph-pencil"></i>
                                </button>
                                <a href="{{ route('users.settings', $user->id) }}" class="u-action-btn key" title="Profile settings"><i class="bi bi-gear-fill"></i></a>
                                @endunless
                                @endcan
                                @can('Delete user')
                                @unless($isMe || $locked)
                                <button type="button" class="u-action-btn del remove-item-btn" title="Delete" data-id="{{ $user->id }}" data-name="{{ $user->name }}"><i class="ph-trash"></i></button>
                                @endunless
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr id="emptyRow"><td colspan="9"><div class="u-empty"><i class="ri-user-line"></i>No staff users yet</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex align-items-center justify-content-between px-4 py-3 border-top" style="background:var(--u-bg);">
            <div class="text-muted small">
                Showing <span id="showingCount" class="fw-semibold">{{ $data->count() }}</span>
                of <span id="totalCount" class="fw-semibold">{{ $data->count() }}</span> users
            </div>
        </div>
    </div>

    {{-- ADD USER MODAL --}}
    <div id="showModal" class="modal fade u-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="u-modal-hero">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5><i class="bi bi-person-plus me-2"></i>Add New User</h5>
                    <p>Create a staff account with role-based access</p>
                </div>
                <form id="add-user-form" autocomplete="off">
                    <div class="u-modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="u-form-label">Full Name</label>
                                <input type="text" id="name" class="u-form-input" placeholder="e.g. Ada Okafor" required>
                            </div>
                            <div class="col-md-7">
                                <label class="u-form-label">Email Address</label>
                                <input type="email" id="email" class="u-form-input" placeholder="name@yourstore.com" required>
                            </div>
                            <div class="col-md-5">
                                <label class="u-form-label">Phone <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="text" id="phone_number" class="u-form-input">
                            </div>
                            <div class="col-12">
                                <label class="u-form-label">Role(s)</label>
                                <select id="role" class="u-form-input" multiple required size="4">
                                    @foreach ($roles as $roleName)
                                    <option value="{{ $roleName }}">{{ $roleName }}</option>
                                    @endforeach
                                </select>
                                <div class="small text-muted mt-1">Hold Ctrl/Cmd to select multiple</div>
                            </div>
                            <div class="col-md-6">
                                <label class="u-form-label">Password</label>
                                <input type="password" id="password" class="u-form-input" placeholder="Min. 8 chars" required autocomplete="new-password">
                            </div>
                            <div class="col-md-6">
                                <label class="u-form-label">Confirm Password</label>
                                <input type="password" id="password_confirmation" class="u-form-input" placeholder="Repeat password" required autocomplete="new-password">
                            </div>
                        </div>
                        <div class="alert alert-danger d-none mt-3 rounded-3" id="add-alert"></div>
                    </div>
                    <div class="u-modal-footer d-flex justify-content-end gap-2">
                        <button type="button" class="u-btn ghost" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="u-btn primary" id="add-btn"><i class="bi bi-plus-circle"></i> Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- STAFF TEMPLATE --}}
    <div class="modal fade u-modal" id="generateStaffTemplateModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="u-modal-hero">
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    <h5><i class="bi bi-file-earmark-spreadsheet me-2"></i>Generate Staff Template</h5>
                    <p>Download a blank Excel file for bulk staff creation</p>
                </div>
                <div class="u-modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="u-form-label">Number of blank rows</label>
                            <input type="number" id="staff_tpl_rows" class="u-form-input" value="30" min="1" max="200">
                        </div>
                        <div class="col-md-6">
                            <label class="u-form-label">Role for these staff</label>
                            <select id="staff_tpl_role" class="u-form-input">
                                @foreach ($roles as $roleName)
                                <option value="{{ $roleName }}" @selected($roleName === 'Sales Assistant')>{{ $roleName }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="alert alert-info small mb-0 mt-3">The Role column is locked to the role you pick. Only fill Name, Email and Password.</div>
                </div>
                <div class="u-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="u-btn ghost" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="u-btn primary" id="downloadStaffTemplateBtn"><i class="bi bi-download me-1"></i> Download Template</button>
                </div>
            </div>
        </div>
    </div>

    {{-- IMPORT STAFF --}}
    <div class="modal fade u-modal" id="importStaffModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="u-modal-hero">
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    <h5><i class="bi bi-upload me-2"></i>Import Staff Users</h5>
                    <p>Upload the filled template to create staff accounts</p>
                </div>
                <form id="import-staff-form" enctype="multipart/form-data">
                    @csrf
                    <div class="u-modal-body">
                        <div class="mb-3">
                            <label class="u-form-label">Excel File (.xlsx / .xls / .csv)</label>
                            <input type="file" name="filesheet" id="staff_filesheet" class="u-form-input" accept=".xlsx,.xls,.csv" required>
                        </div>
                        <div class="alert alert-warning small">Existing emails are skipped, and so are rows with a role you can't assign.</div>
                        <div id="staff-import-result" class="d-none"></div>
                    </div>
                    <div class="u-modal-footer d-flex justify-content-end gap-2">
                        <button type="button" class="u-btn ghost" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="u-btn success" id="importStaffBtn"><i class="bi bi-check-circle me-1"></i> Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- EDIT USER MODAL --}}
    <div id="editModal" class="modal fade u-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="u-modal-hero" style="background:linear-gradient(135deg,#065f46,#16a34a,#4ade80);">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5><i class="ph-pencil me-2"></i>Edit User</h5>
                    <p>Update user information and permissions</p>
                </div>
                <form id="edit-user-form" autocomplete="off">
                    <div class="u-modal-body">
                        <input type="hidden" id="edit-id-field">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="u-form-label">Full Name</label>
                                <input type="text" id="edit-name" class="u-form-input" required>
                            </div>
                            <div class="col-md-7">
                                <label class="u-form-label">Email Address</label>
                                <input type="email" id="edit-email" class="u-form-input" required>
                            </div>
                            <div class="col-md-5">
                                <label class="u-form-label">Phone</label>
                                <input type="text" id="edit-phone" class="u-form-input">
                            </div>
                            <div class="col-12">
                                <label class="u-form-label">Role(s)</label>
                                <select id="edit-role" class="u-form-input" multiple required size="4">
                                    @foreach ($roles as $roleName)
                                    <option value="{{ $roleName }}">{{ $roleName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="u-form-label">New Password <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="password" id="edit-password" class="u-form-input" placeholder="Leave blank to keep" autocomplete="new-password">
                            </div>
                            <div class="col-md-6">
                                <label class="u-form-label">Confirm Password</label>
                                <input type="password" id="edit-password_confirmation" class="u-form-input" placeholder="Repeat if changing" autocomplete="new-password">
                            </div>
                            <div class="col-12" id="edit-active-wrap">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="edit-active">
                                    <label class="form-check-label" for="edit-active">Account active (can sign in)</label>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-danger d-none mt-3 rounded-3" id="edit-alert"></div>
                    </div>
                    <div class="u-modal-footer d-flex justify-content-end gap-2">
                        <button type="button" class="u-btn ghost" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="u-btn success" id="update-btn"><i class="bi bi-check-circle"></i> Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- DELETE CONFIRM MODAL --}}
    <div id="deleteRecordModal" class="modal fade u-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:400px">
            <div class="modal-content">
                <div class="modal-body p-5 text-center">
                    <div style="width:70px;height:70px;border-radius:50%;background:#fef2f2;display:inline-flex;align-items:center;justify-content:center;margin-bottom:16px;">
                        <i class="bi bi-trash" style="font-size:28px;color:var(--u-danger)"></i>
                    </div>
                    <h4 class="fw-700" style="color:var(--u-primary)">Confirm Delete</h4>
                    <p class="text-muted mb-4" id="deleteMessage">This action cannot be undone.</p>
                    <div class="d-flex gap-3 justify-content-center">
                        <button type="button" class="u-btn ghost" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="u-btn danger" id="delete-record"><i class="bi bi-trash"></i> Yes, Delete</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const USERS_URL = {!! json_encode(url('users')) !!};
    axios.defaults.headers.common['X-CSRF-TOKEN'] = CSRF;
    axios.defaults.headers.common['Accept'] = 'application/json';

    function showModal(id) { const el = document.getElementById(id); if (!el) return; bootstrap.Modal.getOrCreateInstance(el).show(); }
    function hideModal(id) { const el = document.getElementById(id); if (el) bootstrap.Modal.getInstance(el)?.hide(); }
    function escHtml(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m])); }
    function errMsg(err, fallback) {
        const d = err.response?.data || {};
        if (d.errors) return Object.values(d.errors).flat().map(escHtml).join('<br>');
        return escHtml(d.message || fallback);
    }
    function showAlert(el, msg) { el.innerHTML = '<i class="bi bi-exclamation-triangle me-2"></i>' + msg; el.classList.remove('d-none'); }
    function initials(name) { const p = (name || '').trim().split(/\s+/); return (((p[0] || '')[0] || '') + ((p[1] || '')[0] || '')).toUpperCase(); }

    ['openAddUserModalBtn', 'openAddUserModalBtnMobile'].forEach(id => {
        document.getElementById(id)?.addEventListener('click', e => {
            e.preventDefault();
            document.getElementById('add-user-form').reset();
            document.getElementById('add-alert').classList.add('d-none');
            showModal('showModal');
        });
    });

    // Filtering
    const allRows = () => Array.from(document.querySelectorAll('#usersTableBody tr[data-id]'));
    function applyFilters() {
        const search = document.getElementById('liveSearch').value.toLowerCase().trim();
        const role = document.getElementById('roleFilter').value;
        const status = document.getElementById('statusFilter').value;
        let shown = 0;
        allRows().forEach(row => {
            const ok = (!search || row.dataset.name.includes(search) || row.dataset.email.includes(search))
                && (!role || row.dataset.roles.split(',').some(r => r.trim() === role))
                && (!status || row.dataset.status === status);
            row.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        document.getElementById('showingCount').textContent = shown;
        document.getElementById('userCountBadge').textContent = shown;
        let empty = document.getElementById('noResults');
        if (shown === 0 && allRows().length > 0) {
            if (!empty) {
                empty = document.createElement('tr'); empty.id = 'noResults';
                empty.innerHTML = '<td colspan="9"><div class="u-empty"><i class="ri-search-line"></i>No users match your filters</div></td>';
                document.getElementById('usersTableBody').appendChild(empty);
            }
        } else if (empty) empty.remove();
    }
    document.getElementById('liveSearch').addEventListener('input', applyFilters);
    ['roleFilter', 'statusFilter'].forEach(id => document.getElementById(id).addEventListener('change', applyFilters));
    document.getElementById('clearFilters').addEventListener('click', () => {
        ['liveSearch', 'roleFilter', 'statusFilter'].forEach(id => document.getElementById(id).value = '');
        applyFilters();
    });

    // Sorting
    const sortDir = {};
    document.querySelectorAll('.sortable').forEach(th => {
        th.style.cursor = 'pointer';
        th.addEventListener('click', () => {
            const key = th.dataset.key; sortDir[key] = !sortDir[key];
            const tbody = document.getElementById('usersTableBody');
            allRows().sort((a, b) => {
                const av = a.dataset[key] || '', bv = b.dataset[key] || '';
                return sortDir[key] ? av.localeCompare(bv) : bv.localeCompare(av);
            }).forEach(r => tbody.appendChild(r));
        });
    });

    // Selection
    document.getElementById('checkAll')?.addEventListener('change', function () {
        document.querySelectorAll('.row-check').forEach(cb => { if (cb.closest('tr').style.display !== 'none') cb.checked = this.checked; });
        updateRemoveBtn();
    });
    document.addEventListener('change', e => { if (e.target.classList.contains('row-check')) updateRemoveBtn(); });
    function updateRemoveBtn() {
        const n = document.querySelectorAll('.row-check:checked').length;
        const btn = document.getElementById('remove-actions');
        if (btn) { btn.classList.toggle('d-none', n === 0); btn.innerHTML = '<i class="ri-delete-bin-2-line"></i> Delete Selected (' + n + ')'; }
    }
    function removeRow(id) {
        document.querySelector('tr[data-id="' + id + '"]')?.remove();
        const t = document.getElementById('totalCount'); t.textContent = Math.max(0, parseInt(t.textContent) - 1);
    }

    // Delete one
    document.addEventListener('click', e => {
        const btn = e.target.closest('.remove-item-btn'); if (!btn) return;
        const id = btn.dataset.id;
        document.getElementById('deleteMessage').textContent = 'Remove ' + btn.dataset.name + '? If they have orders on record, their staff access is removed and the account disabled instead.';
        const old = document.getElementById('delete-record'); const fresh = old.cloneNode(true); old.replaceWith(fresh);
        fresh.addEventListener('click', () => {
            fresh.disabled = true;
            axios.delete(USERS_URL + '/' + id).then(res => {
                removeRow(id); hideModal('deleteRecordModal');
                Swal.fire({ icon: 'success', title: 'Done', text: res.data.message, showConfirmButton: false, timer: 2500 });
                applyFilters(); updateRemoveBtn();
            }).catch(err => Swal.fire({ icon: 'error', title: 'Error', html: errMsg(err, 'Delete failed') }))
              .finally(() => { fresh.disabled = false; });
        });
        showModal('deleteRecordModal');
    });

    // Delete many
    window.deleteMultiple = function () {
        const ids = [...document.querySelectorAll('.row-check:checked')].map(cb => cb.closest('tr').dataset.id);
        if (!ids.length) { Swal.fire('Select at least one user'); return; }
        Swal.fire({ title: 'Delete ' + ids.length + ' user(s)?', text: 'This cannot be undone.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Yes, Delete All' })
            .then(r => {
                if (!r.isConfirmed) return;
                Promise.allSettled(ids.map(id => axios.delete(USERS_URL + '/' + id))).then(results => {
                    let ok = 0; const failed = [];
                    results.forEach((res, i) => { if (res.status === 'fulfilled') { removeRow(ids[i]); ok++; } else failed.push(errMsg(res.reason, 'Failed')); });
                    Swal.fire({ icon: failed.length ? 'warning' : 'success', title: failed.length ? 'Partly done' : 'Deleted!', html: ok + ' user(s) removed.' + (failed.length ? '<br><small>' + failed.join('<br>') + '</small>' : '') });
                    updateRemoveBtn(); applyFilters();
                });
            });
    };

    // Edit
    document.addEventListener('click', e => {
        const btn = e.target.closest('.edit-item-btn'); if (!btn) return;
        document.getElementById('edit-id-field').value = btn.dataset.id;
        document.getElementById('edit-name').value = btn.dataset.name;
        document.getElementById('edit-email').value = btn.dataset.email;
        document.getElementById('edit-phone').value = btn.dataset.phone || '';
        document.getElementById('edit-active').checked = btn.dataset.active === '1';
        document.getElementById('edit-active-wrap').style.display = btn.dataset.self === '1' ? 'none' : '';
        const roles = (btn.dataset.roles || '').split(',');
        Array.from(document.getElementById('edit-role').options).forEach(o => { o.selected = roles.includes(o.value); });
        document.getElementById('edit-password').value = '';
        document.getElementById('edit-password_confirmation').value = '';
        document.getElementById('edit-alert').classList.add('d-none');
        showModal('editModal');
    });

    // Create
    document.getElementById('add-user-form')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const alert = document.getElementById('add-alert'); alert.classList.add('d-none');
        const name = document.getElementById('name').value.trim(), email = document.getElementById('email').value.trim();
        const pass = document.getElementById('password').value, conf = document.getElementById('password_confirmation').value;
        const roles = Array.from(document.getElementById('role').selectedOptions).map(o => o.value);
        if (!roles.length) return showAlert(alert, 'Select at least one role');
        if (pass.length < 8) return showAlert(alert, 'Password must be at least 8 characters');
        if (pass !== conf) return showAlert(alert, 'Passwords do not match');
        const btn = document.getElementById('add-btn');
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating…';
        axios.post(USERS_URL, { name, email, roles, phone_number: document.getElementById('phone_number').value, password: pass, password_confirmation: conf })
            .then(res => {
                addRowToTable(res.data.user); hideModal('showModal');
                Swal.fire({ icon: 'success', title: 'User Created!', html: escHtml(res.data.user.name) + ' can now sign in at the admin login.', confirmButtonColor: '#2563eb' });
            })
            .catch(err => showAlert(alert, errMsg(err, 'Error creating user')))
            .finally(() => { btn.disabled = false; btn.innerHTML = '<i class="bi bi-plus-circle"></i> Create User'; });
    });

    // Update
    document.getElementById('edit-user-form')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const alert = document.getElementById('edit-alert'); alert.classList.add('d-none');
        const id = document.getElementById('edit-id-field').value;
        const pass = document.getElementById('edit-password').value, conf = document.getElementById('edit-password_confirmation').value;
        const roles = Array.from(document.getElementById('edit-role').selectedOptions).map(o => o.value);
        if (!roles.length) return showAlert(alert, 'Select at least one role');
        if (pass && pass !== conf) return showAlert(alert, 'Passwords do not match');
        const payload = { name: document.getElementById('edit-name').value.trim(), email: document.getElementById('edit-email').value.trim(), phone_number: document.getElementById('edit-phone').value, roles };
        if (document.getElementById('edit-active-wrap').style.display !== 'none') payload.is_active = document.getElementById('edit-active').checked ? 1 : 0;
        if (pass) { payload.password = pass; payload.password_confirmation = conf; }
        const btn = document.getElementById('update-btn');
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving…';
        axios.put(USERS_URL + '/' + id, payload)
            .then(res => {
                hideModal('editModal');
                Swal.fire({ icon: 'success', title: 'Updated!', text: res.data.user.name + ' updated.', showConfirmButton: false, timer: 1500 });
                setTimeout(() => location.reload(), 1500);
            })
            .catch(err => showAlert(alert, errMsg(err, 'Error updating user')))
            .finally(() => { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-circle"></i> Update User'; });
    });

    function addRowToTable(user) {
        document.getElementById('emptyRow')?.remove();
        const row = document.createElement('tr');
        Object.assign(row.dataset, { id: user.id, name: user.name.toLowerCase(), email: user.email.toLowerCase(), roles: (user.roles || []).join(',').toLowerCase(), status: 'active', login: '', date: new Date().toISOString().slice(0, 10) });
        row.innerHTML = `
            <td><input type="checkbox" class="row-check" style="accent-color:var(--u-accent);cursor:pointer;"></td>
            <td><div class="u-avatar">${escHtml(initials(user.name))}</div></td>
            <td><div class="fw-semibold" style="color:var(--u-primary)"><a href="${USERS_URL}/${user.id}" style="color:inherit;text-decoration:none">${escHtml(user.name)}</a></div></td>
            <td><span class="text-muted small">${escHtml(user.email)}</span></td>
            <td>${(user.roles || []).map(r => `<span class="u-role-pill default"><i class="bi bi-shield-check"></i>${escHtml(r)}</span>`).join('')}</td>
            <td><span class="u-status on"><i class="bi bi-circle-fill" style="font-size:6px"></i>Active</span></td>
            <td class="text-muted small">Never</td>
            <td class="text-muted small">${new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })}</td>
            <td><div class="d-flex gap-1">
                <a href="${USERS_URL}/${user.id}" class="u-action-btn view"><i class="ph-eye"></i></a>
                <button type="button" class="u-action-btn del remove-item-btn" data-id="${user.id}" data-name="${escHtml(user.name)}"><i class="ph-trash"></i></button>
            </div></td>`;
        document.getElementById('usersTableBody').prepend(row);
        const t = document.getElementById('totalCount'); t.textContent = parseInt(t.textContent) + 1;
        applyFilters();
    }

    // Chart
    const ctx = document.getElementById('usersByRoleChart')?.getContext('2d');
    if (ctx && window.Chart) {
        new Chart(ctx, {
            type: 'bar',
            data: { labels: {!! json_encode(array_keys($role_counts), JSON_HEX_TAG) !!}, datasets: [{ label: 'Users', data: {!! json_encode(array_values($role_counts)) !!}, backgroundColor: ['rgba(37,99,235,.75)', 'rgba(16,185,129,.75)', 'rgba(245,158,11,.75)', 'rgba(239,68,68,.75)', 'rgba(124,58,237,.75)', 'rgba(14,165,233,.75)'], borderRadius: 8 }] },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } } } }
        });
    }

    // Staff template / import
    document.getElementById('downloadStaffTemplateBtn')?.addEventListener('click', function () {
        const rows = document.getElementById('staff_tpl_rows').value || 30;
        const role = encodeURIComponent(document.getElementById('staff_tpl_role').value || '');
        window.location.href = {!! json_encode(route('users.staff.template')) !!} + '?rows=' + rows + '&role=' + role;
    });
    document.getElementById('import-staff-form')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = document.getElementById('importStaffBtn'), out = document.getElementById('staff-import-result');
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Importing…';
        axios.post({!! json_encode(route('users.staff.import')) !!}, new FormData(this))
            .then(res => {
                const d = res.data; out.classList.remove('d-none');
                out.innerHTML = `<div class="alert alert-success border-0"><strong>${escHtml(d.message)}</strong>${d.skipped?.length ? `<ul class="mb-0 mt-2 small">${d.skipped.map(s => `<li>${escHtml(s)}</li>`).join('')}</ul>` : ''}</div>`;
                if (d.created_count) setTimeout(() => location.reload(), 2200);
            })
            .catch(err => { out.classList.remove('d-none'); out.innerHTML = `<div class="alert alert-danger border-0">${errMsg(err, 'Import failed')}</div>`; })
            .finally(() => { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Import'; });
    });
});
</script>
@endpush
