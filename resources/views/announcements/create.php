
<?php
/** @var string|null $title */
/** @var array $options */
/** @var string|null $csrfToken */

$e = fn($value) => htmlspecialchars(
    (string) $value,
    ENT_QUOTES,
    'UTF-8'
);

$options = $options ?? [];
$roles = $options['roles'] ?? [];
$programs = $options['programs'] ?? [];
$departments = $options['departments'] ?? [];
$csrfToken = $csrfToken ?? '';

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

$old = $_SESSION['announcement_old'] ?? [];
unset($_SESSION['announcement_old']);

$old = is_array($old) ? $old : [];

$oldAudiences = $old['audiences'] ?? [
    ['type' => 'all']
];

if (!is_array($oldAudiences) || empty($oldAudiences)) {
    $oldAudiences = [['type' => 'all']];
}

$oldStatus = (string) ($old['status'] ?? 'draft');

if (!in_array($oldStatus, ['draft', 'published'], true)) {
    $oldStatus = 'draft';
}

$selectedAll = false;

foreach ($oldAudiences as $audience) {
    if (
        is_array($audience) &&
        ($audience['type'] ?? '') === 'all'
    ) {
        $selectedAll = true;
        break;
    }
}

if ($selectedAll) {
    $oldAudiences = [['type' => 'all']];
}

$selectedRoles = [];
$selectedPrograms = [];
$selectedDepartments = [];

foreach ($oldAudiences as $audience) {
    if (!is_array($audience)) {
        continue;
    }

    $type = $audience['type'] ?? '';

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

$oldDate = static function ($value): string {
    if (!is_string($value) || trim($value) === '') {
        return '';
    }

    $timestamp = strtotime($value);

    return $timestamp !== false
        ? date('Y-m-d\TH:i', $timestamp)
        : '';
};
?>

<section class="ais-page" aria-labelledby="announcement-create-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/announcements/manage" class="back-link">
                <span aria-hidden="true">&larr;</span>
                <span>Back to Announcement Management</span>
            </a>

            <span class="page-eyebrow">COMMUNICATION CENTER</span>

            <h1 id="announcement-create-heading">
                <?= $e($title ?? 'Create Announcement') ?>
            </h1>

            <p>
                Compose an announcement and select which users can receive it.
            </p>
        </div>
    </header>

    <form
        action="/AIS/announcements/store"
        method="POST"
        class="ais-form-card"
        id="announcementForm"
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
                        Enter the announcement title, message, and category.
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
                    value="<?= $e($old['title'] ?? '') ?>"
                    placeholder="e.g., Enrollment Period Announcement"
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
                        <?php
                        $oldCategory = (string) ($old['category'] ?? 'General');
                        ?>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= $e($category) ?>"
                                <?= $oldCategory === $category ? 'selected' : '' ?>
                            >
                                <?= $e($category) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">
                        Initial Status
                        <span class="req" aria-hidden="true">*</span>
                    </label>

                    <select name="status" id="status" required>
                        <option value="draft" <?= $oldStatus === 'draft' ? 'selected' : '' ?>>
                            Draft
                        </option>

                        <option value="published" <?= $oldStatus === 'published' ? 'selected' : '' ?>>
                            Published
                        </option>
                    </select>

                    <span class="form-help">
                        Draft announcements are not visible to users.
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
                    placeholder="Write the announcement details here..."
                    required
                ><?= $e($old['message'] ?? '') ?></textarea>

                <span class="form-help">
                    Provide clear and complete information for your audience.
                </span>
            </div>

        </div>

        <div class="form-section">

            <div class="section-heading">
                <span class="section-step">02</span>

                <div>
                    <h2>Publication Schedule</h2>
                    <p>
                        Optionally control when the announcement becomes
                        visible and when it expires.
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
                        value="<?= $e($oldDate($old['start_date'] ?? '')) ?>"
                    >

                    <span class="form-help">
                        Leave blank to make it eligible for immediate display.
                    </span>
                </div>

                <div class="form-group">
                    <label for="end_date">End Date and Time</label>

                    <input
                        type="datetime-local"
                        name="end_date"
                        id="end_date"
                        value="<?= $e($oldDate($old['end_date'] ?? '')) ?>"
                    >

                    <span class="form-help">
                        Leave blank if the announcement has no expiration date.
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
                        Choose who can see this announcement. You may select
                        multiple roles, programs, or departments.
                    </p>
                </div>
            </div>

            <div class="form-group">

                <label for="audienceMode">
                    Audience Type
                    <span class="req" aria-hidden="true">*</span>
                </label>

                <select id="audienceMode">
                    <option value="all" <?= $selectedAll ? 'selected' : '' ?>>
                        All Users
                    </option>

                    <option value="role" <?= !$selectedAll && !empty($selectedRoles) ? 'selected' : '' ?>>
                        Specific Role / Multiple Roles
                    </option>

                    <option value="program" <?= !$selectedAll && !empty($selectedPrograms) ? 'selected' : '' ?>>
                        Specific Program / Multiple Programs
                    </option>

                    <option value="department" <?= !$selectedAll && !empty($selectedDepartments) ? 'selected' : '' ?>>
                        Specific Department / Multiple Departments
                    </option>

                    <option value="faculty" <?= !$selectedAll && in_array(4, $selectedRoles, true) && count($selectedRoles) === 1 ? 'selected' : '' ?>>
                        Faculty Only
                    </option>

                    <option value="students" <?= !$selectedAll && in_array(5, $selectedRoles, true) && count($selectedRoles) === 1 ? 'selected' : '' ?>>
                        Students Only
                    </option>

                    <option value="multiple">
                        Multiple Audience Groups
                    </option>
                </select>

                <span class="form-help">
                    Faculty Only and Students Only are shortcuts for their
                    corresponding user roles.
                </span>

            </div>

            <div id="audienceGroups" style="display: grid; gap: 16px;">

                <div
                    class="form-group audience-group"
                    data-audience-type="role"
                    style="display: none;"
                >

                    <label for="roleIds">Select Role(s)</label>

                    <select
                        id="roleIds"
                        multiple
                        size="6"
                        style="min-height: 140px;"
                    >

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

                    <select
                        id="programIds"
                        multiple
                        size="6"
                        style="min-height: 140px;"
                    >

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

                    <select
                        id="departmentIds"
                        multiple
                        size="6"
                        style="min-height: 140px;"
                    >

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
                id="audienceSummary"
                class="alert alert-success"
                style="margin-top: 16px;"
                role="status"
                aria-live="polite"
            >
                All authenticated users can view this announcement.
            </div>

            <div id="audienceError" class="form-error" role="alert"></div>

        </div>

        <div class="form-footer">

            <a
                href="/AIS/announcements/manage"
                class="btn-secondary"
            >
                Cancel
            </a>

            <button type="submit" class="btn-primary">
                Save Announcement
            </button>

        </div>

    </form>

</section>

<script>
(function () {
    const form = document.getElementById('announcementForm');
    const mode = document.getElementById('audienceMode');
    const groups = document.getElementById('audienceGroups');
    const summary = document.getElementById('audienceSummary');
    const errorBox = document.getElementById('audienceError');

    if (!form || !mode || !groups) {
        return;
    }

    const selectors = {
        role: document.getElementById('roleIds'),
        program: document.getElementById('programIds'),
        department: document.getElementById('departmentIds')
    };

    const labels = {
        role: 'role(s)',
        program: 'program(s)',
        department: 'department(s)'
    };

    const allOptions = {
        role: Array.from(selectors.role.options),
        program: Array.from(selectors.program.options),
        department: Array.from(selectors.department.options)
    };

    function selectedValues(type) {
        return Array.from(selectors[type].selectedOptions)
            .map(option => option.value)
            .filter(Boolean);
    }

    function clearGeneratedInputs() {
        form.querySelectorAll('.generated-audience-input')
            .forEach(input => input.remove());
    }

    function addAudience(type, value) {
        const index = form.querySelectorAll(
            '.generated-audience-input[name^="audiences["]'
        ).length;

        const typeInput = document.createElement('input');
        typeInput.type = 'hidden';
        typeInput.name = `audiences[${index}][type]`;
        typeInput.value = type;
        typeInput.className = 'generated-audience-input';

        form.appendChild(typeInput);

        if (type === 'role' || type === 'program' || type === 'department') {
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
                'Select the intended audience from the available lists.';
        }

        errorBox.textContent = '';
    }

    function prepareAudiences() {
        clearGeneratedInputs();

        const selectedMode = mode.value;
        let count = 0;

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

        for (const type of types) {
            const values = selectedValues(type);

            for (const value of values) {
                addAudience(type, value);
                count++;
            }
        }

        if (count === 0) {
            errorBox.textContent =
                'Please select at least one audience before saving.';

            return false;
        }

        return true;
    }

    // Restore previous selections based on the server-provided values.
    function initialMode() {
        const roleSelected = selectedValues('role').length > 0;
        const programSelected = selectedValues('program').length > 0;
        const departmentSelected = selectedValues('department').length > 0;

        const typesSelected = [
            roleSelected,
            programSelected,
            departmentSelected
        ].filter(Boolean).length;

        if (typesSelected > 1) {
            mode.value = 'multiple';
        } else if (roleSelected) {
            if (selectedValues('role').length === 1 &&
                selectedValues('role')[0] === '4') {
                mode.value = 'faculty';
            } else if (selectedValues('role').length === 1 &&
                selectedValues('role')[0] === '5') {
                mode.value = 'students';
            } else {
                mode.value = 'role';
            }
        } else if (programSelected) {
            mode.value = 'program';
        } else if (departmentSelected) {
            mode.value = 'department';
        } else {
            mode.value = 'all';
        }

        updateVisibility();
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

    initialMode();
})();
</script>
