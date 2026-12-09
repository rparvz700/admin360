@extends('Partials.app', ['activeMenu' => 'assets'])

@section('title')
    {{ config('app.name') }} | Assets
@endsection

@section('page_title')
    Asset List
@endsection

@section('styles')
    <!-- DataTables & Plugins CSS -->
    <link rel="stylesheet" href="{{ asset('js/plugins/datatables-bs5/css/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('js/plugins/datatables-buttons-bs5/css/buttons.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('js/plugins/datatables-responsive-bs5/css/responsive.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="https://cdn.datatables.net/colreorder/1.7.0/css/colReorder.bootstrap5.min.css">
    <link rel="stylesheet" href="{{ asset('js/plugins/select2/css/select2.min.css') }}">

    <style>
        /* Category tabs (same look as the Electricity Bills tabs) */
        .asset-category-nav {
            flex-wrap: nowrap;
            overflow-x: auto;
        }

        .asset-category-nav .nav-link {
            font-weight: 600;
            color: #4b5563;
            border-bottom: 2px solid transparent;
            border-radius: 0;
            padding: 0.75rem 1.25rem;
            white-space: nowrap;
        }

        .asset-category-nav .nav-link.active {
            color: #2563eb;
            background-color: transparent;
            border-bottom-color: #2563eb;
        }

        .asset-category-nav .nav-link:hover:not(.active) {
            color: #111827;
            border-bottom-color: #d1d5db;
        }

        .asset-category-nav .nav-link .badge {
            font-weight: 600;
        }

        /* Modal Sidebar Style */
        .modal-dialog-right {
            margin-right: 0;
            margin-top: 0;
            margin-bottom: 0;
            height: 100vh;
        }

        .modal-dialog-right .modal-content {
            height: 100vh;
            border-radius: 0;
        }

        .form-check-input:checked {
            background-color: #0665d0;
            border-color: #0665d0;
        }

        /* Table */
        #assets-table {
            width: 100% !important;
            min-width: 1500px;
        }

        #assets-table th,
        #assets-table td {
            white-space: nowrap;
            vertical-align: middle;
        }

        #assets-table th.asset-status-column,
        #assets-table td.asset-status-column {
            min-width: 90px;
            text-align: center;
        }

        #assets-table th.asset-actions-column,
        #assets-table td.asset-actions-column {
            min-width: 118px;
            text-align: center;
        }

        .dataTables_wrapper .dataTables_scroll {
            border: 1px solid #dee2e6;
            border-radius: .25rem;
            overflow: hidden;
        }

        .dataTables_wrapper .dataTables_scrollHead table,
        .dataTables_wrapper .dataTables_scrollBody table {
            margin-bottom: 0 !important;
        }

        .dataTables_scrollBody {
            border-bottom: none !important;
            overflow-x: auto !important;
        }
    </style>
@endsection

@section('content')
    <div class="content">
        <div class="block block-rounded">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-0 rounded-0" role="alert">
                    <i class="fa fa-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-0 rounded-0" role="alert">
                    <i class="fa fa-exclamation-circle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="block-header block-header-default">
                <h3 class="block-title"><i class="fa fa-boxes-stacked text-primary me-2"></i> Asset Register</h3>
                @can('create-asset')
                    <div class="block-options">
                        <a href="{{ route('assets.create') }}" id="btn-add-asset" class="btn btn-sm btn-primary">
                            <i class="fa fa-plus me-1"></i> Add Asset
                        </a>
                    </div>
                @endcan
            </div>

            <!-- Category Tabs -->
            <div class="bg-body-extra-light border-bottom">
                <ul class="nav asset-category-nav px-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link active category-filter" data-category-id="all">
                            All Assets
                            <span class="badge rounded-pill bg-body-dark text-dark ms-1">{{ number_format($totalAssets) }}</span>
                        </button>
                    </li>
                    @foreach ($categories as $category)
                        <li class="nav-item" role="presentation">
                            <button type="button" class="nav-link category-filter"
                                data-category-id="{{ $category->category_name }}">
                                {{ $category->category_name }}
                                <span class="badge rounded-pill bg-body-dark text-dark ms-1">{{ number_format($category->assets_count) }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="block-content block-content-full fs-sm">
                <!-- Filters Toolbar -->
                <div class="row g-2 mb-4 bg-body-light p-3 rounded mx-0 border">
                    <div class="col-sm-6 col-lg-4 col-xl">
                        <label class="form-label fs-sm fw-semibold" for="filter_category">Category</label>
                        <select class="form-select select2" id="filter_category" style="width: 100%;">
                            <option value="all">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->category_name }}">{{ $category->category_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-4 col-xl">
                        <label class="form-label fs-sm fw-semibold" for="filter_project">Project</label>
                        <select class="form-select select2 asset-filter" id="filter_project" data-default="all" style="width: 100%;">
                            <option value="all">All Projects</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-4 col-xl">
                        <label class="form-label fs-sm fw-semibold" for="filter_site">Site</label>
                        <select class="form-select select2 asset-filter" id="filter_site" data-default="all" style="width: 100%;">
                            <option value="all">All Sites</option>
                            @foreach ($sites as $site)
                                <option value="{{ $site->id }}">{{ $site->code ? $site->code . ' - ' : '' }}{{ $site->site_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-4 col-xl">
                        <label class="form-label fs-sm fw-semibold" for="filter_subcenter">Subcenter</label>
                        <select class="form-select select2 asset-filter" id="filter_subcenter" data-default="all" style="width: 100%;">
                            <option value="all">All Subcenters</option>
                            @foreach ($subcenters as $subcenter)
                                <option value="{{ $subcenter }}">{{ $subcenter }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-4 col-xl">
                        <label class="form-label fs-sm fw-semibold" for="filter_status">Status</label>
                        <select class="form-select select2 asset-filter" id="filter_status" data-default="all" style="width: 100%;">
                            <option value="all">All Statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-4 col-xl">
                        <label class="form-label fs-sm fw-semibold" for="filter_warranty">Warranty</label>
                        <select class="form-select select2 asset-filter" id="filter_warranty" data-default="all" style="width: 100%;">
                            <option value="all">All Warranties</option>
                            <option value="valid">In Warranty</option>
                            <option value="expiring">Expiring (30 Days)</option>
                            <option value="expired">Expired</option>
                            <option value="none">No Warranty Date</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-4 col-xl-auto d-flex align-items-end">
                        <button type="button" class="btn btn-alt-secondary w-100" id="reset_filters_btn" title="Reset Filters">
                            <i class="fa fa-redo me-1"></i> Reset
                        </button>
                    </div>
                </div>

                <table id="assets-table"
                    class="table table-sm table-bordered table-striped table-vcenter table-hover js-dataTable-full">
                    <thead>
                        <!-- Header is built in JS from the column list -->
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <!-- Column Settings Modal (Standard Bootstrap 5 Modal) -->
    @include('Partials.column_settings_modal')
@endsection

@section('scripts')
    <script src="{{ asset('js/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-bs5/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-responsive-bs5/js/responsive.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-buttons/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('js/plugins/datatables-buttons-bs5/js/buttons.bootstrap5.min.js') }}"></script>
    <script src="https://cdn.datatables.net/colreorder/1.7.0/js/dataTables.colReorder.min.js"></script>

    <script>
        $(function() {
            let table = null;
            let selectedCategoryId = 'all';

            const isAdmin = @json(auth()->user()->hasRole('Super Admin'));
            const globalSettingsMap = @json($assetSettings); // Saved layouts, keyed by category
            const categoryAttributes = @json($categoryAttributes); // Attribute columns, keyed by category name
            const createBaseUrl = @json(route('assets.create'));

            // Keep this list (names and order) stable: saved layouts are matched against it.
            const baseColumns = [
                { data: 'id', name: 'id', title: 'ID' },
                { data: 'site_code', name: 'site_code', title: 'Site Code' },
                { data: 'building_floor', name: 'building_floor', title: 'Site Name' },
                { data: 'asset_tag', name: 'asset_tag', title: 'Unique Code' },
                { data: 'floor', name: 'floor', title: 'Floor' },
                { data: 'subcenter', name: 'subcenter', title: 'Subcenter' },
                { data: 'location_within_floor', name: 'location_within_floor', title: 'Location' },
                { data: 'category', name: 'category', title: 'Category' },
                { data: 'brand', name: 'brand', title: 'Brand' },
                { data: 'model', name: 'model', title: 'Model' },
                { data: 'serial_number', name: 'serial_number', title: 'Serial No' },
                { data: 'purchase_date', name: 'purchase_date', title: 'Purchase Date' },
                { data: 'warranty_expiry', name: 'warranty_expiry', title: 'Warranty' },
                { data: 'parent', name: 'parent', title: 'Parent' },
                { data: 'project', name: 'project', title: 'Project' },
                { data: 'status', name: 'status', title: 'Status', className: 'asset-status-column' },
                {
                    data: 'actions',
                    name: 'actions',
                    title: 'Actions',
                    orderable: false,
                    searchable: false,
                    className: 'asset-actions-column'
                }
            ];

            // Filters
            $('#filter_category, .asset-filter.select2').select2({ width: '100%' });

            function filterParams(d) {
                d.category_id = selectedCategoryId;
                d.project_id = $('#filter_project').val();
                d.building_id = $('#filter_site').val();
                d.subcenter = $('#filter_subcenter').val();
                d.status = $('#filter_status').val();
                d.warranty = $('#filter_warranty').val();
            }

            $('.asset-filter').on('change', function() {
                if (table) table.draw();
            });

            $('#reset_filters_btn').on('click', function() {
                $('.asset-filter').each(function() {
                    $(this).val($(this).data('default')).trigger('change.select2');
                });
                if (selectedCategoryId !== 'all') {
                    selectCategory('all'); // rebuilds the table with the reset filters
                } else if (table) {
                    table.search('').draw();
                }
            });

            function escapeHtml(value) {
                return $('<div>').text(value ?? '').html();
            }

            function resetTableMarkup(columns) {
                const headerCells = columns
                    .map(column => `<th>${escapeHtml(column.title || '')}</th>`)
                    .join('');

                $('#assets-table')
                    .empty()
                    .append(`<thead><tr>${headerCells}</tr></thead><tbody></tbody>`);
            }

            function columnSignature(columns) {
                return columns.map(column => column.name || column.data || '').join('|');
            }

            function validSavedState(savedState, columns) {
                return savedState &&
                    Array.isArray(savedState.columns) &&
                    savedState.columns.length === columns.length &&
                    savedState.assetColumnSignature === columnSignature(columns);
            }

            function buildColumns(categoryId) {
                const columns = [...baseColumns];
                (categoryAttributes[categoryId] || []).forEach(attr => {
                    columns.splice(columns.length - 1, 0, {
                        data: 'attr_' + attr.id,
                        name: 'attr_' + attr.id,
                        title: attr.attribute_name,
                        searchable: false,
                        orderable: false,
                        visible: true
                    });
                });
                return columns;
            }

            function loadTable(categoryId) {
                selectedCategoryId = categoryId;

                if ($.fn.DataTable.isDataTable('#assets-table')) {
                    table.destroy();
                }

                const columns = buildColumns(categoryId);
                resetTableMarkup(columns);

                const assetColumnSignature = columnSignature(columns);
                const statusColumnIndex = columns.findIndex(column => column.name === 'status');
                const actionsColumnIndex = columns.findIndex(column => column.name === 'actions');

                table = $('#assets-table').DataTable({
                    processing: true,
                    serverSide: true,
                    stateDuration: -1,
                    order: [[0, 'desc']],
                    pagingType: 'full_numbers',
                    pageLength: 25,
                    lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                    language: {
                        search: '_INPUT_',
                        searchPlaceholder: 'Search assets...',
                        lengthMenu: '_MENU_ per page',
                        processing: '<i class="fa fa-spinner fa-spin me-1"></i> Loading...',
                        emptyTable: '<div class="text-center py-4 text-muted"><i class="fa fa-boxes-stacked fa-2x mb-2 d-block opacity-50"></i>No assets registered yet</div>',
                        zeroRecords: '<div class="text-center py-4 text-muted"><i class="fa fa-filter fa-2x mb-2 d-block opacity-50"></i>No assets match the current filters</div>'
                    },

                    // Admins can reorder columns
                    colReorder: isAdmin ? {
                        fixedColumnsLeft: 1,
                        fixedColumnsRight: 1
                    } : false,

                    // Layout is loaded from the database, per category
                    stateSave: true,
                    stateSaveParams: function(settings, data) {
                        data.assetColumnSignature = assetColumnSignature;
                    },
                    stateLoadCallback: function() {
                        const key = 'assets_table_' + categoryId;
                        try {
                            const savedState = globalSettingsMap[key] ? JSON.parse(globalSettingsMap[key]) : null;

                            if (!validSavedState(savedState, columns)) {
                                return null;
                            }

                            savedState.columns[actionsColumnIndex].visible = true;
                            return savedState;
                        } catch (e) {
                            return null;
                        }
                    },

                    scrollX: true,
                    scrollCollapse: true,
                    autoWidth: false,
                    ajax: {
                        url: @json(route('assets.index')),
                        data: filterParams
                    },
                    columns: columns,
                    columnDefs: [
                        {
                            targets: statusColumnIndex,
                            className: 'asset-status-column',
                            width: '90px'
                        },
                        {
                            targets: actionsColumnIndex,
                            visible: true,
                            orderable: false,
                            searchable: false,
                            className: 'asset-actions-column',
                            width: '118px'
                        }
                    ],
                    dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'<'d-flex justify-content-end gap-2'Bf>>>" +
                        "<'row'<'col-sm-12'tr>>" +
                        "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

                    buttons: isAdmin ? [{
                        text: '<i class="fa fa-cog me-1"></i> Column Settings',
                        className: 'btn btn-sm btn-alt-secondary',
                        action: function() {
                            buildSettingsModal(table);
                            $('#modal-column-settings').modal('show');
                        }
                    }] : [],

                    initComplete: function() {
                        this.api().settings()[0]._assetColumnSignature = assetColumnSignature;

                        if (isAdmin) {
                            buildSettingsModal(this.api());
                            injectSaveButton();
                        }
                    }
                });
            }

            function buildSettingsModal(dtInstance) {
                const container = $('#column-toggle-container');
                container.empty();
                dtInstance.columns().every(function(index) {
                    const column = this;
                    const title = dtInstance.settings()[0].aoColumns[index].sTitle;
                    if (title === 'ID' || title === 'Actions' || title === 'SI' || !title) return;

                    const isChecked = column.visible() ? 'checked' : '';
                    const safeTitle = escapeHtml(title);
                    container.append(`
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input col-toggle-input" type="checkbox"
                                   id="asset_col_${index}" data-column="${index}" ${isChecked}>
                            <label class="form-check-label fw-medium" for="asset_col_${index}">${safeTitle}</label>
                        </div>`);
                });
            }

            // Admin only: save the layout of the current category for all users
            function injectSaveButton() {
                if ($('#btn-save-global').length) return;

                $('<button type="button" id="btn-save-global" class="btn btn-sm btn-alt-success"><i class="fa fa-save me-1"></i> Save for All Users</button>')
                    .prependTo('#modal-column-settings .modal-content .block-content-full')
                    .on('click', function() {
                        const $btn = $(this).prop('disabled', true);
                        const state = table.state();
                        state.assetColumnSignature = table.settings()[0]._assetColumnSignature;
                        $.ajax({
                            url: @json(route('table_settings.save')),
                            method: 'POST',
                            data: {
                                _token: @json(csrf_token()),
                                table_identifier: 'assets_table_' + selectedCategoryId,
                                settings: JSON.stringify(state)
                            },
                            success: function() {
                                const label = selectedCategoryId === 'all' ? 'All Assets' : selectedCategoryId;
                                alert('Layout for ' + label + ' saved for all users.');
                                window.location.reload();
                            },
                            error: function() {
                                $btn.prop('disabled', false);
                                alert('Could not save the layout. Please try again.');
                            }
                        });
                    });
            }

            $(document).on('change', '.col-toggle-input', function() {
                table.column($(this).data('column')).visible(this.checked);
            });

            // Category: the tabs and the Category dropdown stay in sync
            function selectCategory(categoryId) {
                categoryId = String(categoryId);
                if (categoryId === selectedCategoryId && table) return;

                $('.category-filter').removeClass('active')
                    .filter((i, el) => String($(el).data('category-id')) === categoryId)
                    .addClass('active');
                // Namespaced trigger: updates the Select2 display without re-firing our change handler
                $('#filter_category').val(categoryId).trigger('change.select2');

                // Pre-select the category on the Add Asset form
                let createUrl = createBaseUrl;
                if (categoryId !== 'all') {
                    createUrl += '?category=' + encodeURIComponent(categoryId);
                }
                $('#btn-add-asset').attr('href', createUrl);

                loadTable(categoryId);
            }

            $('.category-filter').on('click', function() {
                selectCategory($(this).data('category-id'));
            });

            $('#filter_category').on('change', function() {
                selectCategory($(this).val());
            });

            selectCategory('all');
        });
    </script>
@endsection
