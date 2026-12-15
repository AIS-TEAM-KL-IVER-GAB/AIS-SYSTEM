
<?php
/** @var string|null $title */
/** @var array $events */
/** @var string|null $flashSuccess */
/** @var string|null $flashError */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$events = $events ?? [];
$flashSuccess = $flashSuccess ?? null;
$flashError = $flashError ?? null;

$totalEvents = count($events);
$activeEvents = 0;
$distinctYears = [];

foreach ($events as $item) {
    $st = strtolower(trim((string) ($item['status'] ?? '')));

    if ($st === 'active') {
        $activeEvents++;
    }

    $sy = trim((string) ($item['school_year'] ?? ''));

    if ($sy !== '') {
        $distinctYears[$sy] = true;
    }
}
?>

<section class="ais-page" aria-labelledby="academic-calendar-heading">

    <header class="page-header">
        <div>
            <span class="page-eyebrow">ACADEMIC OPERATIONS</span>
            <h1 id="academic-calendar-heading"><?= $e($title ?? 'Academic Calendar') ?></h1>
            <p>Manage academic events and important school dates.</p>
        </div>

        <a href="/AIS/academic-calendar/create" class="btn-primary">
            + Add Academic Event
        </a>
    </header>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="status">
            <?= $e($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert">
            <?= $e($flashError) ?>
        </div>
    <?php endif; ?>

    <div class="ais-stats-grid" aria-label="Academic calendar summary metrics">
        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">EV</div>
            <div>
                <span class="stat-label">Total Events</span>
                <span class="stat-value"><?= $totalEvents ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green" aria-hidden="true">AC</div>
            <div>
                <span class="stat-label">Active Events</span>
                <span class="stat-value"><?= $activeEvents ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-amber" aria-hidden="true">SY</div>
            <div>
                <span class="stat-label">School Years</span>
                <span class="stat-value"><?= count($distinctYears) ?></span>
            </div>
        </div>
    </div>

    <div class="ais-table-card">
        <div class="ais-toolbar">
            <div class="ais-search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>

                <input
                    type="search"
                    id="calendarSearch"
                    placeholder="Search event title, type, school year, or date..."
                    aria-label="Search academic calendar events"
                >
            </div>

            <div class="ais-filters">
                <select
                    id="calendarStatusFilter"
                    class="filter-select"
                    aria-label="Filter by event status"
                >
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div class="ais-table-wrap">
            <table id="calendarTable" class="ais-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">School Year</th>
                        <th scope="col">Event Title</th>
                        <th scope="col">Event Type</th>
                        <th scope="col">Start Date</th>
                        <th scope="col">End Date</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($events)): ?>

                        <?php foreach ($events as $index => $event): ?>
                            <?php
                            $eventId = (int) ($event['event_id'] ?? 0);
                            $schoolYear = trim((string) ($event['school_year'] ?? ''));
                            $eventTitle = trim((string) ($event['event_title'] ?? ''));
                            $eventType = trim((string) ($event['event_type'] ?? ''));
                            $startDate = trim((string) ($event['start_date'] ?? ''));
                            $endDate = trim((string) ($event['end_date'] ?? ''));

                            $rawStatus = strtolower(
                                trim((string) ($event['status'] ?? 'inactive'))
                            );

                            $badgeClass = match ($rawStatus) {
                                'active' => 'status-active',
                                default => 'status-inactive',
                            };

                            $statusLabel = $rawStatus !== ''
                                ? ucfirst($rawStatus)
                                : 'Inactive';

                            $actionTarget = $eventTitle !== ''
                                ? $eventTitle
                                : "Event #{$eventId}";
                            ?>

                            <tr data-status="<?= $e($rawStatus) ?>">
                                <td><?= (int) $index + 1 ?></td>

                                <td>
                                    <span class="code-badge">
                                        <?= $e($schoolYear !== '' ? $schoolYear : 'N/A') ?>
                                    </span>
                                </td>

                                <td>
                                    <strong>
                                        <?= $e($eventTitle !== '' ? $eventTitle : 'N/A') ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="tag-badge">
                                        <?= $e($eventType !== '' ? $eventType : 'General') ?>
                                    </span>
                                </td>

                                <td><?= $e($startDate !== '' ? $startDate : 'N/A') ?></td>

                                <td><?= $e($endDate !== '' ? $endDate : 'N/A') ?></td>

                                <td>
                                    <span class="status-badge <?= $e($badgeClass) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= $e($statusLabel) ?>
                                    </span>
                                </td>

                                <td class="col-actions">
                                    <div class="action-group">
                                        <a
                                            href="/AIS/academic-calendar/edit?id=<?= $eventId ?>"
                                            class="btn-action btn-edit"
                                            aria-label="Edit <?= $e($actionTarget) ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="/AIS/academic-calendar/delete?id=<?= $eventId ?>"
                                            method="POST"
                                            class="inline-form"
                                            onsubmit="return confirm('Are you sure you want to delete this academic event?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $e(\Csrf::token()) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-action btn-danger-soft"
                                                aria-label="Delete <?= $e($actionTarget) ?>"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty-cell">
                                No academic events found.
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="ais-table-footer">
            <span id="calendarCountLabel">
                Showing <?= $totalEvents ?> of <?= $totalEvents ?>
                <?= $totalEvents === 1 ? 'event' : 'events' ?>
            </span>
        </div>
    </div>

</section>

<script>
(function () {
    const searchInput = document.getElementById('calendarSearch');
    const statusFilter = document.getElementById('calendarStatusFilter');
    const table = document.getElementById('calendarTable');
    const countLabel = document.getElementById('calendarCountLabel');

    if (!searchInput || !statusFilter || !table) {
        return;
    }

    const rows = Array.from(
        table.querySelectorAll('tbody tr[data-status]')
    );

    const totalCount = rows.length;

    function applyFilter() {
        const term = searchInput.value.trim().toLowerCase();
        const selectedStatus = statusFilter.value.trim().toLowerCase();

        let visibleCount = 0;

        rows.forEach((row) => {
            const matchesText =
                !term || row.textContent.toLowerCase().includes(term);

            const matchesStatus =
                !selectedStatus || row.dataset.status === selectedStatus;

            const showRow = matchesText && matchesStatus;

            row.style.display = showRow ? '' : 'none';

            if (showRow) {
                visibleCount++;
            }
        });

        if (countLabel) {
            const noun = visibleCount === 1 ? 'event' : 'events';

            countLabel.textContent =
                `Showing ${visibleCount} of ${totalCount} ${noun}`;
        }
    }

    searchInput.addEventListener('input', applyFilter);
    statusFilter.addEventListener('change', applyFilter);
})();
</script>
                        