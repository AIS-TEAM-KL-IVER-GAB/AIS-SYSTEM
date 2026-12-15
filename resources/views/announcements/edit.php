
<?php
/** @var string|null $title */
/** @var array $announcement */
/** @var array $audiences */
/** @var array $options */
/** @var string|null $csrfToken */

$e = fn($value) => htmlspecialchars(
    (string) $value,
    ENT_QUOTES,
    'UTF-8'
);

$announcement = $announcement ?? [];
$audiences = $audiences ?? [];
$options = $options ?? [];
$csrfToken = $csrfToken ?? '';

$roles = $options['roles'] ?? [];
$programs = $options['programs'] ?? [];
$departments = $options['departments'] ?? [];

$categories = [
    'General',
    'Academic',
    'Enrollment',
    'Examination',
    'Finance',
    'Student Services',
    'Faculty',
    'Events',
    'Emergency',
];

$announcementId = (int) ($announcement['announcement_id'] ?? 0);

$selectedAll = false;
$selectedRoles = [];
$selectedPrograms = [];
$selectedDepartments = [];

foreach ($audiences as $audience) {
    if (!is_array($audience)) {
        continue;
    }

    $type = $audience['audience_type'] ?? $audience['type'] ?? '';

    if ($type === 'all') {
        $selectedAll = true;
        break;
    }

    if ($type === 'role' && !empty($audience['role_id'])) {
        $selectedRoles[] = (int) $audience['role_id'];
    } elseif ($type === 'program' && !empty($audience['program_id'])) {
        $selectedPrograms[] = (int) $audience['program_id'];
    } elseif ($type === 'department' && !empty($audience['department_id'])) {
        $selectedDepartments[] = (int) $audience['department_id'];
    }
}

$selectedRoles = array_unique($selectedRoles);
$selectedPrograms = array_unique($selectedPrograms);
$selectedDepartments = array_unique($selectedDepartments);

if ($selectedAll) {
    $selectedRoles = [];
    $selectedPrograms = [];
    $selectedDepartments = [];
}

$selectedTypes = [];

if ($selectedRoles) {
    $selectedTypes[] = 'role';
}

if ($selectedPrograms) {
    $selectedTypes[] = 'program';
}

if ($selectedDepartments) {
    $selectedTypes[] = 'department';
}

if ($selectedAll) {
    $audienceMode = 'all';
} elseif (count($selectedTypes) > 1) {
    $audienceMode = 'multiple';
} elseif ($selectedRoles === [4]) {
    $audienceMode = 'faculty';
} elseif ($selectedRoles === [5]) {
    $audienceMode = 'students';
} elseif ($selectedRoles) {
    $audienceMode = 'role';
} elseif ($selectedPrograms) {
    $audienceMode = 'program';
} elseif ($selectedDepartments) {
    $audienceMode = 'department';
} else {
    $audienceMode = 'all';
}

$formatDate = static function ($value): string {
    if (!is_string($value) || trim($value) === '') {
        return '';
    }

    try {
        return (new DateTimeImmutable($value))
            ->format('Y-m-d\TH:i');
    } catch (Throwable $error) {
        return '';
    }
};

$currentCategory = (string) ($announcement['category'] ?? 'General');
$currentStatus = (string) ($announcement['status'] ?? 'draft');

if (!in_array($currentStatus, ['draft', 'published'], true)) {
    $currentStatus = 'draft';
}
?>

<section class="ais-page" aria-labelledby="announcement-edit-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/announcements/manage" class="back-link">
                <span aria-hidden="true">&larr;</span>
                <span>Back to Announcement Management</span>
            </a>

            <span class="page-eyebrow">COMMUNICATION CENTER</span>

            <h1 id="announcement-edit-heading">
                <?= $e($title ?? 'Edit Announcement') ?>
            </h1>

            <p>
                Update the announcement details, publication schedule,
                and intended audience.
            </p>
        </div>
    </header>

    <form
        action="/AIS/announcements/update?id=<?= $announcementId ?>"
        method="POST"
        class="ais-form-card"
        id="announcementEditForm"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e($csrfToken) ?>"
        >

        <div class="form-section">

            <div class="section-heading">
                <span class="section-step">01</span>

                <div>
                    <h2>Announcement Details</h2>
                    <p>
                        Edit the announcement title, message, and category.
                    </p>
                </div>
            </div>

            <div class="form-group">
                <label for="title">
                    Announcement Title
                    <span class="req" aria-hidden="true">*</span>
                </label>

                <input
                    type="text"
                    name="title"
                    id="title"
                    maxlength="150"
                    value="<?= $e($announcement['title'] ?? '') ?>"
                    required
                >

                <span class="form-help">
                    Maximum 150 characters.
                </span>
            </div>

            <div class="form-grid form-grid-2">

                <div class="form-group">
                    <label for="category">
                        Category
                        <span class="req" aria-hidden="true">*</span>
                    </label>

                    <select name="category" id="category" required>
                        <?php if (
                            $currentCategory !== '' &&
                            !in_array($currentCategory, $categories, true)
                        ): ?>
                            <option
                                value="<?= $e($currentCategory) ?>"
                                selected
                            >
                                <?= $e($currentCategory) ?>
                            </option>
                        <?php endif; ?>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= $e($category) ?>"
                                <?= $currentCategory === $category ? 'selected' : '' ?>
                            >
                                <?= $e($category) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">
                        Status
                        <span class="req" aria-hidden="true">*</span>
                    </label>

                    <select name="status" id="status" required>
                        <option
                            value="draft"
                            <?= $currentStatus === 'draft' ? 'selected' : '' ?>
                        >
                            Draft
                        </option>

                        <option
                            value="published"
                            <?= $currentStatus === 'published' ? 'selected' : '' ?>
                        >
                            Published
                        </option>
                    </select>

                    <span class="form-help">
                        Published announcements are visible to their
                        selected audience while within the publication dates.
                    </span>
                </div>

            </div>

            <div class="form-group" style="margin-top: 16px;">
                <label for="message">
                    Announcement Message
                    <span class="req" aria-hidden="true">*</span>
                </label>

                <textarea
                    name="message"
                    id="message"
                    rows="7"
                    required
                ><?= $e($announcement['message'] ?? '') ?></textarea>
            </div>

        </div>

        <div class="form-section">

            <div class="section-heading">
                <span class="section-step">02</span>

                <div>
                    <h2>Publication Schedule</h2>
                    <p>
                        Set the visibility period for this announcement.
                    </p>
                </div>
            </div>

            <div class="form-grid form-grid-2">

                <div class="form-group">
                    <label for="start_date">Start Date and Time</label>

                    <input
                        type="datetime-local"
                        name="start_date"
                        id="start_date"
                        value="<?= $e($formatDate($announcement['start_date'] ?? null)) ?>"
                    >

                    <span class="form-help">
                        Leave blank for immediate eligibility.
                    </span>
                </div>

                <div class="form-group">
                    <label for="end_date">End Date and Time</label>

                    <input
                        type="datetime-local"
                        name="end_date"
                        id="end_date"
                        value="<?= $e($formatDate($announcement['end_date'] ?? null)) ?>"
                    >

                    <span class="form-help">
                        Leave blank if there is no expiration.
                    </span>
                </div>

            </div>

        </div>

        <div class="form-section">

            <div class="section-heading">
                <span class="section-step">03</span>

                <div>
                    <h2>Audience Targeting</h2>
                    <p>
                        Update which users can see this announcement.
                    </p>
                </div>
            </div>

            <div class="form-group">

                <label for="audienceMode">
                    Audience Type
                    <span class="req" aria-hidden="true">*</span>
                </label>

                <select id="audienceMode">
                    <option
                        value="all"
                        <?= $audienceMode === 'all' ? 'selected' : '' ?>
                    >
                        All Users
                    </option>

                    <option
                        value="role"
                        <?= $audienceMode === 'role' ? 'selected' : '' ?>
                    >
                        Specific Role / Multiple Roles
                    </option>

                    <option
                        value="program"
                        <?= $audienceMode === 'program' ? 'selected' : '' ?>
                    >
                        Specific Program / Multiple Programs
                    </option>

                    <option
                        value="department"
                        <?= $audienceMode === 'department' ? 'selected' : '' ?>
                    >
                        Specific Department / Multiple Departments
                    </option>

                    <option
                        value="faculty"
                        <?= $audienceMode === 'faculty' ? 'selected' : '' ?>
                    >
                        Faculty Only
                    </option>

                    <option
                        value="students"
                        <?= $audienceMode === 'students' ? 'selected' : '' ?>
                    >
                        Students Only
                    </option>

                    <option
                        value="multiple"
                        <?= $audienceMode === 'multiple' ? 'selected' : '' ?>
                    >
                        Multiple Audience Groups
                    </option>
                </select>

                <span class="form-help">
                    You can select multiple roles, programs, and departments.
                </span>

            </div>

            <div id="editAudienceGroups" style="display: grid; gap: 16px;">

                <div
                    class="form-group audience-group"
                    data-audience-type="role"
                    style="display: none;"
                >
                    <label for="roleIds">Select Role(s)</label>

                    <select id="roleIds" multiple size="6">
                        <?php foreach ($roles as $role): ?>
                            <?php $roleId = (int) ($role['role_id'] ?? 0); ?>

                            <option
                                value="<?= $roleId ?>"
                                <?= in_array($roleId, $selectedRoles, true) ? 'selected' : '' ?>
                            >
                                <?= $e($role['role_name'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <span class="form-help">
                        Hold Ctrl (Windows) or Command (Mac) to select multiple roles.
                    </span>
                </div>

                <div
                    class="form-group audience-group"
                    data-audience-type="program"
                    style="display: none;"
                >
                    <label for="programIds">Select Program(s)</label>

                    <select id="programIds" multiple size="6">
                        <?php foreach ($programs as $program): ?>
                            <?php $programId = (int) ($program['program_id'] ?? 0); ?>

                            <option
                                value="<?= $programId ?>"
                                <?= in_array($programId, $selectedPrograms, true) ? 'selected' : '' ?>
                            >
                                <?= $e(
                                    ($program['program_code'] ?? '') .
                                    ' - ' .
                                    ($program['program_name'] ?? '')
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <span class="form-help">
                        Select one or more programs.
                    </span>
                </div>

                <div
                    class="form-group audience-group"
                    data-audience-type="department"
                    style="display: none;"
                >
                    <label for="departmentIds">Select Department(s)</label>

                    <select id="departmentIds" multiple size="6">
                        <?php foreach ($departments as $department): ?>
                            <?php $departmentId = (int) ($department['department_id'] ?? 0); ?>

                            <option
                                value="<?= $departmentId ?>"
                                <?= in_array($departmentId, $selectedDepartments, true) ? 'selected' : '' ?>
                            >
                                <?= $e(
                                    ($department['department_code'] ?? '') .
                                    ' - ' .
                                    ($department['department_name'] ?? '')
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <span class="form-help">
                        Select one or more departments.
                    </span>
                </div>

            </div>

            <div
                id="editAudienceSummary"
                class="alert alert-success"
                style="margin-top: 16px;"
                role="status"
                aria-live="polite"
            ></div>

            <div
                id="editAudienceError"
                class="form-error"
                role="alert"
            ></div>

        </div>

        <div class="form-footer">

            <a
                href="/AIS/announcements/manage"
                class="btn-secondary"
            >
                Cancel
            </a>

            <button type="submit" class="btn-primary">
                Update Announcement
            </button>

        </div>

    </form>

</section>

<script>
(function () {
    const form = document.getElementById('announcementEditForm');
    const mode = document.getElementById('audienceMode');
    const groups = document.getElementById('editAudienceGroups');
    const summary = document.getElementById('editAudienceSummary');
    const errorBox = document.getElementById('editAudienceError');

    if (!form || !mode || !groups) {
        return;
    }

    const selectors = {
        role: document.getElementById('roleIds'),
        program: document.getElementById('programIds'),
        department: document.getElementById('departmentIds')
    };

    function selectedValues(type) {
        return Array.from(selectors[type].selectedOptions)
            .map(option => option.value)
            .filter(Boolean);
    }

    function updateVisibility() {
        const selectedMode = mode.value;

        groups.querySelectorAll('.audience-group').forEach(group => {
            const type = group.dataset.audienceType;

            const visible = selectedMode === 'multiple' ||
                selectedMode === type;

            group.style.display = visible ? '' : 'none';
        });

        if (selectedMode === 'all') {
            summary.textContent =
                'All authenticated users can view this announcement.';
        } else if (selectedMode === 'faculty') {
            summary.textContent =
                'This announcement will be visible to Faculty only.';
        } else if (selectedMode === 'students') {
            summary.textContent =
                'This announcement will be visible to Students only.';
        } else {
            summary.textContent =
                'Review and select the intended audience groups.';
        }

        errorBox.textContent = '';
    }

    function clearGeneratedInputs() {
        form.querySelectorAll('.generated-audience-input')
            .forEach(input => input.remove());
    }

    function addAudience(type, value = null) {
        const index = form.querySelectorAll(
            '.generated-audience-input[name^="audiences["]'
        ).length;

        const typeInput = document.createElement('input');
        typeInput.type = 'hidden';
        typeInput.name = `audiences[${index}][type]`;
        typeInput.value = type;
        typeInput.className = 'generated-audience-input';

        form.appendChild(typeInput);

        if (value !== null) {
            const key = type === 'role'
                ? 'role_id'
                : type === 'program'
                    ? 'program_id'
                    : 'department_id';

            const valueInput = document.createElement('input');
            valueInput.type = 'hidden';
            valueInput.name = `audiences[${index}][${key}]`;
            valueInput.value = value;
            valueInput.className = 'generated-audience-input';

            form.appendChild(valueInput);
        }
    }

    function prepareAudiences() {
        clearGeneratedInputs();

        const selectedMode = mode.value;

        if (selectedMode === 'all') {
            addAudience('all');
            return true;
        }

        if (selectedMode === 'faculty') {
            addAudience('role', '4');
            return true;
        }

        if (selectedMode === 'students') {
            addAudience('role', '5');
            return true;
        }

        const types = selectedMode === 'multiple'
            ? ['role', 'program', 'department']
            : [selectedMode];

        let count = 0;

        for (const type of types) {
            const values = selectedValues(type);

            for (const value of values) {
                addAudience(type, value);
                count++;
            }
        }

        if (count === 0) {
            errorBox.textContent =
                'Please select at least one audience before updating.';

            return false;
        }

        return true;
    }

    mode.addEventListener('change', updateVisibility);

    form.addEventListener('submit', function (event) {
        if (!prepareAudiences()) {
            event.preventDefault();

            errorBox.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }
    });

    updateVisibility();
})();
</script>
