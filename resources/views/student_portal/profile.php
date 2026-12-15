<?php
/** @var array|false $student */
/** @var string|null $message */
/** @var string $messageType */
/** @var array $missingFields */
/** @var string $csrfToken */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$student = is_array($student ?? null) ? $student : [];
$message = $message ?? null;
$messageType = $messageType ?? 'success';
$missingFields = $missingFields ?? [];
$csrfToken = $csrfToken ?? '';

$firstName = trim((string) ($student['first_name'] ?? ''));
$middleName = trim((string) ($student['middle_name'] ?? ''));
$lastName = trim((string) ($student['last_name'] ?? ''));
$extName = trim((string) ($student['ext_name'] ?? $student['suffix'] ?? ''));

$fullName = trim(implode(' ', array_filter([
    $firstName,
    $middleName,
    $lastName,
    ($extName !== '' && strtolower($extName) !== 'none') ? $extName : '',
])));

$studentNumber = trim((string) ($student['student_number'] ?? 'N/A'));
$programLabel = trim(implode(' — ', array_filter([
    trim((string) ($student['program_code'] ?? '')),
    trim((string) ($student['program_name'] ?? '')),
])));
$departmentLabel = trim((string) ($student['department_name'] ?? 'College of Computer Studies'));
$statusRaw = strtolower(trim((string) ($student['student_status'] ?? 'active')));
$statusLabel = $statusRaw !== '' ? ucwords(str_replace('_', ' ', $statusRaw)) : 'Active';
$statusBadgeClass = in_array($statusRaw, ['active', 'enrolled', 'officially_enrolled'], true)
    ? 'status-active'
    : 'status-pending';

$profilePic = trim((string) ($student['profile_picture'] ?? ''));
$avatarUrl = $profilePic !== ''
    ? '/uploads/profile_pictures/' . basename($profilePic)
    : '';

$initials = '';
foreach (preg_split('/\s+/', $fullName) ?: [] as $part) {
    $clean = ltrim($part, ',');
    if ($clean !== '') {
        $initials .= strtoupper(mb_substr($clean, 0, 1));
    }
    if (mb_strlen($initials) >= 2) {
        break;
    }
}

$extNameCurrent = $extName !== '' ? $extName : 'None';
$civilStatusCurrent = trim((string) ($student['civil_status'] ?? ''));
$sexAtBirthCurrent = trim((string) ($student['sex_at_birth'] ?? ''));
$sexualOrientationCurrent = trim((string) ($student['sexual_orientation'] ?? ''));
$genderIdentityCurrent = trim((string) ($student['gender_identity'] ?? ''));
$citizenshipCurrent = trim((string) ($student['citizenship'] ?? ''));

$regionCurrent = trim((string) ($student['region'] ?? 'REGION III (CENTRAL LUZON)'));
if ($regionCurrent === '') {
    $regionCurrent = 'REGION III (CENTRAL LUZON)';
}
$provinceCurrent = trim((string) ($student['province'] ?? ''));
$cityCurrent = trim((string) ($student['city'] ?? ''));
$barangayCurrent = trim((string) ($student['barangay'] ?? ''));

$contactRaw = trim((string) ($student['contact_number'] ?? ''));
$contactDisplay = preg_replace('/^\+?63\s*/', '', $contactRaw);

// Dropdown option lists matching reference screenshot
$extNameOptions = ['None', 'Jr.', 'Sr.', 'II', 'III', 'IV', 'V'];
$civilStatusOptions = ['Single', 'Married', 'Separated', 'Divorced', 'Widowed'];
$sexAtBirthOptions = ['Male', 'Female'];
$sexualOrientationOptions = [
    'Decline to Answer',
    'Heterosexual',
    'Gay',
    'Lesbian',
    'Bisexual',
    'Pansexual',
    'Asexual',
    'Queer',
    'Questioning',
    'Other',
];
$genderIdentityOptions = [
    'Male/Man',
    'Female/Woman',
    'Transgender Man',
    'Transgender Woman',
    'Non-binary',
    'Genderqueer',
    'Agender',
    'Other',
    'Decline to Answer',
];
$citizenshipOptions = [
    'Filipino',
    'American',
    'Chinese',
    'Japanese',
    'Korean',
    'Indian',
    'German',
    'Taiwanese',
    'Others',
];
?>

<style>
.ais-ccs-banner {
    background: linear-gradient(120deg, var(--ais-primary, #1f3c88) 0%, #2b54b8 55%, #3c6fe0 100%);
    color: #ffffff;
    border-radius: 14px;
    padding: 20px 24px;
    margin-bottom: 20px;
    box-shadow: 0 6px 18px rgba(31, 60, 136, 0.16);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.ais-ccs-banner-eyebrow {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 3px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.16);
    margin-bottom: 6px;
}

.ais-ccs-banner h1 {
    margin: 0 0 4px;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
}

.ais-ccs-banner p {
    margin: 0;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.9);
}

.ais-ccs-btn-ghost {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.35);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.15s ease;
}

.ais-ccs-btn-ghost:hover {
    background: rgba(255, 255, 255, 0.24);
    color: #ffffff;
}

.ais-ccs-profile-layout {
    display: grid;
    grid-template-columns: minmax(250px, 300px) minmax(0, 1fr);
    gap: 20px;
    align-items: start;
}

.ais-ccs-side-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
}

.ais-ccs-avatar {
    width: 108px;
    height: 108px;
    border-radius: 12px;
    object-fit: cover;
    border: 2px solid #dbe4f3;
    background: #eef3fb;
    margin: 0 auto 12px;
    display: block;
}

.ais-ccs-avatar-fallback {
    width: 108px;
    height: 108px;
    border-radius: 12px;
    margin: 0 auto 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    font-weight: 700;
    color: var(--ais-primary, #1f3c88);
    background: #eef3fb;
    border: 2px solid #dbe4f3;
}

.ais-ccs-student-name {
    margin: 0 0 4px;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
}

.ais-ccs-student-sub {
    margin: 0 0 14px;
    font-size: 12px;
    color: #64748b;
}

.ais-ccs-meta-list {
    text-align: left;
    border-top: 1px solid #f1f5f9;
    padding-top: 12px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    font-size: 13px;
}

.ais-ccs-meta-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.ais-ccs-meta-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}

.ais-ccs-meta-val {
    font-weight: 600;
    color: #0f172a;
    word-break: break-word;
}

.ais-ccs-form-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 22px;
}

.ais-ccs-section-heading {
    margin: 22px 0 14px;
    padding-bottom: 8px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 15px;
    font-weight: 700;
    color: var(--ais-primary, #1f3c88);
}

.ais-ccs-section-heading:first-child {
    margin-top: 0;
}

.ais-ccs-grid-2 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 16px;
}

.ais-ccs-grid-name {
    display: grid;
    grid-template-columns: minmax(180px, 2fr) minmax(150px, 1.5fr) minmax(180px, 2fr) minmax(110px, 1fr);
    gap: 14px;
}

.ais-ccs-grid-personal {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 14px;
}

.ais-ccs-grid-address {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 12px;
}

.ais-ccs-label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 6px;
}

.ais-ccs-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.ais-ccs-prefix {
    padding: 9px 10px;
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-right: 0;
    border-radius: 8px 0 0 8px;
}

.ais-ccs-control {
    width: 100%;
    padding: 9px 12px;
    font-size: 13px;
    color: #0f172a;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    box-sizing: border-box;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.ais-ccs-prefix + .ais-ccs-control {
    border-radius: 0 8px 8px 0;
}

.ais-ccs-control:focus {
    outline: none;
    border-color: var(--ais-primary, #1f3c88);
    box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.12);
}

.ais-ccs-locked {
    background: #f1f5f9 !important;
    color: #475569 !important;
    padding-right: 34px !important;
    cursor: not-allowed;
}

.ais-ccs-lock-icon {
    position: absolute;
    right: 11px;
    color: #64748b;
    font-size: 13px;
    pointer-events: none;
}

.ais-ccs-submit-btn {
    background: var(--ais-primary, #1f3c88);
    color: #ffffff;
    border: 0;
    border-radius: 8px;
    padding: 10px 22px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}

.ais-ccs-submit-btn:hover {
    background: #172e6b;
}

@media (max-width: 1100px) {
    .ais-ccs-grid-address {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 900px) {
    .ais-ccs-profile-layout {
        grid-template-columns: 1fr;
    }

    .ais-ccs-grid-name {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .ais-ccs-grid-name,
    .ais-ccs-grid-address {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="ais-page" aria-labelledby="student-profile-heading">
    <header class="ais-ccs-banner">
        <div>
            <span class="ais-ccs-banner-eyebrow">AIS-THEME CCS &bull; Student Portal</span>
            <h1 id="student-profile-heading">My Profile</h1>
            <p>Update your allowed personal details, contact number, and current address</p>
        </div>
        <a href="/dashboard" class="ais-ccs-btn-ghost">&larr; Back to Dashboard</a>
    </header>

    <?php if (!empty($message)): ?>
        <div class="alert <?= $messageType === 'error' ? 'alert-danger' : 'alert-success' ?>" role="alert">
            <strong><?= $e($message) ?></strong>
            <?php if (!empty($missingFields)): ?>
                <ul style="margin: 8px 0 0 18px;">
                    <?php foreach ($missingFields as $label): ?>
                        <li><?= $e($label) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($student)): ?>
        <div class="ais-ccs-form-card">
            <p class="empty-cell">Student profile record not found.</p>
        </div>
    <?php else: ?>
        <div class="ais-ccs-profile-layout">
            <aside class="ais-ccs-side-card" aria-label="Student summary">
                <?php if ($avatarUrl !== ''): ?>
                    <img
                        src="<?= $e($avatarUrl) ?>"
                        alt="Profile picture of <?= $e($fullName !== '' ? $fullName : 'Student') ?>"
                        class="ais-ccs-avatar"
                    >
                <?php else: ?>
                    <div class="ais-ccs-avatar-fallback" aria-hidden="true">
                        <?= $e($initials !== '' ? $initials : 'ST') ?>
                    </div>
                <?php endif; ?>

                <h2 class="ais-ccs-student-name"><?= $e($fullName !== '' ? $fullName : 'Student') ?></h2>
                <p class="ais-ccs-student-sub">
                    <span class="code-badge"><?= $e($studentNumber) ?></span>
                </p>

                <span class="status-badge <?= $e($statusBadgeClass) ?>">
                    <span class="status-dot" aria-hidden="true"></span>
                    <?= $e($statusLabel) ?>
                </span>

                <div class="ais-ccs-meta-list">
                    <div class="ais-ccs-meta-item">
                        <span class="ais-ccs-meta-label">Department</span>
                        <span class="ais-ccs-meta-val"><?= $e($departmentLabel) ?></span>
                    </div>
                    <div class="ais-ccs-meta-item">
                        <span class="ais-ccs-meta-label">Program</span>
                        <span class="ais-ccs-meta-val"><?= $e($programLabel !== '' ? $programLabel : 'N/A') ?></span>
                    </div>
                    <div class="ais-ccs-meta-item">
                        <span class="ais-ccs-meta-label">Email</span>
                        <span class="ais-ccs-meta-val"><?= $e((string) ($student['email'] ?? 'N/A')) ?></span>
                    </div>
                </div>
            </aside>

            <form
                method="POST"
                action="/student-portal/profile/update"
                enctype="multipart/form-data"
                class="ais-ccs-form-card"
            >
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

                <!-- Contact Row (Editable) -->
                <div class="ais-ccs-grid-2">
                    <div>
                        <label class="ais-ccs-label" for="email">Alternate/Personal Email Address*</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="ais-ccs-control"
                            value="<?= $e((string) ($student['email'] ?? '')) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="contact_number">Mobile Number*</label>
                        <div class="ais-ccs-input-wrap">
                            <span class="ais-ccs-prefix" aria-hidden="true">+63</span>
                            <input
                                type="text"
                                id="contact_number"
                                name="contact_number"
                                class="ais-ccs-control"
                                value="<?= $e((string) $contactDisplay) ?>"
                                required
                            >
                        </div>
                    </div>
                </div>

                <!-- Name Row (Firstname & Lastname Locked; Middlename & Ext Name Editable) -->
                <div class="ais-ccs-grid-name" style="margin-top: 16px;">
                    <div>
                        <label class="ais-ccs-label" for="first_name">Firstname*</label>
                        <div class="ais-ccs-input-wrap">
                            <input
                                type="text"
                                id="first_name"
                                class="ais-ccs-control ais-ccs-locked"
                                value="<?= $e($firstName) ?>"
                                readonly
                                aria-readonly="true"
                            >
                            <span class="ais-ccs-lock-icon" aria-hidden="true">&#128274;</span>
                        </div>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="middle_name">Middlename</label>
                        <input
                            type="text"
                            id="middle_name"
                            name="middle_name"
                            class="ais-ccs-control"
                            value="<?= $e($middleName) ?>"
                        >
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="last_name">Lastname*</label>
                        <div class="ais-ccs-input-wrap">
                            <input
                                type="text"
                                id="last_name"
                                class="ais-ccs-control ais-ccs-locked"
                                value="<?= $e($lastName) ?>"
                                readonly
                                aria-readonly="true"
                            >
                            <span class="ais-ccs-lock-icon" aria-hidden="true">&#128274;</span>
                        </div>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="ext_name">Ext Name</label>
                        <select id="ext_name" name="ext_name" class="ais-ccs-control">
                            <?php
                            if ($extNameCurrent !== '' && !in_array($extNameCurrent, $extNameOptions, true)) {
                                array_unshift($extNameOptions, $extNameCurrent);
                            }
                            foreach ($extNameOptions as $opt):
                            ?>
                                <option value="<?= $e($opt) ?>" <?= ($extNameCurrent === $opt) ? 'selected' : '' ?>>
                                    <?= $e($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Personal & Identity Row (Date of Birth Locked; Others Editable) -->
                <div class="ais-ccs-grid-personal" style="margin-top: 16px;">
                    <div>
                        <label class="ais-ccs-label" for="birth_date">Date of Birth*</label>
                        <div class="ais-ccs-input-wrap">
                            <input
                                type="date"
                                id="birth_date"
                                name="birth_date"
                                class="ais-ccs-control ais-ccs-locked"
                                value="<?= $e((string) ($student['birth_date'] ?? '')) ?>"
                                readonly
                                aria-readonly="true"
                            >
                            <span class="ais-ccs-lock-icon" aria-hidden="true">&#128274;</span>
                        </div>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="birth_place">Place of Birth*</label>
                        <input
                            type="text"
                            id="birth_place"
                            name="birth_place"
                            class="ais-ccs-control"
                            value="<?= $e((string) ($student['birth_place'] ?? '')) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="civil_status">Civil Status*</label>
                        <select id="civil_status" name="civil_status" class="ais-ccs-control" required>
                            <option value="">-- Select --</option>
                            <?php
                            if ($civilStatusCurrent !== '' && !in_array($civilStatusCurrent, $civilStatusOptions, true)) {
                                array_unshift($civilStatusOptions, $civilStatusCurrent);
                            }
                            foreach ($civilStatusOptions as $opt):
                            ?>
                                <option value="<?= $e($opt) ?>" <?= ($civilStatusCurrent === $opt) ? 'selected' : '' ?>>
                                    <?= $e($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="sex_at_birth">Sex-at-Birth*</label>
                        <select id="sex_at_birth" name="sex_at_birth" class="ais-ccs-control" required>
                            <option value="">-- Select --</option>
                            <?php
                            if ($sexAtBirthCurrent !== '' && !in_array($sexAtBirthCurrent, $sexAtBirthOptions, true)) {
                                array_unshift($sexAtBirthOptions, $sexAtBirthCurrent);
                            }
                            foreach ($sexAtBirthOptions as $opt):
                            ?>
                                <option value="<?= $e($opt) ?>" <?= ($sexAtBirthCurrent === $opt) ? 'selected' : '' ?>>
                                    <?= $e($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="sexual_orientation">Sexual Orientation*</label>
                        <select id="sexual_orientation" name="sexual_orientation" class="ais-ccs-control">
                            <option value="">-- Select --</option>
                            <?php
                            if ($sexualOrientationCurrent !== '' && !in_array($sexualOrientationCurrent, $sexualOrientationOptions, true)) {
                                array_unshift($sexualOrientationOptions, $sexualOrientationCurrent);
                            }
                            foreach ($sexualOrientationOptions as $opt):
                            ?>
                                <option value="<?= $e($opt) ?>" <?= ($sexualOrientationCurrent === $opt) ? 'selected' : '' ?>>
                                    <?= $e($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="gender_identity">Gender Identity*</label>
                        <select id="gender_identity" name="gender_identity" class="ais-ccs-control">
                            <option value="">-- Select --</option>
                            <?php
                            if ($genderIdentityCurrent !== '' && !in_array($genderIdentityCurrent, $genderIdentityOptions, true)) {
                                array_unshift($genderIdentityOptions, $genderIdentityCurrent);
                            }
                            foreach ($genderIdentityOptions as $opt):
                            ?>
                                <option value="<?= $e($opt) ?>" <?= ($genderIdentityCurrent === $opt) ? 'selected' : '' ?>>
                                    <?= $e($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Citizenship & Religion (Editable) -->
                <div class="ais-ccs-grid-2" style="margin-top: 16px;">
                    <div>
                        <label class="ais-ccs-label" for="citizenship">Citizenship*</label>
                        <select id="citizenship" name="citizenship" class="ais-ccs-control" required>
                            <option value="">-- Select --</option>
                            <?php
                            if ($citizenshipCurrent !== '' && !in_array($citizenshipCurrent, $citizenshipOptions, true)) {
                                array_unshift($citizenshipOptions, $citizenshipCurrent);
                            }
                            foreach ($citizenshipOptions as $opt):
                            ?>
                                <option value="<?= $e($opt) ?>" <?= ($citizenshipCurrent === $opt) ? 'selected' : '' ?>>
                                    <?= $e($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="religion">Religion*</label>
                        <input
                            type="text"
                            id="religion"
                            name="religion"
                            class="ais-ccs-control"
                            value="<?= $e((string) ($student['religion'] ?? '')) ?>"
                        >
                    </div>
                </div>

                <!-- Current Address (Editable) -->
                <h2 class="ais-ccs-section-heading">Current Address</h2>
                <div class="ais-ccs-grid-address">
<div>
    <label class="ais-ccs-label" for="region">Region*</label>
    <select id="region" name="region" class="ais-ccs-control" required>
        <option value="Region III (Central Luzon)" selected>
            Region III (Central Luzon)
        </option>
    </select>
</div>

                    <div>
                        <label class="ais-ccs-label" for="province">Province*</label>
                        <select id="province" name="province" class="ais-ccs-control" required data-current="<?= $e($provinceCurrent) ?>">
    <option value="">-- Select Province --</option>
</select>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="city">City/Municipality*</label>
                        <select id="city" name="city" class="ais-ccs-control" required data-current="<?= $e($cityCurrent) ?>">
    <option value="">-- Select City/Municipality --</option>
</select>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="barangay">Barangay*</label>
                        <select id="barangay" name="barangay" class="ais-ccs-control" required data-current="<?= $e($barangayCurrent) ?>">
    <option value="">-- Select Barangay --</option>
</select>
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="house_lot_no">House No/Lot No/Street*</label>
                        <input
                            type="text"
                            id="house_lot_no"
                            name="house_lot_no"
                            class="ais-ccs-control"
                            value="<?= $e((string) ($student['house_lot_no'] ?? '')) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label class="ais-ccs-label" for="zip_code">Zip Code*</label>
                        <input
                            type="text"
                            id="zip_code"
                            name="zip_code"
                            class="ais-ccs-control"
                            value="<?= $e((string) ($student['zip_code'] ?? '')) ?>"
                            required
                        >
                    </div>
                </div>

                <!-- Profile Picture Upload (Editable) -->
                <h2 class="ais-ccs-section-heading">Profile Picture</h2>
                <div class="ais-ccs-grid-2">
                    <div>
                        <label class="ais-ccs-label" for="profile_picture">Upload New Picture (JPG, PNG, WEBP, max 2MB)</label>
                        <input
                            type="file"
                            id="profile_picture"
                            name="profile_picture"
                            class="ais-ccs-control"
                            accept=".jpg,.jpeg,.png,.webp"
                        >
                    </div>
                </div>

                <div style="margin-top: 22px; display: flex; gap: 10px;">
                    <button type="submit" class="ais-ccs-submit-btn">Save Profile Changes</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</section>


<script>
(function () {
    'use strict';

    const endpoint = '/AIS/student-portal/profile/address-options';

    const provinceSelect = document.getElementById('province');
    const citySelect = document.getElementById('city');
    const barangaySelect = document.getElementById('barangay');

    if (!provinceSelect || !citySelect || !barangaySelect) {
        return;
    }

    const savedProvince = provinceSelect.dataset.current || '';
    const savedCity = citySelect.dataset.current || '';
    const savedBarangay = barangaySelect.dataset.current || '';

    let cityRequest = 0;
    let barangayRequest = 0;

    function normalize(value) {
        return String(value || '').trim().toLowerCase();
    }

    function setOptions(select, items, placeholder, selectedValue = '') {
        select.innerHTML = '';

        const first = document.createElement('option');
        first.value = '';
        first.textContent = placeholder;
        select.appendChild(first);

        let matchedValue = '';

        items.forEach(function (item) {
            const option = document.createElement('option');
            option.value = item;
            option.textContent = item;
            select.appendChild(option);

            if (normalize(item) === normalize(selectedValue)) {
                matchedValue = item;
            }
        });

        select.value = matchedValue;
        select.disabled = false;
    }

    function resetSelect(select, placeholder) {
        select.innerHTML = '';

        const option = document.createElement('option');
        option.value = '';
        option.textContent = placeholder;

        select.appendChild(option);
        select.value = '';
        select.disabled = true;
    }

    async function fetchOptions(params) {
        const url = new URL(endpoint, window.location.origin);

        Object.keys(params).forEach(function (key) {
            url.searchParams.set(key, params[key]);
        });

        const response = await fetch(url.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            },
            cache: 'no-store'
        });

        if (!response.ok) {
            throw new Error('Address request failed: HTTP ' + response.status);
        }

        const result = await response.json();

        if (!result || !Array.isArray(result.data)) {
            throw new Error('Invalid address API response.');
        }

        return result.data;
    }

    async function loadBarangays(province, city, selected = '') {
        const requestId = ++barangayRequest;

        resetSelect(barangaySelect, 'Loading barangays...');

        if (!province || !city) {
            resetSelect(barangaySelect, '-- Select Barangay --');
            return;
        }

        try {
            const items = await fetchOptions({
                type: 'barangays',
                province: province,
                city: city
            });

            if (requestId !== barangayRequest) return;

            setOptions(
                barangaySelect,
                items,
                '-- Select Barangay --',
                selected
            );
        } catch (error) {
            if (requestId !== barangayRequest) return;

            resetSelect(barangaySelect, 'Unable to load barangays');
            console.error('Barangay loading error:', error);
        }
    }

    async function loadCities(province, selected = '', selectedBarangay = '') {
        const requestId = ++cityRequest;

        ++barangayRequest;

        resetSelect(citySelect, 'Loading cities/municipalities...');
        resetSelect(barangaySelect, '-- Select Barangay --');

        if (!province) {
            resetSelect(citySelect, '-- Select City/Municipality --');
            return;
        }

        try {
            const items = await fetchOptions({
                type: 'cities',
                province: province
            });

            if (requestId !== cityRequest) return;

            setOptions(
                citySelect,
                items,
                '-- Select City/Municipality --',
                selected
            );

            if (citySelect.value) {
                await loadBarangays(
                    province,
                    citySelect.value,
                    selectedBarangay
                );
            }
        } catch (error) {
            if (requestId !== cityRequest) return;

            resetSelect(citySelect, 'Unable to load cities');
            console.error('City loading error:', error);
        }
    }

    async function initializeAddress() {
        resetSelect(provinceSelect, '-- Select Province --');
        resetSelect(citySelect, '-- Select City/Municipality --');
        resetSelect(barangaySelect, '-- Select Barangay --');

        try {
            const provinces = await fetchOptions({
                type: 'provinces'
            });

            setOptions(
                provinceSelect,
                provinces,
                '-- Select Province --',
                savedProvince
            );

            if (provinceSelect.value) {
                await loadCities(
                    provinceSelect.value,
                    savedCity,
                    savedBarangay
                );
            }
        } catch (error) {
            resetSelect(provinceSelect, 'Unable to load provinces');
            console.error('Province loading error:', error);
        }
    }

    provinceSelect.addEventListener('change', function () {
        ++cityRequest;
        ++barangayRequest;

        resetSelect(citySelect, '-- Select City/Municipality --');
        resetSelect(barangaySelect, '-- Select Barangay --');

        if (provinceSelect.value) {
            loadCities(provinceSelect.value);
        }
    });

    citySelect.addEventListener('change', function () {
        ++barangayRequest;

        resetSelect(barangaySelect, '-- Select Barangay --');

        if (provinceSelect.value && citySelect.value) {
            loadBarangays(provinceSelect.value, citySelect.value);
        }
    });

    initializeAddress();
})();
</script>

