@extends('frontend.layouts.app')

@push('styles')
<style>
    .stat-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border: 1px solid rgba(0, 0, 0, 0.05) !important;
    }
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08) !important;
    }
</style>
@endpush

@section('content')
<div class="content container-fluid">

    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="content-page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h4 class="card-title fw-bold text-dark mb-1">Welcome, {{ auth()->user()->name }}! 👋</h4>
                <p class="text-muted small mb-0">Employee Portal Dashboard</p>
            </div>
        </div>
    </div>
    <!-- /Page Header -->

    <!-- Welcome Banner -->
    <div class="card border-0 bg-primary text-white shadow-sm rounded-3 mb-4">
        <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h5 class="fw-bold mb-1">Employee Account Active</h5>
                <p class="mb-0 text-white-50 small">Access your employee account information from your portal.</p>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row g-3 mb-4">
        <div class="col-xl-12 col-md-12 col-12">
            <div class="card stat-card bg-white shadow-sm rounded-3 h-100 mb-0">
                <div class="card-body d-flex align-items-center">
                    <div class="avatar avatar-lg bg-info-light text-info rounded-circle me-3 d-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="fe fe-check-circle fs-4"></i>
                    </div>
                    <div>
                        <h6 class="text-muted fw-normal mb-1">Account Status</h6>
                        <h4 class="mb-0 fw-bold text-success">Active Staff</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
