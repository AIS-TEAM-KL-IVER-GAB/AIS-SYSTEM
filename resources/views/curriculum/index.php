<?php
/** @var string|null $title */
/** @var array $curriculums */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$curriculums = $curriculums ?? [];
$flashSuccess = $flashSuccess ?? null;
$flashError = $flashError ?? null;

$totalEntries = count($curriculums);
$distinctPrograms = [];
$totalUnits = 0.0;

foreach ($curriculums as $item) {
    $progKey = trim((string) ($item['program_code'] ?? $item['program_name'] ?? ''));
    if ($progKey !== '') {
        $distinctPrograms[$progKey] = true;
    }
    if (isset($item['units']) && is_numeric($item['units'])) {
        $totalUnits += (float) $item['units'];
    }
}

$programCount = count($distinctPrograms);
$formattedTotalUnits = floor($totalUnits) == $totalUnits
    ? (string) (int) $totalUnits
    : rtrim(rtrim(number_format($totalUnits, 2, '.', ''), '0'), '.');
?>

<section class="ais-page" aria-labelledby="curriculum-management-heading">

    <header class="page-header">
        <div>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1 id="curriculum-management-heading"><?= $e($title ?? 'Curriculum Management') ?></h1>
            <p>Manage subjects assigned to each program, year level, and semester.</p>
        </div>

        <a href="/AIS/curriculum/create" class="btn-primary">
            + Add Curriculum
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

    <div class="ais-stats-grid" aria-label="Curriculum summary metrics">
        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">CR</div>
            <div>
                <span class="stat-label">Curriculum Entries</span>
                <span class="stat-value"><?= $totalEntries ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green" aria-hidden="true">PG</div>
            <div>
                <span class="stat-label">Programs Mapped</span>
                <span class="stat-value"><?= $programCount ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-amber" aria-hidden="true">UN</div>
            <div>
                <span class="stat-label">Total Subject Units</span>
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
                    id="curriculumSearch"
                    placeholder="Search program, subject, or semester..."
                    aria-label="Search curriculum entries"
                >
            </div>

            <div class="ais-filters">
                <select id="curriculumProgramFilter" class="filter-select" aria-label="Filter by program">
                    <option value="">All Programs</option>
                    <?php foreach (array_keys($distinctPrograms) as $progLabel): ?>
                        <option value="<?= $e(strtolower($progLabel)) ?>">
                            <?= $e($progLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="curriculumYearFilter" class="filter-select" aria-label="Filter by year level">
                    <option value="">All Year Levels</option>
                    <option value="1">Year 1</option>
                    <option value="2">Year 2</option>
                    <option value="3">Year 3</option>
                    <option value="4">Year 4</option>
                    <option value="5">Year 5</option>
                </select>
            </div>
        </div>

        <div class="ais-table-wrap">
            <table id="curriculumTable" class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Program</th>
                        <th scope="col">Subject Code</th>
                        <th scope="col">Subject Name</th>
                        <th scope="col">Units</th>
                        <th scope="col">Year Level</th>
                        <th scope="col">Semester</th>
                        <th scope="col" class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($curriculums)): ?>

                        <?php foreach ($curriculums as $index => $curriculum): ?>
                            <?php
                            $curriculumId = (int) ($curriculum['curriculum_id'] ?? 0);
                            $progCode = trim((string) ($curriculum['program_code'] ?? ''));
                            $progName = trim((string) ($curriculum['program_name'] ?? ''));
                            $programDisplay = ($progCode !== '' && $progName !== '')
                                ? "{$progCode} - {$progName}"
                                : ($progCode !== '' ? $progCode : ($progName !== '' ? $progName : 'Unassigned'));
                            $progKeyAttr = strtolower($progCode !== '' ? $progCode : $progName);

                            $subjectCode = trim((string) ($curriculum['subject_code'] ?? ''));
                            $subjectName = trim((string) ($curriculum['subject_name'] ?? ''));

                            $rawUnits = $curriculum['units'] ?? 0;
                            $unitsDisplay = is_numeric($rawUnits)
                                ? (floor((float) $rawUnits) == (float) $rawUnits
                                    ? (string) (int) $rawUnits
                                    : rtrim(rtrim(number_format((float) $rawUnits, 2, '.', ''), '0'), '.'))
                                : (string) $rawUnits;

                            $yearLevel = trim((string) ($curriculum['year_level'] ?? ''));
                            $semesterName = trim((string) ($curriculum['semester_name'] ?? ''));
                            $actionTarget = trim("{$subjectCode} {$programDisplay}");
                            ?>
                            <tr
                                data-program="<?= $e($progKeyAttr) ?>"
                                data-year="<?= $e($yearLevel) ?>"
                            >
                                <td><?= (int) $index + 1 ?></td>

                                <td>
                                    <strong><?= $e($programDisplay) ?></strong>
                                </td>

                                <td>
                                    <span class="code-badge"><?= $e($subjectCode !== '' ? $subjectCode : 'N/A') ?></span>
                                </td>

                                <td>
                                    <?= $e($subjectName !== '' ? $subjectName : 'N/A') ?>
                                </td>

                                <td>
                                    <span class="tag-badge"><?= $e($unitsDisplay) ?></span>
                                </td>

                                <td>
                                    <?= $e($yearLevel !== '' ? "Year {$yearLevel}" : 'N/A') ?>
                                </td>

                                <td>
                                    <?= $e($semesterName !== '' ? $semesterName : 'N/A') ?>
                                </td>

                                <td class="col-actions">
                                    <div class="action-group">
                                        <a
                                            href="/AIS/curriculum/edit?id=<?= $curriculumId ?>"
                                            class="btn-action btn-edit"
                                            aria-label="Edit <?= $e($actionTarget) ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="/AIS/curriculum/delete"
                                            method="POST"
                                            class="inline-form"
                                            onsubmit="return confirm('Are you sure you want to delete this curriculum record?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $e(\Csrf::token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="curriculum_id"
                                                value="<?= $curriculumId ?>"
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
                            <td colspan="8" class="empty-cell">
                                No curriculum records found. Click <strong>Add Curriculum</strong> to create your first curriculum record.
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ais-table-footer">
            <span id="curriculumCountLabel">
                Showing <?= $totalEntries ?> of <?= $totalEntries ?> curriculum <?= $totalEntries === 1 ? 'entry' : 'entries' ?>
            </span>
        </div>
    </div>

</section>

<script>
(function () {
    const searchInput = document.getElementById('curriculumSearch');
    const programFilter = document.getElementById('curriculumProgramFilter');
    const yearFilter = document.getElementById('curriculumYearFilter');
    const table = document.getElementById('curriculumTable');
    const countLabel = document.getElementById('curriculumCountLabel');
    if (!searchInput || !programFilter || !yearFilter || !table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr[data-program]'));
    const totalCount = rows.length;

    function applyFilter() {
        const term = searchInput.value.trim().toLowerCase();
        const selectedProgram = programFilter.value.trim().toLowerCase();
        const selectedYear = yearFilter.value.trim();
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesText = !term || row.textContent.toLowerCase().includes(term);
            const matchesProgram = !selectedProgram || row.dataset.program === selectedProgram;
            const matchesYear = !selectedYear || row.dataset.year === selectedYear;
            const showRow = matchesText && matchesProgram && matchesYear;
            row.style.display = showRow ? '' : 'none';
            if (showRow) visibleCount++;
        });

        if (countLabel) {
            const noun = visibleCount === 1 ? 'entry' : 'entries';
            countLabel.textContent = `Showing ${visibleCount} of ${totalCount} curriculum ${noun}`;
        }
    }

    searchInput.addEventListener('input', applyFilter);
    programFilter.addEventListener('change', applyFilter);
    yearFilter.addEventListener('change', applyFilter);
})();
</script>