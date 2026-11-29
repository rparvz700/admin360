@extends('Partials.app', ['activeMenu' => 'vehicles'])
@section('title') Vehicles @endsection
@section('styles')
    <link rel="stylesheet" href="{{ asset('js/plugins/datatables-bs5/css/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('js/plugins/datatables-buttons-bs5/css/buttons.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('js/plugins/datatables-responsive-bs5/css/responsive.bootstrap5.min.css') }}">
@endsection

@section('content')
    <!-- Hero -->
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center py-2">
                <div class="flex-grow-1">
                    <h1 class="h3 fw-bold mb-1">
                        <i class="fa fa-car me-2 text-primary"></i> Vehicles
                    </h1>
                    <h2 class="fs-base lh-base fw-medium text-muted mb-0">
                        Manage corporate fleet, vehicle classifications, technical details, and lifecycle status
                    </h2>
                </div>
                <nav class="flex-shrink-0 mt-3 mt-sm-0 ms-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">
                            <a class="link-fx" href="javascript:void(0)">Vehicle Management</a>
                        </li>
                        <li class="breadcrumb-item" aria-current="page">
                            Vehicles
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    <!-- END Hero -->

    <!-- Page Content -->
    <div class="content">
        @if (Session::has('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="fa fa-check-circle"></i>
                <div class="flex-grow-1">{{ Session::get('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (Session::has('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="fa fa-exclamation-circle"></i>
                <div class="flex-grow-1">{{ Session::get('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Quick Stats Overview -->
        <div class="kpi-strip">
            <div class="kpi-strip-item">
                <div class="kpi-strip-label"><i class="fa fa-car text-muted"></i> Total Fleet</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $stats['total'] ?? 0 }}</span>
                </div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label"><i class="fa fa-check-circle text-muted"></i> Active Vehicles</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $stats['active'] ?? 0 }}</span>
                </div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label"><i class="fa fa-shield-alt text-muted"></i> Company Owned</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $stats['owned'] ?? 0 }}</span>
                </div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label"><i class="fa fa-handshake text-muted"></i> Rented Fleet</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $stats['rented'] ?? 0 }}</span>
                </div>
            </div>
            <div class="kpi-strip-item kpi-clickable {{ ($stats['expiring_documents'] ?? 0) > 0 ? 'kpi-alert' : '' }}" id="expiring-docs-card" title="Click to view vehicles with documents expiring within {{ $expiryDays }} days">
                <div class="kpi-strip-label"><i class="fa fa-calendar-times {{ ($stats['expiring_documents'] ?? 0) > 0 ? 'text-danger' : 'text-muted' }}"></i> Docs Expiring ({{ $expiryDays }}d)</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value {{ ($stats['expiring_documents'] ?? 0) > 0 ? 'text-danger' : '' }}">{{ $stats['expiring_documents'] ?? 0 }} <span class="fw-normal text-muted fs-xs">({{ $stats['expiring_vehicles'] ?? 0 }} {{ Str::plural('vehicle', $stats['expiring_vehicles'] ?? 0) }})</span></span>
                    <span class="kpi-strip-action">View <i class="fa fa-angle-right ms-1"></i></span>
                </div>
            </div>
        </div>

        <!-- Vehicles Table Block -->
        <div class="block block-rounded shadow-sm">
            <div class="block-header block-header-default">
                <h3 class="block-title">
                    <i class="fa fa-list me-1 text-muted"></i> Vehicle Registry
                </h3>
                <div class="block-options">
                    @can('create-vehicle')
                        <a href="{{ route('vehicles.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus me-1"></i> Add Vehicle
                        </a>
                    @endcan
                </div>
            </div>
            <div class="block-content fs-sm data-content pb-4">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-striped table-vcenter js-dataTable-full table-hover js-dataTable-responsive" id="vehicles-table">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 60px;">ID</th>
                                <th>Registration #</th>
                                <th>Type</th>
                                <th>Brand</th>
                                <th>Model</th>
                                <th>CC</th>
                                <th>Year</th>
                                <th class="text-center">Ownership</th>
                                <th class="text-center">Status</th>
                                <th class="text-center text-nowrap" style="width: 100px;">Documents</th>
                                <th class="text-center" style="width: 100px;">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/lib/jquery.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-bs5/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-responsive-bs5/js/responsive.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-buttons/dataTables.buttons.min.js') }}"></script>
    <script>
        $(function() {
            var table = $('#vehicles-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('vehicles.list') }}',
                pageLength: 15,
                lengthMenu: [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
                order: [[0, 'desc']],
                columns: [
                    { data: 'id', className: 'text-center' },
                    { data: 'registration_number' },
                    { data: 'vehicle_type' },
                    { data: 'brand' },
                    { data: 'model' },
                    { data: 'engine_cc' },
                    { data: 'manufacture_year' },
                    { data: 'ownership', className: 'text-center' },
                    { data: 'status', className: 'text-center' },
                    { data: 'documents_count', orderable: false, searchable: false, className: 'text-center' },
                    { data: 'actions', orderable: false, searchable: false, className: 'text-center' },
                ],
                drawCallback: function() {
                    // Initialize Bootstrap tooltips for action buttons
                    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                    tooltipTriggerList.map(function(tooltipTriggerEl) {
                        return new bootstrap.Tooltip(tooltipTriggerEl);
                    });
                }
            });
        });
    </script>
    @include('VehicleManagement.partials.document_modals', [
        'entityLabel' => 'Vehicle',
        'codeLabel' => 'Type',
        'expiryDays' => $expiryDays,
        'expiringUrl' => route('vehicles.expiring-documents'),
        'documentsUrlTemplate' => route('vehicles.documents', ['vehicle' => '__ID__']),
    ])
@endsection

