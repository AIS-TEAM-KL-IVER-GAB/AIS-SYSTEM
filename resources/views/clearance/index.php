<?php

/**
 * Variables supplied by ClearanceController through BaseController::view().
 *
 * @var array<int, array<string, mixed>> $offices
 * @var array<int, array<string, mixed>> $records
 * @var array<string, mixed> $filters
 * @var array<string, mixed>|null $activeTerm
 */

$e = fn($value) => htmlspecialchars(
    (string) $value,
    ENT_QUOTES,
    'UTF-8'
);

$offices = is_array($offices ?? null) ? $offices : [];
$records = is_array($records ?? null) ? $records : [];
$filters = is_array($filters ?? null) ? $filters : [];

$termLabel = $termLabel ?? 'No active term configured';
$csrfToken = $csrfToken ?? '';
$successMessage = $successMessage ?? null;
$errorMessage = $errorMessage ?? null;

$search = (string) ($filters['search'] ?? '');
$officeFilter = (int) ($filters['office_id'] ?? 0);
$statusFilter = (string) ($filters['status'] ?? '');

$clearedCount = (int) ($clearedCount ?? 0);
$pendingCount = (int) ($pendingCount ?? 0);
$totalRecords = count($records);

?>

<style>
.clearance-page {
    width: 100%;
    color: #24324a;
}

.clearance-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.clearance-heading h1 {
    margin: 0 0 6px;
    font-size: 25px;
    font-weight: 750;
    color: #1f3c88;
}

.clearance-heading p {
    margin: 0;
    color: #64748b;
    font-size: 13px;
}

.clearance-term {
    background: #edf2ff;
    color: #1f3c88;
    border: 1px solid #d9e3ff;
    border-radius: 10px;
    padding: 11px 16px;
    font-size: 13px;
    font-weight: 700;
}

.clearance-alert {
    padding: 12px 15px;
    border-radius: 9px;
    margin-bottom: 17px;
    font-size: 13px;
}

.clearance-alert.success {
    background: #ecfdf3;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.clearance-alert.error {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.clearance-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.clearance-stat {
    background: #fff;
    border: 1px solid #e5eaf2;
    border-radius: 12px;
    padding: 17px 19px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.035);
}

.clearance-stat span {
    display: block;
    color: #64748b;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 7px;
}

.clearance-stat strong {
    display: block;
    font-size: 25px;
    color: #1f3c88;
}

.clearance-stat.cleared strong {
    color: #15803d;
}

.clearance-stat.pending strong {
    color: #b45309;
}

.clearance-panel {
    background: #fff;
    border: 1px solid #e5eaf2;
    border-radius: 13px;
    padding: 19px;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.035);
}

.clearance-panel-title {
    font-size: 15px;
    font-weight: 750;
    color: #1f3c88;
    margin: 0 0 15px;
}

.clearance-filters {
    display: grid;
    grid-template-columns: minmax(200px, 2fr) minmax(160px, 1fr) minmax(160px, 1fr) auto auto;
    gap: 11px;
    align-items: end;
}

.clearance-field label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    margin-bottom: 6px;
}

.clearance-field input,
.clearance-field select,
.clearance-table select,
.clearance-table input {
    width: 100%;
    min-width: 0;
    height: 39px;
    padding: 7px 10px;
    border: 1px solid #dbe2ec;
    border-radius: 7px;
    background: #fff;
    color: #24324a;
    font: inherit;
    font-size: 12px;
    outline: none;
}

.clearance-field input:focus,
.clearance-field select:focus,
.clearance-table select:focus,
.clearance-table input:focus {
    border-color: #4774cf;
    box-shadow: 0 0 0 3px rgba(71, 116, 207, 0.10);
}

.clearance-btn {
    min-height: 39px;
    border: 0;
    border-radius: 7px;
    padding: 9px 16px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    white-space: nowrap;
}

.clearance-btn-primary {
    background: #1f3c88;
    color: #fff;
}

.clearance-btn-primary:hover {
    background: #294da5;
}

.clearance-btn-light {
    background: #eef2f7;
    color: #334155;
}

.clearance-btn-save {
    background: #1f3c88;
    color: #fff;
    width: 100%;
}

.clearance-btn-save:hover {
    background: #294da5;
}

.clearance-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.clearance-table {
    width: 100%;
    min-width: 1040px;
    border-collapse: collapse;
    font-size: 12px;
}

.clearance-table thead th {
    text-align: left;
    padding: 12px 10px;
    background: #f5f7fb;
    color: #52627a;
    font-size: 11px;
    font-weight: 750;
    border-bottom: 1px solid #e5eaf2;
    white-space: nowrap;
}

.clearance-table tbody td {
    padding: 11px 10px;
    border-bottom: 1px solid #edf0f5;
    vertical-align: middle;
}

.clearance-table tbody tr:hover {
    background: #fafbff;
}

.clearance-student-name {
    font-weight: 700;
    color: #263957;
}

.clearance-muted {
    display: block;
    color: #7b8799;
    font-size: 11px;
    margin-top: 4px;
}

.clearance-office {
    font-weight: 650;
    color: #344767;
}

.clearance-status {
    min-width: 145px !important;
}

.clearance-remarks {
    min-width: 170px !important;
}

.clearance-empty {
    text-align: center;
    color: #64748b;
    padding: 35px 15px !important;
}

.clearance-footer-note {
    margin: 14px 0 0;
    font-size: 11px;
    color: #7b8799;
}

@media (max-width: 1000px) {
    .clearance-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .clearance-stats {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .clearance-filters,
    .clearance-stats {
        grid-template-columns: 1fr;
    }

    .clearance-header {
        align-items: flex-start;
    }

    .clearance-heading h1 {
        font-size: 21px;
    }
}
</style>

<div class="clearance-page">

    <div class="clearance-header">
        <div class="clearance-heading">
            <h1>Clearance Management</h1>
            <p>Manage student clearance requirements and verification records.</p>
        </div>

        <div class="clearance-term">
            Active Term: <?= $e($termLabel) ?>
        </div>
    </div>

    <?php if ($successMessage): ?>
        <div class="clearance-alert success">
            <?= $e($successMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="clearance-alert error">
            <?= $e($errorMessage) ?>
        </div>
    <?php endif; ?>

    <div class="clearance-stats">
        <div class="clearance-stat">
            <span>Filtered Clearance Records</span>
            <strong><?= $totalRecords ?></strong>
        </div>

        <div class="clearance-stat cleared">
            <span>Cleared Office Records</span>
            <strong><?= $clearedCount ?></strong>
        </div>

        <div class="clearance-stat pending">
            <span>Pending Office Records</span>
            <strong><?= $pendingCount ?></strong>
        </div>
    </div>

    <div class="clearance-panel">

        <h2 class="clearance-panel-title">Search and Filter Students</h2>

        <form method="GET" action="/AIS/clearance">

            <div class="clearance-filters">

                <div class="clearance-field">
                    <label for="clearance-search">
                        Student Number or Student Name
                    </label>

                    <input
                        type="text"
                        id="clearance-search"
                        name="search"
                        placeholder="Search student..."
                        value="<?= $e($search) ?>"
                        maxlength="100"
                    >
                </div>

                <div class="clearance-field">
                    <label for="clearance-office-filter">
                        Clearance Office
                    </label>

                    <select
                        id="clearance-office-filter"
                        name="office_id"
                    >
                        <option value="0">All Offices</option>

                        <?php foreach ($offices as $office): ?>
                            <?php $officeId = (int) $office['clearance_office_id']; ?>

                            <option
                                value="<?= $officeId ?>"
                                <?= $officeFilter === $officeId ? 'selected' : '' ?>
                            >
                                <?= $e($office['office_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="clearance-field">
                    <label for="clearance-status-filter">
                        Clearance Status
                    </label>

                    <select
                        id="clearance-status-filter"
                        name="status"
                    >
                        <option value="">All Statuses</option>
                        <option
                            value="cleared"
                            <?= $statusFilter === 'cleared' ? 'selected' : '' ?>
                        >
                            Cleared
                        </option>
                        <option
                            value="not_yet_cleared"
                            <?= $statusFilter === 'not_yet_cleared' ? 'selected' : '' ?>
                        >
                            Not Yet Cleared
                        </option>
                    </select>
                </div>

                <button
                    type="submit"
                    class="clearance-btn clearance-btn-primary"
                >
                    Apply Filters
                </button>

                <a
                    href="/AIS/clearance"
                    class="clearance-btn clearance-btn-light"
                >
                    Reset
                </a>

            </div>
        </form>
    </div>

    <div class="clearance-panel">

        <h2 class="clearance-panel-title">Student Clearance Records</h2>

        <?php if (empty($activeTerm)): ?>

            <div class="clearance-empty">
                No active school year and semester are configured.
            </div>

        <?php elseif (empty($records)): ?>

            <div class="clearance-empty">
                No clearance records found for the selected filters.
            </div>

        <?php else: ?>

            <div class="clearance-table-wrap">

                <table class="clearance-table">

                    <thead>
                        <tr>
                            <th>Student Number</th>
                            <th>Student Name</th>
                            <th>Program</th>
                            <th>Clearance Office</th>
                            <th>Status</th>
                            <th>Remarks</th>
                            <th>Last Updated</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($records as $record): ?>

                        <?php
                        $studentId = (int) $record['student_id'];
                        $officeId = (int) $record['clearance_office_id'];

                        $formId = 'clearance-' . $studentId . '-' . $officeId;

                        $studentName = trim(implode(' ', array_filter([
                            $record['first_name'] ?? '',
                            $record['middle_name'] ?? '',
                            $record['last_name'] ?? '',
                        ])));

                        $program = trim((string) (
                            $record['program_code'] ?? ''
                        ));

                        $status = strtolower(trim((string) (
                            $record['clearance_status'] ?? 'not_yet_cleared'
                        )));

                        $remarks = (string) ($record['remarks'] ?? '');
                        ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= $e($record['student_number'] ?? 'N/A') ?>
                                </strong>
                            </td>

                            <td>
                                <span class="clearance-student-name">
                                    <?= $e($studentName) ?>
                                </span>

                                <span class="clearance-muted">
                                    Student ID: <?= $studentId ?>
                                </span>
                            </td>

                            <td>
                                <?= $e($program !== '' ? $program : 'N/A') ?>
                            </td>

                            <td>
                                <span class="clearance-office">
                                    <?= $e($record['office_name']) ?>
                                </span>

                                <span class="clearance-muted">
                                    <?= $e($record['room_location'] ?? '') ?>
                                </span>
                            </td>

                            <td>
                                <select
                                    class="clearance-status"
                                    name="status"
                                    form="<?= $e($formId) ?>"
                                    required
                                >
                                    <option
                                        value="not_yet_cleared"
                                        <?= $status === 'not_yet_cleared' ? 'selected' : '' ?>
                                    >
                                        Not Yet Cleared
                                    </option>

                                    <option
                                        value="cleared"
                                        <?= $status === 'cleared' ? 'selected' : '' ?>
                                    >
                                        Cleared
                                    </option>
                                </select>
                            </td>

                            <td>
                                <input
                                    class="clearance-remarks"
                                    type="text"
                                    name="remarks"
                                    form="<?= $e($formId) ?>"
                                    value="<?= $e($remarks) ?>"
                                    maxlength="255"
                                    placeholder="Optional remarks"
                                >
                            </td>

                            <td>
                                <?= $e($record['updated_at'] ?? 'Not updated') ?>
                            </td>

                            <td>
                                <form
                                    id="<?= $e($formId) ?>"
                                    method="POST"
                                    action="/AIS/clearance/update"
                                >
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= $e($csrfToken) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="student_id"
                                        value="<?= $studentId ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="clearance_office_id"
                                        value="<?= $officeId ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="clearance-btn clearance-btn-save"
                                    >
                                        Save
                                    </button>
                                </form>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <p class="clearance-footer-note">
                Changes are saved for the active school year and semester.
                Each student and clearance office has one record per term.
            </p>

        <?php endif; ?>

    </div>

</div>