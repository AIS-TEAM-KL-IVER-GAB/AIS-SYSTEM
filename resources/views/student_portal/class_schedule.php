
<?php
$schedules = $schedules ?? [];
?>

<div class="container">
    <h2>My Class Schedule</h2>
    <p>View your assigned subjects, instructors, days, times, and classrooms.</p>

    <div class="card">
        <div class="card-body">

            <?php if (empty($schedules)): ?>

                <div class="alert alert-info">
                    No Class Schedule Available.
                </div>

            <?php else: ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>School Year</th>
                                <th>Semester</th>
                                <th>Subject Code</th>
                                <th>Subject Name</th>
                                <th>Units</th>
                                <th>Section</th>
                                <th>Instructor</th>
                                <th>Day(s)</th>
                                <th>Time</th>
                                <th>Room</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($schedule['school_year'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($schedule['semester_name'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($schedule['subject_code'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($schedule['subject_name'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars((string)($schedule['units'] ?? '')) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($schedule['section_code'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            trim(
                                                ($schedule['faculty_first_name'] ?? '') . ' ' .
                                                ($schedule['faculty_last_name'] ?? '')
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($schedule['days'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?php
                                        $start = !empty($schedule['start_time'])
                                            ? date('h:i A', strtotime($schedule['start_time']))
                                            : '';

                                        $end = !empty($schedule['end_time'])
                                            ? date('h:i A', strtotime($schedule['end_time']))
                                            : '';
                                        ?>

                                        <?= htmlspecialchars($start . ' - ' . $end) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($schedule['room'] ?? '') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>

            <a href="/AIS/student-portal/profile" class="btn btn-secondary">
                Back to My Profile
            </a>

        </div>
    </div>
</div>
