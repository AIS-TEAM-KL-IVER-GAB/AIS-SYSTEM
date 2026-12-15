<?php
/** @var string $title */
/** @var array $students */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$students = $students ?? [];
$totalStudents = count($students);
$regularCount  = 0;
$inactiveCount = 0;
$programs      = [];

foreach ($students as $st) {
    $status = strtolower(trim((string) ($st['student_status'] ?? '')));
    if ($status === 'inactive') {
        $inactiveCount++;
    } else {
        $regularCount++;
    }

    $prog = trim((string) ($st['program_code'] ?? ''));
    if ($prog !== '' && !in_array($prog, $programs, true)) {
        $programs[] = $prog;
    }
}
sort($programs);
?>

<section class="students-container">

    <!-- Top Header -->
    <div class="students-header">
        <div>
            <span class="students-eyebrow">ACADEMIC RECORDS</span>
            <h1>Student Management</h1>
            <p>Manage, search, and review enrolled student profiles and academic status.</p>
        </div>

        <a href="/AIS/students/create" class="add-student-button">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>Add New Student</span>
        </a>
    </div>

    <!-- Quick Summary Strip -->
    <div class="students-stats">
        <div class="stat-card">
            <div class="stat-icon stat-blue">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="8" r="3.5" fill="currentColor" fill-opacity="0.2"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5" fill="currentColor" fill-opacity="0.14"/>
                    <circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/>
                    <circle cx="17.5" cy="9" r="2.5"/><path d="M17.5 14.5c2.8 0 4.5 1.4 4.5 4.2"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">Total Students</span>
                <strong class="stat-value"><?= $totalStudents ?></strong>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.16"/><circle cx="12" cy="12" r="9"/>
                    <path d="M8.5 12.2l2.4 2.4 4.8-4.8"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">Active / Regular</span>
                <strong class="stat-value"><?= $regularCount ?></strong>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-slate">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><circle cx="12" cy="12" r="9"/>
                    <path d="M9 12h6"/>
                </svg>
            </div>
            <div>
                <span class="stat-label">Inactive</span>
                <strong class="stat-value"><?= $inactiveCount ?></strong>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="students-card">

        <!-- Toolbar: Search + Filters -->
        <div class="students-toolbar">
            <div class="students-search">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                </svg>
                <input
                    type="search"
                    id="studentSearch"
                    placeholder="Search student number, name, or email..."
                    autocomplete="off"
                >
            </div>

            <div class="students-filters">
                <select id="programFilter" class="filter-select" aria-label="Filter by Program">
                    <option value="all">All Programs</option>
                    <?php foreach ($programs as $prog): ?>
                        <option value="<?= $e(strtolower($prog)) ?>"><?= $e($prog) ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="status-pills" id="statusPills" role="tablist">
                    <button type="button" class="status-pill active" data-status="all">All</button>
                    <button type="button" class="status-pill" data-status="regular">Regular</button>
                    <button type="button" class="status-pill" data-status="inactive">Inactive</button>
                </div>
            </div>
        </div>

        <!-- Responsive Table -->
        <div class="students-table-wrap">
            <table class="students-table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Student No.</th>
                        <th>Full Name</th>
                        <th>Program</th>
                        <th>Department</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($students)): ?>

                        <?php foreach ($students as $student): ?>

                            <?php
                            $rawStatus   = trim((string) ($student['student_status'] ?? 'N/A'));
                            $statusLower = strtolower($rawStatus);
                            $isInactive  = ($statusLower === 'inactive');

                            $fullName = trim(preg_replace('/\s+/', ' ',
                                ($student['first_name'] ?? '') . ' ' .
                                ($student['middle_name'] ?? '') . ' ' .
                                ($student['last_name'] ?? '')
                            ));

                            $studentNum = (string) ($student['student_number'] ?? '');
                            $progCode   = (string) ($student['program_code'] ?? '');
                            $deptName   = (string) ($student['department_name'] ?? '');
                            $email      = (string) ($student['email'] ?? 'N/A');

                            $searchBlob = strtolower($studentNum . ' ' . $fullName . ' ' . $progCode . ' ' . $deptName . ' ' . $email);
                            ?>

                            <tr
                                class="student-row<?= $isInactive ? ' is-inactive' : '' ?>"
                                data-search="<?= $e($searchBlob) ?>"
                                data-program="<?= $e(strtolower($progCode)) ?>"
                                data-status="<?= $e($statusLower) ?>"
                            >
                                <td>
                                    <span class="student-id-badge"><?= $e($studentNum) ?></span>
                                </td>

                                <td>
                                    <div class="student-name-cell">
                                        <span class="student-avatar">
                                            <?= $e(strtoupper(substr($fullName !== '' ? $fullName : 'S', 0, 1))) ?>
                                        </span>
                                        <span class="student-fullname"><?= $e($fullName) ?></span>
                                    </div>
                                </td>

                                <td>
                                    <span class="program-badge"><?= $e($progCode) ?></span>
                                </td>

                                <td class="cell-dept">
                                    <?= $e($deptName) ?>
                                </td>

                                <td class="cell-email">
                                    <?php if ($email !== '' && strtoupper($email) !== 'N/A'): ?>
                                        <a href="mailto:<?= $e($email) ?>" class="email-link"><?= $e($email) ?></a>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="status-badge <?= $isInactive ? 'status-inactive' : 'status-regular' ?>">
                                        <span class="status-dot"></span>
                                        <?= $e(ucfirst($rawStatus)) ?>
                                    </span>
                                </td>

                                <td class="col-actions">
                                    <div class="action-group">
                                        <a
                                            href="/AIS/students/show?id=<?= (int) $student['student_id'] ?>"
                                            class="btn-action btn-view"
                                            title="View Student"
                                        >
                                            View
                                        </a>

                                        <a
                                            href="/AIS/students/edit?id=<?= (int) $student['student_id'] ?>"
                                            class="btn-action btn-edit"
                                            title="Edit Student"
                                        >
                                            Edit
                                        </a>

                                        <?php if (!$isInactive): ?>
                                            <form
                                                action="/AIS/students/delete"
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to deactivate this student? The student record and enrollment history will be preserved.');"
                                                class="inline-form"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= $e(\Csrf::token()) ?>"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="student_id"
                                                    value="<?= (int) $student['student_id'] ?>"
                                                >
                                                <button type="submit" class="btn-action btn-deactivate">
                                                    Deactivate
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="btn-action btn-disabled">Deactivated</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                        <tr id="noFilterMatchRow" style="display:none;">
                            <td colspan="7" class="empty-cell">
                                No matching student records found. Try adjusting your search or filter.
                            </td>
                        </tr>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-cell">
                                No student records found. Click <strong>+ Add New Student</strong> to create one.
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($students)): ?>
            <div class="students-footer">
                Showing <strong id="visibleStudentCount"><?= $totalStudents ?></strong> of <strong><?= $totalStudents ?></strong> students
            </div>
        <?php endif; ?>

    </div>

</section>

<script>
    (function () {
        var searchInput   = document.getElementById('studentSearch');
        var programSelect = document.getElementById('programFilter');
        var statusPills   = document.getElementById('statusPills');
        var table         = document.getElementById('studentsTable');
        var noMatchRow    = document.getElementById('noFilterMatchRow');
        var countEl       = document.getElementById('visibleStudentCount');

        if (!table) return;

        var activeStatus = 'all';

        function filterStudents() {
            var query   = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var program = programSelect ? programSelect.value : 'all';
            var visible = 0;

            table.querySelectorAll('tbody tr.student-row').forEach(function (row) {
                var matchQuery   = (!query || row.dataset.search.indexOf(query) !== -1);
                var matchProgram = (program === 'all' || row.dataset.program === program);
                var matchStatus  = (activeStatus === 'all' || row.dataset.status === activeStatus);

                var show = matchQuery && matchProgram && matchStatus;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            if (noMatchRow) {
                noMatchRow.style.display = visible === 0 ? '' : 'none';
            }

            if (countEl) {
                countEl.textContent = visible;
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', filterStudents);
        }

        if (programSelect) {
            programSelect.addEventListener('change', filterStudents);
        }

        if (statusPills) {
            statusPills.addEventListener('click', function (e) {
                var pill = e.target.closest('.status-pill');
                if (!pill) return;

                activeStatus = pill.dataset.status;
                statusPills.querySelectorAll('.status-pill').forEach(function (btn) {
                    btn.classList.toggle('active', btn === pill);
                });
                filterStudents();
            });
        }
    })();
</script>

<style>
/* ==========================================
   AIS STUDENT MANAGEMENT UI/UX
========================================== */

.students-container {
    --ease-fluid: cubic-bezier(0.22, 1, 0.36, 1);
    width: 100%;
    padding: 12px 0 36px;
}

/* HEADER */
.students-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 22px;
}

.students-eyebrow {
    display: block;
    color: #8296b8;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 6px;
}

.students-header h1 {
    margin: 0 0 6px;
    color: #1f3c88;
    font-size: 28px;
    font-weight: 750;
    letter-spacing: -0.5px;
}

.students-header p {
    margin: 0;
    color: #788397;
    font-size: 14px;
}

.add-student-button {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 20px;
    background: #1f3c88;
    color: #ffffff !important;
    font-size: 14px;
    font-weight: 650;
    text-decoration: none !important;
    border-radius: 11px;
    box-shadow: 0 4px 14px rgba(31, 60, 136, 0.22);
    transition:
        transform 0.25s var(--ease-fluid),
        background-color 0.25s var(--ease-fluid),
        box-shadow 0.25s var(--ease-fluid);
}

.add-student-button:hover {
    background: #172e6b;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(31, 60, 136, 0.28);
}

.add-student-button:active {
    transform: translateY(0) scale(0.98);
}

/* SUMMARY STATS */
.students-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    background: #ffffff;
    border: 1px solid #e6eaf0;
    border-radius: 13px;
    box-shadow: 0 3px 10px rgba(31, 60, 136, 0.04);
}

.stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-blue  { background: #edf3ff; color: #1f3c88; }
.stat-green { background: #ecfdf5; color: #059669; }
.stat-slate { background: #f1f5f9; color: #475569; }

.stat-label {
    display: block;
    font-size: 12px;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 2px;
}

.stat-value {
    font-size: 22px;
    color: #1e293b;
    font-weight: 750;
}

/* MAIN CARD */
.students-card {
    background: #ffffff;
    border: 1px solid #e6eaf0;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(31, 60, 136, 0.05);
    overflow: hidden;
}

/* TOOLBAR */
.students-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding: 18px 20px;
    border-bottom: 1px solid #edf0f5;
    background: #fbfcfe;
}

.students-search {
    position: relative;
    display: flex;
    align-items: center;
    width: 310px;
    max-width: 100%;
}

.students-search svg {
    position: absolute;
    left: 12px;
    color: #8296b8;
    pointer-events: none;
    transition: color 0.2s var(--ease-fluid);
}

.students-search:focus-within svg {
    color: #1f3c88;
}

.students-search input {
    width: 100%;
    padding: 9px 14px 9px 36px;
    font-size: 13px;
    font-family: inherit;
    color: #1e293b;
    background: #ffffff;
    border: 1px solid #dce3ee;
    border-radius: 10px;
    outline: none;
    transition: border-color 0.2s var(--ease-fluid), box-shadow 0.2s var(--ease-fluid);
}

.students-search input:focus {
    border-color: #1f3c88;
    box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.12);
}

.students-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.filter-select {
    padding: 8px 12px;
    font-size: 13px;
    font-weight: 600;
    font-family: inherit;
    color: #334155;
    background: #ffffff;
    border: 1px solid #dce3ee;
    border-radius: 10px;
    outline: none;
    cursor: pointer;
    transition: border-color 0.2s var(--ease-fluid);
}

.filter-select:hover,
.filter-select:focus {
    border-color: #1f3c88;
}

.status-pills {
    display: inline-flex;
    background: #eef2f8;
    padding: 3px;
    border-radius: 10px;
}

.status-pill {
    padding: 6px 13px;
    font-size: 12.5px;
    font-weight: 650;
    font-family: inherit;
    color: #475569;
    background: transparent;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition:
        background-color 0.2s var(--ease-fluid),
        color 0.2s var(--ease-fluid),
        box-shadow 0.2s var(--ease-fluid);
}

.status-pill:hover {
    color: #1f3c88;
}

.status-pill.active {
    background: #ffffff;
    color: #1f3c88;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
}

/* TABLE */
.students-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.students-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 13.5px;
}

.students-table thead th {
    padding: 13px 16px;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #5b6e8c;
    background: #f8fafd;
    border-bottom: 1px solid #e6eaf0;
    white-space: nowrap;
}

.students-table tbody tr {
    border-bottom: 1px solid #f0f3f8;
    transition: background-color 0.18s var(--ease-fluid);
}

.students-table tbody tr:last-child {
    border-bottom: none;
}

.students-table tbody tr:hover {
    background-color: #f6f9ff;
}

.students-table tbody tr.is-inactive {
    background-color: #fcfcfd;
}

.students-table tbody tr.is-inactive:hover {
    background-color: #f5f7fb;
}

.students-table td {
    padding: 13px 16px;
    color: #334155;
    vertical-align: middle;
}

/* CELL STYLING */
.student-id-badge {
    display: inline-block;
    padding: 4px 9px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 12.5px;
    font-weight: 600;
    color: #1e3a8a;
    background: #eff6ff;
    border: 1px solid #dbeafe;
    border-radius: 7px;
    white-space: nowrap;
}

.student-name-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.student-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #e0e7ff;
    color: #1f3c88;
    font-size: 13px;
    font-weight: 750;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.student-fullname {
    font-weight: 650;
    color: #1e293b;
    white-space: nowrap;
}

.program-badge {
    display: inline-block;
    padding: 3px 9px;
    font-size: 12px;
    font-weight: 700;
    color: #3730a3;
    background: #eef2ff;
    border-radius: 6px;
}

.cell-dept {
    color: #475569;
    max-width: 240px;
}

.email-link {
    color: #475569;
    text-decoration: none;
    transition: color 0.18s ease;
}

.email-link:hover {
    color: #1f3c88;
    text-decoration: underline;
}

.text-muted {
    color: #94a3b8;
    font-style: italic;
}

/* STATUS BADGES */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 700;
    border-radius: 999px;
    white-space: nowrap;
}

.status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}

.status-regular {
    color: #166534;
    background: #dcfce7;
}

.status-regular .status-dot {
    background: #16a34a;
}

.status-inactive {
    color: #475569;
    background: #f1f5f9;
}

.status-inactive .status-dot {
    background: #94a3b8;
}

/* ACTION BUTTONS */
.col-actions {
    text-align: right;
    white-space: nowrap;
}

.action-group {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.inline-form {
    display: inline;
    margin: 0;
}

.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 11px;
    font-size: 12px;
    font-weight: 650;
    font-family: inherit;
    border-radius: 8px;
    text-decoration: none !important;
    cursor: pointer;
    border: 1px solid transparent;
    transition:
        transform 0.18s var(--ease-fluid),
        background-color 0.18s var(--ease-fluid),
        color 0.18s var(--ease-fluid),
        border-color 0.18s var(--ease-fluid);
}

.btn-action:hover:not(.btn-disabled) {
    transform: translateY(-1px);
}

.btn-view {
    color: #1f3c88;
    background: #edf3ff;
    border-color: #d6e4ff;
}

.btn-view:hover {
    background: #1f3c88;
    color: #ffffff !important;
}

.btn-edit {
    color: #334155;
    background: #f8fafc;
    border-color: #dce3ee;
}

.btn-edit:hover {
    background: #e2e8f0;
    color: #0f172a !important;
}

.btn-deactivate {
    color: #b91c1c;
    background: #fef2f2;
    border-color: #fecaca;
}

.btn-deactivate:hover {
    background: #dc2626;
    color: #ffffff;
    border-color: #dc2626;
}

.btn-disabled {
    color: #94a3b8;
    background: #f8fafc;
    border-color: #e2e8f0;
    cursor: default;
}

/* FOOTER & EMPTY STATE */
.students-footer {
    padding: 13px 20px;
    font-size: 12.5px;
    color: #64748b;
    background: #fbfcfe;
    border-top: 1px solid #edf0f5;
}

.empty-cell {
    padding: 38px 20px !important;
    text-align: center;
    color: #64748b;
    font-size: 14px;
}

@media (max-width: 768px) {
    .students-search {
        width: 100%;
    }
}
</style>