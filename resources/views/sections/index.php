<?php
/** @var string|null $title */
/** @var array $sections */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$sections = $sections ?? [];
$flashSuccess = $flashSuccess ?? null;
$flashError = $flashError ?? null;

$totalSections = count($sections);
$distinctPrograms = [];
$totalCapacity = 0;

foreach ($sections as $item) {
    $progKey = trim((string) ($item['program_code'] ?? $item['program_name'] ?? ''));
    if ($progKey !== '') {
        $distinctPrograms[$progKey] = true;
    }
    if (isset($item['capacity']) && is_numeric($item['capacity'])) {
        $totalCapacity += (int) $item['capacity'];
    }
}

$programCount = count($distinctPrograms);
?>

<section class="ais-page" aria-labelledby="section-management-heading">

    <header class="page-header">
        <div>
            <span class="page-eyebrow">ACADEMIC STRUCTURE</span>
            <h1 id="section-management-heading"><?= $e($title ?? 'Section Management') ?></h1>
            <p>Manage class sections, school terms, year levels, and seat capacities.</p>
        </div>

        <a href="/AIS/sections/create" class="btn-primary">
            + Add New Section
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

    <div class="ais-stats-grid" aria-label="Section summary metrics">
        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">SC</div>
            <div>
                <span class="stat-label">Total Sections</span>
                <span class="stat-value"><?= $totalSections ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green" aria-hidden="true">PG</div>
            <div>
                <span class="stat-label">Programs Served</span>
                <span class="stat-value"><?= $programCount ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-amber" aria-hidden="true">CP</div>
            <div>
                <span class="stat-label">Total Seat Capacity</span>
                <span class="stat-value"><?= $totalCapacity ?></span>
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
                    id="sectionSearch"
                    placeholder="Search section, program, school year, or semester..."
                    aria-label="Search sections"
                >
            </div>

            <div class="ais-filters">
                <select id="sectionProgramFilter" class="filter-select" aria-label="Filter by program">
                    <option value="">All Programs</option>
                    <?php foreach (array_keys($distinctPrograms) as $progLabel): ?>
                        <option value="<?= $e(strtolower($progLabel)) ?>">
                            <?= $e($progLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="sectionYearFilter" class="filter-select" aria-label="Filter by year level">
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
            <table id="sectionsTable" class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Section Code</th>
                        <th scope="col">Program</th>
                        <th scope="col">School Year</th>
                        <th scope="col">Semester</th>
                        <th scope="col">Year Level</th>
                        <th scope="col">Capacity</th>
                        <th scope="col" class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($sections)): ?>

                        <?php foreach ($sections as $section): ?>
                            <?php
                            $sectionId = (int) ($section['section_id'] ?? 0);
                            $sectionCode = trim((string) ($section['section_code'] ?? ''));

                            $progCode = trim((string) ($section['program_code'] ?? ''));
                            $progName = trim((string) ($section['program_name'] ?? ''));
                            $programDisplay = ($progCode !== '' && $progName !== '')
                                ? "{$progCode} - {$progName}"
                                : ($progCode !== '' ? $progCode : ($progName !== '' ? $progName : 'Unassigned'));
                            $progKeyAttr = strtolower($progCode !== '' ? $progCode : $progName);

                            $schoolYear = trim((string) ($section['school_year'] ?? ''));
                            $semesterName = trim((string) ($section['semester_name'] ?? ''));
                            $yearLevel = (int) ($section['year_level'] ?? 0);
                            $capacity = (int) ($section['capacity'] ?? 0);
                            $actionTarget = trim("{$sectionCode} {$programDisplay}");
                            ?>
                            <tr
                                data-program="<?= $e($progKeyAttr) ?>"
                                data-year="<?= $yearLevel > 0 ? $yearLevel : '' ?>"
                            >
                                <td><?= $sectionId ?></td>

                                <td>
                                    <span class="code-badge"><?= $e($sectionCode !== '' ? $sectionCode : 'N/A') ?></span>
                                </td>

                                <td>
                                    <strong><?= $e($programDisplay) ?></strong>
                                </td>

                                <td>
                                    <?= $e($schoolYear !== '' ? $schoolYear : 'N/A') ?>
                                </td>

                                <td>
                                    <?= $e($semesterName !== '' ? $semesterName : 'N/A') ?>
                                </td>

                                <td>
                                    <?= $e($yearLevel > 0 ? "Year {$yearLevel}" : 'N/A') ?>
                                </td>

                                <td>
                                    <span class="tag-badge"><?= $capacity ?></span>
                                </td>

                                <td class="col-actions">
                                    <div class="action-group">
                                        <a
                                            href="/AIS/sections/edit?id=<?= $sectionId ?>"
                                            class="btn-action btn-edit"
                                            aria-label="Edit <?= $e($actionTarget) ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="/AIS/sections/delete"
                                            method="POST"
                                            class="inline-form"
                                            onsubmit="return confirm('Are you sure you want to delete this section?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $e(\Csrf::token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="section_id"
                                                value="<?= $sectionId ?>"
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
                            <td colspan="8" class="empty-cell">No sections found.</td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ais-table-footer">
            <span id="sectionCountLabel">
                Showing <?= $totalSections ?> of <?= $totalSections ?> section<?= $totalSections === 1 ? '' : 's' ?>
            </span>
        </div>
    </div>

</section>

<script>
(function () {
    const searchInput = document.getElementById('sectionSearch');
    const programFilter = document.getElementById('sectionProgramFilter');
    const yearFilter = document.getElementById('sectionYearFilter');
    const table = document.getElementById('sectionsTable');
    const countLabel = document.getElementById('sectionCountLabel');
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
            const noun = visibleCount === 1 ? 'section' : 'sections';
            countLabel.textContent = `Showing ${visibleCount} of ${totalCount} ${noun}`;
        }
    }

    searchInput.addEventListener('input', applyFilter);
    programFilter.addEventListener('change', applyFilter);
    yearFilter.addEventListener('change', applyFilter);
})();
</script>