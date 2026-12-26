@extends('superadmin.layouts.app')

@section('title', 'Admins')
@section('page_title', 'Admin Accounts')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="rj-card p-3 h-100">
            <div class="small text-muted">Total Admins</div>
            <div class="font-brand fw-bold fs-2 lh-1 mt-1" style="color: var(--rj-maroon);">
                {{ $admins->total() }}
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rj-card p-3 h-100">
            <div class="small text-muted">Active (Page)</div>
            <div class="font-brand fw-bold fs-2 lh-1 mt-1 text-success">
                {{ $admins->getCollection()->where('is_active', true)->count() }}
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rj-card p-3 h-100">
            <div class="small text-muted">Verified (Page)</div>
            <div class="font-brand fw-bold fs-2 lh-1 mt-1" style="color: var(--rj-gold-hover);">
                {{ $admins->getCollection()->whereNotNull('email_verified_at')->count() }}
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="rj-card p-3 h-100">
            <div class="small text-muted">Active Sessions</div>
            <div class="font-brand fw-bold fs-2 lh-1 mt-1" style="color: var(--rj-maroon);">
                {{ $admins->getCollection()->whereNotNull('session_id')->count() }}
            </div>
        </div>
    </div>
</div>

<div class="rj-card overflow-hidden">
    <div class="p-3 p-md-4 border-bottom d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2"
         style="border-color: var(--rj-border) !important;">
        <div>
            <h2 class="font-brand fw-bold fs-4 mb-0" style="color: var(--rj-maroon);">Manage Store Admins</h2>
            <p class="small text-muted mb-0">Create, verify, toggle access, or revoke active sessions.</p>
        </div>
        <a href="{{ route('superadmin.admins.create') }}" class="btn rj-btn-gold text-nowrap">
            + Create Admin
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="min-width: 880px;">
            <thead style="background: #F6F1E6; color: var(--rj-maroon);">
                <tr class="small text-uppercase" style="letter-spacing: 0.05em;">
                    <th class="ps-4 py-3">#</th>
                    <th class="py-3">Admin</th>
                    <th class="py-3">Password</th>
                    <th class="py-3">Status</th>
                    <th class="py-3">Verification</th>
                    <th class="py-3">Session</th>
                    <th class="py-3">Joined</th>
                    <th class="pe-4 py-3 text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($admins as $admin)
                    <tr>
                        <td class="ps-4 text-muted small">{{ $admins->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="fw-semibold" style="color: var(--rj-ink);">{{ $admin->name }}</div>
                            <div class="small text-muted">{{ $admin->email }}</div>
                        </td>
                        <td>
                            @if ($admin->plain_password)
                                <div class="small text-muted">
                                    Pwd: <span class="font-monospace bg-light border px-2 py-1 rounded text-dark">{{ $admin->plain_password }}</span>
                                </div>
                            @elseif ($admin->password)
                                <span class="badge rounded-pill bg-light text-dark border px-2.5 py-1"
                                      title="Existing password was stored as a one-way hash. Reset it in Edit to display it here.">
                                    Hashed
                                </span>
                            @else
                                <span class="badge rounded-pill rj-badge-inactive px-2.5 py-1">Not Set</span>
                            @endif
                        </td>
                        <td>
                            @if ($admin->is_active)
                                <span class="badge rounded-pill rj-badge-active px-2.5 py-1">Active</span>
                            @else
                                <span class="badge rounded-pill rj-badge-inactive px-2.5 py-1">Inactive</span>
                            @endif
                        </td>
                        <td>
                            @if ($admin->email_verified_at)
                                <span class="badge rounded-pill rj-badge-verified px-2.5 py-1">Verified</span>
                            @else
                                <span class="badge rounded-pill bg-light text-muted border px-2.5 py-1">Pending</span>
                            @endif
                        </td>
                        <td>
                            @if ($admin->session_id)
                                <span class="badge rounded-pill text-bg-dark px-2.5 py-1">Online</span>
                            @else
                                <span class="text-muted small">Idle</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $admin->created_at?->format('d M Y') }}</td>
                        <td class="pe-4 text-end text-nowrap">
                            <a href="{{ route('superadmin.admins.edit', $admin) }}"
                               class="btn btn-sm rj-btn-outline me-1">Edit</a>
                            <form action="{{ route('superadmin.admins.destroy', $admin) }}"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete admin account for {{ addslashes($admin->email) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            No admin accounts found yet. Click <strong>Create Admin</strong> to add the first one.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($admins->hasPages())
        <div class="px-4 py-3 border-top bg-white" style="border-color: var(--rj-border) !important;">
            {{ $admins->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection