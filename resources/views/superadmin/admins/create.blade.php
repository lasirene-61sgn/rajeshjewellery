@extends('superadmin.layouts.app')

@section('title', 'Create Admin')
@section('page_title', 'Create New Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9 col-xl-8">
        <div class="rj-card p-4 p-md-5">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pb-3 mb-4 border-bottom"
                 style="border-color: var(--rj-border) !important;">
                <div>
                    <h2 class="font-brand fw-bold fs-4 mb-0" style="color: var(--rj-maroon);">New Admin Credentials</h2>
                    <p class="small text-muted mb-0">Assign portal access for Rajesh Jewellery staff.</p>
                </div>
                <a href="{{ route('superadmin.admins.index') }}" class="btn rj-btn-outline">Back to List</a>
            </div>

            <form action="{{ route('superadmin.admins.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label fw-medium">Full Name</label>
                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control rounded-3 @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="e.g. Rajesh Kumar"
                               required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label fw-medium">Email Address</label>
                        <input type="email"
                               name="email"
                               id="email"
                               class="form-control rounded-3 @error('email') is-invalid @enderror"
                               value="{{ old('email') }}"
                               placeholder="admin@rajeshjewellery.com"
                               required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label fw-medium">Password</label>
                        <input type="password"
                               name="password"
                               id="password"
                               class="form-control rounded-3 @error('password') is-invalid @enderror"
                               required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label fw-medium">Confirm Password</label>
                        <input type="password"
                               name="password_confirmation"
                               id="password_confirmation"
                               class="form-control rounded-3"
                               required>
                    </div>
                </div>

                <div class="mt-4 p-3 rounded-3" style="background: var(--rj-bg); border: 1px solid var(--rj-border);">
                    <div class="form-check form-switch mb-2">
                        <input type="checkbox"
                               name="is_active"
                               id="is_active"
                               value="1"
                               class="form-check-input"
                               {{ old('is_active', true) ? 'checked' : '' }}>
                        <label for="is_active" class="form-check-label fw-medium">Active Account</label>
                    </div>

                    <div class="form-check form-switch mb-0">
                        <input type="checkbox"
                               name="email_verified"
                               id="email_verified"
                               value="1"
                               class="form-check-input"
                               {{ old('email_verified') ? 'checked' : '' }}>
                        <label for="email_verified" class="form-check-label fw-medium">Mark Email as Verified</label>
                    </div>
                </div>

                <div class="mt-4 d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
                    <a href="{{ route('superadmin.admins.index') }}" class="btn rj-btn-outline">Cancel</a>
                    <button type="submit" class="btn rj-btn-gold">Create Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection