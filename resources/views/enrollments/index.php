<?php
/** @var string $title */
/** @var array $enrollments */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$enrollments = $enrollments ?? [];

// Compute quick stats & unique semesters for filter toolbar
$totalCount    = count($enrollments);
$enrolledCount = 0;
$droppedCount  = 0;
$semestersList = [];

foreach ($enrollments as $row) {
    $st = strtolower(trim((string) ($row['enrollment_status'] ?? 'enrolled')));
    if ($st === 'dropped' || $st === 'cancelled' || $st === 'inactive') {
        $droppedCount++;
    } else {
        $enrolledCount++;
    }

    $sem = trim((string) ($row['semester_name'] ?? ''));
    if ($sem !== '' && !in_array($sem, $semestersList, true)) {
        $semestersList[] = $sem;
    }
}
?>

<section class="ais-page">

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <span class="page-eyebrow">ACADEMIC RECORDS</span>
            <h1>Enrollment Management</h1>
            <p>View, filter, and manage student course enrollments across semesters.</p>
        </div>

        <a href="/AIS/enrollments/create" class="btn-primary">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>Add New Enrollment</span>
        </a>
    </div>

    <!-- KPI Summary Cards -->
    <div class="ais-stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-blue">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 3h9l4 4v13a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M15 3v4h4M8.5 11.5h7M8.5 15.5h5"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">Total Enrollments</span>
                <strong class="stat-value"><?= $totalCount ?></strong>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">Active / Enrolled</span>
                <strong class="stat-value"><?= $enrolledCount ?></strong>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-slate">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/><line x1="8" y1="12" x2="16" y2="12"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">Dropped / Inactive</span>
                <strong class="stat-value"><?= $droppedCount ?></strong>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="ais-table-card">

        <!-- Search & Filter Toolbar -->
        <div class="ais-toolbar">
            <div class="ais-search">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                </svg>
                <input
                    type="search"
                    id="enrollmentSearch"
                    placeholder="Search ID, student number, name, or section..."
                    autocomplete="off"
                >
            </div>

            <div class="ais-filters">
                <?php if (!empty($semestersList)): ?>
                    <select id="enrollmentSemesterFilter" class="filter-select" aria-label="Filter by semester">
                        <option value="all">All Semesters</option>
                        <?php foreach ($semestersList as $semName): ?>
                            <option value="<?= $e($semName) ?>"><?= $e($semName) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <div class="segmented-pills" id="enrollmentStatusFilter" role="tablist">
                    <button type="button" class="segmented-pill active" data-status="all">All</button>
                    <button type="button" class="segmented-pill" data-status="active">Enrolled</button>
                    <button type="button" class="segmented-pill" data-status="dropped">Dropped</button>
                </div>
            </div>
        </div>

        <!-- Responsive Table -->
        <div class="ais-table-wrap">
            <table class="ais-table" id="enrollmentsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student Number</th>
                        <th>Student Name</th>
                        <th>Section</th>
                        <th>Semester</th>
                        <th>Enrollment Date</th>
                        <th>Status</th>
                        <th class="col-actions">Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($enrollments)): ?>

                        <?php foreach ($enrollments as $enrollment): ?>
                            <?php
                                $enrId      = (int) ($enrollment['enrollment_id'] ?? 0);
                                $studNum    = (string) ($enrollment['student_number'] ?? '');
                                $fullName   = trim(($enrollment['first_name'] ?? '') . ' ' . ($enrollment['last_name'] ?? ''));
                                $initial    = strtoupper(substr($fullName !== '' ? $fullName : 'S', 0, 1));
                                $section    = (string) ($enrollment['section_code'] ?? '');
                                $semester   = (string) ($enrollment['semester_name'] ?? '');
                                $rawDate    = (string) ($enrollment['enrollment_date'] ?? '');
                                $dateLabel  = $rawDate !== '' ? date('M d, Y', strtotime($rawDate)) : 'N/A';
                                $rawStatus  = trim((string) ($enrollment['enrollment_status'] ?? 'Enrolled'));
                                $lowerSt    = strtolower($rawStatus);
                                $isDropped  = ($lowerSt === 'dropped' || $lowerSt === 'cancelled' || $lowerSt === 'inactive');
                                $statusKey  = $isDropped ? 'dropped' : 'active';
                                $searchBlob = strtolower($enrId . ' ' . $studNum . ' ' . $fullName . ' ' . $section . ' ' . $semester);
                            ?>

                            <tr
                                class="enrollment-row"
                                data-semester="<?= $e($semester) ?>"
                                data-status="<?= $statusKey ?>"
                                data-search="<?= $e($searchBlob) ?>"
                            >
                                <td>
                                    <span class="id-hash">#<?= $enrId ?></span>
                                </td>

                                <td>
                                    <span class="code-badge"><?= $e($studNum) ?></span>
                                </td>

                                <td>
                                    <div class="student-cell">
                                        <div class="student-avatar"><?= $e($initial) ?></div>
                                        <span class="student-name"><?= $e($fullName) ?></span>
                                    </div>
                                </td>

                                <td>
                                    <span class="tag-badge"><?= $e($section) ?></span>
                                </td>

                                <td><?= $e($semester) ?></td>

                                <td style="white-space: nowrap; color: #64748b;">
                                    <?= $e($dateLabel) ?>
                                </td>

                                <td>
                                    <span class="status-badge <?= $isDropped ? 'status-dropped' : 'status-active' ?>">
                                        <span class="status-dot"></span>
                                        <?= $e(ucfirst($rawStatus)) ?>
                                    </span>
                                </td>

                                <td class="col-actions">
                                    <div class="action-group">
                                        <a
                                            href="/AIS/enrollments/show?id=<?= urlencode((string) $enrId) ?>"
                                            class="btn-action btn-view"
                                            title="View Enrollment Details"
                                        >
                                            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                            </svg>
                                            <span>View</span>
                                        </a>

                                        <a
                                            href="/AIS/enrollments/edit?id=<?= urlencode((string) $enrId) ?>"
                                            class="btn-action btn-edit"
                                            title="Edit Enrollment"
                                        >
                                            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                            </svg>
                                            <span>Edit</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                        <tr id="noFilterMatchRow" style="display: none;">
                            <td colspan="8" class="empty-cell">
                                No matching enrollment records found. Try clearing your filters.
                            </td>
                        </tr>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty-cell">
                                No enrollment records found.
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($enrollments)): ?>
            <div class="ais-table-footer">
                Showing <strong id="visibleEnrollmentCount"><?= $totalCount ?></strong> of <?= $totalCount ?> enrollments
            </div>
        <?php endif; ?>

    </div>

</section>

<script>
    (function () {
        var searchInput    = document.getElementById('enrollmentSearch');
        var semesterSelect = document.getElementById('enrollmentSemesterFilter');
        var statusBar      = document.getElementById('enrollmentStatusFilter');
        var rows           = document.querySelectorAll('#enrollmentsTable tbody tr.enrollment-row');
        var noMatchRow     = document.getElementById('noFilterMatchRow');
        var countLabel     = document.getElementById('visibleEnrollmentCount');

        if (!rows.length) return;

        var activeStatus = 'all';

        function filterTable() {
            var query    = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var semester = semesterSelect ? semesterSelect.value : 'all';
            var visible  = 0;

            rows.forEach(function (row) {
                var matchesQuery    = !query || row.dataset.search.indexOf(query) !== -1;
                var matchesSemester = semester === 'all' || row.dataset.semester === semester;
                var matchesStatus   = activeStatus === 'all' || row.dataset.status === activeStatus;

                var show = matchesQuery && matchesSemester && matchesStatus;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            if (noMatchRow) {
                noMatchRow.style.display = visible === 0 ? '' : 'none';
            }
            if (countLabel) {
                countLabel.textContent = visible;
            }
        }

        if (searchInput) searchInput.addEventListener('input', filterTable);
        if (semesterSelect) semesterSelect.addEventListener('change', filterTable);

        if (statusBar) {
            statusBar.addEventListener('click', function (e) {
                var btn = e.target.closest('.segmented-pill');
                if (!btn) return;

                activeStatus = btn.dataset.status;
                statusBar.querySelectorAll('.segmented-pill').forEach(function (pill) {
                    pill.classList.toggle('active', pill === btn);
                });
                filterTable();
            });
        }
    })();
</script>

<style>
.id-hash {
    font-weight: 700;
    color: #64748b;
    font-size: 13px;
}

.student-cell {
    display: flex;
    align-items: center;
    gap: 11px;
}

.student-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: linear-gradient(135deg, #1f3c88, #3b63c9);
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 750;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.student-name {
    font-weight: 650;
    color: #1e293b;
}
</style>