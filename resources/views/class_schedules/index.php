
<?php
/** @var array $schedules */

$schedules = $schedules ?? [];

$roleId = (int) ($_SESSION['role_id'] ?? 0);

$canManageSchedules = in_array($roleId, [1, 3], true);

$pageTitle = $roleId === 4
    ? 'My Assigned Classes'
    : 'Class Scheduling';
?>

<div class="container">

    <h2>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
    </h2>

    <?php if ($canManageSchedules): ?>
        <p>
            <a href="/AIS/class-schedules/create">
                Add Class Schedule
            </a>
        </p>
    <?php endif; ?>

    <table border="1" cellpadding="8" cellspacing="0" width="100%">

        <thead>
            <tr>
                <th>#</th>
                <th>Section</th>
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th>Faculty</th>
                <th>Room</th>
                <th>Days</th>
                <th>Start Time</th>
                <th>End Time</th>

                <?php if ($canManageSchedules): ?>
                    <th>Actions</th>
                <?php endif; ?>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($schedules)): ?>

                <?php foreach ($schedules as $index => $schedule): ?>

                    <tr>
                        <td>
                            <?= $index + 1 ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $schedule['section_code'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $schedule['subject_code'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $schedule['subject_name'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                ($schedule['first_name'] ?? '') . ' ' .
                                ($schedule['last_name'] ?? ''),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $schedule['room'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $schedule['days'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <?= !empty($schedule['start_time'])
                                ? date('h:i A', strtotime($schedule['start_time']))
                                : '' ?>
                        </td>

                        <td>
                            <?= !empty($schedule['end_time'])
                                ? date('h:i A', strtotime($schedule['end_time']))
                                : '' ?>
                        </td>

                        <?php if ($canManageSchedules): ?>
                            <td>
                                <a href="/AIS/class-schedules/edit?id=<?= (int) $schedule['schedule_id'] ?>">
                                    Edit
                                </a>

                                <form
                                    action="/AIS/class-schedules/delete?id=<?= (int) $schedule['schedule_id'] ?>"
                                    method="POST"
                                    style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this schedule?');"
                                >
                                    <button type="submit">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        <?php endif; ?>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td
                        colspan="<?= $canManageSchedules ? 10 : 9 ?>"
                        style="text-align:center;"
                    >
                        <?php if ($roleId === 4): ?>
                            No classes have been assigned to you yet.
                        <?php else: ?>
                            No class schedules found.
                        <?php endif; ?>
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>    

</div>
