
<?php

class DatabaseBackupController extends \BaseController
{
    private string $backupDirectory;
    private string $backupScript;

    public function __construct()
    {
        \AuthMiddleware::handle();

        $this->backupDirectory =
            BASE_PATH . DIRECTORY_SEPARATOR .
            'storage' . DIRECTORY_SEPARATOR .
            'backups';

        $this->backupScript =
            BASE_PATH . DIRECTORY_SEPARATOR .
            'scripts' . DIRECTORY_SEPARATOR .
            'database_backup.php';
    }

    /**
     * Validate backup filename.
     *
     * Supports:
     * ais_db_2026-12-08_02-26-08.sql
     * ais_db_2026-12-08_03-55-40_1491ba75.sql
     */
    private function isValidBackupFilename(string $filename): bool
    {
        return (bool) preg_match(
            '/\Aais_db_[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{2}-[0-9]{2}-[0-9]{2}(?:_[a-f0-9]{8})?\.sql\z/',
            $filename
        );
    }

    private function getCsrfToken(): string
    {
        $token = $_SESSION['database_backup_csrf_token'] ?? null;

        if (
            !is_string($token) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $token)
        ) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['database_backup_csrf_token'] = $token;
        }

        return $token;
    }

    private function validateCsrfToken(): bool
    {
        $sessionToken =
            $_SESSION['database_backup_csrf_token'] ?? null;

        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($sessionToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $sessionToken) ||
            !is_string($submittedToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $submittedToken)
        ) {
            return false;
        }

        return hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Execute a command without using a shell.
     */
    private function runCommand(
        array $command,
        ?string $inputFile = null
    ): array {
        $stdoutFile = tempnam(sys_get_temp_dir(), 'ais_out_');
        $stderrFile = tempnam(sys_get_temp_dir(), 'ais_err_');

        if ($stdoutFile === false || $stderrFile === false) {
            if (is_string($stdoutFile) && is_file($stdoutFile)) {
                @unlink($stdoutFile);
            }

            if (is_string($stderrFile) && is_file($stderrFile)) {
                @unlink($stderrFile);
            }

            throw new RuntimeException(
                'Unable to create temporary process files.'
            );
        }

        $process = null;
        $pipes = [];

        try {
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['file', $stdoutFile, 'w'],
                2 => ['file', $stderrFile, 'w']
            ];

            $environment = getenv();

            if (!is_array($environment)) {
                $environment = [];
            }

            if (defined('DB_PASS') && DB_PASS !== '') {
                $environment['MYSQL_PWD'] = DB_PASS;
            }

            $process = proc_open(
                $command,
                $descriptors,
                $pipes,
                BASE_PATH,
                $environment
            );

            if (!is_resource($process)) {
                throw new RuntimeException(
                    'Unable to start command process.'
                );
            }

            if ($inputFile !== null) {
                $input = fopen($inputFile, 'rb');

                if ($input === false) {
                    throw new RuntimeException(
                        'Unable to read backup file.'
                    );
                }

                try {
                    $copied = stream_copy_to_stream(
                        $input,
                        $pipes[0]
                    );

                    if ($copied === false) {
                        throw new RuntimeException(
                            'Unable to send backup data.'
                        );
                    }
                } finally {
                    fclose($input);
                }
            }

            fclose($pipes[0]);
            $pipes = [];

            $exitCode = proc_close($process);
            $process = null;

            $stdout = file_get_contents($stdoutFile);
            $stderr = file_get_contents($stderrFile);

            return [
                'exit_code' => $exitCode,
                'stdout' => $stdout === false ? '' : $stdout,
                'stderr' => $stderr === false ? '' : $stderr
            ];

        } finally {
            if (isset($pipes[0]) && is_resource($pipes[0])) {
                fclose($pipes[0]);
            }

            if (is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }

            if (is_file($stdoutFile)) {
                @unlink($stdoutFile);
            }

            if (is_file($stderrFile)) {
                @unlink($stderrFile);
            }
        }
    }

    /**
     * Validate an AIS SQL backup file.
     */
    private function isValidBackup(string $filePath): bool
    {
        if (
            !is_file($filePath) ||
            !is_readable($filePath) ||
            filesize($filePath) === 0
        ) {
            return false;
        }

        $handle = fopen($filePath, 'rb');

        if ($handle === false) {
            return false;
        }

        try {
            $header = fread($handle, 8192);

            if (
                !is_string($header) ||
                (
                    strpos($header, 'MariaDB dump') === false &&
                    strpos($header, 'MySQL dump') === false
                )
            ) {
                return false;
            }

            $size = filesize($filePath);

            if ($size === false) {
                return false;
            }

            $tailLength = min(8192, $size);

            if (fseek($handle, -$tailLength, SEEK_END) !== 0) {
                return false;
            }

            $footer = stream_get_contents($handle);

            return is_string($footer) &&
                strpos($footer, '-- Dump completed on') !== false;

        } finally {
            fclose($handle);
        }
    }

    /**
     * Display backup history.
     */
    public function index(): void
    {
        try {
            if (!is_dir($this->backupDirectory)) {
                if (
                    !mkdir($this->backupDirectory, 0700, true) &&
                    !is_dir($this->backupDirectory)
                ) {
                    throw new RuntimeException(
                        'Unable to access backup directory.'
                    );
                }
            }

            $files = glob(
                $this->backupDirectory .
                DIRECTORY_SEPARATOR .
                'ais_db_*.sql'
            );

            if (!is_array($files)) {
                $files = [];
            }

            $backups = [];

            foreach ($files as $file) {
                if (!is_file($file)) {
                    continue;
                }

                $backups[] = [
                    'filename' => basename($file),
                    'size' => filesize($file),
                    'created_at' => filemtime($file)
                ];
            }

            usort(
                $backups,
                fn($a, $b) => $b['created_at'] <=> $a['created_at']
            );

            $this->view('database_backup.index', [
                'backups' => $backups,
                'csrfToken' => $this->getCsrfToken(),
                'status' => $_GET['status'] ?? ''
            ]);

        } catch (Throwable $e) {
            error_log(
                'Database backup index error: ' . $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to load database backup history.');
        }
    }

    /**
     * Create a manual database backup.
     */
    public function create(): void
    {
        if (!$this->validateCsrfToken()) {
            http_response_code(419);
            exit('Invalid security token. Please refresh the page.');
        }

        try {
            if (!is_file($this->backupScript)) {
                throw new RuntimeException(
                    'Database backup script not found.'
                );
            }

            $result = $this->runCommand([
                PHP_BINARY,
                $this->backupScript
            ]);

            if ($result['exit_code'] !== 0) {
                error_log(
                    'Database backup failed: ' . $result['stderr']
                );

                throw new RuntimeException(
                    'Database backup failed.'
                );
            }

            header(
                'Location: /AIS/database-backup?status=success'
            );
            exit;

        } catch (Throwable $e) {
            error_log(
                'Manual database backup error: ' . $e->getMessage()
            );

            header(
                'Location: /AIS/database-backup?status=error'
            );
            exit;
        }
    }

    /**
     * Download an existing backup.
     */
    public function download(): void
    {
        $filename = $_GET['file'] ?? '';

        if (
            !is_string($filename) ||
            !$this->isValidBackupFilename($filename)
        ) {
            http_response_code(404);
            exit('Backup file not found.');
        }

        $backupDirectory = realpath($this->backupDirectory);

        if ($backupDirectory === false) {
            http_response_code(404);
            exit('Backup directory not found.');
        }

        $filePath = realpath(
            $backupDirectory . DIRECTORY_SEPARATOR . $filename
        );

        if (
            $filePath === false ||
            dirname($filePath) !== $backupDirectory ||
            !is_file($filePath) ||
            !is_readable($filePath)
        ) {
            http_response_code(404);
            exit('Backup file not found.');
        }

        header('Content-Type: application/sql');

        header(
            'Content-Disposition: attachment; filename="' .
            basename($filename) . '"'
        );

        header('Content-Length: ' . filesize($filePath));
        header('X-Content-Type-Options: nosniff');

        readfile($filePath);
        exit;
    }

    /**
     * Restore a selected database backup.
     *
     * Creates and verifies a safety backup first.
     * Attempts automatic rollback if restoration fails.
     */
    public function restore(): void
    {
        if (!$this->validateCsrfToken()) {
            http_response_code(419);
            exit('Invalid security token. Please refresh the page.');
        }

        $filename = $_POST['backup_file'] ?? '';

        if (
            !is_string($filename) ||
            !$this->isValidBackupFilename($filename)
        ) {
            header(
                'Location: /AIS/database-backup?status=restore_error'
            );
            exit;
        }

        try {
            require_once BASE_PATH . '/config/config.php';

            $backupDirectory = realpath($this->backupDirectory);

            if ($backupDirectory === false) {
                throw new RuntimeException(
                    'Backup directory not found.'
                );
            }

            $backupFile = realpath(
                $backupDirectory . DIRECTORY_SEPARATOR . $filename
            );

            if (
                $backupFile === false ||
                dirname($backupFile) !== $backupDirectory ||
                !$this->isValidBackup($backupFile)
            ) {
                throw new RuntimeException(
                    'Invalid backup file.'
                );
            }

            // STEP 1: Create a safety backup of the current database.
            if (!is_file($this->backupScript)) {
                throw new RuntimeException(
                    'Backup script not found.'
                );
            }

            $safetyResult = $this->runCommand([
                PHP_BINARY,
                $this->backupScript
            ]);

            if ($safetyResult['exit_code'] !== 0) {
                error_log(
                    'Safety backup failed: ' . $safetyResult['stderr']
                );

                throw new RuntimeException(
                    'Safety backup failed. Restore was cancelled.'
                );
            }

            if (
                !preg_match(
                    '/Backup file:\s*(ais_db_[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{2}-[0-9]{2}-[0-9]{2}(?:_[a-f0-9]{8})?\.sql)/',
                    $safetyResult['stdout'],
                    $matches
                )
            ) {
                throw new RuntimeException(
                    'Unable to verify the safety backup.'
                );
            }

            $safetyFile = $backupDirectory .
                DIRECTORY_SEPARATOR . $matches[1];

            if (!$this->isValidBackup($safetyFile)) {
                throw new RuntimeException(
                    'Safety backup verification failed. Restore was cancelled.'
                );
            }

            // STEP 2: Locate the MariaDB/MySQL command-line client.
            $mysql = 'C:\\xampp\\mysql\\bin\\mysql.exe';

            if (!is_file($mysql)) {
                throw new RuntimeException(
                    'mysql.exe not found.'
                );
            }

            $mysqlCommand = [
                $mysql,
                '--host=' . DB_HOST,
                '--user=' . DB_USER,
                '--default-character-set=' . DB_CHARSET,
                DB_NAME
            ];

            // STEP 3: Attempt the selected database restoration.
            $restoreResult = $this->runCommand(
                $mysqlCommand,
                $backupFile
            );

            if ($restoreResult['exit_code'] !== 0) {

                error_log(
                    'Database restore failed. Safety backup: ' .
                    basename($safetyFile) .
                    '. Error: ' . $restoreResult['stderr']
                );

                // STEP 4: Attempt to recover the original database.
                $rollbackResult = $this->runCommand(
                    $mysqlCommand,
                    $safetyFile
                );

                if ($rollbackResult['exit_code'] === 0) {

                    error_log(
                        'Database rollback completed successfully. ' .
                        'Safety backup: ' . basename($safetyFile)
                    );

                    header(
                        'Location: /AIS/database-backup?status=restore_error_recovered'
                    );
                    exit;
                }

                // Rollback also failed. Record a critical error.
                error_log(
                    'CRITICAL: Database rollback failed. Safety backup: ' .
                    basename($safetyFile) .
                    '. Rollback error: ' . $rollbackResult['stderr']
                );

                header(
                    'Location: /AIS/database-backup?status=restore_error_critical'
                );
                exit;
            }

            // STEP 5: Restoration completed successfully.
            error_log(
                'Database restore completed. Source: ' .
                $filename .
                '. Safety backup: ' .
                basename($safetyFile)
            );

            header(
                'Location: /AIS/database-backup?status=restore_success'
            );
            exit;

        } catch (Throwable $e) {
            error_log(
                'Database restore error: ' . $e->getMessage()
            );

            header(
                'Location: /AIS/database-backup?status=restore_error'
            );
            exit;
        }
    }
}
