
<?php

$departments = $departments ?? [];
$programs = $programs ?? [];
$profile = $profile ?? [];
$errors = $errors ?? [];

$selectedDepartment = (int) ($selectedDepartment ?? 0);
$selectedApplicantType = $selectedApplicantType ?? 'first_year';
$csrfToken = $csrfToken ?? '';

if (!in_array($selectedApplicantType, ['first_year', 'transferee'], true)) {
    $selectedApplicantType = 'first_year';
}

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$fullName = trim(
    ($profile['first_name'] ?? '') . ' ' .
    ($profile['middle_name'] ?? '') . ' ' .
    ($profile['last_name'] ?? '')
);
?>

<style>
.application-container {
    max-width: 850px;
    margin: 25px auto;
    padding: 25px;
}

.application-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 28px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.application-card h2 {
    margin-top: 0;
    color: #1f3c88;
}

.application-field {
    margin-bottom: 22px;
}

.application-field label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
}

.application-field select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 15px;
    background: #fff;
}

.application-hint {
    color: #64748b;
    font-size: 13px;
    margin-top: 6px;
}

.application-actions {
    display: flex;
    gap: 12px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.application-btn {
    display: inline-block;
    padding: 11px 20px;
    border-radius: 6px;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-size: 15px;
}

.application-btn-primary {
    background: #1f3c88;
    color: #fff;
}

.application-btn-secondary {
    background: #e2e8f0;
    color: #1e293b;
}

.application-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.application-note {
    background: #eff6ff;
    border-left: 4px solid #2563eb;
    padding: 14px;
    margin-bottom: 22px;
    color: #1e40af;
}

@media (max-width: 600px) {
    .application-container {
        padding: 12px;
    }

    .application-card {
        padding: 18px;
    }
}
</style>

<div class="application-container">

    <div class="application-card">

        <h2>Start Your Application</h2>

        <p>
            Welcome, <strong><?= $escape($fullName) ?></strong>.
            Please complete the information below.
        </p>

        <div class="application-note">
            <strong>Important:</strong>
            Please make sure that your personal information is complete
            before proceeding with your application.
        </div>

        <?php if (!empty($errors)): ?>
            <div class="application-error">
                <?php foreach ($errors as $error): ?>
                    <p><?= $escape($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form
            method="POST"
            action="/AIS/applicant-portal/application/store"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= $escape($csrfToken) ?>"
            >

            <!-- APPLICANT TYPE -->

            <div class="application-field">

                <label for="applicant_type">
                    Applicant Type *
                </label>

                <select
                    name="applicant_type"
                    id="applicant_type"
                    required
                >

                    <option
                        value="first_year"
                        <?= $selectedApplicantType === 'first_year'
                            ? 'selected'
                            : '' ?>
                    >
                        First-Year Applicant
                    </option>

                    <option
                        value="transferee"
                        <?= $selectedApplicantType === 'transferee'
                            ? 'selected'
                            : '' ?>
                    >
                        Transferee Applicant
                    </option>

                </select>

                <p class="application-hint">
                    Select Transferee if you previously enrolled
                    in another school or college.
                </p>

            </div>

            <!-- DEPARTMENT -->

            <div class="application-field">

                <label for="department_id">
                    Preferred Department *
                </label>

                <select
                    name="department_id"
                    id="department_id"
                    required
                    onchange="loadPrograms(this.value)"
                >

                    <option value="">-- Select Department --</option>

                    <?php foreach ($departments as $department): ?>

                        <option
                            value="<?= (int) $department['department_id'] ?>"
                            <?= $selectedDepartment === (int) $department['department_id']
                                ? 'selected'
                                : '' ?>
                        >
                            <?= $escape(
                                $department['department_code'] . ' - ' .
                                $department['department_name']
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- PROGRAM -->

            <div class="application-field">

                <label for="program_id">
                    Preferred Course / Program *
                </label>

                <select
                    name="program_id"
                    id="program_id"
                    required
                    <?= empty($programs) ? 'disabled' : '' ?>
                >

                    <option value="">
                        <?= empty($programs)
                            ? '-- Select a department first --'
                            : '-- Select Program --' ?>
                    </option>

                    <?php foreach ($programs as $program): ?>

                        <option
                            value="<?= (int) $program['program_id'] ?>"
                        >
                            <?= $escape(
                                $program['program_code'] . ' - ' .
                                $program['program_name']
                            ) ?>

                            <?= !empty($program['degree_type'])
                                ? ' (' . $escape($program['degree_type']) . ')'
                                : '' ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="application-actions">

                <button
                    type="submit"
                    class="application-btn application-btn-primary"
                >
                    Create Application
                </button>

                <a
                    href="/AIS/applicant-portal"
                    class="application-btn application-btn-secondary"
                >
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<script>
async function loadPrograms(departmentId) {
    const programSelect = document.getElementById('program_id');

    programSelect.innerHTML =
        '<option value="">Loading programs...</option>';

    programSelect.disabled = true;

    if (!departmentId) {
        programSelect.innerHTML =
            '<option value="">-- Select a department first --</option>';
        return;
    }

    try {
        const response = await fetch(
            '/AIS/applicant-portal/application/programs?department_id=' +
            encodeURIComponent(departmentId),
            {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }
        );

        if (!response.ok) {
            throw new Error('Unable to load programs.');
        }

        const programs = await response.json();

        programSelect.innerHTML =
            '<option value="">-- Select Program --</option>';

        programs.forEach(function(program) {
            const option = document.createElement('option');

            option.value = program.program_id;

            option.textContent =
                program.program_code + ' - ' +
                program.program_name +
                (program.degree_type
                    ? ' (' + program.degree_type + ')'
                    : '');

            programSelect.appendChild(option);
        });

        if (programs.length === 0) {
            programSelect.innerHTML =
                '<option value="">No active programs available</option>';
        }

        programSelect.disabled = programs.length === 0;

    } catch (error) {
        programSelect.innerHTML =
            '<option value="">Unable to load programs</option>';

        programSelect.disabled = true;
        console.error(error);
    }
}
</script>
