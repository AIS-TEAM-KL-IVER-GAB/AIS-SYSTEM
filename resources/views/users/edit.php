
<?php
$user = $user ?? [];
$roles = $roles ?? [];
$csrfToken = $csrfToken ?? '';
?>

<div class="container">

    <h2>Edit User</h2>
    <p>Update user account information.</p>

    <form action="/AIS/users/update" method="POST">

        <!-- CSRF Token -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <!-- User ID -->
        <input
            type="hidden"
            name="user_id"
            value="<?= (int) ($user['user_id'] ?? 0) ?>"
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
                value="<?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <!-- New Password -->
        <div class="form-group mb-3">
            <label for="password">New Password</label>
            <input
                type="password"
                name="password"
                id="password"
                class="form-control"
                minlength="8"
                autocomplete="new-password"
            >
            <small class="text-muted">
                Leave blank if you do not want to change the password.
            </small>
        </div>

        <!-- Role -->
        <div class="form-group mb-3">
            <label for="role_id">User Role</label>

            <select
                name="role_id"
                id="role_id"
                class="form-control"
                required
            >
                <?php foreach ($roles as $role): ?>
                    <option
                        value="<?= (int) $role['role_id'] ?>"
                        <?= (int) $role['role_id'] === (int) ($user['role_id'] ?? 0) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($role['role_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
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
                <option value="active"
                    <?= ($user['account_status'] ?? '') === 'active' ? 'selected' : '' ?>>
                    Active
                </option>

                <option value="inactive"
                    <?= ($user['account_status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                    Inactive
                </option>

                <option value="locked"
                    <?= ($user['account_status'] ?? '') === 'locked' ? 'selected' : '' ?>>
                    Locked
                </option>
            </select>
        </div>

        <!-- Buttons -->
        <button type="submit" class="btn btn-primary">
            Update User
        </button>

        <a href="/AIS/users" class="btn btn-secondary">
            Cancel
        </a>

    </form>

</div>
