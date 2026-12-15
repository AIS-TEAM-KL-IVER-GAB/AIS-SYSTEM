<?php
/** @var string $title */
/** @var array $programs */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$programs = $programs ?? [];
$flashSuccess = $flashSuccess ?? null;
$flashError = $flashError ?? null;
$totalPrograms = count($programs);
$activePrograms = 0;

foreach ($programs as $item) {
    if (strtolower((string) ($item['program_status'] ?? '')) === 'active') {
        $activePrograms++;
    }
}

$inactivePrograms = $totalPrograms - $activePrograms;
?>

<section class="ais-page" aria-labelledby="program-management-heading">

    <header class="page-header">
        <div>
            <span class="page-eyebrow">Academic Information System</span>
            <h1 id="program-management-heading"><?= htmlspecialchars($title ?? 'Program Management', ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Manage and view academic programs across departments.</p>
        </div>

        <a href="/AIS/programs/create" class="btn-primary">
            + Add New Program
        </a>
    </header>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="status">
            <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="ais-stats-grid" aria-label="Program summary metrics">
        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">PG</div>
            <div>
                <span class="stat-label">Total Programs</span>
                <span class="stat-value"><?= $totalPrograms ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green" aria-hidden="true">AC</div>
            <div>
                <span class="stat-label">Active Programs</span>
                <span class="stat-value"><?= $activePrograms ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-slate" aria-hidden="true">IN</div>
            <div>
                <span class="stat-label">Inactive Programs</span>
                <span class="stat-value"><?= $inactivePrograms ?></span>
            </div>
        </div>
    </div>

    <div class="ais-table-card">
        <div class="ais-toolbar">
            <div class="ais-search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input
                    type="search"
                    id="programSearch"
                    placeholder="Search code, name, degree, or department..."
                    aria-label="Search programs"
                >
            </div>

            <div class="ais-filters">
                <select id="programStatusFilter" class="filter-select" aria-label="Filter by status">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div class="ais-table-wrap">
            <table id="programsTable" class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">Program Code</th>
                        <th scope="col">Program Name</th>
                        <th scope="col">Degree Type</th>
                        <th scope="col">Department</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($programs)): ?>

                        <?php foreach ($programs as $program): ?>
                            <?php
                            $programId = (int) ($program['program_id'] ?? 0);
                            $code = trim((string) ($program['program_code'] ?? ''));
                            $name = trim((string) ($program['program_name'] ?? ''));
                            $degree = trim((string) ($program['degree_type'] ?? ''));
                            $department = trim((string) ($program['department_name'] ?? ''));
                            $status = strtolower(trim((string) ($program['program_status'] ?? 'inactive')));
                            $statusClass = in_array($status, ['active', 'inactive'], true) ? $status : 'inactive';
                            $statusLabel = ucfirst($statusClass);
                            ?>
                            <tr data-status="<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
                                <td>
                                    <span class="code-badge"><?= htmlspecialchars($code !== '' ? $code : 'N/A', ENT_QUOTES, 'UTF-8') ?></span>
                                </td>

                                <td>
                                    <strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong>
                                </td>

                                <td>
                                    <?php if ($degree !== ''): ?>
                                        <span class="tag-badge"><?= htmlspecialchars($degree, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span>N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($department !== '' ? $department : 'Unassigned', ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>

                                <td class="col-actions">
                                    <div class="action-group">
                                        <a
                                            href="/AIS/programs/edit?id=<?= $programId ?>"
                                            class="btn-action btn-edit"
                                            aria-label="Edit <?= htmlspecialchars($code !== '' ? $code : $name, ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="/AIS/programs/delete"
                                            method="POST"
                                            class="inline-form"
                                            onsubmit="return confirm('Are you sure you want to delete this program?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="program_id"
                                                value="<?= $programId ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-action btn-danger-soft"
                                                aria-label="Delete <?= htmlspecialchars($code !== '' ? $code : $name, ENT_QUOTES, 'UTF-8') ?>"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-cell">No program records found.</td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ais-table-footer">
            <span id="programCountLabel">
                Showing <?= $totalPrograms ?> of <?= $totalPrograms ?> program<?= $totalPrograms === 1 ? '' : 's' ?>
            </span>
        </div>
    </div>

</section>

<script>
(function () {
    const searchInput = document.getElementById('programSearch');
    const statusFilter = document.getElementById('programStatusFilter');
    const table = document.getElementById('programsTable');
    const countLabel = document.getElementById('programCountLabel');
    if (!searchInput || !statusFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-status]'));
    const totalCount = rows.length;

    function applyFilter() {
        const term = searchInput.value.trim().toLowerCase();
        const selectedStatus = statusFilter.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesText = !term || row.textContent.toLowerCase().includes(term);
            const matchesStatus = !selectedStatus || row.dataset.status === selectedStatus;
            const showRow = matchesText && matchesStatus;
            row.style.display = showRow ? '' : 'none';
            if (showRow) visibleCount++;
        });

        if (countLabel) {
            const noun = visibleCount === 1 ? 'program' : 'programs';
            countLabel.textContent = `Showing ${visibleCount} of ${totalCount} ${noun}`;
        }
    }

    searchInput.addEventListener('input', applyFilter);
    statusFilter.addEventListener('change', applyFilter);
})();
</script>