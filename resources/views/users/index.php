
<?php
$users = $users ?? [];
$csrfToken = $csrfToken ?? '';
?>

<div class="container">

    <h2>User Management</h2>
    <p>Manage system accounts and user roles.</p>

    <a href="/AIS/users/create" class="btn btn-primary">
        + Add New User
    </a>

    <br><br>

    <div class="table-responsive">

        <table class="table table-bordered table-striped">

            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Account Status</th>
                    <th>Date Created</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($users)): ?>

                    <?php foreach ($users as $user): ?>

                        <tr>

                            <td>
                                <?= (int) $user['user_id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user['username'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user['email'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user['role_name'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>

                                <?php
                                $status = $user['account_status'] ?? '';
                                ?>

                                <?php if ($status === 'active'): ?>

                                    <span class="badge bg-success">
                                        Active
                                    </span>

                                <?php elseif ($status === 'inactive'): ?>

                                    <span class="badge bg-secondary">
                                        Inactive
                                    </span>

                                <?php elseif ($status === 'locked'): ?>

                                    <span class="badge bg-danger">
                                        Locked
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-warning">
                                        <?= htmlspecialchars(
                                            $status,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user['created_at'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>

                                <!-- Edit Button -->
                                <a
                                    href="/AIS/users/edit?id=<?= (int) $user['user_id'] ?>"
                                    class="btn btn-sm btn-warning"
                                >
                                    Edit
                                </a>

                                <!-- Deactivate Button -->
                                <?php if (
                                    $status === 'active' &&
                                    (int) $user['user_id'] !== (int) ($_SESSION['user_id'] ?? 0)
                                ): ?>

                                    <form
                                        action="/AIS/users/deactivate"
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="return confirm('Are you sure you want to deactivate this user account?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(
                                                $csrfToken,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $user['user_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-danger"
                                        >
                                            Deactivate
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center">
                            No users found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>
