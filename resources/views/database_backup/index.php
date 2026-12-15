
<?php

$backups = is_array($backups ?? null) ? $backups : [];
$csrfToken = $csrfToken ?? '';
$status = $status ?? '';

$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$formatSize = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }

    return number_format($bytes) . ' bytes';
};

?>

<div class="page-header">
    <div>
        <h1>Database Backup Management</h1>
        <p>Create, download, and restore AIS-SYSTEM database backups.</p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Manual Database Backup</h2>
    </div>

    <div class="card-body">

        <?php if ($status === 'success'): ?>

            <div class="alert alert-success">
                Database backup completed successfully!
            </div>

        <?php elseif ($status === 'error'): ?>

            <div class="alert alert-danger">
                Database backup failed. Please check the application error log.
            </div>

        <?php elseif ($status === 'restore_success'): ?>

            <div class="alert alert-success">
                Database restore completed successfully.
            </div>

        <?php elseif ($status === 'restore_error'): ?>

            <div class="alert alert-danger">
                Database restore failed. Please check the application error log.
            </div>

        <?php elseif ($status === 'restore_error_recovered'): ?>

            <div class="alert alert-warning">
                Database restoration failed, but the original database was
                successfully recovered using the safety backup.
            </div>

        <?php elseif ($status === 'restore_error_critical'): ?>

            <div class="alert alert-danger">
                CRITICAL ERROR: Database restoration and automatic rollback
                both failed. Immediate database recovery is required.
                Check the application error log and safety backup.
            </div>

        <?php endif; ?>

        <p>
            Create a new backup of the current AIS database.
        </p>

        <form
            method="POST"
            action="/AIS/database-backup/create"
            onsubmit="return confirm('Are you sure you want to create a new database backup?');"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= $e($csrfToken) ?>"
            >

            <button type="submit" class="btn btn-primary">
                Create Database Backup
            </button>
        </form>

    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Backup History</h2>
    </div>

    <div class="card-body">

        <?php if (empty($backups)): ?>

            <p>No database backups are currently available.</p>

        <?php else: ?>

            <div class="table-responsive">
                <table class="table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Backup Filename</th>
                            <th>File Size</th>
                            <th>Date Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($backups as $index => $backup): ?>

                            <?php
                            $filename = (string) ($backup['filename'] ?? '');
                            ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td><?= $e($filename) ?></td>

                                <td>
                                    <?= $e(
                                        $formatSize(
                                            (int) ($backup['size'] ?? 0)
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= $e(
                                        !empty($backup['created_at'])
                                            ? date(
                                                'M d, Y h:i:s A',
                                                (int) $backup['created_at']
                                            )
                                            : 'Unknown'
                                    ) ?>
                                </td>

                                <td>
                                    <div style="display:flex; gap:8px; flex-wrap:wrap;">

                                        <a
                                            href="/AIS/database-backup/download?file=<?= rawurlencode($filename) ?>"
                                            class="btn btn-primary btn-sm"
                                        >
                                            Download
                                        </a>

                                        <form
                                            method="POST"
                                            action="/AIS/database-backup/restore"
                                            onsubmit="return confirm('WARNING: This will replace the current database with the selected backup. The system will create and verify a safety backup first. Are you sure you want to continue?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $e($csrfToken) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="backup_file"
                                                value="<?= $e($filename) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-danger btn-sm"
                                            >
                                                Restore
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

        <?php endif; ?>

    </div>
</div>

<div class="card">
    <div class="card-body">
        <h3>Important Notice</h3>

        <p>
            Restoring a database backup will replace the current database
            contents with the contents of the selected backup.
        </p>

        <p>
            The system will automatically create and verify a safety backup
            before starting the restoration process.
        </p>

        <p>
            If restoration fails, the system will attempt to recover the
            original database using the safety backup.
        </p>

        <p>
            Make sure you have selected the correct backup file before proceeding.
        </p>
    </div>
</div>
