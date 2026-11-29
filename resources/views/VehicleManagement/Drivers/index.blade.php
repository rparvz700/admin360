@extends('Partials.app', ['activeMenu' => 'drivers'])
@section('title') Drivers @endsection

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
                        <i class="fa fa-users-cog me-2 text-primary"></i> Drivers
                    </h1>
                    <h2 class="fs-base lh-base fw-medium text-muted mb-0">
                        Manage company and contractual drivers, personal profiles, assignments, and contact records
                    </h2>
                </div>
                <nav class="flex-shrink-0 mt-3 mt-sm-0 ms-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item">
                            <a class="link-fx" href="javascript:void(0)">Vehicle Management</a>
                        </li>
                        <li class="breadcrumb-item" aria-current="page">
                            Drivers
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
                <div class="kpi-strip-label"><i class="fa fa-users text-muted"></i> Total Drivers</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $stats['total'] ?? 0 }}</span>
                </div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label"><i class="fa fa-user-check text-muted"></i> Permanent Staff</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $stats['permanent'] ?? 0 }}</span>
                </div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label"><i class="fa fa-file-signature text-muted"></i> Contractual</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $stats['contractual'] ?? 0 }}</span>
                </div>
            </div>
            <div class="kpi-strip-item">
                <div class="kpi-strip-label"><i class="fa fa-id-card text-muted"></i> With NID</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $stats['with_nid'] ?? 0 }}</span>
                </div>
            </div>
            <div class="kpi-strip-item kpi-clickable {{ ($stats['expiring_documents'] ?? 0) > 0 ? 'kpi-alert' : '' }}" id="expiring-docs-card" title="Click to view drivers with documents expiring within {{ $expiryDays }} days">
                <div class="kpi-strip-label"><i class="fa fa-calendar-times {{ ($stats['expiring_documents'] ?? 0) > 0 ? 'text-danger' : 'text-muted' }}"></i> Docs Expiring ({{ $expiryDays }}d)</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value {{ ($stats['expiring_documents'] ?? 0) > 0 ? 'text-danger' : '' }}">{{ $stats['expiring_documents'] ?? 0 }} <span class="fw-normal text-muted fs-xs">({{ $stats['expiring_drivers'] ?? 0 }} {{ Str::plural('driver', $stats['expiring_drivers'] ?? 0) }})</span></span>
                    <span class="kpi-strip-action">View <i class="fa fa-angle-right ms-1"></i></span>
                </div>
            </div>
        </div>

        <!-- Drivers Table Block -->
        <div class="block block-rounded shadow-sm">
            <div class="block-header block-header-default">
                <h3 class="block-title">
                    <i class="fa fa-list me-1 text-muted"></i> Driver Roster
                </h3>
                <div class="block-options">
                    @can('create-driver')
                        <a href="{{ route('drivers.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus me-1"></i> Add Driver
                        </a>
                    @endcan
                </div>
            </div>
            <div class="block-content fs-sm data-content pb-4">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-striped table-vcenter js-dataTable-full table-hover js-dataTable-responsive" id="drivers-table">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 50px;">ID</th>
                                <th class="text-center" style="width: 90px;">HR ID</th>
                                <th>Name</th>
                                <th>Contact</th>
                                <th class="text-center" style="width: 70px;">Blood</th>
                                <th>Employment Contract</th>
                                <th>Location</th>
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
            var table = $('#drivers-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('drivers.list') }}',
                pageLength: 15,
                lengthMenu: [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
                order: [[0, 'desc']],
                columns: [
                    { data: 'id', className: 'text-center' },
                    { data: 'hr_id', className: 'text-center' },
                    { data: 'name' },
                    { data: 'contact' },
                    { data: 'blood_group', className: 'text-center' },
                    { data: 'employment' },
                    { data: 'location' },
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
        'entityLabel' => 'Driver',
        'codeLabel' => 'HR ID',
        'expiryDays' => $expiryDays,
        'expiringUrl' => route('drivers.expiring-documents'),
        'documentsUrlTemplate' => route('drivers.documents', ['driver' => '__ID__']),
    ])
@endsection
