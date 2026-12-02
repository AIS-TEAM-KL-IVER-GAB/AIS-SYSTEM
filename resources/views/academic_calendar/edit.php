
<?php
/**
 * Academic Calendar Edit Form
 *
 * @var array $event
 * @var array $schoolYears
 */
?>

<h2>Edit Academic Event</h2>

<form action="/AIS/academic-calendar/update?id=<?= (int) $event['event_id'] ?>" method="POST">

    <div>
        <label for="school_year_id">School Year:</label>
        <select name="school_year_id" id="school_year_id" required>
            <option value="">Select School Year</option>

            <?php foreach ($schoolYears as $schoolYear): ?>
                <option
                    value="<?= (int) $schoolYear['school_year_id'] ?>"
                    <?= (int) $event['school_year_id'] === (int) $schoolYear['school_year_id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($schoolYear['school_year']) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <br>

    <div>
        <label for="event_title">Event Title:</label>
        <input
            type="text"
            name="event_title"
            id="event_title"
            maxlength="150"
            value="<?= htmlspecialchars($event['event_title']) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="description">Description:</label>
        <textarea
            name="description"
            id="description"
            rows="4"
        ><?= htmlspecialchars($event['description'] ?? '') ?></textarea>
    </div>

    <br>

    <div>
        <label for="event_type">Event Type:</label>
        <select name="event_type" id="event_type" required>
            <?php
            $eventTypes = [
                'Enrollment',
                'Classes',
                'Examination',
                'Holiday',
                'School Activity',
                'Deadline',
                'Other'
            ];
            ?>

            <option value="">Select Event Type</option>

            <?php foreach ($eventTypes as $type): ?>
                <option
                    value="<?= htmlspecialchars($type) ?>"
                    <?= $event['event_type'] === $type ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($type) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <br>

    <div>
        <label for="start_date">Start Date:</label>
        <input
            type="date"
            name="start_date"
            id="start_date"
            value="<?= htmlspecialchars($event['start_date']) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="end_date">End Date:</label>
        <input
            type="date"
            name="end_date"
            id="end_date"
            value="<?= htmlspecialchars($event['end_date']) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="status">Status:</label>
        <select name="status" id="status" required>
            <option value="active" <?= $event['status'] === 'active' ? 'selected' : '' ?>>
                Active
            </option>

            <option value="inactive" <?= $event['status'] === 'inactive' ? 'selected' : '' ?>>
                Inactive
            </option>
        </select>
    </div>

    <br>

    <button type="submit">Update Event</button>

    <a href="/AIS/academic-calendar">Cancel</a>

</form>
