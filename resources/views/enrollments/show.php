
<?php
$enrollment = $enrollment ?? [];
$subjects = $subjects ?? [];

$fullName = trim(
    ($enrollment['first_name'] ?? '') . ' ' .
    ($enrollment['middle_name'] ?? '') . ' ' .
    ($enrollment['last_name'] ?? '')
);

$status = $enrollment['enrollment_status'] ?? '';
$enrollmentId = (int) ($enrollment['enrollment_id'] ?? 0);
?>

<div class="container">

    <h2>Enrollment Details</h2>

    <hr>

    <!-- Student Information -->
    <h3>Student Information</h3>

    <table class="table table-bordered">
        <tr>
            <th>Student Number</th>
            <td>
                <?= htmlspecialchars($enrollment['student_number'] ?? '') ?>
            </td>
        </tr>

        <tr>
            <th>Student Name</th>
            <td>
                <?= htmlspecialchars($fullName) ?>
            </td>
        </tr>

        <tr>
            <th>Email</th>
            <td>
                <?= htmlspecialchars($enrollment['email'] ?? 'N/A') ?>
            </td>
        </tr>
    </table>

    <!-- Enrollment Information -->
    <h3>Enrollment Information</h3>

    <table class="table table-bordered">
        <tr>
            <th>Enrollment ID</th>
            <td>
                <?= $enrollmentId ?>
            </td>
        </tr>

        <tr>
            <th>Section</th>
            <td>
                <?= htmlspecialchars($enrollment['section_code'] ?? '') ?>
            </td>
        </tr>

        <tr>
            <th>Semester</th>
            <td>
                <?= htmlspecialchars($enrollment['semester_name'] ?? '') ?>
            </td>
        </tr>

        <tr>
            <th>Enrollment Date</th>
            <td>
                <?= htmlspecialchars($enrollment['enrollment_date'] ?? '') ?>
            </td>
        </tr>

        <tr>
            <th>Status</th>
            <td>
                <strong>
                    <?= htmlspecialchars(ucfirst($status)) ?>
                </strong>
            </td>
        </tr>
    </table>

    <!-- Enrollment Actions -->
    <?php if ($status === 'pending'): ?>

        <h3>Enrollment Actions</h3>

        <!-- Edit Enrollment -->
        <a
            href="/AIS/enrollments/edit?id=<?= $enrollmentId ?>"
            class="btn btn-warning"
        >
            Edit Enrollment
        </a>

        <!-- Approve Enrollment -->
        <form
            action="/AIS/enrollments/update-status"
            method="POST"
            style="display: inline;"
            onsubmit="return confirm('Are you sure you want to approve this enrollment?');"
        >
            <input
                type="hidden"
                name="enrollment_id"
                value="<?= $enrollmentId ?>"
            >

            <input
                type="hidden"
                name="enrollment_status"
                value="approved"
            >

            <button type="submit" class="btn btn-success">
                Approve
            </button>
        </form>

        <!-- Reject Enrollment -->
        <form
            action="/AIS/enrollments/update-status"
            method="POST"
            style="display: inline;"
            onsubmit="return confirm('Are you sure you want to reject this enrollment?');"
        >
            <input
                type="hidden"
                name="enrollment_id"
                value="<?= $enrollmentId ?>"
            >

            <input
                type="hidden"
                name="enrollment_status"
                value="rejected"
            >

            <button type="submit" class="btn btn-danger">
                Reject
            </button>
        </form>

        <!-- Cancel Enrollment -->
        <form
            action="/AIS/enrollments/update-status"
            method="POST"
            style="display: inline;"
            onsubmit="return confirm('Are you sure you want to cancel this enrollment?');"
        >
            <input
                type="hidden"
                name="enrollment_id"
                value="<?= $enrollmentId ?>"
            >

            <input
                type="hidden"
                name="enrollment_status"
                value="cancelled"
            >

            <button type="submit" class="btn btn-warning">
                Cancel Enrollment
            </button>
        </form>

    <?php else: ?>

        <p>
            <strong>
                This enrollment has already been processed.
            </strong>
        </p>

    <?php endif; ?>

    <hr>

    <!-- Enrolled Subjects -->
    <h3>Enrolled Subjects</h3>

    <table class="table table-bordered table-striped">

        <thead>
            <tr>
                <th>No.</th>
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th>Units</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($subjects)): ?>

                <?php
                $totalUnits = 0;
                $number = 1;
                ?>

                <?php foreach ($subjects as $subject): ?>

                    <tr>
                        <td>
                            <?= $number++ ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($subject['subject_code']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($subject['subject_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars((string) $subject['units']) ?>
                        </td>
                    </tr>

                    <?php
                    $totalUnits += (float) $subject['units'];
                    ?>

                <?php endforeach; ?>

                <tr>
                    <th colspan="3">
                        Total Units
                    </th>

                    <th>
                        <?= number_format($totalUnits, 1) ?>
                    </th>
                </tr>

            <?php else: ?>

                <tr>
                    <td colspan="4" class="text-center">
                        No subjects found.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <a href="/AIS/enrollments" class="btn btn-secondary">
        Back to Enrollments
    </a>

</div>
