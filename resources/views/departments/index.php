<?php
/** @var string $title */
/** @var array $departments */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$departments = $departments ?? [];
$totalCount  = count($departments);
$withDesc    = 0;

foreach ($departments as $dept) {
    if (trim((string) ($dept['description'] ?? '')) !== '') {
        $withDesc++;
    }
}
$withoutDesc = $totalCount - $withDesc;
$csrfToken   = \Csrf::token();
?>

<section class="ais-page">

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1>Department Management</h1>
            <p>Manage and view academic departments and college units.</p>
        </div>

        <a href="/AIS/departments/create" class="btn-primary">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>Add New Department</span>
        </a>
    </div>

    <!-- KPI Summary Cards -->
    <div class="ais-stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-blue">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7.5h2M13 7.5h2M9 11.5h2M13 11.5h2M10 21v-5h4v5"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">Total Departments</span>
                <strong class="stat-value"><?= $totalCount ?></strong>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">With Description</span>
                <strong class="stat-value"><?= $withDesc ?></strong>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-slate">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">Needs Description</span>
                <strong class="stat-value"><?= $withoutDesc ?></strong>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="ais-table-card">

        <!-- Instant Search Toolbar -->
        <div class="ais-toolbar">
            <div class="ais-search" style="width: 340px;">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                </svg>
                <input
                    type="search"
                    id="departmentSearch"
                    placeholder="Search department code, name, or description..."
                    autocomplete="off"
                >
            </div>

            <div class="ais-filters">
                <span style="font-size: 12.5px; color: #64748b; font-weight: 600;">
                    Showing <strong id="visibleDepartmentCount" style="color: #1f3c88;"><?= $totalCount ?></strong> of <?= $totalCount ?>
                </span>
            </div>
        </div>

        <!-- Responsive Table -->
        <div class="ais-table-wrap">
            <table class="ais-table" id="departmentsTable">
                <thead>
                    <tr>
                        <th style="width: 170px;">Department Code</th>
                        <th style="width: 280px;">Department Name</th>
                        <th>Description</th>
                        <th class="col-actions" style="width: 190px;">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($departments)): ?>

                        <?php foreach ($departments as $department): ?>
                            <?php
                                $deptId     = (int) ($department['department_id'] ?? 0);
                                $deptCode   = (string) ($department['department_code'] ?? '');
                                $deptName   = (string) ($department['department_name'] ?? '');
                                $rawDesc    = trim((string) ($department['description'] ?? ''));
                                $searchBlob = strtolower($deptCode . ' ' . $deptName . ' ' . $rawDesc);
                            ?>

                            <tr
                                class="department-row"
                                data-search="<?= $e($searchBlob) ?>"
                            >
                                <td>
                                    <span class="code-badge"><?= $e($deptCode) ?></span>
                                </td>

                                <td style="font-weight: 650; color: #1e293b;">
                                    <?= $e($deptName) ?>
                                </td>

                                <td style="color: <?= $rawDesc !== '' ? '#475569' : '#94a3b8' ?>; max-width: 460px;">
                                    <?= $rawDesc !== '' ? $e($rawDesc) : 'No description provided.' ?>
                                </td>

                                <td class="col-actions">
                                    <div class="action-group">
                                        <a
                                            href="/AIS/departments/edit?id=<?= $deptId ?>"
                                            class="btn-action btn-edit"
                                            title="Edit Department"
                                        >
                                            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                            </svg>
                                            <span>Edit</span>
                                        </a>

                                        <form
                                            action="/AIS/departments/delete"
                                            method="POST"
                                            class="inline-form"
                                            onsubmit="return confirm('Are you sure you want to delete this department?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $e($csrfToken) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="department_id"
                                                value="<?= $deptId ?>"
                                            >

                                            <button type="submit" class="btn-action btn-danger-soft" title="Delete Department">
                                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                    <path d="M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                                </svg>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                        <tr id="noDepartmentMatchRow" style="display: none;">
                            <td colspan="4" class="empty-cell">
                                No matching departments found. Try clearing your search.
                            </td>
                        </tr>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-cell">
                                No department records found.
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($departments)): ?>
            <div class="ais-table-footer">
                Showing <strong id="footerDepartmentCount"><?= $totalCount ?></strong> of <?= $totalCount ?> departments
            </div>
        <?php endif; ?>

    </div>

</section>

<script>
    (function () {
        var searchInput = document.getElementById('departmentSearch');
        var rows        = document.querySelectorAll('#departmentsTable tbody tr.department-row');
        var noMatchRow  = document.getElementById('noDepartmentMatchRow');
        var topCount    = document.getElementById('visibleDepartmentCount');
        var footerCount = document.getElementById('footerDepartmentCount');

        if (!searchInput || !rows.length) return;

        searchInput.addEventListener('input', function () {
            var q = searchInput.value.trim().toLowerCase();
            var visible = 0;

            rows.forEach(function (row) {
                var show = !q || row.dataset.search.indexOf(q) !== -1;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            if (noMatchRow) noMatchRow.style.display = visible === 0 ? '' : 'none';
            if (topCount) topCount.textContent = visible;
            if (footerCount) footerCount.textContent = visible;
        });
    })();
</script>