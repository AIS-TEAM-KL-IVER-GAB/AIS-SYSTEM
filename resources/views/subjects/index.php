<?php
/** @var string $title */
/** @var array $subjects */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$subjects = $subjects ?? [];
$flashSuccess = $flashSuccess ?? null;
$flashError = $flashError ?? null;

$totalSubjects = count($subjects);
$activeSubjects = 0;
$totalUnits = 0.0;

foreach ($subjects as $item) {
    if (strtolower(trim((string) ($item['status'] ?? ''))) === 'active') {
        $activeSubjects++;
    }
    if (isset($item['units']) && is_numeric($item['units'])) {
        $totalUnits += (float) $item['units'];
    }
}

$formattedTotalUnits = floor($totalUnits) == $totalUnits
    ? (string) (int) $totalUnits
    : rtrim(rtrim(number_format($totalUnits, 2, '.', ''), '0'), '.');
?>

<section class="ais-page" aria-labelledby="subject-management-heading">

    <header class="page-header">
        <div>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1 id="subject-management-heading"><?= $e($title ?? 'Subject Management') ?></h1>
            <p>Manage and view academic subjects, unit loads, and availability.</p>
        </div>

        <a href="/AIS/subjects/create" class="btn-primary">
            + Add New Subject
        </a>
    </header>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="status">
            <?= $e($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert">
            <?= $e($flashError) ?>
        </div>
    <?php endif; ?>

    <div class="ais-stats-grid" aria-label="Subject summary metrics">
        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">SB</div>
            <div>
                <span class="stat-label">Total Subjects</span>
                <span class="stat-value"><?= $totalSubjects ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green" aria-hidden="true">AC</div>
            <div>
                <span class="stat-label">Active Subjects</span>
                <span class="stat-value"><?= $activeSubjects ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-amber" aria-hidden="true">UN</div>
            <div>
                <span class="stat-label">Combined Units</span>
                <span class="stat-value"><?= $e($formattedTotalUnits) ?></span>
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
                    id="subjectSearch"
                    placeholder="Search code, name, or description..."
                    aria-label="Search subjects"
                >
            </div>

            <div class="ais-filters">
                <select id="subjectStatusFilter" class="filter-select" aria-label="Filter by status">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div class="ais-table-wrap">
            <table id="subjectsTable" class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">Subject Code</th>
                        <th scope="col">Subject Name</th>
                        <th scope="col">Units</th>
                        <th scope="col">Description</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($subjects)): ?>

                        <?php foreach ($subjects as $subject): ?>
                            <?php
                            $subjectId = (int) ($subject['subject_id'] ?? 0);
                            $code = trim((string) ($subject['subject_code'] ?? ''));
                            $name = trim((string) ($subject['subject_name'] ?? ''));
                            $rawUnits = $subject['units'] ?? 0;
                            $unitsDisplay = is_numeric($rawUnits)
                                ? (floor((float) $rawUnits) == (float) $rawUnits
                                    ? (string) (int) $rawUnits
                                    : rtrim(rtrim(number_format((float) $rawUnits, 2, '.', ''), '0'), '.'))
                                : (string) $rawUnits;
                            $description = trim((string) ($subject['description'] ?? ''));
                            $status = strtolower(trim((string) ($subject['status'] ?? 'inactive')));
                            $statusClass = in_array($status, ['active', 'inactive'], true) ? $status : 'inactive';
                            $statusLabel = ucfirst($statusClass);
                            $actionTarget = $code !== '' ? $code : $name;
                            ?>
                            <tr data-status="<?= $e($statusClass) ?>">
                                <td>
                                    <span class="code-badge"><?= $e($code !== '' ? $code : 'N/A') ?></span>
                                </td>

                                <td>
                                    <strong><?= $e($name) ?></strong>
                                </td>

                                <td>
                                    <span class="tag-badge"><?= $e($unitsDisplay) ?></span>
                                </td>

                                <td>
                                    <?= $e($description !== '' ? $description : 'N/A') ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?= $e($statusClass) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= $e($statusLabel) ?>
                                    </span>
                                </td>

                                <td class="col-actions">
                                    <div class="action-group">
                                        <a
                                            href="/AIS/subjects/edit?id=<?= $subjectId ?>"
                                            class="btn-action btn-edit"
                                            aria-label="Edit <?= $e($actionTarget) ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="/AIS/subjects/delete"
                                            method="POST"
                                            class="inline-form"
                                            onsubmit="return confirm('Are you sure you want to delete this subject?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $e(\Csrf::token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="subject_id"
                                                value="<?= $subjectId ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-action btn-danger-soft"
                                                aria-label="Delete <?= $e($actionTarget) ?>"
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
                            <td colspan="6" class="empty-cell">No subject records found.</td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ais-table-footer">
            <span id="subjectCountLabel">
                Showing <?= $totalSubjects ?> of <?= $totalSubjects ?> subject<?= $totalSubjects === 1 ? '' : 's' ?>
            </span>
        </div>
    </div>

</section>

<script>
(function () {
    const searchInput = document.getElementById('subjectSearch');
    const statusFilter = document.getElementById('subjectStatusFilter');
    const table = document.getElementById('subjectsTable');
    const countLabel = document.getElementById('subjectCountLabel');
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
            const noun = visibleCount === 1 ? 'subject' : 'subjects';
            countLabel.textContent = `Showing ${visibleCount} of ${totalCount} ${noun}`;
        }
    }

    searchInput.addEventListener('input', applyFilter);
    statusFilter.addEventListener('change', applyFilter);
})();
</script>