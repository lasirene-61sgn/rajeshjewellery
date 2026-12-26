@extends('superadmin.layouts.app')

@section('title', 'Edit Admin')
@section('page_title', 'Edit Admin Account')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9 col-xl-8">
        <div class="rj-card p-4 p-md-5">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pb-3 mb-4 border-bottom"
                 style="border-color: var(--rj-border) !important;">
                <div>
                    <h2 class="font-brand fw-bold fs-4 mb-0" style="color: var(--rj-maroon);">{{ $admin->name }}</h2>
                    <p class="small text-muted mb-0">{{ $admin->email }}</p>
                </div>
                <a href="{{ route('superadmin.admins.index') }}" class="btn rj-btn-outline">Back to List</a>
            </div>

            <form action="{{ route('superadmin.admins.update', $admin) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label fw-medium">Full Name</label>
                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control rounded-3 @error('name') is-invalid @enderror"
                               value="{{ old('name', $admin->name) }}"
                               required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label fw-medium">Email Address</label>
                        <input type="email"
                               name="email"
                               id="email"
                               class="form-control rounded-3 @error('email') is-invalid @enderror"
                               value="{{ old('email', $admin->email) }}"
                               required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label fw-medium">
                            New Password <span class="text-muted fw-normal small">(optional)</span>
                        </label>
                        <input type="password"
                               name="password"
                               id="password"
                               class="form-control rounded-3 @error('password') is-invalid @enderror">
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label fw-medium">Confirm New Password</label>
                        <input type="password"
                               name="password_confirmation"
                               id="password_confirmation"
                               class="form-control rounded-3">
                    </div>
                </div>

                <div class="mt-4 p-3 rounded-3" style="background: var(--rj-bg); border: 1px solid var(--rj-border);">
                    <div class="form-check form-switch mb-2">
                        <input type="checkbox"
                               name="is_active"
                               id="is_active"
                               value="1"
                               class="form-check-input"
                               {{ old('is_active', $admin->is_active) ? 'checked' : '' }}>
                        <label for="is_active" class="form-check-label fw-medium">Active Account</label>
                    </div>

                    <div class="form-check form-switch {{ $admin->session_id ? 'mb-2' : 'mb-0' }}">
                        <input type="hidden" name="email_verified" value="0">
                        <input type="checkbox"
                               name="email_verified"
                               id="email_verified"
                               value="1"
                               class="form-check-input"
                               {{ old('email_verified', (bool) $admin->email_verified_at) ? 'checked' : '' }}>
                        <label for="email_verified" class="form-check-label fw-medium">Email Verified</label>
                    </div>

                    @if ($admin->session_id)
                        <div class="form-check form-switch mb-0">
                            <input type="checkbox"
                                   name="logout_session"
                                   id="logout_session"
                                   value="1"
                                   class="form-check-input">
                            <label for="logout_session" class="form-check-label fw-medium text-danger">
                                Force Logout Current Session
                            </label>
                        </div>
                    @endif
                </div>

                <div class="mt-4 d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
                    <a href="{{ route('superadmin.admins.index') }}" class="btn rj-btn-outline">Cancel</a>
                    <button type="submit" class="btn rj-btn-gold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection