@extends('Partials.app', ['activeMenu' => 'vehicles'])

@section('title', 'Maintenance Dashboard')

@section('styles')
<style>
    .summary-card-clickable {
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .summary-card-clickable:hover,
    .summary-card-clickable:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 0.5rem 1.25rem rgba(0, 0, 0, 0.12) !important;
        outline: none;
    }
    .summary-card-hint {
        font-size: 0.72rem;
        opacity: 0.8;
    }
</style>
@endsection

@section('content')
<div class="content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Vehicle Maintenance Dashboard</h1>
            <div>
                <a href="{{ route('maintenance.maintenances.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Maintenance
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card border-left-primary shadow h-100 py-2 summary-card-clickable"
                     role="button" tabindex="0"
                     data-card-type="total_vehicles"
                     data-card-title="Total Vehicles"
                     title="Click to view all vehicles">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Vehicles</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalVehicles }}</div>
                                <div class="text-primary summary-card-hint mt-1">View list <i class="fas fa-angle-right ms-1"></i></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-car fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-left-warning shadow h-100 py-2 summary-card-clickable"
                     role="button" tabindex="0"
                     data-card-type="service_due"
                     data-card-title="Service Due in 7 Days"
                     title="Click to view vehicles due for service">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Service Due in 7 Days</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $vehiclesDue }}</div>
                                <div class="text-warning summary-card-hint mt-1">View list <i class="fas fa-angle-right ms-1"></i></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-left-info shadow h-100 py-2 summary-card-clickable"
                     role="button" tabindex="0"
                     data-card-type="pending_invoices"
                     data-card-title="Pending Invoices"
                     title="Click to view pending invoices">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Pending Invoices</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $pendingInvoices }}</div>
                                <div class="text-info summary-card-hint mt-1">View list <i class="fas fa-angle-right ms-1"></i></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-left-danger shadow h-100 py-2 summary-card-clickable"
                     role="button" tabindex="0"
                     data-card-type="overdue_invoices"
                     data-card-title="Overdue Invoices"
                     title="Click to view overdue invoices">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Overdue Invoices</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $overdueInvoices }}</div>
                                <div class="text-danger summary-card-hint mt-1">View list <i class="fas fa-angle-right ms-1"></i></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-exclamation-circle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Monthly Cost Trends Chart -->
            <div class="col-lg-8 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Monthly Cost Trends (Last 6 Months)</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="monthlyCostChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Top Vendors -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Top 5 Vendors by Cost</h6>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            @forelse($topVendors as $vendor)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>{{ $vendor->name }}</strong>
                                    <br><small class="text-muted">{{ $vendor->vendor_code }}</small>
                                </div>
                                <span class="badge bg-primary rounded-pill">৳ {{ number_format($vendor->total_cost, 2) }}</span>
                            </div>
                            @empty
                            <div class="text-center text-muted py-3">No vendor data available</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- High Cost Vehicles -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">High-Cost Vehicles (Top 5)</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Registration</th>
                                        <th>Type</th>
                                        <th class="text-end">Total Cost</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($highCostVehicles as $vehicle)
                                    <tr>
                                        <td>{{ $vehicle->registration_number }}</td>
                                        <td>{{ $vehicle->vehicle_type }}</td>
                                        <td class="text-end">৳ {{ number_format($vehicle->total_cost, 2) }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">No data available</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Maintenance Activities -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Recent Maintenance Activities</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Vehicle</th>
                                        <th>Type</th>
                                        <th class="text-end">Cost</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentMaintenances as $maintenance)
                                    <tr>
                                        <td>{{ $maintenance->start_datetime->format('d M') }}</td>
                                        <td>{{ $maintenance->vehicle->registration_number ?? 'N/A' }}</td>
                                        <td><span class="badge bg-{{ $maintenance->getMaintenanceTypeBadge() }}">{{ $maintenance->getMaintenanceTypeLabel() }}</span></td>
                                        <td class="text-end">৳ {{ number_format($maintenance->total_service_cost, 2) }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No recent activities</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Quick Links</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-2">
                                <a href="{{ route('maintenance.maintenances.index') }}" class="btn btn-outline-primary btn-block">
                                    <i class="fas fa-wrench fa-2x mb-2"></i>
                                    <br>Maintenances
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="{{ route('maintenance.vendors.index') }}" class="btn btn-outline-primary btn-block">
                                    <i class="fas fa-store fa-2x mb-2"></i>
                                    <br>Vendors
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="{{ route('maintenance.parts.index') }}" class="btn btn-outline-primary btn-block">
                                    <i class="fas fa-cogs fa-2x mb-2"></i>
                                    <br>Parts
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="{{ route('maintenance.operational-logs.index') }}" class="btn btn-outline-primary btn-block">
                                    <i class="fas fa-clipboard-list fa-2x mb-2"></i>
                                    <br>Logs
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="{{ route('invoices.index') }}" class="btn btn-outline-primary btn-block">
                                    <i class="fas fa-file-invoice-dollar fa-2x mb-2"></i>
                                    <br>Invoices
                                </a>
                            </div>
                            <div class="col-md-2">
                                <a href="{{ route('maintenance.reports.index') }}" class="btn btn-outline-primary btn-block">
                                    <i class="fas fa-chart-line fa-2x mb-2"></i>
                                    <br>Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Summary Card List Modal -->
<div class="modal fade" id="summaryListModal" tabindex="-1" aria-labelledby="summaryListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-body-light py-2">
                <h5 class="modal-title fs-sm fw-bold text-dark mb-0" id="summaryListModalLabel">
                    <i class="fas fa-list text-primary me-2" id="summary-modal-icon"></i>
                    <span id="summary-modal-title">Details</span>
                    <span class="badge bg-secondary ms-2" id="summary-modal-count">0</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 fs-sm">
                <div class="mb-3 d-none" id="summary-modal-search-wrap">
                    <input type="text" class="form-control form-control-sm" id="summary-modal-search" placeholder="Search in list...">
                </div>
                <div id="summary-modal-body">
                    <div class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        Loading list...
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-body-light py-2 d-flex justify-content-between">
                <a href="#" id="summary-modal-full-link" class="btn btn-sm btn-primary d-none">
                    <i class="fas fa-external-link-alt me-1"></i> <span id="summary-modal-full-label">View All</span>
                </a>
                <button type="button" class="btn btn-sm btn-secondary ms-auto" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Monthly Cost Trends Chart
    var ctx = document.getElementById('monthlyCostChart').getContext('2d');
    var monthlyCostChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [
                @foreach($monthlyCosts as $cost)
                    '{{ \Carbon\Carbon::parse($cost->month . "-01")->format("M Y") }}',
                @endforeach
            ],
            datasets: [{
                label: 'Maintenance Cost (৳)',
                data: [
                    @foreach($monthlyCosts as $cost)
                        {{ $cost->total_cost }},
                    @endforeach
                ],
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '৳ ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Clickable Summary Cards
    const cardListUrl = @json(route('maintenance.dashboard.card-list'));

    function escapeHtml(val) {
        return $('<div>').text(val == null ? '' : String(val)).html();
    }

    function renderVehicleStatusBadge(status) {
        switch (status) {
            case 'active': return '<span class="badge bg-success">Active</span>';
            case 'inactive': return '<span class="badge bg-warning text-dark">Inactive</span>';
            case 'scrapped': return '<span class="badge bg-danger">Scrapped</span>';
            default: return '<span class="badge bg-secondary">' + escapeHtml(status) + '</span>';
        }
    }

    function renderCardTable(type, records) {
        if (!records.length) {
            return '<div class="text-center py-4 text-muted"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>No records found.</div>';
        }

        if (type === 'total_vehicles') {
            const rows = records.map(function(item, idx) {
                const ownershipBadge = item.ownership === 'Rented'
                    ? '<span class="badge bg-info text-dark">Rented</span>'
                    : '<span class="badge bg-primary">Owned</span>';

                return '<tr>' +
                    '<td class="text-center">' + (idx + 1) + '</td>' +
                    '<td><a href="' + escapeHtml(item.url) + '" class="fw-semibold text-decoration-none">' + escapeHtml(item.registration_number) + '</a></td>' +
                    '<td>' + escapeHtml(item.vehicle_type) + '</td>' +
                    '<td>' + escapeHtml(item.brand_model) + '</td>' +
                    '<td class="text-center">' + ownershipBadge + '</td>' +
                    '<td class="text-center">' + renderVehicleStatusBadge(item.status) + '</td>' +
                    '<td class="text-center"><a href="' + escapeHtml(item.url) + '" class="btn btn-sm btn-outline-primary py-0 px-2">View</a></td>' +
                    '</tr>';
            }).join('');

            return '<div class="table-responsive"><table class="table table-sm table-bordered table-striped table-hover table-vcenter mb-0" id="summary-list-table">' +
                '<thead class="table-light"><tr>' +
                '<th class="text-center" style="width: 50px;">#</th>' +
                '<th>Registration</th>' +
                '<th>Type</th>' +
                '<th>Brand / Model</th>' +
                '<th class="text-center">Ownership</th>' +
                '<th class="text-center">Status</th>' +
                '<th class="text-center" style="width: 80px;">Action</th>' +
                '</tr></thead><tbody>' + rows + '</tbody></table></div>';
        }

        if (type === 'service_due') {
            const rows = records.map(function(item, idx) {
                let dueBadge = '<span class="text-muted">N/A</span>';
                if (item.days_until_due !== null) {
                    if (item.days_until_due < 0) {
                        dueBadge = '<span class="badge bg-danger">' + Math.abs(item.days_until_due) + 'd overdue</span>';
                    } else if (item.days_until_due <= 7) {
                        dueBadge = '<span class="badge bg-warning text-dark">' + item.days_until_due + 'd left</span>';
                    } else {
                        dueBadge = '<span class="badge bg-success">' + item.days_until_due + 'd left</span>';
                    }
                }

                let kmHtml = '<span class="text-muted">Not Set</span>';
                if (item.next_due_km !== null) {
                    kmHtml = Number(item.next_due_km).toLocaleString() + ' km';
                    if (item.km_until_due !== null) {
                        kmHtml += '<br><small class="text-muted">(' + Math.abs(Number(item.km_until_due)).toLocaleString() + ' km ' + (item.km_until_due < 0 ? 'overdue' : 'left') + ')</small>';
                    }
                }

                const statusBadge = item.is_overdue
                    ? '<span class="badge bg-danger">Overdue</span>'
                    : '<span class="badge bg-warning text-dark">Due Soon</span>';

                return '<tr class="' + (item.is_overdue ? 'table-danger' : '') + '">' +
                    '<td class="text-center">' + (idx + 1) + '</td>' +
                    '<td><a href="' + escapeHtml(item.url) + '" class="fw-semibold text-decoration-none">' + escapeHtml(item.registration_number) + '</a><br><small class="text-muted">' + escapeHtml(item.brand_model) + '</small></td>' +
                    '<td>' + escapeHtml(item.last_service_date) + '</td>' +
                    '<td>' + escapeHtml(item.next_due_date) + '</td>' +
                    '<td class="text-center">' + dueBadge + '</td>' +
                    '<td class="text-end">' + kmHtml + '</td>' +
                    '<td class="text-center">' + statusBadge + '</td>' +
                    '</tr>';
            }).join('');

            return '<div class="table-responsive"><table class="table table-sm table-bordered table-striped table-hover table-vcenter mb-0" id="summary-list-table">' +
                '<thead class="table-light"><tr>' +
                '<th class="text-center" style="width: 50px;">#</th>' +
                '<th>Vehicle</th>' +
                '<th>Last Service</th>' +
                '<th>Next Due Date</th>' +
                '<th class="text-center">Days Until Due</th>' +
                '<th class="text-end">Next Due KM</th>' +
                '<th class="text-center">Status</th>' +
                '</tr></thead><tbody>' + rows + '</tbody></table></div>';
        }

        // pending_invoices or overdue_invoices
        const rows = records.map(function(item, idx) {
            const overdueNote = (item.days_overdue !== null && item.days_overdue > 0)
                ? '<br><small class="text-danger fw-semibold">' + item.days_overdue + 'd overdue</small>'
                : '';

            return '<tr>' +
                '<td class="text-center">' + (idx + 1) + '</td>' +
                '<td><a href="' + escapeHtml(item.url) + '" class="fw-semibold text-decoration-none">' + escapeHtml(item.invoice_number) + '</a></td>' +
                '<td>' + escapeHtml(item.vendor_name) + '</td>' +
                '<td>' + escapeHtml(item.vehicle) + '</td>' +
                '<td>' + escapeHtml(item.invoice_date) + '</td>' +
                '<td>' + escapeHtml(item.due_date) + overdueNote + '</td>' +
                '<td class="text-end">৳ ' + escapeHtml(item.total_amount) + '</td>' +
                '<td class="text-end fw-semibold">৳ ' + escapeHtml(item.outstanding_amount) + '</td>' +
                '<td class="text-center"><span class="badge bg-' + escapeHtml(item.payment_status_badge) + '">' + escapeHtml(item.payment_status_label) + '</span></td>' +
                '<td class="text-center"><a href="' + escapeHtml(item.url) + '" class="btn btn-sm btn-outline-primary py-0 px-2">View</a></td>' +
                '</tr>';
        }).join('');

        return '<div class="table-responsive"><table class="table table-sm table-bordered table-striped table-hover table-vcenter mb-0" id="summary-list-table">' +
            '<thead class="table-light"><tr>' +
            '<th class="text-center" style="width: 50px;">#</th>' +
            '<th>Invoice #</th>' +
            '<th>Vendor</th>' +
            '<th>Vehicle</th>' +
            '<th>Invoice Date</th>' +
            '<th>Due Date</th>' +
            '<th class="text-end">Total</th>' +
            '<th class="text-end">Outstanding</th>' +
            '<th class="text-center">Status</th>' +
            '<th class="text-center" style="width: 80px;">Action</th>' +
            '</tr></thead><tbody>' + rows + '</tbody></table></div>';
    }

    function openSummaryModal(card) {
        const type = $(card).data('card-type');
        const title = $(card).data('card-title');
        const modalEl = document.getElementById('summaryListModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        $('#summary-modal-title').text(title);
        $('#summary-modal-count').text('...');
        $('#summary-modal-search').val('');
        $('#summary-modal-search-wrap').addClass('d-none');
        $('#summary-modal-full-link').addClass('d-none').attr('href', '#');
        $('#summary-modal-body').html('<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>Loading list...</div>');

        modal.show();

        $.getJSON(cardListUrl, { type: type })
            .done(function(res) {
                const records = res.records || [];
                $('#summary-modal-title').text(res.title || title);
                $('#summary-modal-count').text(records.length);

                if (res.full_url) {
                    $('#summary-modal-full-link')
                        .attr('href', res.full_url)
                        .removeClass('d-none');
                    $('#summary-modal-full-label').text(res.full_label || 'View Full Page');
                }

                if (records.length > 0) {
                    $('#summary-modal-search-wrap').removeClass('d-none');
                }

                $('#summary-modal-body').html(renderCardTable(type, records));
            })
            .fail(function() {
                $('#summary-modal-count').text('0');
                $('#summary-modal-body').html('<div class="alert alert-danger mb-0">Failed to load list. Please try again.</div>');
            });
    }

    $(document).on('click', '.summary-card-clickable', function() {
        openSummaryModal(this);
    });

    $(document).on('keydown', '.summary-card-clickable', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openSummaryModal(this);
        }
    });

    $(document).on('input', '#summary-modal-search', function() {
        const term = $(this).val().toLowerCase().trim();
        $('#summary-list-table tbody tr').each(function() {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(term) !== -1);
        });
    });
});
</script>
@endsection
