<?php
/** @var string|null $title */
/** @var array $student */
/** @var array $enrollmentHistory */
/** @var array $clearanceItems */
/** @var string $activeTermLabel */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$student = $student ?? [];
$enrollmentHistory = $enrollmentHistory ?? [];
$clearanceItems = $clearanceItems ?? [];
$activeTermLabel = $activeTermLabel ?? 'Current Term';
$flashSuccess = $flashSuccess ?? null;
$flashError = $flashError ?? null;

$idNumber = trim((string) ($student['student_number'] ?? $student['id_number'] ?? ''));
$fullName = trim((string) ($student['full_name'] ?? ''));
if ($fullName === '') {
    $lastName = trim((string) ($student['last_name'] ?? ''));
    $firstName = trim((string) ($student['first_name'] ?? ''));
    $middleName = trim((string) ($student['middle_name'] ?? ''));
    $baseName = ($lastName !== '' && $firstName !== '')
        ? "{$lastName}, {$firstName}"
        : ($lastName !== '' ? $lastName : $firstName);
    $fullName = trim($baseName . ($middleName !== '' ? " {$middleName}" : ''));
}

$deptProgYr = trim((string) ($student['dept_program_year'] ?? ''));
$deptCode = trim((string) ($student['department_code'] ?? $student['dept_code'] ?? ''));
$progCode = trim((string) ($student['program_code'] ?? $student['course_code'] ?? ''));
$yearLevel = (int) ($student['year_level'] ?? $student['current_year_level'] ?? $student['year'] ?? 0);
if ($yearLevel <= 0 && !empty($enrollmentHistory[0]['year_level'])) {
    $yearLevel = (int) $enrollmentHistory[0]['year_level'];
}
$yearLabel = $yearLevel > 0 ? "YEAR {$yearLevel}" : '';

if ($deptProgYr === '' || $deptProgYr === 'N/A') {
    $parts = array_filter([$deptCode, $progCode, $yearLabel], fn($v) => $v !== '');
    $deptProgYr = implode(' / ', $parts);
} else {
    $existingSegments = array_map('trim', explode('/', $deptProgYr));
    if ($deptCode !== '' && !in_array($deptCode, $existingSegments, true)) {
        array_unshift($existingSegments, $deptCode);
    }
    if ($yearLabel !== '' && !in_array($yearLabel, $existingSegments, true)) {
        $existingSegments[] = $yearLabel;
    }
    $deptProgYr = implode(' / ', array_filter($existingSegments, fn($v) => $v !== ''));
}

$email = trim((string) ($student['email'] ?? ''));
$phone = trim((string) ($student['contact_number'] ?? $student['phone_number'] ?? $student['phone'] ?? ''));
$photoUrl = trim((string) ($student['photo_url'] ?? $student['avatar_url'] ?? ''));

$hasUncleared = false;
foreach ($clearanceItems as $item) {
    $st = strtolower(trim((string) ($item['status'] ?? '')));
    if ($st !== '' && $st !== 'cleared') {
        $hasUncleared = true;
        break;
    }
}

$enrollmentGuide = [
    [
        'label' => 'For Enlistment',
        'badge' => 'status-pending',
        'description' => 'You have not yet completed the enlistment process for the term.',
    ],
    [
        'label' => 'Enlisted, For Scheduling',
        'badge' => 'status-pending',
        'description' => 'You finished enlistment and are waiting for your class schedule from the coordinator.',
    ],
    [
        'label' => 'Scheduled',
        'badge' => 'status-pending',
        'description' => 'Your class schedule has been assigned and is waiting for registrar approval.',
    ],
    [
        'label' => 'Officially Enrolled',
        'badge' => 'status-active',
        'description' => 'Your enrollment has been approved by the registrar.',
    ],
    [
        'label' => 'Will Not Enroll',
        'badge' => 'status-inactive',
        'description' => 'Marked as not enrolling for the term or enlistment was not completed within the period.',
    ],
    [
        'label' => 'Denied / On Hold',
        'badge' => 'status-inactive',
        'description' => 'Enrollment or admission requires attention—check clearance or registrar notices.',
    ],
];
?>

<style>
.ais-portal-banner {
    background: linear-gradient(120deg, var(--ais-primary, #1f3c88) 0%, #2b54b8 55%, #3c6fe0 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 20px 24px;
    margin-bottom: 20px;
    box-shadow: 0 6px 18px rgba(31, 60, 136, 0.16);
}

.ais-portal-banner h1 {
    margin: 0 0 4px;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
}

.ais-portal-banner p {
    margin: 0;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.88);
}

.ais-portal-grid {
    display: grid;
    grid-template-columns: minmax(260px, 310px) minmax(0, 1fr) minmax(270px, 340px);
    gap: 20px;
    align-items: start;
}

.ais-portal-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
    min-width: 0;
}

.ais-profile-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
}

.ais-profile-avatar-wrap {
    display: flex;
    justify-content: center;
    margin-bottom: 16px;
}

.ais-profile-avatar {
    width: 112px;
    height: 112px;
    border-radius: 12px;
    object-fit: cover;
    border: 2px solid #dbe4f3;
    background: #eef3fb;
}

.ais-profile-avatar-fallback {
    width: 112px;
    height: 112px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    font-weight: 700;
    color: var(--ais-primary, #1f3c88);
    background: #eef3fb;
    border: 2px solid #dbe4f3;
}

.ais-profile-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    font-size: 13px;
}

.ais-profile-row {
    display: grid;
    grid-template-columns: 92px minmax(0, 1fr);
    gap: 8px;
    align-items: start;
    padding-bottom: 10px;
    border-bottom: 1px solid #f1f5f9;
}

.ais-profile-row:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.ais-profile-label {
    color: #64748b;
    font-weight: 600;
}

.ais-profile-value {
    color: #0f172a;
    font-weight: 600;
    word-break: break-word;
}

.ais-section-title {
    margin: 0 0 14px;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
}

.ais-clearance-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.ais-clearance-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #f8fafd;
    border: 1px solid #e6ecf5;
    font-size: 13px;
}

.ais-clearance-office {
    font-weight: 600;
    color: #1e293b;
}

.ais-clearance-note {
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid #e2e8f0;
    font-size: 12px;
    line-height: 1.5;
    color: #475569;
}

.ais-legend-table td {
    vertical-align: top;
    font-size: 13px;
    line-height: 1.45;
}

@media (max-width: 1120px) {
    .ais-portal-grid {
        grid-template-columns: minmax(250px, 300px) minmax(0, 1fr);
    }

    .ais-portal-stack:last-child {
        grid-column: 1 / -1;
    }
}

@media (max-width: 768px) {
    .ais-portal-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="ais-page" aria-labelledby="student-dashboard-heading">

    <header class="ais-portal-banner">
        <h1 id="student-dashboard-heading"><?= $e($title ?? 'Dashboard') ?></h1>
        <p>View enrollment history, term clearance, and enrollment status guide</p>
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

    <div class="ais-portal-grid">

        <!-- Left Column: Student Profile Summary -->
        <aside class="ais-profile-card" aria-label="Student profile information">
            <div class="ais-profile-avatar-wrap">
                <?php if ($photoUrl !== ''): ?>
                    <img
                        src="<?= $e($photoUrl) ?>"
                        alt="Photo of <?= $e($fullName !== '' ? $fullName : 'Student') ?>"
                        class="ais-profile-avatar"
                    >
                <?php else: ?>
                    <?php
                    $initials = '';
                    foreach (preg_split('/\s+/', $fullName) ?: [] as $part) {
                        $cleanPart = ltrim($part, ',');
                        if ($cleanPart !== '') {
                            $initials .= strtoupper(mb_substr($cleanPart, 0, 1));
                        }
                        if (mb_strlen($initials) >= 2) {
                            break;
                        }
                    }
                    ?>
                    <div class="ais-profile-avatar-fallback" aria-hidden="true">
                        <?= $e($initials !== '' ? $initials : 'ST') ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ais-profile-list">
                <div class="ais-profile-row">
                    <span class="ais-profile-label">ID no.:</span>
                    <span class="ais-profile-value">
                        <span class="code-badge"><?= $e($idNumber !== '' ? $idNumber : 'N/A') ?></span>
                    </span>
                </div>

                <div class="ais-profile-row">
                    <span class="ais-profile-label">Name:</span>
                    <span class="ais-profile-value"><?= $e($fullName !== '' ? $fullName : 'N/A') ?></span>
                </div>

                <div class="ais-profile-row">
                    <span class="ais-profile-label">Dept/Prog: </span>
                    <span class="ais-profile-value"><?= $e($deptProgYr !== '' ? $deptProgYr : 'N/A') ?></span>
                </div>

                <div class="ais-profile-row">
                    <span class="ais-profile-label">Email:</span>
                    <span class="ais-profile-value"><?= $e($email !== '' ? $email : 'N/A') ?></span>
                </div>

                <div class="ais-profile-row">
                    <span class="ais-profile-label">Phone no.:</span>
                    <span class="ais-profile-value"><?= $e($phone !== '' ? $phone : 'N/A') ?></span>
                </div>
            </div>
        </aside>

        <!-- Center Column: Enrollment History & Status Description -->
        <div class="ais-portal-stack">

            <div class="ais-table-card" style="padding: 18px 20px;">
                <h2 class="ais-section-title">Enrollment History</h2>

                <div class="ais-table-wrap">
                    <table class="ais-table">
                        <thead>
                            <tr>
                                <th scope="col">Academic Year/Semester</th>
                                <th scope="col">Enrollment Status</th>
                                <th scope="col">Date Enlisted</th>
                                <th scope="col">Date Enrolled</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($enrollmentHistory)): ?>
                                <?php foreach ($enrollmentHistory as $row): ?>
                                    <?php
                                    $termLabel = trim((string) ($row['term_label'] ?? ''));
                                    if ($termLabel === '') {
                                        $sy = trim((string) ($row['school_year'] ?? ''));
                                        $sem = trim((string) ($row['semester_name'] ?? ''));
                                        $termLabel = trim("{$sy}, {$sem}", ', ');
                                    }

                                    $rawStatus = trim((string) ($row['enrollment_status'] ?? 'Not Enlisted'));
                                    $statusLower = strtolower($rawStatus);
                                    $badgeClass = match (true) {
                                        str_contains($statusLower, 'officially enrolled'),
                                        str_contains($statusLower, 'enrolled') && !str_contains($statusLower, 'not') => 'status-active',
                                        str_contains($statusLower, 'enlisted'),
                                        str_contains($statusLower, 'scheduled'),
                                        str_contains($statusLower, 'pending') => 'status-pending',
                                        default => 'status-inactive',
                                    };

                                    $dateEnlisted = trim((string) ($row['date_enlisted'] ?? ''));
                                    $dateEnrolled = trim((string) ($row['date_enrolled'] ?? ''));
                                    ?>
                                    <tr>
                                        <td><strong><?= $e($termLabel !== '' ? $termLabel : 'N/A') ?></strong></td>
                                        <td>
                                            <span class="status-badge <?= $e($badgeClass) ?>">
                                                <span class="status-dot" aria-hidden="true"></span>
                                                <?= $e($rawStatus) ?>
                                            </span>
                                        </td>
                                        <td><?= $e($dateEnlisted !== '' ? $dateEnlisted : '—') ?></td>
                                        <td><?= $e($dateEnrolled !== '' ? $dateEnrolled : '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-cell">No enrollment records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="ais-table-card" style="padding: 18px 20px;">
                <h2 class="ais-section-title">Enrollment Status Description</h2>

                <div class="ais-table-wrap">
                    <table class="ais-table ais-legend-table">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 210px;">Enrollment Status</th>
                                <th scope="col">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollmentGuide as $guide): ?>
                                <tr>
                                    <td>
                                        <span class="status-badge <?= $e($guide['badge']) ?>">
                                            <span class="status-dot" aria-hidden="true"></span>
                                            <?= $e($guide['label']) ?>
                                        </span>
                                    </td>
                                    <td><?= $e($guide['description']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Right Column: Term Clearance Checklist -->
        <div class="ais-portal-stack">

            <div class="ais-table-card" style="padding: 18px 20px;">
                <h2 class="ais-section-title">
                    Clearance for <?= $e($activeTermLabel) ?>
                </h2>

                <?php if (!empty($clearanceItems)): ?>
                    <div class="ais-clearance-list">
                        <?php foreach ($clearanceItems as $item): ?>
                            <?php
                            $officeName = trim((string) ($item['office_name'] ?? 'Office'));
                            $roomLabel = trim((string) ($item['location'] ?? $item['room_location'] ?? ''));
                            $officeDisplay = $roomLabel !== ''
                                ? "{$officeName} ({$roomLabel})"
                                : $officeName;

                            $rawClearance = trim((string) ($item['status'] ?? 'Not Yet Cleared'));
                            $isCleared = strtolower($rawClearance) === 'cleared';
                            $badgeClass = $isCleared ? 'status-active' : 'status-inactive';
                            ?>
                            <div class="ais-clearance-item">
                                <span class="ais-clearance-office"><?= $e($officeDisplay) ?></span>
                                <span class="status-badge <?= $e($badgeClass) ?>">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <?= $e($rawClearance) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-cell">No clearance offices configured for this term.</div>
                <?php endif; ?>

                <p class="ais-clearance-note">
                    ** If your clearance status was marked as <strong>&ldquo;NOT YET CLEARED&rdquo;</strong>, you need to proceed to the respective office for your clearance. You will not be able to proceed with enlistment/enrollment until you have been cleared in all enlistment requirements. **
                </p>

                <?php if ($hasUncleared): ?>
                    <div class="alert alert-danger" role="status" style="margin-top: 12px; margin-bottom: 0;">
                        One or more offices still require clearance before enrollment approval.
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

</section>