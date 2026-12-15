
<?php
/** @var string|null $title */
/** @var array $announcements */

$e = fn($value) => htmlspecialchars(
    (string) $value,
    ENT_QUOTES,
    'UTF-8'
);

$announcements = $announcements ?? [];

$roleId = (int) ($_SESSION['role_id'] ?? 0);
$canManage = in_array($roleId, [1, 3], true);

$totalAnnouncements = count($announcements);

$formatDate = static function ($value): string {
    if (empty($value)) {
        return 'No date specified';
    }

    $timestamp = strtotime((string) $value);

    return $timestamp !== false
        ? date('F j, Y g:i A', $timestamp)
        : 'No date specified';
};
?>

<section class="ais-page" aria-labelledby="announcements-heading">

    <header class="page-header">
        <div>
            <span class="page-eyebrow">COMMUNICATION CENTER</span>

            <h1 id="announcements-heading">
                <?= $e($title ?? 'Announcement Center') ?>
            </h1>

            <p>
                Stay informed about important school updates,
                announcements, and academic reminders.
            </p>
        </div>

        <?php if ($canManage): ?>
            <a
                href="/AIS/announcements/manage"
                class="btn-primary"
            >
                Manage Announcements
            </a>
        <?php endif; ?>
    </header>

    <div class="ais-stats-grid" aria-label="Announcement summary">

        <div class="stat-card">
            <div class="stat-icon stat-blue" aria-hidden="true">
                AN
            </div>

            <div>
                <span class="stat-label">Available Announcements</span>
                <span class="stat-value">
                    <?= $totalAnnouncements ?>
                </span>
            </div>
        </div>

    </div>

    <div class="ais-table-card">

        <div class="ais-toolbar">
            <div>
                <h2 style="margin: 0 0 5px;">
                    Latest Announcements
                </h2>

                <p class="form-help" style="margin: 0;">
                    Announcements intended for your account.
                </p>
            </div>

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
                    id="announcementSearch"
                    placeholder="Search announcements..."
                    aria-label="Search announcements"
                >
            </div>
        </div>

        <div
            id="announcementList"
            style="display: grid; gap: 16px; padding: 20px;"
        >

            <?php if (!empty($announcements)): ?>

                <?php foreach ($announcements as $announcement): ?>

                    <?php
                    $announcementId = (int) (
                        $announcement['announcement_id'] ?? 0
                    );

                    $announcementTitle = trim(
                        (string) ($announcement['title'] ?? '')
                    );

                    $message = (string) (
                        $announcement['message'] ?? ''
                    );

                    $category = trim(
                        (string) ($announcement['category'] ?? 'General')
                    );

                    $creator = trim(
                        (string) ($announcement['creator_username'] ?? '')
                    );

                    $publishedAt = $announcement['published_at']
                        ?? $announcement['created_at']
                        ?? null;
                    ?>

                    <article
                        class="announcement-card"
                        data-search="<?= $e(
                            strtolower(
                                $announcementTitle . ' ' .
                                $category . ' ' .
                                $message . ' ' .
                                $creator
                            )
                        ) ?>"
                        style="
                            border: 1px solid var(--border-color, #e5e7eb);
                            border-radius: 12px;
                            padding: 20px;
                            background: var(--card-bg, #ffffff);
                        "
                    >

                        <div
                            style="
                                display: flex;
                                justify-content: space-between;
                                align-items: flex-start;
                                gap: 12px;
                                flex-wrap: wrap;
                                margin-bottom: 12px;
                            "
                        >

                            <div>
                                <span class="tag-badge">
                                    <?= $e($category !== '' ? $category : 'General') ?>
                                </span>

                                <h2 style="margin: 12px 0 6px;">
                                    <?= $e(
                                        $announcementTitle !== ''
                                            ? $announcementTitle
                                            : 'Untitled Announcement'
                                    ) ?>
                                </h2>
                            </div>

                            <span class="status-badge status-active">
                                <span
                                    class="status-dot"
                                    aria-hidden="true"
                                ></span>
                                Published
                            </span>

                        </div>

                        <div
                            style="
                                line-height: 1.7;
                                overflow-wrap: anywhere;
                            "
                        >
                            <?= nl2br($e($message)) ?>
                        </div>

                        <div
                            style="
                                border-top: 1px solid var(--border-color, #e5e7eb);
                                margin-top: 18px;
                                padding-top: 12px;
                                display: flex;
                                justify-content: space-between;
                                gap: 10px;
                                flex-wrap: wrap;
                                color: var(--text-muted, #6b7280);
                                font-size: 13px;
                            "
                        >

                            <span>
                                Published:
                                <?= $e($formatDate($publishedAt)) ?>
                            </span>

                            <?php if ($creator !== ''): ?>
                                <span>
                                    Posted by: <?= $e($creator) ?>
                                </span>
                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

                <div
                    id="announcementNoResults"
                    class="empty-cell"
                    style="display: none; padding: 24px;"
                >
                    No announcements match your search.
                </div>

            <?php else: ?>

                <div
                    class="empty-cell"
                    style="padding: 40px 20px;"
                >
                    <h3>No Announcements Yet</h3>

                    <p>
                        There are currently no published announcements
                        available for your account.
                    </p>
                </div>

            <?php endif; ?>

        </div>

        <div class="ais-table-footer">
            <span id="announcementCountLabel">
                Showing <?= $totalAnnouncements ?>
                <?= $totalAnnouncements === 1
                    ? 'announcement'
                    : 'announcements' ?>
            </span>
        </div>

    </div>

</section>

<script>
(function () {
    const searchInput = document.getElementById('announcementSearch');
    const list = document.getElementById('announcementList');
    const countLabel = document.getElementById('announcementCountLabel');
    const noResults = document.getElementById('announcementNoResults');

    if (!searchInput || !list) {
        return;
    }

    const cards = Array.from(
        list.querySelectorAll('.announcement-card')
    );

    const totalCount = cards.length;

    function applySearch() {
        const term = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach((card) => {
            const searchableText = card.dataset.search || '';

            const matches = !term ||
                searchableText.includes(term);

            card.style.display = matches ? '' : 'none';

            if (matches) {
                visibleCount++;
            }
        });

        if (noResults) {
            noResults.style.display =
                visibleCount === 0 && totalCount > 0
                    ? ''
                    : 'none';
        }

        if (countLabel) {
            const noun = visibleCount === 1
                ? 'announcement'
                : 'announcements';

            countLabel.textContent =
                `Showing ${visibleCount} of ${totalCount} ${noun}`;
        }
    }

    searchInput.addEventListener('input', applySearch);
})();
</script>
