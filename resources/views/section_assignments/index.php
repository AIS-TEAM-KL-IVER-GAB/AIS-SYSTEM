
<?php

$e = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$applications = $applications ?? [];
$sections = $sections ?? [];
$schoolYears = $schoolYears ?? [];
$semesters = $semesters ?? [];

$message = $message ?? '';
$error = $error ?? '';

?>

<style>
.section-assignment-page {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.section-assignment-intro {
    color: #64748b;
    margin-top: 6px;
}

.section-assignment-alert {
    padding: 13px 16px;
    border-radius: 9px;
    font-size: 14px;
}

.section-assignment-alert.success {
    background: #ecfdf5;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.section-assignment-alert.error {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.assignment-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 14px;
}

.assignment-summary-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px;
}

.assignment-summary-card span {
    display: block;
    color: #64748b;
    font-size: 13px;
}

.assignment-summary-card strong {
    display: block;
    font-size: 27px;
    color: #1f3c88;
    margin-top: 7px;
}

.assignment-table-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
}

.assignment-table-heading {
    padding: 19px 20px;
    border-bottom: 1px solid #e2e8f0;
}

.assignment-table-heading h3 {
    margin: 0;
    font-size: 17px;
}

.assignment-table-heading p {
    margin: 6px 0 0;
    color: #64748b;
    font-size: 13px;
}

.assignment-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.assignment-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

.assignment-table th,
.assignment-table td {
    padding: 15px 16px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: top;
    font-size: 13px;
}

.assignment-table th {
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
    white-space: nowrap;
}

.assignment-student-name {
    color: #0f172a;
    font-weight: 600;
}

.assignment-subtext {
    display: block;
    color: #64748b;
    margin-top: 5px;
    font-size: 12px;
}

.assignment-form {
    min-width: 310px;
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.assignment-form label {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    margin-bottom: -5px;
}

.assignment-form select {
    width: 100%;
    min-height: 38px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    padding: 7px 10px;
    background: #fff;
    color: #1e293b;
    font: inherit;
    font-size: 13px;
}

.assignment-form select:focus {
    outline: 2px solid rgba(31, 60, 136, .18);
    border-color: #1f3c88;
}

.assignment-form select:disabled {
    background: #f1f5f9;
    color: #94a3b8;
    cursor: not-allowed;
}

.assignment-submit {
    border: 0;
    border-radius: 7px;
    padding: 10px 14px;
    background: #1f3c88;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
    margin-top: 4px;
}

.assignment-submit:hover {
    background: #172f70;
}

.assignment-submit:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}

.assignment-empty {
    padding: 45px 20px;
    text-align: center;
    color: #64748b;
}

.assignment-empty strong {
    display: block;
    color: #334155;
    font-size: 16px;
    margin-bottom: 7px;
}

.assignment-status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 11px;
    font-weight: 600;
}

@media (max-width: 700px) {
    .assignment-table-heading {
        padding: 15px;
    }
}
</style>

<div class="ais-page section-assignment-page">

    <div class="page-header">
        <div>
            <h2>Pending Section Assignments</h2>

            <p class="section-assignment-intro">
                Assign approved applicants to their school year,
                semester, year level, and section.
            </p>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="section-assignment-alert success">
            <?= $e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="section-assignment-alert error">
            <?= $e($error) ?>
        </div>
    <?php endif; ?>

    <div class="assignment-summary">
        <div class="assignment-summary-card">
            <span>Applicants Waiting for Assignment</span>
            <strong><?= count($applications) ?></strong>
        </div>

        <div class="assignment-summary-card">
            <span>Available Sections Listed</span>
            <strong><?= count($sections) ?></strong>
        </div>
    </div>

    <div class="assignment-table-card">

        <div class="assignment-table-heading">
            <h3>Approved Applicants</h3>

            <p>
                Select the appropriate academic placement
                for each applicant.
            </p>
        </div>

        <?php if (empty($applications)): ?>

            <div class="assignment-empty">
                <strong>No Pending Section Assignments</strong>

                All approved applicants currently have
                an enrollment assignment.
            </div>

        <?php else: ?>

            <div class="assignment-table-wrap">

                <table class="assignment-table">

                    <thead>
                        <tr>
                            <th>Student Information</th>
                            <th>Application</th>
                            <th>Program</th>
                            <th>Assignment Details</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($applications as $application): ?>

                        <?php
                        $applicationId = (int) $application['application_id'];
                        $formId = 'assignment-form-' . $applicationId;
                        ?>

                        <tr>

                            <td>
                                <span class="assignment-student-name">
                                    <?= $e(
                                        trim(
                                            ($application['first_name'] ?? '')
                                            . ' '
                                            . ($application['middle_name'] ?? '')
                                            . ' '
                                            . ($application['last_name'] ?? '')
                                        )
                                    ) ?>
                                </span>

                                <span class="assignment-subtext">
                                    Student No:
                                    <?= $e($application['student_number']) ?>
                                </span>

                                <span class="assignment-subtext">
                                    Student ID:
                                    <?= $e($application['student_id']) ?>
                                </span>
                            </td>

                            <td>
                                <strong>
                                    <?= $e($application['application_number']) ?>
                                </strong>

                                <span class="assignment-subtext">
                                    <?= $e(
                                        ucfirst(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $application['applicant_type']
                                            )
                                        )
                                    ) ?>
                                </span>

                                <span class="assignment-status">
                                    Approved
                                </span>
                            </td>

                            <td>
                                <strong>
                                    <?= $e($application['program_code']) ?>
                                </strong>

                                <span class="assignment-subtext">
                                    <?= $e($application['program_name']) ?>
                                </span>

                                <span class="assignment-subtext">
                                    <?= $e($application['department_name']) ?>
                                </span>
                            </td>

                            <td>

                                <form
                                    id="<?= $e($formId) ?>"
                                    class="assignment-form"
                                    method="POST"
                                    action="/AIS/section-assignments/store"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= $e(\Csrf::token()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="application_id"
                                        value="<?= $applicationId ?>"
                                    >

                                    <label for="school-year-<?= $applicationId ?>">
                                        School Year
                                    </label>

                                    <select
                                        id="school-year-<?= $applicationId ?>"
                                        name="school_year_id"
                                        class="assignment-school-year"
                                        required
                                    >
                                        <option value="">
                                            Select School Year
                                        </option>

                                        <?php foreach ($schoolYears as $schoolYear): ?>

                                            <option
                                                value="<?= (int) $schoolYear['school_year_id'] ?>"
                                            >
                                                <?= $e($schoolYear['school_year']) ?>
                                                (<?= $e($schoolYear['status'] ?? '') ?>)
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <label for="semester-<?= $applicationId ?>">
                                        Semester
                                    </label>

                                    <select
                                        id="semester-<?= $applicationId ?>"
                                        name="semester_id"
                                        class="assignment-semester"
                                        required
                                        disabled
                                    >
                                        <option value="">
                                            Select Semester
                                        </option>

                                        <?php foreach ($semesters as $semester): ?>

                                            <option
                                                value="<?= (int) $semester['semester_id'] ?>"
                                                data-school-year="<?= (int) $semester['school_year_id'] ?>"
                                            >
                                                <?= $e($semester['semester_name']) ?>
                                                (<?= $e($semester['school_year'] ?? '') ?>)
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <label for="year-level-<?= $applicationId ?>">
                                        Year Level
                                    </label>

                                    <select
                                        id="year-level-<?= $applicationId ?>"
                                        name="year_level"
                                        class="assignment-year-level"
                                        required
                                    >
                                        <option value="">
                                            Select Year Level
                                        </option>

                                        <?php for ($level = 1; $level <= 6; $level++): ?>

                                            <option value="<?= $level ?>">
                                                Year <?= $level ?>
                                            </option>

                                        <?php endfor; ?>

                                    </select>

                                    <label for="section-<?= $applicationId ?>">
                                        Section
                                    </label>

                                    <select
                                        id="section-<?= $applicationId ?>"
                                        name="section_id"
                                        class="assignment-section"
                                        required
                                        disabled
                                    >
                                        <option value="">
                                            Select Section
                                        </option>

                                        <?php foreach ($sections as $section): ?>

                                            <?php if (
                                                (int) $section['program_id']
                                                === (int) $application['program_id']
                                            ): ?>

                                                <option
                                                    value="<?= (int) $section['section_id'] ?>"
                                                    data-program="<?= (int) $section['program_id'] ?>"
                                                    data-school-year="<?= (int) $section['school_year_id'] ?>"
                                                    data-semester="<?= (int) $section['semester_id'] ?>"
                                                    data-year-level="<?= (int) $section['year_level'] ?>"
                                                >
                                                    <?= $e($section['section_code']) ?>
                                                    — <?= $e($section['program_code']) ?>
                                                    — Year <?= (int) $section['year_level'] ?>
                                                    — Capacity: <?= (int) $section['capacity'] ?>
                                                </option>

                                            <?php endif; ?>

                                        <?php endforeach; ?>

                                    </select>

                                    <button
                                        type="submit"
                                        class="assignment-submit"
                                    >
                                        Assign and Create Pending Enrollment
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

<script>
document.querySelectorAll('.assignment-form').forEach(function (form) {
    const schoolYearSelect = form.querySelector('.assignment-school-year');
    const semesterSelect = form.querySelector('.assignment-semester');
    const yearLevelSelect = form.querySelector('.assignment-year-level');
    const sectionSelect = form.querySelector('.assignment-section');
    const submitButton = form.querySelector('.assignment-submit');

    const semesterOptions = Array.from(semesterSelect.options);
    const sectionOptions = Array.from(sectionSelect.options);

    function updateSemesters() {
        const schoolYearId = schoolYearSelect.value;

        semesterSelect.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select Semester';
        semesterSelect.appendChild(placeholder);

        semesterOptions.slice(1).forEach(function (option) {
            if (option.dataset.schoolYear === schoolYearId) {
                semesterSelect.appendChild(option.cloneNode(true));
            }
        });

        semesterSelect.disabled = !schoolYearId;

        updateSections();
    }

    function updateSections() {
        const schoolYearId = schoolYearSelect.value;
        const semesterId = semesterSelect.value;
        const yearLevel = yearLevelSelect.value;

        sectionSelect.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select Section';
        sectionSelect.appendChild(placeholder);

        let availableCount = 0;

        sectionOptions.slice(1).forEach(function (option) {
            const matches =
                schoolYearId !== '' &&
                semesterId !== '' &&
                yearLevel !== '' &&
                option.dataset.schoolYear === schoolYearId &&
                option.dataset.semester === semesterId &&
                option.dataset.yearLevel === yearLevel;

            if (matches) {
                sectionSelect.appendChild(option.cloneNode(true));
                availableCount++;
            }
        });

        sectionSelect.disabled = availableCount === 0;

        if (availableCount === 0) {
            placeholder.textContent =
                'No matching section available';
        }
    }

    schoolYearSelect.addEventListener('change', updateSemesters);
    semesterSelect.addEventListener('change', updateSections);
    yearLevelSelect.addEventListener('change', updateSections);

    form.addEventListener('submit', function (event) {
        if (
            !schoolYearSelect.value ||
            !semesterSelect.value ||
            !yearLevelSelect.value ||
            !sectionSelect.value
        ) {
            event.preventDefault();
            alert('Please complete all assignment fields.');
            return;
        }

        if (!confirm(
            'Create a pending enrollment using this section assignment?'
        )) {
            event.preventDefault();
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Processing...';
    });
});
</script>
