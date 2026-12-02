
<?php
/**
 * Academic Calendar Create Form
 *
 * @var array $schoolYears
 */
?>

<h2>Add Academic Event</h2>

<form action="/AIS/academic-calendar/store" method="POST">

    <div>
        <label for="school_year_id">School Year:</label>
        <select name="school_year_id" id="school_year_id" required>
            <option value="">Select School Year</option>

            <?php foreach ($schoolYears as $schoolYear): ?>
                <option value="<?= (int) $schoolYear['school_year_id'] ?>">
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
        ></textarea>
    </div>

    <br>

    <div>
        <label for="event_type">Event Type:</label>
        <select name="event_type" id="event_type" required>
            <option value="">Select Event Type</option>
            <option value="Enrollment">Enrollment</option>
            <option value="Classes">Classes</option>
            <option value="Examination">Examination</option>
            <option value="Holiday">Holiday</option>
            <option value="School Activity">School Activity</option>
            <option value="Deadline">Deadline</option>
            <option value="Other">Other</option>
        </select>
    </div>

    <br>

    <div>
        <label for="start_date">Start Date:</label>
        <input
            type="date"
            name="start_date"
            id="start_date"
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
            required
        >
    </div>

    <br>

    <div>
        <label for="status">Status:</label>
        <select name="status" id="status" required>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
    </div>

    <br>

    <button type="submit">Save Event</button>

    <a href="/AIS/academic-calendar">Cancel</a>

</form>
