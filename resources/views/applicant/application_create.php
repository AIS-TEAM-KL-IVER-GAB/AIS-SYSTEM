<?php
/**
 * @var array<int, array<string, mixed>>|null $departments
 * @var array<int, array<string, mixed>>|null $programs
 * @var array<string, mixed>|null $profile
 * @var array<int, string>|null $errors
 * @var int|null $selectedDepartment
 * @var int|null $selectedProgram
 * @var string|null $selectedApplicantType
 * @var string|null $csrfToken
 */

$departments = isset($departments) && is_array($departments) ? $departments : [];
$programs = isset($programs) && is_array($programs) ? $programs : [];
$profile = isset($profile) && is_array($profile) ? $profile : [];
$errors = isset($errors) && is_array($errors) ? $errors : [];

$selectedDepartment = (int) ($selectedDepartment ?? 0);
$selectedProgram = (int) ($selectedProgram ?? 0);
$selectedApplicantType = (string) ($selectedApplicantType ?? 'first_year');
$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

if (!in_array($selectedApplicantType, ['first_year', 'transferee'], true)) {
    $selectedApplicantType = 'first_year';
}

$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
};

$fullName = trim(
    ($profile['first_name'] ?? '') . ' ' .
    ($profile['middle_name'] ?? '') . ' ' .
    ($profile['last_name'] ?? '')
);
?>

<style>
    .ap-wrapper {
        --ap-surface: #ffffff;
        --ap-border: #e2e8f0;
        --ap-text: #0f172a;
        --ap-muted: #64748b;
        --ap-primary: #2563eb;
        --ap-primary-hover: #1d4ed8;
        max-width: 840px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--ap-text);
        font-family: inherit;
    }

    /* Header Card */
    .ap-header-card {
        background: var(--ap-surface);
        border: 1px solid var(--ap-border);
        border-radius: 12px;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 18px;
    }

    .ap-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .ap-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--ap-text);
    }

    .ap-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--ap-muted);
    }

    /* Main Form Card */
    .ap-card {
        background: var(--ap-surface);
        border: 1px solid var(--ap-border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .ap-notice {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-left: 4px solid #2563eb;
        border-radius: 8px;
        padding: 13px 16px;
        margin-bottom: 20px;
        font-size: 13.5px;
        color: #1e3a8a;
        line-height: 1.5;
    }

    .ap-error-box {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-left: 4px solid #dc2626;
        color: #991b1b;
        padding: 13px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 13.5px;
    }

    .ap-error-box ul {
        margin: 4px 0 0;
        padding-left: 18px;
    }

    .ap-error-box li {
        margin: 2px 0;
    }

    .ap-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        margin: 0 0 12px;
    }

    /* Applicant Type Radio Cards */
    .ap-type-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        margin-bottom: 22px;
    }

    .ap-type-option {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 16px;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .ap-type-option:hover {
        border-color: #93c5fd;
        background: #f8fafc;
    }

    .ap-type-option.is-selected {
        border-color: #2563eb;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .ap-type-option input[type="radio"] {
        margin-top: 3px;
        accent-color: #2563eb;
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        cursor: pointer;
    }

    .ap-type-title {
        display: block;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 3px;
    }

    .ap-type-desc {
        display: block;
        font-size: 12.5px;
        color: var(--ap-muted);
        line-height: 1.4;
    }

    /* 2-Column Academic Selection */
    .ap-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    .ap-label {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-bottom: 7px;
        font-size: 13.5px;
        font-weight: 600;
        color: #1e293b;
    }

    .ap-status-pill {
        font-size: 11px;
        font-weight: 600;
        color: #475569;
        background: #f1f5f9;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .ap-select {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--ap-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .ap-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .ap-select:disabled {
        background: #f8fafc;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .ap-hint {
        margin: 6px 0 0;
        font-size: 12px;
        color: var(--ap-muted);
    }

    /* Buttons */
    .ap-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .ap-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 18px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 13.5px;
        font-weight: 600;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .ap-btn-primary {
        background: var(--ap-primary);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }

    .ap-btn-primary:hover {
        background: var(--ap-primary-hover);
    }

    .ap-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .ap-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    @media (max-width: 700px) {
        .ap-type-grid,
        .ap-two-col {
            grid-template-columns: 1fr;
        }
        .ap-wrapper {
            padding: 0 12px 20px;
        }
        .ap-card {
            padding: 18px;
        }
    }
</style>

<div class="ap-wrapper">

    <!-- Header Card -->
    <div class="ap-header-card">
        <div>
            <div class="ap-eyebrow">Applicant Portal</div>
            <h2 class="ap-title">Start Your Application</h2>
            <p class="ap-subtitle">
                Welcome<?= $fullName !== '' ? ', <strong>' . $escape($fullName) . '</strong>' : '' ?>.
                Complete your admission preferences below to begin.
            </p>
        </div>

        <a href="/AIS/applicant-portal" class="ap-btn ap-btn-outline">
            &larr; Back to Portal
        </a>
    </div>

    <!-- Main Application Card -->
    <div class="ap-card">

        <div class="ap-notice">
            <strong>Important:</strong>
            Please ensure that your personal profile information is complete and accurate before submitting your application.
        </div>

        <?php if (!empty($errors)): ?>
            <div class="ap-error-box" role="alert">
                <strong>Please review the following:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="/AIS/applicant-portal/application/store" id="startApplicationForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= $escape($csrfToken) ?>"
            >

            <!-- Section 1: Applicant Classification -->
            <div class="ap-section-title">1. Applicant Classification <span style="color:#dc2626;">*</span></div>

            <div class="ap-type-grid" id="apTypeGrid">
                <label class="ap-type-option <?= $selectedApplicantType === 'first_year' ? 'is-selected' : '' ?>">
                    <input
                        type="radio"
                        name="applicant_type"
                        value="first_year"
                        <?= $selectedApplicantType === 'first_year' ? 'checked' : '' ?>
                        required
                    >
                    <div>
                        <span class="ap-type-title">First-Year Applicant</span>
                        <span class="ap-type-desc">
                            Incoming freshman who has not previously enrolled in any college or university degree program.
                        </span>
                    </div>
                </label>

                <label class="ap-type-option <?= $selectedApplicantType === 'transferee' ? 'is-selected' : '' ?>">
                    <input
                        type="radio"
                        name="applicant_type"
                        value="transferee"
                        <?= $selectedApplicantType === 'transferee' ? 'checked' : '' ?>
                        required
                    >
                    <div>
                        <span class="ap-type-title">Transferee Applicant</span>
                        <span class="ap-type-desc">
                            Student who previously enrolled in another college, university, or higher education institution.
                        </span>
                    </div>
                </label>
            </div>

            <!-- Section 2: Academic Program Selection -->
            <div class="ap-section-title">2. Academic Program Preference</div>

            <div class="ap-two-col">
                <div>
                    <label class="ap-label" for="department_id">
                        <span>Preferred Department <span style="color:#dc2626;">*</span></span>
                    </label>

                    <select
                        name="department_id"
                        id="department_id"
                        class="ap-select"
                        required
                    >
                        <option value="">-- Select Department --</option>

                        <?php foreach ($departments as $department): ?>
                            <?php $deptId = (int) ($department['department_id'] ?? 0); ?>
                            <option
                                value="<?= $deptId ?>"
                                <?= $selectedDepartment === $deptId ? 'selected' : '' ?>
                            >
                                <?= $escape(
                                    ($department['department_code'] ?? '') . ' - ' .
                                    ($department['department_name'] ?? '')
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <p class="ap-hint">Choose an academic college or department first.</p>
                </div>

                <div>
                    <label class="ap-label" for="program_id">
                        <span>Preferred Course / Program <span style="color:#dc2626;">*</span></span>
                        <span class="ap-status-pill" id="apProgramStatus">
                            <?= empty($programs)
                                ? 'Select department'
                                : count($programs) . ' program(s)' ?>
                        </span>
                    </label>

                    <select
                        name="program_id"
                        id="program_id"
                        class="ap-select"
                        required
                        <?= empty($programs) ? 'disabled' : '' ?>
                    >
                        <option value="">
                            <?= empty($programs)
                                ? '-- Select a department first --'
                                : '-- Select Program --' ?>
                        </option>

                        <?php foreach ($programs as $program): ?>
                            <?php $progId = (int) ($program['program_id'] ?? 0); ?>
                            <option
                                value="<?= $progId ?>"
                                <?= $selectedProgram === $progId ? 'selected' : '' ?>
                            >
                                <?= $escape(
                                    ($program['program_code'] ?? '') . ' - ' .
                                    ($program['program_name'] ?? '')
                                ) ?>
                                <?= !empty($program['degree_type'])
                                    ? ' (' . $escape($program['degree_type']) . ')'
                                    : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <p class="ap-hint">Available degree programs will appear automatically.</p>
                </div>
            </div>

            <!-- Actions -->
            <div class="ap-actions">
                <button type="submit" class="ap-btn ap-btn-primary">
                    Create Application
                </button>

                <a href="/AIS/applicant-portal" class="ap-btn ap-btn-outline">
                    Cancel
                </a>
            </div>

        </form>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Visual highlight for Applicant Type radio cards
    const typeRadios = document.querySelectorAll('input[name="applicant_type"]');
    typeRadios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.ap-type-option').forEach(function (card) {
                card.classList.remove('is-selected');
            });
            const parentCard = radio.closest('.ap-type-option');
            if (parentCard) {
                parentCard.classList.add('is-selected');
            }
        });
    });

    // 2. Abort-safe AJAX Program Loader
    const departmentSelect = document.getElementById('department_id');
    const programSelect = document.getElementById('program_id');
    const programStatus = document.getElementById('apProgramStatus');
    let activeController = null;

    async function loadPrograms(departmentId) {
        if (!programSelect) return;

        if (activeController) {
            activeController.abort();
        }

        programSelect.innerHTML = '<option value="">Loading programs...</option>';
        programSelect.disabled = true;

        if (!departmentId) {
            programSelect.innerHTML = '<option value="">-- Select a department first --</option>';
            if (programStatus) programStatus.textContent = 'Select department';
            return;
        }

        if (programStatus) programStatus.textContent = 'Loading...';
        activeController = new AbortController();

        try {
            const response = await fetch(
                '/AIS/applicant-portal/application/programs?department_id=' +
                encodeURIComponent(departmentId),
                {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: activeController.signal
                }
            );

            if (!response.ok) {
                throw new Error('Unable to load programs.');
            }

            const programs = await response.json();

            programSelect.innerHTML = '<option value="">-- Select Program --</option>';

            programs.forEach(function (program) {
                const option = document.createElement('option');
                option.value = program.program_id;
                option.textContent =
                    program.program_code + ' - ' +
                    program.program_name +
                    (program.degree_type ? ' (' + program.degree_type + ')' : '');
                programSelect.appendChild(option);
            });

            if (programs.length === 0) {
                programSelect.innerHTML = '<option value="">No active programs available</option>';
                if (programStatus) programStatus.textContent = '0 programs';
            } else {
                if (programStatus) programStatus.textContent = programs.length + ' program(s)';
            }

            programSelect.disabled = programs.length === 0;
        } catch (error) {
            if (error.name === 'AbortError') return;
            programSelect.innerHTML = '<option value="">Unable to load programs</option>';
            programSelect.disabled = true;
            if (programStatus) programStatus.textContent = 'Load failed';
            console.error(error);
        }
    }

    if (departmentSelect) {
        departmentSelect.addEventListener('change', function () {
            loadPrograms(this.value);
        });
    }
});
</script>