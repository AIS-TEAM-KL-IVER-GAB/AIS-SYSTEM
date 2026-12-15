<?php
/**
 * @var array<int, array<string, mixed>>|null $notifications
 * @var int|null $unreadCount
 * @var string|null $csrfToken
 */

$notifications = isset($notifications) && is_array($notifications) ? $notifications : [];
$unreadCount = isset($unreadCount) ? (int) $unreadCount : 0;
$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$totalCount = count($notifications);
$readCount = max(0, $totalCount - $unreadCount);

// Collect unique notification types for filter dropdown
$uniqueTypes = [];
foreach ($notifications as $item) {
    $rawType = trim((string) ($item['notification_type'] ?? 'general'));
    if ($rawType === '') {
        $rawType = 'general';
    }
    $labelType = ucwords(str_replace('_', ' ', $rawType));
    $uniqueTypes[$rawType] = $labelType;
}
asort($uniqueTypes);

?>

<style>
    .nc-wrapper {
        --nc-surface: #ffffff;
        --nc-border: #e2e8f0;
        --nc-text: #0f172a;
        --nc-muted: #64748b;
        --nc-primary: #2563eb;
        --nc-primary-hover: #1d4ed8;
        max-width: 1120px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--nc-text);
        font-family: inherit;
    }

    /* Header Card */
    .nc-header-card {
        background: var(--nc-surface);
        border: 1px solid var(--nc-border);
        border-radius: 12px;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 18px;
    }

    .nc-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #2563eb;
        margin-bottom: 4px;
    }

    .nc-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--nc-text);
    }

    .nc-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--nc-muted);
    }

    .nc-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .nc-header-actions form {
        margin: 0;
    }

    .nc-unread-pill {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 999px;
        font-variant-numeric: tabular-nums;
    }

    /* Buttons */
    .nc-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 8px;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.2;
        transition: all 0.15s ease;
        white-space: nowrap;
        font-family: inherit;
    }

    .nc-btn-outline-primary {
        background: #ffffff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }

    .nc-btn-outline-primary:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }

    .nc-btn-read {
        background: #f0fdf4;
        color: #15803d;
        border-color: #bbf7d0;
    }

    .nc-btn-read:hover {
        background: #16a34a;
        color: #ffffff;
        border-color: #16a34a;
    }

    .nc-btn-delete {
        background: #fff1f2;
        color: #dc2626;
        border-color: #fecdd3;
    }

    .nc-btn-delete:hover {
        background: #dc2626;
        color: #ffffff;
        border-color: #dc2626;
    }

    /* Main Card & Toolbar */
    .nc-card {
        background: var(--nc-surface);
        border: 1px solid var(--nc-border);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .nc-toolbar {
        padding: 14px 20px;
        border-bottom: 1px solid var(--nc-border);
        background: #fcfcfd;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .nc-tabs {
        display: inline-flex;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 8px;
        gap: 2px;
    }

    .nc-tab-btn {
        background: transparent;
        border: none;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
        font-family: inherit;
    }

    .nc-tab-btn.is-active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }

    .nc-filter-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .nc-search-box {
        position: relative;
        min-width: 220px;
    }

    .nc-search-icon {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 12.5px;
        pointer-events: none;
    }

    .nc-input,
    .nc-select {
        padding: 7.5px 11px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        color: var(--nc-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
    }

    .nc-search-input {
        width: 100%;
        padding-left: 31px;
    }

    .nc-input:focus,
    .nc-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    /* Notification List Items */
    .nc-item {
        padding: 18px 22px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        transition: background-color 0.12s ease;
    }

    .nc-item:last-child {
        border-bottom: none;
    }

    .nc-item:hover {
        background: #f8fafc;
    }

    .nc-item.is-unread {
        background: #f8faff;
        border-left: 4px solid #2563eb;
        padding-left: 18px;
    }

    .nc-item-main {
        flex: 1 1 320px;
        min-width: 220px;
    }

    .nc-item-top {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 6px;
    }

    .nc-item-title {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.4;
    }

    .nc-new-badge {
        background: #2563eb;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        padding: 2px 8px;
        border-radius: 999px;
    }

    .nc-item-message {
        margin: 0 0 10px;
        font-size: 13.5px;
        line-height: 1.6;
        color: #475569;
        overflow-wrap: anywhere;
    }

    .nc-item-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 12px;
        color: var(--nc-muted);
    }

    .nc-type-pill {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        padding: 2.5px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
    }

    .nc-item-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .nc-item-actions form {
        margin: 0;
    }

    /* Empty State */
    .nc-empty {
        text-align: center;
        padding: 52px 20px;
        color: var(--nc-muted);
    }

    .nc-empty-icon {
        font-size: 32px;
        margin-bottom: 10px;
        opacity: 0.7;
    }

    .nc-empty h4 {
        margin: 0 0 6px;
        font-size: 16px;
        font-weight: 700;
        color: var(--nc-text);
    }

    .nc-empty p {
        margin: 0;
        font-size: 13.5px;
    }

    @media (max-width: 640px) {
        .nc-wrapper {
            padding: 0 12px 20px;
        }
        .nc-header-card {
            padding: 16px;
        }
        .nc-item {
            padding: 16px;
        }
        .nc-item.is-unread {
            padding-left: 12px;
        }
        .nc-search-box {
            width: 100%;
            min-width: 0;
        }
    }
</style>

<div class="nc-wrapper">

    <!-- Header Card -->
    <div class="nc-header-card">
        <div>
            <div class="nc-eyebrow">Account &amp; Alerts</div>
            <h2 class="nc-title">Notification Center</h2>
            <p class="nc-subtitle">View and manage your system alerts and activity updates.</p>
        </div>

        <div class="nc-header-actions">
            <span class="nc-unread-pill" id="ncUnreadPill">
                <?= $unreadCount ?> Unread
            </span>

            <?php if ($unreadCount > 0): ?>
                <form method="POST" action="/AIS/notifications/read-all">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape($csrfToken) ?>"
                    >
                    <button type="submit" class="nc-btn nc-btn-outline-primary">
                        Mark All as Read
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($notifications)): ?>

        <div class="nc-card">
            <div class="nc-empty">
                <div class="nc-empty-icon">&#128276;</div>
                <h4>No Notifications Yet</h4>
                <p>You have no notifications at the moment.</p>
            </div>
        </div>

    <?php else: ?>

        <div class="nc-card">

            <!-- Toolbar: Read/Unread Tabs + Type Filter + Search -->
            <div class="nc-toolbar">
                <div class="nc-tabs" role="tablist" aria-label="Filter notifications by read status">
                    <button type="button" class="nc-tab-btn is-active" data-tab="all">
                        All (<?= $totalCount ?>)
                    </button>
                    <button type="button" class="nc-tab-btn" data-tab="unread">
                        Unread (<?= $unreadCount ?>)
                    </button>
                    <button type="button" class="nc-tab-btn" data-tab="read">
                        Read (<?= $readCount ?>)
                    </button>
                </div>

                <div class="nc-filter-controls">
                    <?php if (count($uniqueTypes) > 1): ?>
                        <select id="ncTypeFilter" class="nc-select" aria-label="Filter by notification type">
                            <option value="">All Types</option>
                            <?php foreach ($uniqueTypes as $typeKey => $typeLabel): ?>
                                <option value="<?= $escape($typeKey) ?>">
                                    <?= $escape($typeLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <div class="nc-search-box">
                        <span class="nc-search-icon">&#128269;</span>
                        <input
                            type="text"
                            id="ncSearchInput"
                            class="nc-input nc-search-input"
                            placeholder="Search notifications..."
                            autocomplete="off"
                        >
                    </div>
                </div>
            </div>

            <!-- Notifications List -->
            <div id="ncList">
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $notificationId = (int) ($notification['notification_id'] ?? 0);
                    $isRead = (int) ($notification['is_read'] ?? 0) === 1;
                    $rawType = trim((string) ($notification['notification_type'] ?? 'general'));
                    $typeKey = $rawType !== '' ? strtolower($rawType) : 'general';
                    $typeLabel = ucwords(str_replace('_', ' ', $typeKey));

                    $title = trim((string) ($notification['title'] ?? 'Notification'));
                    $message = (string) ($notification['message'] ?? '');

                    $rawCreated = trim((string) ($notification['created_at'] ?? ''));
                    $createdTs = $rawCreated !== '' ? strtotime($rawCreated) : false;
                    $formattedDate = $createdTs !== false
                        ? date('M d, Y · g:i A', $createdTs)
                        : $rawCreated;

                    $searchBlob = strtolower($title . ' ' . strip_tags($message) . ' ' . $typeLabel);
                    ?>

                    <div
                        class="nc-item <?= $isRead ? '' : 'is-unread' ?>"
                        data-read-state="<?= $isRead ? 'read' : 'unread' ?>"
                        data-type="<?= $escape($typeKey) ?>"
                        data-search="<?= $escape($searchBlob) ?>"
                    >
                        <div class="nc-item-main">
                            <div class="nc-item-top">
                                <h6 class="nc-item-title">
                                    <?= $escape($title !== '' ? $title : 'Notification') ?>
                                </h6>

                                <?php if (!$isRead): ?>
                                    <span class="nc-new-badge">NEW</span>
                                <?php endif; ?>
                            </div>

                            <p class="nc-item-message">
                                <?= nl2br($escape($message)) ?>
                            </p>

                            <div class="nc-item-meta">
                                <span class="nc-type-pill">
                                    <?= $escape($typeLabel) ?>
                                </span>

                                <?php if ($formattedDate !== ''): ?>
                                    <span><?= $escape($formattedDate) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="nc-item-actions">
                            <?php if (!$isRead): ?>
                                <form method="POST" action="/AIS/notifications/read">
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= $escape($csrfToken) ?>"
                                    >
                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?= $notificationId ?>"
                                    >
                                    <button type="submit" class="nc-btn nc-btn-read">
                                        Mark as Read
                                    </button>
                                </form>
                            <?php endif; ?>

                            <form
                                method="POST"
                                action="/AIS/notifications/delete"
                                onsubmit="return confirm('Are you sure you want to delete this notification?');"
                            >
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= $escape($csrfToken) ?>"
                                >
                                <input
                                    type="hidden"
                                    name="notification_id"
                                    value="<?= $notificationId ?>"
                                >
                                <button type="submit" class="nc-btn nc-btn-delete">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div id="ncEmptyFilter" class="nc-empty" style="display: none;">
                    <h4>No Matching Notifications</h4>
                    <p>Try switching tabs, changing the type filter, or clearing your search text.</p>
                </div>
            </div>

        </div>

    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = Array.from(document.querySelectorAll('.nc-tab-btn[data-tab]'));
    const typeFilter = document.getElementById('ncTypeFilter');
    const searchInput = document.getElementById('ncSearchInput');
    const items = Array.from(document.querySelectorAll('.nc-item[data-read-state]'));
    const emptyFilter = document.getElementById('ncEmptyFilter');

    if (items.length === 0) return;

    let activeTab = 'all';

    function applyNotificationFilters() {
        const selectedType = typeFilter ? typeFilter.value : '';
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visible = 0;

        items.forEach(function (item) {
            const readState = item.getAttribute('data-read-state') || '';
            const itemType = item.getAttribute('data-type') || '';
            const haystack = item.getAttribute('data-search') || '';

            const matchesTab = activeTab === 'all' || readState === activeTab;
            const matchesType = !selectedType || itemType === selectedType;
            const matchesSearch = !query || haystack.includes(query);

            if (matchesTab && matchesType && matchesSearch) {
                item.style.display = '';
                visible++;
            } else {
                item.style.display = 'none';
            }
        });

        if (emptyFilter) {
            emptyFilter.style.display = visible === 0 ? '' : 'none';
        }
    }

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeTab = btn.getAttribute('data-tab') || 'all';
            tabButtons.forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
            });
            applyNotificationFilters();
        });
    });

    if (typeFilter) {
        typeFilter.addEventListener('change', applyNotificationFilters);
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyNotificationFilters);
    }
});
</script>