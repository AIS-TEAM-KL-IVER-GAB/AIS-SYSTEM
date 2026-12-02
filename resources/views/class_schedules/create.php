
<?php
/** @var array $sections */
/** @var array $subjects */
/** @var array $faculty */
?>

<h2>Add Class Schedule</h2>

<form action="/AIS/class-schedules/store" method="POST">

    <div>
        <label>Section</label>
        <select name="section_id" required>
            <option value="">Select Section</option>
            <?php foreach ($sections as $section): ?>
                <option value="<?= (int) $section['section_id'] ?>">
                    <?= htmlspecialchars($section['section_code']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label>Subject</label>
        <select name="subject_id" required>
            <option value="">Select Subject</option>
            <?php foreach ($subjects as $subject): ?>
                <option value="<?= (int) $subject['subject_id'] ?>">
                    <?= htmlspecialchars($subject['subject_code'] . ' - ' . $subject['subject_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label>Faculty</label>
        <select name="faculty_id" required>
            <option value="">Select Faculty</option>
            <?php foreach ($faculty as $member): ?>
                <option value="<?= (int) $member['faculty_id'] ?>">
                    <?= htmlspecialchars(
                        $member['employee_number'] . ' - ' .
                        $member['first_name'] . ' ' .
                        $member['last_name']
                    ) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label>Room</label>
        <input
            type="text"
            name="room"
            placeholder="Enter room (e.g. ROOM 506)"
        >
    </div>

    <br>

    <div>
        <label><strong>Days of Week</strong></label>
        <p>Select one or more days:</p>

        <?php
        $days = [
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
        ];
        ?>

        <?php foreach ($days as $day): ?>
            <label style="display: inline-block; margin-right: 15px; margin-bottom: 10px;">
                <input
                    type="checkbox"
                    name="days[]"
                    value="<?= htmlspecialchars($day) ?>"
                >
                <?= htmlspecialchars($day) ?>
            </label>
        <?php endforeach; ?>
    </div>

    <br>

    <div>
        <label>Start Time</label>
        <input type="time" name="start_time" required>
    </div>

    <br>

    <div>
        <label>End Time</label>
        <input type="time" name="end_time" required>
    </div>

    <br>

    <button type="submit">Save Schedule</button>
    <a href="/AIS/class-schedules">Cancel</a>

</form>
