
<?php

class ClassroomAttachmentController
{
    private PDO $db;

    private const ROLE_FACULTY = 4;
    private const ROLE_STUDENT = 5;
    private const MAX_FILE_SIZE = 5242880; // 5 MB

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    private function currentUser(array $allowedRoles): int
    {
        \AuthMiddleware::handle();

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $userId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $roleId = filter_var(
            $_SESSION['role_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !$userId ||
            !$roleId ||
            !in_array((int) $roleId, $allowedRoles, true)
        ) {
            http_response_code(403);
            exit('You are not authorized to access this file.');
        }

        return (int) $userId;
    }

    private function requirePostRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $token = $_POST['csrf_token'] ?? null;

        if (
            !is_string($token) ||
            !\Csrf::validate($token)
        ) {
            http_response_code(419);
            exit('Invalid or expired security token.');
        }
    }

    private function positiveInt(mixed $value): int|false
    {
        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($number === false || $number <= 0) {
            return false;
        }

        return (int) $number;
    }

    private function redirectToClassroom(
        int $scheduleId,
        string $result
    ): never {
        header(
            'Location: /classroom/show?id=' .
            $scheduleId . '&' . $result
        );
        exit;
    }

    private function facultyOwnsActivity(
        int $activityId,
        int $facultyUserId
    ): ?array {
        $stmt = $this->db->prepare("
            SELECT
                ca.activity_id,
                ca.schedule_id,
                ca.attachment_stored_name
            FROM classroom_activities ca
            INNER JOIN class_schedules cs
                ON cs.schedule_id = ca.schedule_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE ca.activity_id = ?
              AND f.user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $activityId,
            $facultyUserId
        ]);

        $activity = $stmt->fetch(PDO::FETCH_ASSOC);

        return $activity ?: null;
    }

    private function studentCanAccessActivity(
        int $activityId,
        int $studentUserId
    ): ?array {
        $stmt = $this->db->prepare("
            SELECT
                ca.activity_id,
                ca.schedule_id,
                ca.activity_status,
                ca.available_from,
                ca.attachment_stored_name
            FROM classroom_activities ca
            INNER JOIN class_schedules cs
                ON cs.schedule_id = ca.schedule_id
            INNER JOIN students st
                ON st.user_id = ?
            INNER JOIN enrollments e
                ON e.student_id = st.student_id
               AND e.section_id = cs.section_id
               AND e.enrollment_status = 'approved'
            INNER JOIN enrollment_details ed
                ON ed.enrollment_id = e.enrollment_id
               AND ed.subject_id = cs.subject_id
            WHERE ca.activity_id = ?
              AND ca.activity_status = 'published'
              AND (
                  ca.available_from IS NULL
                  OR ca.available_from <= NOW()
              )
            LIMIT 1
        ");

        $stmt->execute([
            $studentUserId,
            $activityId
        ]);

        $activity = $stmt->fetch(PDO::FETCH_ASSOC);

        return $activity ?: null;
    }

    private function safeStoredPath(
        string $directory,
        string $storedFilename,
        array $allowedExtensions
    ): ?string {
        $pattern = '/\A[a-f0-9]{48}\.(' .
            implode('|', $allowedExtensions) .
            ')\z/D';

        if (!preg_match($pattern, $storedFilename)) {
            return null;
        }

        $realDirectory = realpath($directory);

        if ($realDirectory === false || !is_dir($realDirectory)) {
            return null;
        }

        $path = $realDirectory . DIRECTORY_SEPARATOR . $storedFilename;
        $realPath = realpath($path);

        if (
            $realPath === false ||
            !is_file($realPath) ||
            !str_starts_with(
                $realPath,
                $realDirectory . DIRECTORY_SEPARATOR
            )
        ) {
            return null;
        }

        return $realPath;
    }

    /**
     * Upload or replace the PDF instructions of an activity.
     */
    public function uploadActivityPdf(): void
    {
        $userId = $this->currentUser([
            self::ROLE_FACULTY
        ]);

        $this->requirePostRequest();

        $activityId = $this->positiveInt(
            $_POST['activity_id'] ?? null
        );

        if ($activityId === false) {
            http_response_code(422);
            exit('Invalid activity.');
        }

        $activity = $this->facultyOwnsActivity(
            $activityId,
            $userId
        );

        if (!$activity) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $scheduleId = (int) $activity['schedule_id'];

        if (
            !isset($_FILES['activity_pdf']) ||
            !is_array($_FILES['activity_pdf'])
        ) {
            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_required'
            );
        }

        $file = $_FILES['activity_pdf'];

        if (
            ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
            !isset($file['tmp_name'], $file['name'])
        ) {
            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_upload_failed'
            );
        }

        if (
            !is_uploaded_file($file['tmp_name']) ||
            !isset($file['size']) ||
            !is_numeric($file['size'])
        ) {
            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_invalid'
            );
        }

        $fileSize = filesize($file['tmp_name']);

        if (
            $fileSize === false ||
            $fileSize <= 0 ||
            $fileSize > self::MAX_FILE_SIZE
        ) {
            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_size'
            );
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $handle = fopen($file['tmp_name'], 'rb');
        $signature = $handle !== false
            ? fread($handle, 5)
            : false;

        if ($handle !== false) {
            fclose($handle);
        }

        if (
            $mimeType !== 'application/pdf' ||
            $signature !== '%PDF-'
        ) {
            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_type'
            );
        }

        $originalFilename = basename(
            str_replace('\\', '/', (string) $file['name'])
        );

        $originalFilename = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '',
            $originalFilename
        );

        $originalFilename = trim($originalFilename);

        if ($originalFilename === '') {
            $originalFilename = 'activity-instructions.pdf';
        }

        $originalFilename = function_exists('mb_substr')
            ? mb_substr($originalFilename, 0, 255, 'UTF-8')
            : substr($originalFilename, 0, 255);

        $directory = BASE_PATH . '/storage/app/classroom_activities';

        if (
            !is_dir($directory) &&
            !mkdir($directory, 0700, true) &&
            !is_dir($directory)
        ) {
            error_log('Classroom activity storage directory creation failed.');

            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_storage'
            );
        }

        @chmod($directory, 0700);

        if (!is_writable($directory)) {
            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_storage'
            );
        }

        try {
            $storedFilename = bin2hex(random_bytes(24)) . '.pdf';
        } catch (Throwable $e) {
            error_log('Activity PDF filename generation failed: ' . $e->getMessage());

            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_storage'
            );
        }

        $destination = $directory . DIRECTORY_SEPARATOR . $storedFilename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_upload_failed'
            );
        }

        @chmod($destination, 0600);

        try {
            $stmt = $this->db->prepare("
                UPDATE classroom_activities
                SET
                    attachment_original_name = ?,
                    attachment_stored_name = ?,
                    attachment_mime_type = ?,
                    attachment_file_size = ?
                WHERE activity_id = ?
            ");

            $success = $stmt->execute([
                $originalFilename,
                $storedFilename,
                'application/pdf',
                (int) $fileSize,
                $activityId
            ]);

            if (!$success) {
                throw new RuntimeException(
                    'Unable to save activity attachment metadata.'
                );
            }

            $oldFilename = $activity['attachment_stored_name'] ?? null;

            if (
                is_string($oldFilename) &&
                $oldFilename !== '' &&
                $oldFilename !== $storedFilename
            ) {
                $oldPath = $this->safeStoredPath(
                    $directory,
                    $oldFilename,
                    ['pdf']
                );

                if ($oldPath !== null) {
                    @unlink($oldPath);
                }
            }
        } catch (Throwable $e) {
            @unlink($destination);

            error_log(
                'Activity PDF database update failed: ' .
                $e->getMessage()
            );

            $this->redirectToClassroom(
                $scheduleId,
                'error=activity_pdf_save_failed'
            );
        }

        $this->redirectToClassroom(
            $scheduleId,
            'success=activity_pdf_uploaded'
        );
    }

    /**
     * Preview or download an activity instruction PDF.
     */
    public function downloadActivityPdf(): void
    {
        $userId = $this->currentUser([
            self::ROLE_FACULTY,
            self::ROLE_STUDENT
        ]);

        $activityId = $this->positiveInt(
            $_GET['id'] ?? null
        );

        if ($activityId === false) {
            http_response_code(404);
            exit('Activity file not found.');
        }

        $roleId = (int) $_SESSION['role_id'];

        if ($roleId === self::ROLE_FACULTY) {
            $activity = $this->facultyOwnsActivity(
                $activityId,
                $userId
            );
        } else {
            $activity = $this->studentCanAccessActivity(
                $activityId,
                $userId
            );
        }

        if (
            !$activity ||
            empty($activity['attachment_stored_name'])
        ) {
            http_response_code(404);
            exit('Activity file not found.');
        }

        $stmt = $this->db->prepare("
            SELECT
                attachment_original_name,
                attachment_stored_name,
                attachment_mime_type,
                attachment_file_size
            FROM classroom_activities
            WHERE activity_id = ?
            LIMIT 1
        ");

        $stmt->execute([$activityId]);

        $metadata = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$metadata ||
            $metadata['attachment_mime_type'] !== 'application/pdf'
        ) {
            http_response_code(404);
            exit('Activity PDF not found.');
        }

        $directory = BASE_PATH . '/storage/app/classroom_activities';

        $path = $this->safeStoredPath(
            $directory,
            (string) $metadata['attachment_stored_name'],
            ['pdf']
        );

        if ($path === null) {
            http_response_code(404);
            exit('Activity PDF file is unavailable.');
        }

        $this->sendFile(
            $path,
            (string) ($metadata['attachment_original_name'] ?? 'activity.pdf'),
            'application/pdf'
        );
    }

    /**
     * Preview or download a student's submission file.
     * Faculty access is restricted to their own classroom.
     */
    public function downloadSubmissionFile(): void
    {
        $userId = $this->currentUser([
            self::ROLE_FACULTY
        ]);

        $submissionId = $this->positiveInt(
            $_GET['id'] ?? null
        );

        if ($submissionId === false) {
            http_response_code(404);
            exit('Submission file not found.');
        }

        $stmt = $this->db->prepare("
            SELECT
                csu.original_filename,
                csu.stored_filename,
                csu.mime_type,
                csu.file_size
            FROM classroom_submissions csu
            INNER JOIN classroom_activities ca
                ON ca.activity_id = csu.activity_id
            INNER JOIN class_schedules cs
                ON cs.schedule_id = ca.schedule_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE csu.submission_id = ?
              AND f.user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $submissionId,
            $userId
        ]);

        $submission = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$submission ||
            empty($submission['stored_filename'])
        ) {
            http_response_code(404);
            exit('Submission file not found.');
        }

        $allowedMimeTypes = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png'
        ];

        $mimeType = (string) ($submission['mime_type'] ?? '');

        if (!isset($allowedMimeTypes[$mimeType])) {
            http_response_code(415);
            exit('Unsupported submission file type.');
        }

        $directory = BASE_PATH . '/storage/app/classroom_submissions';

        $path = $this->safeStoredPath(
            $directory,
            (string) $submission['stored_filename'],
            [$allowedMimeTypes[$mimeType]]
        );

        if ($path === null) {
            http_response_code(404);
            exit('Submission file is unavailable.');
        }

        $this->sendFile(
            $path,
            (string) ($submission['original_filename'] ?? 'submission'),
            $mimeType
        );
    }

    /**
     * Send a validated private file to the browser.
     */
    private function sendFile(
        string $path,
        string $originalFilename,
        string $mimeType
    ): never {
        $fileSize = filesize($path);

        if ($fileSize === false) {
            http_response_code(404);
            exit('File is unavailable.');
        }

        $filename = basename(
            str_replace('\\', '/', $originalFilename)
        );

        $filename = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '',
            $filename
        );

        if ($filename === '') {
            $filename = 'download';
        }

        $disposition = (
            isset($_GET['view']) &&
            $_GET['view'] === '1' &&
            $mimeType === 'application/pdf'
        ) ? 'inline' : 'attachment';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . $fileSize);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Pragma: no-cache');

        header(
            $disposition .
            '; filename="download"; filename*=UTF-8\'\'' .
            rawurlencode($filename)
        );

        readfile($path);
        exit;
    }
}
