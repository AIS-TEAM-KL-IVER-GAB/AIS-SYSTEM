
<?php
/**
 * Academic Calendar Index
 *
 * @var array $events
 */
?>

<h2>Academic Calendar</h2>

<p>Manage academic events and important school dates.</p>

<a href="/AIS/academic-calendar/create">Add Academic Event</a>

<br><br>

<?php if (empty($events)): ?>

    <p>No academic events found.</p>

<?php else: ?>

    <table border="1" cellpadding="10" cellspacing="0">

        <thead>
            <tr>
                <th>#</th>
                <th>School Year</th>
                <th>Event Title</th>
                <th>Event Type</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($events as $event): ?>

                <tr>
                    <td><?= htmlspecialchars((string) $event['event_id']) ?></td>

                    <td><?= htmlspecialchars($event['school_year']) ?></td>

                    <td><?= htmlspecialchars($event['event_title']) ?></td>

                    <td><?= htmlspecialchars($event['event_type']) ?></td>

                    <td><?= htmlspecialchars($event['start_date']) ?></td>

                    <td><?= htmlspecialchars($event['end_date']) ?></td>

                    <td><?= htmlspecialchars($event['status']) ?></td>

                    <td>
                        <a href="/AIS/academic-calendar/edit?id=<?= (int) $event['event_id'] ?>">
                            Edit
                        </a>

                        |

                        <form
                            action="/AIS/academic-calendar/delete?id=<?= (int) $event['event_id'] ?>"
                            method="POST"
                            style="display: inline;"
                            onsubmit="return confirm('Are you sure you want to delete this academic event?');"
                        >
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

<?php endif; ?>
