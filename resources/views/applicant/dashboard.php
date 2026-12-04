
<?php

$profile = $profile ?? [];
$applications = $applications ?? [];

$fullName = trim(
    ($profile['first_name'] ?? '') . ' ' .
    ($profile['middle_name'] ?? '') . ' ' .
    ($profile['last_name'] ?? '')
);

$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Submitted',
    'under_review' => 'Under Review',
    'returned' => 'Returned for Revision',
    'approved' => 'Approved',
    'rejected' => 'Rejected'
];

?>

<section class="container">

    <div class="page-header">
        <h2>Applicant Portal</h2>
        <p>
            Welcome,
            <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>!
        </p>
    </div>

    <div class="dashboard-card">

        <h3>Personal Information</h3>

        <p>
            <strong>Full Name:</strong>
            <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Email Address:</strong>
            <?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Contact Number:</strong>
            <?= htmlspecialchars(
                $profile['contact_number'] ?? 'Not yet provided',
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <a href="/AIS/applicant-portal/profile"
           style="display:inline-block;background:#1f3c88;color:white;padding:11px 18px;border-radius:6px;text-decoration:none;">
            Complete / Update Personal Information
        </a>

    </div>

    <div class="dashboard-card">

        <h3>My Applications</h3>

        <?php if (empty($applications)): ?>

            <p>You have not started an application yet.</p>

            <a href="/AIS/applicant-portal/application/create"
               class="btn btn-primary">
                Start Application
            </a>

        <?php else: ?>

            <div class="table-responsive">

                <table>
                    <thead>
                        <tr>
                            <th>Application Number</th>
                            <th>Department</th>
                            <th>Program</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($applications as $application): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars(
                                        $application['application_number'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $application['department_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $application['program_code'] . ' - ' . $application['program_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $statusLabels[$application['application_status']]
                                            ?? $application['application_status'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <a href="/AIS/applicant-portal/application/show?id=<?= (int) $application['application_id'] ?>">
                                        View
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>
                </table>

            </div>

        <?php endif; ?>

    </div>

    <div class="dashboard-card">

        <h3>Enrollment Process</h3>

        <ol>
            <li>Complete your personal information.</li>
            <li>Select your preferred department and program.</li>
            <li>Upload the required admission documents.</li>
            <li>Submit your application for Registrar evaluation.</li>
            <li>Wait for the application decision.</li>
            <li>Once approved, receive your student number and student portal access.</li>
        </ol>

    </div>

</section>
