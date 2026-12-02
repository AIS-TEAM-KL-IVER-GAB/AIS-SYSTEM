
<?php
$enrollments = $enrollments ?? [];

function enrollmentEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function enrollmentStatusClass(string $status): string
{
    return match (strtolower($status)) {
        'approved' => 'success',
        'pending' => 'warning',
        'rejected' => 'danger',
        'cancelled' => 'secondary',
        default => 'primary'
    };
}
?>

<div class="container-fluid py-4">

    <div class="mb-4">
        <h2 class="fw-bold">My Enrollment</h2>
        <p class="text-muted">
            View your enrollment records, subjects, section,
            semester and enrollment status.
        </p>
    </div>

    <?php if (empty($enrollments)): ?>

        <div class="card shadow-sm border-0">
            <div class="card-body text-center py-5">

                <h4 class="text-muted">No Enrollment Records</h4>

                <p class="text-muted mb-0">
                    You currently have no enrollment records.
                    Please contact the Registrar for assistance.
                </p>

            </div>
        </div>

    <?php else: ?>

        <?php foreach ($enrollments as $enrollment): ?>

            <?php
            $status = (string) ($enrollment['enrollment_status'] ?? 'unknown');
            $statusClass = enrollmentStatusClass($status);
            ?>

            <div class="card shadow-sm border-0 mb-4">

                <div class="card-header bg-white py-3">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">

                        <div>
                            <h5 class="mb-1 fw-bold">
                                <?= enrollmentEscape($enrollment['school_year'] ?? '') ?>
                            </h5>

                            <div class="text-muted">
                                <?= enrollmentEscape($enrollment['semester_name'] ?? '') ?>
                            </div>
                        </div>

                        <span class="badge bg-<?= enrollmentEscape($statusClass) ?> px-3 py-2">
                            <?= enrollmentEscape(ucfirst($status)) ?>
                        </span>

                    </div>

                </div>

                <div class="card-body">

                    <div class="row g-3 mb-4">

                        <div class="col-md-4">

                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Enrollment Date
                                </small>

                                <strong>
                                    <?= enrollmentEscape($enrollment['enrollment_date'] ?? '') ?>
                                </strong>

                            </div>

                        </div>

                        <div class="col-md-4">

                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Section
                                </small>

                                <strong>
                                    <?= enrollmentEscape($enrollment['section_code'] ?? 'Not assigned') ?>
                                </strong>

                            </div>

                        </div>

                        <div class="col-md-4">

                            <div class="border rounded p-3 h-100">

                                <small class="text-muted d-block">
                                    Total Units
                                </small>

                                <strong>
                                    <?= enrollmentEscape($enrollment['total_units'] ?? 0) ?>
                                    Units
                                </strong>

                            </div>

                        </div>

                    </div>

                    <h6 class="fw-bold mb-3">Enrolled Subjects</h6>

                    <?php if (!empty($enrollment['enrolled_subjects'])): ?>

                        <div class="border rounded p-3">

                            <?= enrollmentEscape($enrollment['enrolled_subjects']) ?>

                        </div>

                    <?php else: ?>

                        <p class="text-muted">
                            No subjects listed for this enrollment.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
