<?php
/**
 * Variables provided by DocumentReviewController
 *
 * @var array<int, array<string, mixed>>|null $documents
 * @var string|null $csrfToken
 */

$documents = isset($documents) && is_array($documents) ? $documents : [];
$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$flashSuccess = '';
if (!empty($_SESSION['success'])) {
    $flashSuccess = (string) $_SESSION['success'];
    unset($_SESSION['success']);
}

$flashError = '';
if (!empty($_SESSION['error'])) {
    $flashError = (string) $_SESSION['error'];
    unset($_SESSION['error']);
}

// Compute summary counts & unique filter options
$totalDocs = count($documents);
$previewableCount = 0;
$uniqueStudents = [];
$uniqueSections = [];
$uniqueDocTypes = [];

foreach ($documents as $doc) {
    $stuNo = trim((string) ($doc['student_number'] ?? ''));
    if ($stuNo !== '') {
        $uniqueStudents[$stuNo] = true;
    }

    $secCode = trim((string) ($doc['section_code'] ?? ''));
    if ($secCode !== '' && strtoupper($secCode) !== 'N/A') {
        $uniqueSections[$secCode] = $secCode;
    }

    $docTypeLabel = ucwords(
        str_replace('_', ' ', trim((string) ($doc['document_type'] ?? '')))
    );
    if ($docTypeLabel !== '') {
        $uniqueDocTypes[$docTypeLabel] = $docTypeLabel;
    }

    $mime = strtolower(trim((string) ($doc['mime_type'] ?? '')));
    if (in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
        $previewableCount++;
    }
}

ksort($uniqueSections);
ksort($uniqueDocTypes);

$uniqueStudentCount = count($uniqueStudents) > 0
    ? count($uniqueStudents)
    : $totalDocs;

?>

<style>
    .dr-wrapper {
        --dr-surface: #ffffff;
        --dr-border: #e2e8f0;
        --dr-text: #0f172a;
        --dr-muted: #64748b;
        --dr-primary: #2563eb;
        --dr-primary-hover: #1d4ed8;
        padding: 24px;
        color: var(--dr-text);
        font-family: inherit;
    }

    /* Header Card */
    .dr-header-card {
        background: var(--dr-surface);
        border: 1px solid var(--dr-border);
        border-radius: 12px;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 18px;
    }

    .dr-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .dr-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .dr-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--dr-text);
    }

    .dr-count-pill {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
        font-size: 12px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        font-variant-numeric: tabular-nums;
    }

    .dr-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--dr-muted);
    }

    /* Flash Alerts */
    .dr-alert {
        border-radius: 10px;
        padding: 13px 16px;
        margin-bottom: 18px;
        font-size: 13.5px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .dr-alert-success {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-left: 4px solid #16a34a;
        color: #166534;
    }

    .dr-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-left: 4px solid #dc2626;
        color: #991b1b;
    }

    /* Summary Strip */
    .dr-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .dr-stat-card {
        background: var(--dr-surface);
        border: 1px solid var(--dr-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    .dr-stat-label {
        font-size: 12px;
        font-weight: 600;
        color: var(--dr-muted);
    }

    .dr-stat-value {
        font-size: 22px;
        font-weight: 700;
        color: var(--dr-text);
        font-variant-numeric: tabular-nums;
    }

    /* Main Table Card */
    .dr-table-card {
        background: var(--dr-surface);
        border: 1px solid var(--dr-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    /* Toolbar */
    .dr-toolbar {
        padding: 14px 18px;
        border-bottom: 1px solid var(--dr-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #fcfcfd;
    }

    .dr-filter-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
    }

    .dr-search-box {
        position: relative;
        flex: 1 1 250px;
        max-width: 360px;
    }

    .dr-search-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }

    .dr-input,
    .dr-select {
        padding: 8px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--dr-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
    }

    .dr-search-input {
        width: 100%;
        padding-left: 33px;
    }

    .dr-input:focus,
    .dr-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .dr-result-count {
        font-size: 12.5px;
        color: var(--dr-muted);
        white-space: nowrap;
    }

    /* Table */
    .dr-table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .dr-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 980px;
        font-size: 13.5px;
    }

    .dr-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid var(--dr-border);
        white-space: nowrap;
    }

    .dr-table td {
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
        color: var(--dr-text);
    }

    .dr-table tbody tr {
        transition: background-color 0.12s ease;
    }

    .dr-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .dr-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Stacked Cell Info */
    .dr-cell-primary {
        font-weight: 600;
        color: #0f172a;
        display: block;
    }

    .dr-cell-secondary {
        font-size: 12px;
        color: var(--dr-muted);
        display: block;
        margin-top: 3px;
        word-break: break-word;
    }

    .dr-doc-pill {
        display: inline-block;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
        font-size: 12px;
        padding: 3px 9px;
        border-radius: 6px;
        border: 1px solid #bfdbfe;
    }

    .dr-section-pill {
        display: inline-block;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        font-size: 11.5px;
        padding: 2px 7.5px;
        border-radius: 6px;
        margin-top: 5px;
    }

    /* Buttons & Badges */
    .dr-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 7px 12px;
        border-radius: 7px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.2;
        transition: all 0.15s ease;
        white-space: nowrap;
        font-family: inherit;
    }

    .dr-btn-preview {
        margin-top: 7px;
        background: #ffffff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .dr-btn-preview:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }

    .dr-btn-approve {
        background: #16a34a;
        color: #ffffff;
    }

    .dr-btn-approve:hover {
        background: #15803d;
    }

    .dr-btn-reject {
        background: #fff1f2;
        color: #dc2626;
        border-color: #fecdd3;
    }

    .dr-btn-reject:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
    }

    .dr-muted-tag {
        display: inline-block;
        margin-top: 6px;
        font-size: 11.5px;
        color: #94a3b8;
        font-style: italic;
    }

    /* Review Form Inside Row */
    .dr-review-box {
        width: 265px;
        max-width: 100%;
    }

    .dr-remarks-label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 4px;
    }

    .dr-remarks-input {
        width: 100%;
        padding: 7px 9px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        font-size: 12.5px;
        color: var(--dr-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        resize: vertical;
        min-height: 52px;
        margin-bottom: 8px;
    }

    .dr-remarks-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .dr-action-buttons {
        display: flex;
        gap: 6px;
        align-items: center;
    }

    /* Sticky Action Column */
    .dr-col-action {
        position: sticky;
        right: 0;
        background: #ffffff;
        box-shadow: -4px 0 8px rgba(15, 23, 42, 0.03);
    }

    .dr-table th.dr-col-action {
        background: #f8fafc;
        z-index: 2;
    }

    .dr-table tbody tr:hover .dr-col-action {
        background: #f8fafc;
    }

    /* Empty State */
    .dr-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--dr-muted);
    }

    .dr-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .dr-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        color: var(--dr-text);
    }

    .dr-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    @media (max-width: 768px) {
        .dr-wrapper {
            padding: 12px;
        }
        .dr-header-card {
            padding: 16px;
        }
    }
</style>

<div class="dr-wrapper">

    <!-- Header -->
    <div class="dr-header-card">
        <div>
            <div class="dr-eyebrow">Enrollment &amp; Admissions</div>
            <div class="dr-title-row">
                <h2 class="dr-title">Document Review Management</h2>
                <span class="dr-count-pill">
                    <?= $totalDocs ?> pending
                </span>
            </div>
            <p class="dr-subtitle">Review and verify documents submitted by students for enrollment.</p>
        </div>
    </div>

    <!-- Flash Alerts -->
    <?php if ($flashSuccess !== ''): ?>
        <div class="dr-alert dr-alert-success" role="status">
            <span><?= $escape($flashSuccess) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
        <div class="dr-alert dr-alert-error" role="alert">
            <span><?= $escape($flashError) ?></span>
        </div>
    <?php endif; ?>

    <!-- Summary Strip -->
    <?php if (!empty($documents)): ?>
        <div class="dr-stats-grid">
            <div class="dr-stat-card">
                <span class="dr-stat-label">Pending Documents</span>
                <span class="dr-stat-value" style="color:#b45309;"><?= $totalDocs ?></span>
            </div>

            <div class="dr-stat-card">
                <span class="dr-stat-label">Previewable Files</span>
                <span class="dr-stat-value" style="color:#1d4ed8;"><?= $previewableCount ?></span>
            </div>

            <div class="dr-stat-card">
                <span class="dr-stat-label">Students with Submissions</span>
                <span class="dr-stat-value" style="color:#15803d;"><?= $uniqueStudentCount ?></span>
            </div>

            <div class="dr-stat-card">
                <span class="dr-stat-label">Sections Represented</span>
                <span class="dr-stat-value" style="color:#4f46e5;"><?= count($uniqueSections) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Table Card -->
    <div class="dr-table-card">
        <?php if (empty($documents)): ?>

            <div class="dr-empty">
                <div class="dr-empty-icon">&#128196;</div>
                <h3>No Pending Documents</h3>
                <p>There are currently no student-submitted documents awaiting review.</p>
            </div>

        <?php else: ?>

            <!-- Instant Search & Filter Toolbar -->
            <div class="dr-toolbar">
                <div class="dr-filter-left">
                    <div class="dr-search-box">
                        <span class="dr-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="drSearchInput"
                            class="dr-input dr-search-input"
                            placeholder="Search student number, name, document, or filename..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="drTypeFilter" class="dr-select" aria-label="Filter by Document Type">
                        <option value="">All Document Types</option>
                        <?php foreach ($uniqueDocTypes as $docTypeOpt): ?>
                            <option value="<?= $escape($docTypeOpt) ?>">
                                <?= $escape($docTypeOpt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if (!empty($uniqueSections)): ?>
                        <select id="drSectionFilter" class="dr-select" aria-label="Filter by Section">
                            <option value="">All Sections</option>
                            <?php foreach ($uniqueSections as $secOpt): ?>
                                <option value="<?= $escape($secOpt) ?>">
                                    <?= $escape($secOpt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <span id="drResultCount" class="dr-result-count">
                    Showing <?= $totalDocs ?> document(s)
                </span>
            </div>

            <div class="dr-table-wrapper">
                <table class="dr-table" id="drDocumentsTable">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Document &amp; Section</th>
                            <th>File Attachment</th>
                            <th>Upload Date</th>
                            <th class="dr-col-action">Review Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($documents as $document): ?>
                            <?php
                            $studentNumber = trim((string) ($document['student_number'] ?? 'N/A'));
                            $middleName = trim((string) ($document['middle_name'] ?? ''));
                            $studentName = trim(
                                (string) ($document['first_name'] ?? '') . ' ' .
                                ($middleName !== '' ? $middleName . ' ' : '') .
                                (string) ($document['last_name'] ?? '')
                            );

                            $sectionCode = trim((string) ($document['section_code'] ?? 'N/A'));
                            $documentType = ucwords(
                                str_replace(
                                    '_',
                                    ' ',
                                    trim((string) ($document['document_type'] ?? ''))
                                )
                            );

                            $documentId = (int) ($document['document_id'] ?? 0);
                            $filename = trim((string) ($document['original_filename'] ?? ''));
                            $mimeType = strtolower(trim((string) ($document['mime_type'] ?? '')));

                            $isPreviewable = in_array(
                                $mimeType,
                                ['application/pdf', 'image/jpeg', 'image/png'],
                                true
                            );

                            $rawUploaded = trim((string) ($document['uploaded_at'] ?? ''));
                            $uploadedTs = $rawUploaded !== '' ? strtotime($rawUploaded) : false;

                            $searchHaystack = strtolower(
                                $studentNumber . ' ' .
                                $studentName . ' ' .
                                $sectionCode . ' ' .
                                $documentType . ' ' .
                                $filename
                            );
                            ?>

                            <tr
                                data-search="<?= $escape($searchHaystack) ?>"
                                data-type="<?= $escape($documentType) ?>"
                                data-section="<?= $escape($sectionCode) ?>"
                            >
                                <td>
                                    <span class="dr-cell-primary">
                                        <?= $escape($studentName !== '' ? $studentName : 'Unknown Student') ?>
                                    </span>
                                    <span class="dr-cell-secondary">
                                        <?= $escape($studentNumber !== '' ? $studentNumber : 'N/A') ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($documentType !== ''): ?>
                                        <span class="dr-doc-pill">
                                            <?= $escape($documentType) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">&mdash;</span>
                                    <?php endif; ?>

                                    <div>
                                        <span class="dr-section-pill">
                                            Section: <?= $escape($sectionCode !== '' ? $sectionCode : 'N/A') ?>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <span class="dr-cell-primary" style="font-size:13px;font-weight:500;">
                                        <?= $escape($filename !== '' ? $filename : 'Unnamed file') ?>
                                    </span>

                                    <?php if ($isPreviewable && $documentId > 0): ?>
                                        <a
                                            href="/AIS/document-reviews/preview?id=<?= $documentId ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="dr-btn dr-btn-preview"
                                        >
                                            View Document
                                        </a>
                                    <?php else: ?>
                                        <span class="dr-muted-tag">Preview unavailable</span>
                                    <?php endif; ?>
                                </td>

                                <td style="white-space:nowrap;">
                                    <?php if ($uploadedTs !== false): ?>
                                        <span class="dr-cell-primary" style="font-size:13px;font-weight:500;">
                                            <?= date('M d, Y', $uploadedTs) ?>
                                        </span>
                                        <span class="dr-cell-secondary">
                                            <?= date('g:i A', $uploadedTs) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#94a3b8;">
                                            <?= $escape($rawUploaded !== '' ? $rawUploaded : '—') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="dr-col-action">
                                    <div class="dr-review-box">
                                        <form
                                            method="POST"
                                            action="/AIS/document-reviews/review"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $escape($csrfToken) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="document_id"
                                                value="<?= $documentId ?>"
                                            >

                                            <label
                                                class="dr-remarks-label"
                                                for="remarks_<?= $documentId ?>"
                                            >
                                                Remarks
                                            </label>

                                            <textarea
                                                name="remarks"
                                                id="remarks_<?= $documentId ?>"
                                                class="dr-remarks-input"
                                                rows="2"
                                                maxlength="1000"
                                                placeholder="Enter remarks if rejecting..."
                                            ></textarea>

                                            <div class="dr-action-buttons">
                                                <button
                                                    type="submit"
                                                    name="review_status"
                                                    value="approved"
                                                    class="dr-btn dr-btn-approve"
                                                    onclick="return confirm('Approve this document?');"
                                                >
                                                    Approve
                                                </button>

                                                <button
                                                    type="submit"
                                                    name="review_status"
                                                    value="rejected"
                                                    class="dr-btn dr-btn-reject"
                                                    onclick="return confirm('Reject this document?');"
                                                >
                                                    Reject
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr id="drNoMatchRow" style="display: none;">
                            <td colspan="5" class="dr-empty" style="padding: 32px;">
                                <strong>No matching documents found.</strong>
                                <div style="font-size: 13px; margin-top: 4px;">
                                    Try clearing your search input or changing the document type/section filter.
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('drSearchInput');
    const typeFilter = document.getElementById('drTypeFilter');
    const sectionFilter = document.getElementById('drSectionFilter');
    const table = document.getElementById('drDocumentsTable');
    const resultCount = document.getElementById('drResultCount');
    const noMatchRow = document.getElementById('drNoMatchRow');

    if (!searchInput || !typeFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));

    function filterDocuments() {
        const query = searchInput.value.trim().toLowerCase();
        const docType = typeFilter.value;
        const section = sectionFilter ? sectionFilter.value : '';
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.getAttribute('data-search') || '';
            const rowType = row.getAttribute('data-type') || '';
            const rowSection = row.getAttribute('data-section') || '';

            const matchesSearch = !query || rowSearch.includes(query);
            const matchesType = !docType || rowType === docType;
            const matchesSection = !section || rowSection === section;

            if (matchesSearch && matchesType && matchesSection) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (resultCount) {
            resultCount.textContent = `Showing ${visibleCount} of ${rows.length} document(s)`;
        }

        if (noMatchRow) {
            noMatchRow.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterDocuments);
    typeFilter.addEventListener('change', filterDocuments);
    if (sectionFilter) {
        sectionFilter.addEventListener('change', filterDocuments);
    }
});
</script>