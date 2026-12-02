
<?php
$roles = $roles ?? [];
$availableFaculty = $availableFaculty ?? [];
$csrfToken = $csrfToken ?? '';
?>

<div class="container">

    <h2>Add New User</h2>
    <p>Create a new AIS system account.</p>

    <form action="/AIS/users/store" method="POST">

        <!-- CSRF Security Token -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <!-- Username -->
        <div class="form-group mb-3">
            <label for="username">Username</label>
            <input
                type="text"
                name="username"
                id="username"
                class="form-control"
                maxlength="100"
                autocomplete="username"
                required
            >
        </div>

        <!-- Email -->
        <div class="form-group mb-3">
            <label for="email">Email Address</label>
            <input
                type="email"
                name="email"
                id="email"
                class="form-control"
                maxlength="150"
                autocomplete="email"
            >
        </div>

        <!-- Password -->
        <div class="form-group mb-3">
            <label for="password">Password</label>
            <input
                type="password"
                name="password"
                id="password"
                class="form-control"
                minlength="8"
                autocomplete="new-password"
                required
            >
            <small class="text-muted">
                Password must contain at least 8 characters.
            </small>
        </div>

        <!-- User Role -->
        <div class="form-group mb-3">
            <label for="role_id">User Role</label>

            <select
                name="role_id"
                id="role_id"
                class="form-control"
                required
            >
                <option value="">Select Role</option>

                <?php foreach ($roles as $role): ?>
                    <option value="<?= (int) $role['role_id'] ?>">
                        <?= htmlspecialchars(
                            $role['role_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <!-- Faculty Selection: Only for Faculty Role -->
        <div
            class="form-group mb-3"
            id="facultyField"
            style="display: none;"
        >
            <label for="faculty_id">Select Faculty Record</label>

            <select
                name="faculty_id"
                id="faculty_id"
                class="form-control"
                disabled
            >
                <option value="">Select Faculty</option>

                <?php foreach ($availableFaculty as $faculty): ?>
                    <option value="<?= (int) $faculty['faculty_id'] ?>">
                        <?= htmlspecialchars(
                            $faculty['employee_number'] . ' - ' .
                            $faculty['first_name'] . ' ' .
                            $faculty['last_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <?php if (empty($availableFaculty)): ?>
                <small class="text-danger">
                    No available Faculty records found.
                    Please add a Faculty record first.
                </small>
            <?php else: ?>
                <small class="text-muted">
                    Select the existing Faculty record to link to this account.
                </small>
            <?php endif; ?>
        </div>

        <!-- Account Status -->
        <div class="form-group mb-3">
            <label for="account_status">Account Status</label>

            <select
                name="account_status"
                id="account_status"
                class="form-control"
                required
            >
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="locked">Locked</option>
            </select>
        </div>

        <!-- Buttons -->
        <button type="submit" class="btn btn-primary">
            Create User
        </button>

        <a href="/AIS/users" class="btn btn-secondary">
            Cancel
        </a>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.getElementById('role_id');
    const facultyField = document.getElementById('facultyField');
    const facultySelect = document.getElementById('faculty_id');

    function toggleFacultyField() {
        const isFaculty = roleSelect.value === '4';

        facultyField.style.display = isFaculty ? 'block' : 'none';

        facultySelect.disabled = !isFaculty;
        facultySelect.required = isFaculty;

        if (!isFaculty) {
            facultySelect.value = '';
        }
    }

    roleSelect.addEventListener('change', toggleFacultyField);

    toggleFacultyField();
});
</script>
