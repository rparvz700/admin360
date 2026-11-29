<!-- Expiring Documents Modal -->
<div class="modal fade" id="expiringDocumentsModal" tabindex="-1" aria-labelledby="expiringDocumentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-warning-light py-2">
                <h5 class="modal-title fs-sm fw-bold text-dark mb-0" id="expiringDocumentsModalLabel">
                    <i class="fa fa-exclamation-triangle text-warning me-2"></i>
                    {{ $entityLabel }} Documents Expiring Within {{ $expiryDays }} Days
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 fs-sm" id="expiring-documents-body">
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-warning me-2" role="status"></div>
                    Loading expiring documents...
                </div>
            </div>
            <div class="modal-footer bg-body-light py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Entity Documents Details Modal -->
<div class="modal fade" id="entityDocumentsModal" tabindex="-1" aria-labelledby="entityDocumentsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-body-light py-2">
                <h5 class="modal-title fs-sm fw-bold text-dark mb-0" id="entityDocumentsModalLabel">
                    <i class="fa fa-folder-open text-primary me-2"></i>
                    Documents: <span id="entity-docs-title"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 fs-sm" id="entity-documents-body">
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                    Loading documents...
                </div>
            </div>
            <div class="modal-footer bg-body-light py-2 d-flex justify-content-between">
                <a href="#" id="entity-docs-manage-link" class="btn btn-sm btn-primary d-none">
                    <i class="fa fa-external-link-alt me-1"></i> Manage Documents
                </a>
                <button type="button" class="btn btn-sm btn-secondary ms-auto" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        const expiringUrl = @json($expiringUrl);
        const documentsUrlTemplate = @json($documentsUrlTemplate);
        const entityLabel = @json($entityLabel);
        const codeLabel = @json($codeLabel);

        function escapeHtml(val) {
            return $('<div>').text(val == null ? '' : String(val)).html();
        }

        function renderStatusBadge(doc) {
            if (doc.expiry_status === 'expired') {
                return '<span class="badge bg-danger">Expired (' + Math.abs(doc.days_remaining) + 'd ago)</span>';
            }
            if (doc.expiry_status === 'expiring_soon') {
                const label = doc.days_remaining === 0
                    ? 'Expires Today'
                    : doc.days_remaining + ' day' + (doc.days_remaining === 1 ? '' : 's') + ' left';
                return '<span class="badge bg-warning text-dark">' + label + '</span>';
            }
            if (doc.expiry_status === 'valid') {
                return '<span class="badge bg-success">Valid</span>';
            }
            return '<span class="badge bg-secondary">No Expiry</span>';
        }

        $(document).on('click', '#expiring-docs-card', function() {
            const modalEl = document.getElementById('expiringDocumentsModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            const body = $('#expiring-documents-body');

            body.html('<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-warning me-2" role="status"></div>Loading expiring documents...</div>');
            modal.show();

            $.getJSON(expiringUrl)
                .done(function(res) {
                    const records = res.records || [];
                    if (!records.length) {
                        body.html('<div class="text-center py-4 text-muted"><i class="fa fa-check-circle fa-2x text-success mb-2 d-block"></i>No ' + escapeHtml(entityLabel.toLowerCase()) + ' documents expiring within the next ' + escapeHtml(res.expiry_days) + ' days.</div>');
                        return;
                    }

                    let rows = records.map(function(item, idx) {
                        const fileHtml = item.file_url
                            ? '<a href="' + escapeHtml(item.file_url) + '" target="_blank" class="btn btn-sm btn-alt-info py-0 px-2"><i class="fa fa-file me-1"></i>View</a>'
                            : '<span class="text-muted">No file</span>';

                        return '<tr>' +
                            '<td class="text-center">' + (idx + 1) + '</td>' +
                            '<td><div class="fw-semibold text-dark">' + escapeHtml(item.entity_name) + '</div><div class="fs-xs text-muted">' + escapeHtml(item.entity_sub || '') + '</div></td>' +
                            '<td><span class="badge bg-secondary">' + escapeHtml(item.entity_code || '-') + '</span></td>' +
                            '<td class="fw-medium">' + escapeHtml(item.category_name) + '</td>' +
                            '<td>' + escapeHtml(item.issue_date || '-') + '</td>' +
                            '<td>' + escapeHtml(item.expiry_date || '-') + '</td>' +
                            '<td class="text-center">' + renderStatusBadge(item) + '</td>' +
                            '<td class="text-center">' + fileHtml + '</td>' +
                            '<td class="text-center"><a href="' + escapeHtml(item.show_url) + '#attached-documents-section" class="btn btn-sm btn-alt-primary py-0 px-2"><i class="fa fa-eye me-1"></i>Profile</a></td>' +
                            '</tr>';
                    }).join('');

                    body.html(
                        '<div class="table-responsive">' +
                            '<table class="table table-sm table-bordered table-striped table-vcenter table-hover mb-0">' +
                                '<thead><tr>' +
                                    '<th class="text-center">#</th>' +
                                    '<th>' + escapeHtml(entityLabel) + '</th>' +
                                    '<th>' + escapeHtml(codeLabel) + '</th>' +
                                    '<th>Document Category</th>' +
                                    '<th>Issue Date</th>' +
                                    '<th>Expiry Date</th>' +
                                    '<th class="text-center">Status</th>' +
                                    '<th class="text-center">File</th>' +
                                    '<th class="text-center">Action</th>' +
                                '</tr></thead>' +
                                '<tbody>' + rows + '</tbody>' +
                            '</table>' +
                        '</div>'
                    );
                })
                .fail(function() {
                    body.html('<div class="alert alert-danger mb-0">Failed to load expiring documents.</div>');
                });
        });

        $(document).on('click', '.btn-view-documents', function() {
            const id = $(this).data('id');
            const name = $(this).data('name') || '';
            const url = documentsUrlTemplate.replace('__ID__', id);
            const modalEl = document.getElementById('entityDocumentsModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            const body = $('#entity-documents-body');
            const manageLink = $('#entity-docs-manage-link');

            $('#entity-docs-title').text(name);
            manageLink.addClass('d-none').attr('href', '#');
            body.html('<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>Loading documents...</div>');
            modal.show();

            $.getJSON(url)
                .done(function(res) {
                    if (res.show_url) {
                        manageLink.attr('href', res.show_url + '#attached-documents-section').removeClass('d-none');
                    }
                    const docs = res.documents || [];
                    if (!docs.length) {
                        body.html('<div class="text-center py-4 text-muted"><i class="fa fa-folder-open fa-2x mb-2 d-block opacity-50"></i>No documents attached yet.</div>');
                        return;
                    }

                    let rows = docs.map(function(doc, idx) {
                        const attrs = (doc.attributes || []).length
                            ? doc.attributes.map(function(a) {
                                return '<span class="badge bg-light text-dark border me-1 mb-1">' + escapeHtml(a.name) + ': <strong>' + escapeHtml(a.value || '-') + '</strong></span>';
                            }).join('')
                            : '<span class="text-muted">-</span>';

                        const fileHtml = doc.file_url
                            ? '<a href="' + escapeHtml(doc.file_url) + '" target="_blank" class="btn btn-sm btn-alt-info py-0 px-2"><i class="fa fa-file me-1"></i>View File</a>'
                            : '<span class="text-muted">No file</span>';

                        return '<tr>' +
                            '<td class="text-center">' + (idx + 1) + '</td>' +
                            '<td class="fw-semibold text-dark">' + escapeHtml(doc.category_name) + '</td>' +
                            '<td>' + escapeHtml(doc.issue_date || '-') + '</td>' +
                            '<td>' + escapeHtml(doc.expiry_date || '-') + '</td>' +
                            '<td class="text-center">' + renderStatusBadge(doc) + '</td>' +
                            '<td>' + attrs + '</td>' +
                            '<td class="text-center">' + fileHtml + '</td>' +
                            '</tr>';
                    }).join('');

                    body.html(
                        '<div class="table-responsive">' +
                            '<table class="table table-sm table-bordered table-striped table-vcenter table-hover mb-0">' +
                                '<thead><tr>' +
                                    '<th class="text-center">#</th>' +
                                    '<th>Category</th>' +
                                    '<th>Issue Date</th>' +
                                    '<th>Expiry Date</th>' +
                                    '<th class="text-center">Status</th>' +
                                    '<th>Attributes</th>' +
                                    '<th class="text-center">Attachment</th>' +
                                '</tr></thead>' +
                                '<tbody>' + rows + '</tbody>' +
                            '</table>' +
                        '</div>'
                    );
                })
                .fail(function() {
                    body.html('<div class="alert alert-danger mb-0">Failed to load document details.</div>');
                });
        });
    })();
</script>
