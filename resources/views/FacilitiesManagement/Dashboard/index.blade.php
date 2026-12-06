@extends('Partials.app', ['activeMenu' => 'dashboard'])

@section('title')
    {{ config('app.name') }} - Dashboard
@endsection

@section('content')
    <div class="content">
        <!-- Header -->
        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center mb-3">
            <div>
                <h1 class="h3 fw-bold mb-1">Operations Dashboard</h1>
                <p class="text-muted fs-sm mb-0">Live overview across facilities, fleet, compliance, tickets, and invoices.</p>
            </div>
            <div class="mt-2 mt-sm-0 d-flex gap-2">
                <a href="{{ route('tickets.create') }}" class="btn btn-sm btn-primary">
                    <i class="fa fa-plus me-1"></i> New Ticket
                </a>
                <a href="{{ route('invoices.index') }}" class="btn btn-sm btn-alt-secondary">
                    <i class="fa fa-file-invoice me-1"></i> Invoices
                </a>
            </div>
        </div>

        <!-- Executive KPI Strip -->
        <div class="kpi-strip">
            <a href="{{ route('buildings.index') }}" class="kpi-strip-item kpi-clickable text-decoration-none">
                <div class="kpi-strip-label"><i class="fa fa-building text-muted"></i> Buildings &amp; Floors</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $buildingsCount }} <span class="fw-normal text-muted fs-xs">/ {{ $floorsCount }} floors</span></span>
                </div>
            </a>

            <a href="{{ route('agreements.index') }}" class="kpi-strip-item kpi-clickable text-decoration-none">
                <div class="kpi-strip-label"><i class="fa fa-file-contract text-muted"></i> Active Agreements</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $agreementsActive }} <span class="fw-normal text-muted fs-xs">of {{ $agreementsTotal }}</span></span>
                    @if ($agreementsExpiringSoon > 0)
                        <span class="badge bg-warning text-dark">{{ $agreementsExpiringSoon }} expiring</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('vehicles.index') }}" class="kpi-strip-item kpi-clickable text-decoration-none">
                <div class="kpi-strip-label"><i class="fa fa-car text-muted"></i> Fleet &amp; Drivers</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $vehiclesTotal }} <span class="fw-normal text-muted fs-xs">/ {{ $driversTotal }} drivers</span></span>
                </div>
            </a>

            <a href="{{ auth()->user()->can('admin-ticket-management') ? route('admin.tickets.index') : route('tickets.index') }}" class="kpi-strip-item kpi-clickable text-decoration-none">
                <div class="kpi-strip-label"><i class="fa fa-ticket-alt text-muted"></i> Open Tickets</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value">{{ $ticketsOpen }}</span>
                    @if ($ticketsPending > 0)
                        <span class="badge bg-warning text-dark">{{ $ticketsPending }} pending</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('invoices.index') }}" class="kpi-strip-item kpi-clickable {{ $invoicesOverdue > 0 ? 'kpi-alert' : '' }} text-decoration-none">
                <div class="kpi-strip-label"><i class="fa fa-coins {{ $invoicesOverdue > 0 ? 'text-danger' : 'text-muted' }}"></i> Outstanding Invoices</div>
                <div class="kpi-strip-value-row">
                    <span class="kpi-strip-value {{ $invoicesOverdue > 0 ? 'text-danger' : '' }}">৳ {{ number_format($outstandingInvoiceAmount, 0) }}</span>
                </div>
            </a>
        </div>

        <!-- Domain Breakdown Row -->
        <div class="row g-3 mb-4">
            <!-- Facilities & Electricity -->
            <div class="col-lg-4">
                <div class="block block-rounded border h-100 mb-0">
                    <div class="block-header block-header-default py-2">
                        <h3 class="block-title fs-sm fw-bold">
                            <i class="fa fa-bolt text-warning me-1"></i> Facilities &amp; Electricity
                        </h3>
                        <a href="{{ route('electricity.bills.index') }}" class="fs-xs fw-semibold text-primary">Bills &rarr;</a>
                    </div>
                    <div class="block-content p-0">
                        <table class="table table-sm table-vcenter table-hover fs-sm mb-0">
                            <tbody>
                                <tr>
                                    <td class="text-muted ps-3">Assets (Active / Total)</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <a href="{{ route('assets.index') }}" class="text-dark">{{ $assetsActive }} / {{ $assetsTotal }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Electricity Meters (Active)</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <a href="{{ route('electricity.meters.index') }}" class="text-dark">{{ $metersActive }} / {{ $metersTotal }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Pending Electricity Bills</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <span class="badge bg-{{ $billsPendingCount > 0 ? 'warning text-dark' : 'secondary' }}">{{ $billsPendingCount }}</span>
                                        <span class="text-muted ms-1">(৳ {{ number_format($billsPendingAmount, 0) }})</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Bills Paid This Month</td>
                                    <td class="text-end fw-semibold pe-3 text-success">{{ $billsPaidThisMonth }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Agreements Expiring (30d)</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <span class="badge bg-{{ $agreementsExpiringSoon > 0 ? 'warning text-dark' : 'success' }}">{{ $agreementsExpiringSoon }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Fleet & Compliance -->
            <div class="col-lg-4">
                <div class="block block-rounded border h-100 mb-0">
                    <div class="block-header block-header-default py-2">
                        <h3 class="block-title fs-sm fw-bold">
                            <i class="fa fa-car text-primary me-1"></i> Fleet &amp; Compliance
                        </h3>
                        <a href="{{ route('vehicles.index') }}" class="fs-xs fw-semibold text-primary">Fleet &rarr;</a>
                    </div>
                    <div class="block-content p-0">
                        <table class="table table-sm table-vcenter table-hover fs-sm mb-0">
                            <tbody>
                                <tr>
                                    <td class="text-muted ps-3">Vehicles (Active / Total)</td>
                                    <td class="text-end fw-semibold pe-3">{{ $vehiclesActive }} / {{ $vehiclesTotal }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Ownership (Owned / Rented)</td>
                                    <td class="text-end fw-semibold pe-3">{{ $vehiclesOwned }} / {{ $vehiclesRented }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Ongoing Maintenances</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <a href="{{ route('maintenance.maintenances.index') }}" class="badge bg-{{ $ongoingMaintenances > 0 ? 'info' : 'secondary' }}">{{ $ongoingMaintenances }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Expiring Vehicle Docs ({{ $expiryAlertDays }}d)</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <a href="{{ route('vehicles.index') }}" class="badge bg-{{ $vehicleExpiringDocsCount > 0 ? 'warning text-dark' : 'success' }}">{{ $vehicleExpiringDocsCount }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Expiring Driver Docs ({{ $expiryAlertDays }}d) &bull; Expired</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <a href="{{ route('drivers.index') }}" class="badge bg-{{ $driverExpiringDocsCount > 0 ? 'warning text-dark' : 'success' }}">{{ $driverExpiringDocsCount }}</a>
                                        <span class="badge bg-{{ $expiredDocsCount > 0 ? 'danger' : 'secondary' }} ms-1">{{ $expiredDocsCount }} expired</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Invoices & Support -->
            <div class="col-lg-4">
                <div class="block block-rounded border h-100 mb-0">
                    <div class="block-header block-header-default py-2">
                        <h3 class="block-title fs-sm fw-bold">
                            <i class="fa fa-file-invoice-dollar text-success me-1"></i> Invoices &amp; Support
                        </h3>
                        <a href="{{ route('vendors.index') }}" class="fs-xs fw-semibold text-primary">{{ $vendorsActive }} Vendors &rarr;</a>
                    </div>
                    <div class="block-content p-0">
                        <table class="table table-sm table-vcenter table-hover fs-sm mb-0">
                            <tbody>
                                <tr>
                                    <td class="text-muted ps-3">Invoices Pending / Partial</td>
                                    <td class="text-end fw-semibold pe-3">{{ $invoicesPending }} / {{ $invoicesPartial }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Invoices Overdue / Paid</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <span class="text-{{ $invoicesOverdue > 0 ? 'danger' : 'muted' }}">{{ $invoicesOverdue }}</span> / <span class="text-success">{{ $invoicesPaid }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Tickets Pending</td>
                                    <td class="text-end fw-semibold pe-3">
                                        <span class="badge bg-{{ $ticketsPending > 0 ? 'warning text-dark' : 'secondary' }}">{{ $ticketsPending }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Tickets Assigned / In Progress</td>
                                    <td class="text-end fw-semibold pe-3">{{ $ticketsAssigned }} / {{ $ticketsInProgress }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted ps-3">Tickets Completed</td>
                                    <td class="text-end fw-semibold pe-3 text-success">{{ $ticketsCompleted }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actionable Lists -->
        <div class="row g-3">
            <!-- Upcoming Expiring Documents -->
            <div class="col-xl-6">
                <div class="block block-rounded border h-100 mb-0">
                    <div class="block-header block-header-default py-2">
                        <h3 class="block-title fs-sm fw-bold">
                            <i class="fa fa-calendar-times text-danger me-1"></i> Documents Expiring Within {{ $expiryAlertDays }} Days
                        </h3>
                    </div>
                    <div class="block-content fs-sm p-3">
                        @if ($upcomingExpiringDocs->isEmpty())
                            <div class="text-center py-4 text-muted">
                                <i class="fa fa-check-circle text-success fs-3 mb-2 d-block"></i>
                                No driver or vehicle documents expiring within {{ $expiryAlertDays }} days.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped table-vcenter table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Record</th>
                                            <th>Document</th>
                                            <th>Expiry</th>
                                            <th class="text-center">Remaining</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($upcomingExpiringDocs as $doc)
                                            @php
                                                $isVehicle = $doc->documentable_type === \App\Models\Vehicle::class;
                                                $owner = $doc->documentable;
                                                $label = $isVehicle ? ($owner->registration_number ?? 'Vehicle') : ($owner->full_name ?? $owner->name ?? 'Driver');
                                                $url = $isVehicle ? route('vehicles.show', $owner->id) : route('drivers.show', $owner->id);
                                                $daysLeft = (int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($doc->expiry_date)->startOfDay(), false);
                                            @endphp
                                            <tr>
                                                <td>
                                                    <span class="badge bg-{{ $isVehicle ? 'primary' : 'info' }}">{{ $isVehicle ? 'Vehicle' : 'Driver' }}</span>
                                                </td>
                                                <td>
                                                    <a href="{{ $url }}#attached-documents-section" class="fw-semibold text-dark">{{ $label }}</a>
                                                </td>
                                                <td>{{ $doc->category->category_name ?? 'Uncategorized' }}</td>
                                                <td>{{ \Carbon\Carbon::parse($doc->expiry_date)->format('d M, Y') }}</td>
                                                <td class="text-center">
                                                    <span class="badge bg-{{ $daysLeft === 0 ? 'danger' : 'warning text-dark' }}">
                                                        {{ $daysLeft === 0 ? 'Today' : $daysLeft . 'd' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Recent Open Tickets -->
            <div class="col-xl-6">
                <div class="block block-rounded border h-100 mb-0">
                    <div class="block-header block-header-default py-2">
                        <h3 class="block-title fs-sm fw-bold">
                            <i class="fa fa-ticket-alt text-primary me-1"></i> Recent Open Tickets
                        </h3>
                        <a href="{{ auth()->user()->can('admin-ticket-management') ? route('admin.tickets.index') : route('tickets.index') }}" class="fs-xs fw-semibold text-primary">View All &rarr;</a>
                    </div>
                    <div class="block-content fs-sm p-3">
                        @if ($recentOpenTickets->isEmpty())
                            <div class="text-center py-4 text-muted">
                                <i class="fa fa-check-circle text-success fs-3 mb-2 d-block"></i>
                                No open tickets at the moment.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped table-vcenter table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Ticket #</th>
                                            <th>Title</th>
                                            <th>Requester</th>
                                            <th class="text-center">Priority</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($recentOpenTickets as $ticket)
                                            @php
                                                $ticketUrl = auth()->user()->can('admin-ticket-management')
                                                    ? route('admin.tickets.show', $ticket->id)
                                                    : route('tickets.show', $ticket->id);
                                            @endphp
                                            <tr>
                                                <td class="text-nowrap">
                                                    <a href="{{ $ticketUrl }}" class="fw-semibold">{{ $ticket->ticket_number }}</a>
                                                </td>
                                                <td>{{ \Illuminate\Support\Str::limit($ticket->title, 36) }}</td>
                                                <td>{{ $ticket->user->name ?? 'N/A' }}</td>
                                                <td class="text-center">
                                                    <span class="badge bg-{{ $ticket->priority_color }}">{{ ucfirst($ticket->priority) }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-{{ $ticket->status_color }}">{{ ucwords(str_replace('_', ' ', $ticket->status)) }}</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Recent Unpaid Invoices -->
            <div class="col-12">
                <div class="block block-rounded border mb-0">
                    <div class="block-header block-header-default py-2">
                        <h3 class="block-title fs-sm fw-bold">
                            <i class="fa fa-file-invoice text-warning me-1"></i> Unpaid &amp; Partial Invoices
                        </h3>
                        <a href="{{ route('invoices.index') }}" class="fs-xs fw-semibold text-primary">All Invoices &rarr;</a>
                    </div>
                    <div class="block-content fs-sm p-3">
                        @if ($recentUnpaidInvoices->isEmpty())
                            <div class="text-center py-3 text-muted">All invoices are settled.</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped table-vcenter table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Invoice #</th>
                                            <th>Vendor</th>
                                            <th>Invoice Date</th>
                                            <th class="text-end">Total Amount</th>
                                            <th class="text-end">Outstanding</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($recentUnpaidInvoices as $invoice)
                                            <tr>
                                                <td class="text-nowrap">
                                                    <a href="{{ route('invoices.show', $invoice->id) }}" class="fw-semibold">{{ $invoice->invoice_number }}</a>
                                                </td>
                                                <td>{{ $invoice->vendor->name ?? 'N/A' }}</td>
                                                <td>{{ $invoice->invoice_date ? $invoice->invoice_date->format('d M, Y') : '-' }}</td>
                                                <td class="text-end">৳ {{ number_format($invoice->total_amount, 2) }}</td>
                                                <td class="text-end fw-semibold text-danger">৳ {{ number_format($invoice->getOutstandingAmount(), 2) }}</td>
                                                <td class="text-center">
                                                    <span class="badge bg-{{ $invoice->getPaymentStatusBadge() }}">{{ $invoice->getPaymentStatusLabel() }}</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
