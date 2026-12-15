<?php

$applications = $applications ?? [];
$csrfToken = $csrfToken ?? '';

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatName = static function (array $application): string {
    $parts = [
        $application['first_name'] ?? '',
        $application['middle_name'] ?? '',
        $application['last_name'] ?? '',
    ];

    return trim(implode(' ', array_filter(
        $parts,
        static fn ($part) => trim((string) $part) !== ''
    )));
};

$departmentGroups = [];

foreach ($applications as $application) {
    $departmentName = trim(
        (string) ($application['department_name'] ?? '')
    );

    if ($departmentName === '') {
        $departmentName = 'Unassigned Department';
    }

    $departmentId = (string) (
        $application['department_id'] ?? 'unassigned'
    );

    $groupKey = $departmentId . '|' . $departmentName;

    if (!isset($departmentGroups[$groupKey])) {
        $departmentGroups[$groupKey] = [
            'name' => $departmentName,
            'applications' => [],
        ];
    }

    $departmentGroups[$groupKey]['applications'][] = $application;
}

$totalPendingDocuments = array_sum(array_map(
    static fn ($application) => (int) ($application['pending_documents'] ?? 0),
    $applications
));

?>

<style>
.doc-review-page,
.doc-review-page * {
    box-sizing: border-box;
}

.doc-review-page {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 8px 0 36px;
}

/* PAGE HEADER */
.doc-review-page .review-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding: 20px 24px;
    background: linear-gradient(120deg, #ffffff 0%, #f4f7ff 100%);
    border: 1px solid #e2e8f0;
    border-left: 4px solid #1f3c88;
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(31, 60, 136, 0.04);
}

.doc-review-page .hero-eyebrow {
    display: block;
    color: #3b63c9;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: 1.4px;
    margin-bottom: 4px;
    text-transform: uppercase;
}

.doc-review-page .review-hero h2 {
    margin: 0 0 4px;
    color: #1f3c88;
    font-size: 23px;
    font-weight: 800;
}

.doc-review-page .review-hero p {
    margin: 0;
    color: #64748b;
    font-size: 13.5px;
}

.doc-review-page .btn-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 16px;
    background: #ffffff;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s ease;
}

.doc-review-page .btn-back:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}

/* KPI SUMMARY CARDS */
.doc-review-page .kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.doc-review-page .kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #1f3c88;
    border-radius: 12px;
    padding: 18px 20px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
}

.doc-review-page .kpi-card.kpi-dept {
    border-top-color: #2563eb;
}

.doc-review-page .kpi-card.kpi-pending {
    border-top-color: #d97706;
}

.doc-review-page .kpi-label {
    color: #64748b;
    font-size: 12.5px;
    font-weight: 700;
    margin-bottom: 6px;
}

.doc-review-page .kpi-value {
    color: #0f172a;
    font-size: 28px;
    font-weight: 800;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
}

.doc-review-page .kpi-pending .kpi-value {
    color: #b45309;
}

.doc-review-page .kpi-note {
    margin-top: 4px;
    color: #94a3b8;
    font-size: 11.5px;
}

/* FILTER & SEARCH BAR */
.doc-review-page .filter-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 18px 22px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.03);
}

.doc-review-page .filter-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr auto;
    align-items: end;
    gap: 14px;
}

.doc-review-page .filter-field label {
    display: block;
    margin-bottom: 6px;
    color: #1e293b;
    font-size: 12.5px;
    font-weight: 700;
}

.doc-review-page .filter-input,
.doc-review-page .filter-select {
    width: 100%;
    height: 40px;
    padding: 8px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #ffffff;
    color: #0f172a;
    font-size: 13.5px;
    font-family: inherit;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.doc-review-page .filter-input:focus,
.doc-review-page .filter-select:focus {
    outline: none;
    border-color: #1f3c88;
    box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.12);
}

.doc-review-page .btn-reset-filter {
    height: 40px;
    padding: 0 14px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #f8fafc;
    color: #475569;
    font-size: 13px;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    transition: all 0.2s ease;
}

.doc-review-page .btn-reset-filter:hover {
    background: #e2e8f0;
    color: #0f172a;
}

.doc-review-page .filter-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #f1f5f9;
    color: #64748b;
    font-size: 12.5px;
}

/* DEPARTMENT GROUP CARD */
.doc-review-page .department-group {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}

.doc-review-page .dept-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 16px 22px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.doc-review-page .dept-header h5 {
    margin: 0 0 2px;
    color: #0f172a;
    font-size: 16px;
    font-weight: 800;
}

.doc-review-page .dept-header small {
    color: #64748b;
    font-size: 12.5px;
}

.doc-review-page .dept-count-pill {
    display: inline-flex;
    align-items: center;
    padding: 5px 12px;
    border-radius: 999px;
    background: #e8eefb;
    color: #1f3c88;
    font-size: 12px;
    font-weight: 750;
}

/* TABLE STYLING */
.doc-review-page .table-responsive {
    width: 100%;
    overflow-x: auto;
}

.doc-review-page .review-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 860px;
}

.doc-review-page .review-table th {
    padding: 12px 16px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    color: #475569;
    font-size: 11.5px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    text-align: left;
    white-space: nowrap;
}

.doc-review-page .review-table td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    font-size: 13.5px;
    vertical-align: middle;
}

.doc-review-page .review-table tbody tr:last-child td {
    border-bottom: 0;
}

.doc-review-page .review-table tbody tr:hover {
    background: #f8faff;
}

.doc-review-page .applicant-name {
    display: block;
    color: #0f172a;
    font-weight: 750;
    font-size: 14px;
}

.doc-review-page .applicant-id {
    display: inline-block;
    margin-top: 2px;
    color: #64748b;
    font-size: 11.5px;
}

.doc-review-page .app-number {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12.5px;
    font-weight: 700;
    color: #1e293b;
    background: #f1f5f9;
    padding: 4px 8px;
    border-radius: 6px;
    white-space: nowrap;
}

/* PILLS / BADGES */
.doc-review-page .pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.doc-review-page .pill-type-freshman {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #dbeafe;
}

.doc-review-page .pill-type-transferee {
    background: #f5f3ff;
    color: #6d28d9;
    border: 1px solid #ede9fe;
}

.doc-review-page .pill-pending {
    min-width: 28px;
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
}

.doc-review-page .pill-pending.is-zero {
    background: #dcfce7;
    color: #15803d;
    border-color: #bbf7d0;
}

.doc-review-page .pill-status {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
}

.doc-review-page .pill-status.status-submitted {
    background: #eff6ff;
    color: #1d4ed8;
    border-color: #bfdbfe;
}

.doc-review-page .pill-status.status-under-review {
    background: #f3e8ff;
    color: #7e22ce;
    border-color: #e9d5ff;
}

.doc-review-page .pill-status.status-returned {
    background: #fffbeb;
    color: #b45309;
    border-color: #fde68a;
}

/* ACTION BUTTON */
.doc-review-page .btn-view-docs {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 14px;
    background: #1f3c88;
    color: #ffffff;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    box-shadow: 0 2px 6px rgba(31, 60, 136, 0.16);
    transition: background-color 0.2s ease, transform 0.2s ease;
}

.doc-review-page .btn-view-docs:hover {
    background: #172e6b;
    transform: translateY(-1px);
}

/* EMPTY / ALERT STATES */
.doc-review-page .state-banner {
    padding: 20px 24px;
    border-radius: 12px;
    border: 1px solid #bfdbfe;
    background: #eff6ff;
    color: #1e3a8a;
}

.doc-review-page .state-banner.is-warning {
    border-color: #fde68a;
    background: #fffbeb;
    color: #92400e;
}

.doc-review-page .state-banner h5 {
    margin: 0 0 4px;
    font-size: 16px;
    font-weight: 750;
}

.doc-review-page .state-banner p {
    margin: 0;
    font-size: 13.5px;
}

/* RESPONSIVE */
@media (max-width: 900px) {
    .doc-review-page .kpi-grid {
        grid-template-columns: 1fr;
    }

    .doc-review-page .filter-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="container doc-review-page">

    <!-- PAGE HEADER -->
    <div class="review-hero">
        <div>
            <span class="hero-eyebrow">REGISTRAR &amp; ADMISSIONS</span>
            <h2>Applicant Document Review</h2>
            <p>Review applicant applications and submitted requirements by department.</p>
        </div>

        <a href="/dashboard" class="btn-back">
            &larr; Back to Dashboard
        </a>
    </div>

    <!-- SUMMARY KPIs -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Applications Waiting for Review</div>
            <div class="kpi-value"><?= count($applications) ?></div>
            <div class="kpi-note">Active submissions queued for evaluation</div>
        </div>

        <div class="kpi-card kpi-dept">
            <div class="kpi-label">Departments</div>
            <div class="kpi-value"><?= count($departmentGroups) ?></div>
            <div class="kpi-note">Academic units with pending applicants</div>
        </div>

        <div class="kpi-card kpi-pending">
            <div class="kpi-label">Pending Documents</div>
            <div class="kpi-value"><?= $totalPendingDocuments ?></div>
            <div class="kpi-note">Uploaded files awaiting verification</div>
        </div>
    </div>

    <!-- SEARCH & DEPARTMENT FILTER -->
    <div class="filter-card">
        <div class="filter-grid">
            <div class="filter-field">
                <label for="applicantSearch">Search Applicant</label>
                <input
                    type="search"
                    id="applicantSearch"
                    class="filter-input"
                    placeholder="Search name, application number, email, or program..."
                >
            </div>

            <div class="filter-field">
                <label for="departmentFilter">Filter by Department</label>
                <select id="departmentFilter" class="filter-select">
                    <option value="">All Departments</option>
                    <?php foreach ($departmentGroups as $group): ?>
                        <option value="<?= $escape($group['name']) ?>">
                            <?= $escape($group['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <button type="button" id="resetFilters" class="btn-reset-filter">
                    Clear Filters
                </button>
            </div>
        </div>

        <div class="filter-footer">
            <span id="searchResultCount">
                Showing <?= count($applications) ?> application(s).
            </span>
        </div>
    </div>

    <?php if (empty($applications)): ?>

        <div class="state-banner">
            <h5>No Pending Applications</h5>
            <p>There are currently no applicant applications waiting for document review.</p>
        </div>

    <?php else: ?>

        <?php foreach ($departmentGroups as $groupKey => $group): ?>

            <?php
            $groupId = 'department-' . substr(
                hash('sha256', $groupKey),
                0,
                12
            );
            ?>

            <div
                class="department-group"
                data-department-group="<?= $escape($group['name']) ?>"
                id="<?= $escape($groupId) ?>"
            >
                <div class="dept-header">
                    <div>
                        <h5><?= $escape($group['name']) ?></h5>
                        <small>Applicant applications under this department</small>
                    </div>

                    <span class="dept-count-pill">
                        <?= count($group['applications']) ?> Applicant(s)
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="review-table">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Application No.</th>
                                <th>Applicant Type</th>
                                <th>Program</th>
                                <th>Email</th>
                                <th style="text-align: center;">Pending Docs</th>
                                <th>Status</th>
                                <th style="text-align: center;">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($group['applications'] as $application): ?>

                                <?php
                                $applicantName = $formatName($application);

                                $applicationNumber = (string) (
                                    $application['application_number'] ?? ''
                                );

                                $programName = (string) (
                                    $application['program_name'] ?? 'Not assigned'
                                );

                                $email = (string) (
                                    $application['applicant_email'] ?? ''
                                );

                                $isTransferee = ($application['applicant_type'] ?? '') === 'transferee';
                                $applicantType = $isTransferee ? 'Transferee' : 'First-Year';

                                $pendingCount = (int) (
                                    $application['pending_documents'] ?? 0
                                );

                                $rawStatus = (string) ($application['application_status'] ?? '');
                                $applicationStatus = ucwords(str_replace('_', ' ', $rawStatus));
                                $statusSlug = str_replace('_', '-', strtolower($rawStatus));

                                $rawApplicationId = $application['application_id'] ?? null;

                                $applicationId = (
                                    is_string($rawApplicationId) ||
                                    is_int($rawApplicationId)
                                )
                                    ? filter_var($rawApplicationId, FILTER_VALIDATE_INT)
                                    : false;

                                $validApplicationId = $applicationId !== false && $applicationId > 0;

                                $searchText = implode(' ', [
                                    $applicantName,
                                    $applicationNumber,
                                    $programName,
                                    $email,
                                    $group['name'],
                                ]);
                                ?>

                                <tr
                                    class="applicant-row"
                                    data-search="<?= $escape($searchText) ?>"
                                    data-department="<?= $escape($group['name']) ?>"
                                >
                                    <td>
                                        <span class="applicant-name">
                                            <?= $escape($applicantName) ?>
                                        </span>
                                        <span class="applicant-id">
                                            ID: <?= (int) ($application['applicant_id'] ?? 0) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="app-number">
                                            <?= $escape($applicationNumber) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="pill <?= $isTransferee ? 'pill-type-transferee' : 'pill-type-freshman' ?>">
                                            <?= $escape($applicantType) ?>
                                        </span>
                                    </td>

                                    <td><?= $escape($programName) ?></td>

                                    <td><?= $escape($email) ?></td>

                                    <td style="text-align: center;">
                                        <span class="pill pill-pending <?= $pendingCount === 0 ? 'is-zero' : '' ?>">
                                            <?= $pendingCount ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="pill pill-status status-<?= $escape($statusSlug) ?>">
                                            <?= $escape($applicationStatus) ?>
                                        </span>
                                    </td>

                                    <td style="text-align: center;">
                                        <?php if ($validApplicationId): ?>
                                            <a
                                                href="/applicant-document-reviews/show?id=<?= (int) $applicationId ?>"
                                                class="btn-view-docs"
                                            >
                                                View Documents &rarr;
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #dc2626; font-size: 12px; font-weight: 600;">
                                                Invalid reference
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endforeach; ?>

        <div
            class="state-banner is-warning"
            id="noSearchResults"
            style="display: none;"
        >
            <h5>No Matching Applications</h5>
            <p>No applicant applications match your search or selected department.</p>
        </div>

    <?php endif; ?>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('applicantSearch');
    const departmentFilter = document.getElementById('departmentFilter');
    const resetBtn = document.getElementById('resetFilters');
    const resultCount = document.getElementById('searchResultCount');
    const noResults = document.getElementById('noSearchResults');

    if (!searchInput || !departmentFilter) {
        return;
    }

    function filterApplicants() {
        const searchValue = searchInput.value.trim().toLowerCase();
        const selectedDepartment = departmentFilter.value;

        const rows = document.querySelectorAll('.applicant-row');
        const groups = document.querySelectorAll('.department-group');

        let visibleCount = 0;

        rows.forEach(function (row) {
            const searchText = (row.dataset.search || '').toLowerCase();
            const department = row.dataset.department || '';

            const matchesSearch = searchText.includes(searchValue);
            const matchesDepartment =
                selectedDepartment === '' || department === selectedDepartment;

            const visible = matchesSearch && matchesDepartment;
            row.style.display = visible ? '' : 'none';

            if (visible) {
                visibleCount++;
            }
        });

        groups.forEach(function (group) {
            const visibleRows = Array.from(
                group.querySelectorAll('.applicant-row')
            ).filter(function (row) {
                return row.style.display !== 'none';
            });

            group.style.display = visibleRows.length > 0 ? '' : 'none';
        });

        if (resultCount) {
            resultCount.textContent = 'Showing ' + visibleCount + ' application(s).';
        }

        if (noResults) {
            noResults.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    searchInput.addEventListener('input', filterApplicants);
    departmentFilter.addEventListener('change', filterApplicants);

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            departmentFilter.value = '';
            filterApplicants();
        });
    }
});
</script>