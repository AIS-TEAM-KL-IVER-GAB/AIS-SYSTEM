
<?php
/** @var string|null $title */
/** @var array $announcements */
/** @var array $filters */
/** @var string|null $csrfToken */

$e = fn($value) => htmlspecialchars(
    (string) $value,
    ENT_QUOTES,
    'UTF-8'
);

$announcements = $announcements ?? [];
$filters = $filters ?? [];
$csrfToken = $csrfToken ?? '';

$search = (string) ($filters['search'] ?? '');
$statusFilter = (string) ($filters['status'] ?? '');
$categoryFilter = (string) ($filters['category'] ?? '');

$total = count($announcements);
$statusCounts = [
    'draft' => 0,
    'published' => 0,
    'archived' => 0,
];

$categories = [];

foreach ($announcements as $item) {
    $status = strtolower((string) ($item['status'] ?? ''));

    if (isset($statusCounts[$status])) {
        $statusCounts[$status]++;
    }

    $category = trim((string) ($item['category'] ?? ''));

    if ($category !== '') {
        $categories[$category] = true;
    }
}

ksort($categories);

$formatDate = static function ($value): string {
    if (empty($value)) {
        return 'Not scheduled';
    }

    $timestamp = strtotime((string) $value);

    return $timestamp !== false
        ? date('M j, Y g:i A', $timestamp)
        : 'Not scheduled';
};

$actionLabels = [
    'publish' => 'Publish',
    'unpublish' => 'Unpublish',
    'archive' => 'Archive',
    'delete' => 'Delete',
];
?>

<section class="ais-page" aria-labelledby="announcement-manage-heading">

    <header class="page-header">
        <div>
            <a href="/AIS/announcements" class="back-link">
                <span aria-hidden="true">&larr;</span>
                <span>Back to Announcement Center</span>
            </a>

            <span class="page-eyebrow">COMMUNICATION CENTER</span>

            <h1 id="announcement-manage-heading">
                <?= $e($title ?? 'Manage Announcements') ?>
            </h1>

            <p>
                Create, publish, update, and manage school announcements.
            </p>
        </div>

        <a href="/AIS/announcements/create" class="btn-primary">
            + Create Announcement
        </a>
    </header>

    <div class="ais-stats-grid" aria-label="Announcement statistics">

        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">AN</div>
            <div>
                <span class="stat-label">Total</span>
                <span class="stat-value"><?= $total ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-amber" aria-hidden="true">DR</div>
            <div>
                <span class="stat-label">Draft</span>
                <span class="stat-value"><?= $statusCounts['draft'] ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-green" aria-hidden="true">PB</div>
            <div>
                <span class="stat-label">Published</span>
                <span class="stat-value"><?= $statusCounts['published'] ?></span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">AR</div>
            <div>
                <span class="stat-label">Archived</span>
                <span class="stat-value"><?= $statusCounts['archived'] ?></span>
            </div>
        </div>

    </div>

    <div class="ais-table-card">

        <form
            action="/AIS/announcements/manage"
            method="GET"
            class="ais-toolbar"
            style="flex-wrap: wrap;"
        >

            <div class="ais-search">
                <svg
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>

                <input
                    type="search"
                    name="search"
                    placeholder="Search title or message..."
                    aria-label="Search announcements"
                    value="<?= $e($search) ?>"
                >
            </div>

            <div class="ais-filters">

                <select
                    name="status"
                    class="filter-select"
                    aria-label="Filter by status"
                >
                    <option value="">All Statuses</option>

                    <?php foreach (['draft', 'published', 'archived'] as $status): ?>
                        <option
                            value="<?= $e($status) ?>"
                            <?= $statusFilter === $status ? 'selected' : '' ?>
                        >
                            <?= $e(ucfirst($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select
                    name="category"
                    class="filter-select"
                    aria-label="Filter by category"
                >
                    <option value="">All Categories</option>

                    <?php foreach (array_keys($categories) as $category): ?>
                        <option
                            value="<?= $e($category) ?>"
                            <?= $categoryFilter === $category ? 'selected' : '' ?>
                        >
                            <?= $e($category) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn-primary">
                    Filter
                </button>

                <a
                    href="/AIS/announcements/manage"
                    class="btn-secondary"
                >
                    Reset
                </a>

            </div>

        </form>

        <div class="ais-table-wrap">

            <table class="ais-table">

                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Announcement</th>
                        <th scope="col">Category</th>
                        <th scope="col">Status</th>
                        <th scope="col">Publication Period</th>
                        <th scope="col">Created By</th>
                        <th scope="col" class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($announcements)): ?>

                        <?php foreach ($announcements as $index => $item): ?>

                            <?php
                            $id = (int) ($item['announcement_id'] ?? 0);
                            $titleText = trim((string) ($item['title'] ?? ''));
                            $category = trim((string) ($item['category'] ?? 'General'));
                            $status = strtolower(trim((string) ($item['status'] ?? 'draft')));
                            $creator = trim((string) ($item['creator_username'] ?? 'Unknown'));
                            $startDate = $item['start_date'] ?? null;
                            $endDate = $item['end_date'] ?? null;

                            $badgeClass = match ($status) {
                                'published' => 'status-active',
                                'draft' => 'status-pending',
                                default => 'status-inactive',
                            };
                            ?>

                            <tr>

                                <td><?= (int) $index + 1 ?></td>

                                <td>
                                    <strong>
                                        <?= $e($titleText !== '' ? $titleText : 'Untitled') ?>
                                    </strong>

                                    <div class="form-help">
                                        <?= $e(mb_strimwidth(
                                            (string) ($item['message'] ?? ''),
                                            0,
                                            90,
                                            '...'
                                        )) ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="tag-badge">
                                        <?= $e($category !== '' ? $category : 'General') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status-badge <?= $e($badgeClass) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= $e(ucfirst($status)) ?>
                                    </span>
                                </td>

                                <td>
                                    <div>
                                        <strong>Start:</strong>
                                        <?= $e($formatDate($startDate)) ?>
                                    </div>

                                    <div class="form-help">
                                        <strong>End:</strong>
                                        <?= $e($formatDate($endDate)) ?>
                                    </div>
                                </td>

                                <td><?= $e($creator) ?></td>

                                <td class="col-actions">

                                    <div class="action-group">

                                        <a
                                            href="/AIS/announcements/edit?id=<?= $id ?>"
                                            class="btn-action btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <?php if ($status === 'draft'): ?>

                                            <form
                                                action="/AIS/announcements/publish"
                                                method="POST"
                                                class="inline-form"
                                                onsubmit="return confirm('Publish this announcement?');"
                                            >
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                                <input type="hidden" name="announcement_id" value="<?= $id ?>">

                                                <button type="submit" class="btn-action btn-edit">
                                                    Publish
                                                </button>
                                            </form>

                                        <?php elseif ($status === 'published'): ?>

                                            <form
                                                action="/AIS/announcements/unpublish"
                                                method="POST"
                                                class="inline-form"
                                                onsubmit="return confirm('Move this announcement back to draft?');"
                                            >
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                                <input type="hidden" name="announcement_id" value="<?= $id ?>">

                                                <button type="submit" class="btn-action btn-edit">
                                                    Unpublish
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <?php if ($status !== 'archived'): ?>

                                            <form
                                                action="/AIS/announcements/archive"
                                                method="POST"
                                                class="inline-form"
                                                onsubmit="return confirm('Archive this announcement?');"
                                            >
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                                <input type="hidden" name="announcement_id" value="<?= $id ?>">

                                                <button type="submit" class="btn-action btn-danger-soft">
                                                    Archive
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <form
                                            action="/AIS/announcements/delete"
                                            method="POST"
                                            class="inline-form"
                                            onsubmit="return confirm('Permanently delete this announcement and its audience settings?');"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                            <input type="hidden" name="announcement_id" value="<?= $id ?>">

                                            <button type="submit" class="btn-action btn-danger-soft">
                                                Delete
                                            </button>
                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-cell">
                                No announcements found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="ais-table-footer">
            Showing <?= $total ?>
            <?= $total === 1 ? 'announcement' : 'announcements' ?>
        </div>

    </div>

</section>
