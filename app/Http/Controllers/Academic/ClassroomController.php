
<?php

class ClassroomController extends \BaseController
{
    private \Classroom $classroom;

    private const ROLE_FACULTY = 4;
    private const ROLE_STUDENT = 5;

    public function __construct()
    {
        $this->classroom = new \Classroom();
    }

    private function requireUser(array $allowedRoles): int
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
            !in_array($roleId, $allowedRoles, true)
        ) {
            http_response_code(403);
            exit('You are not authorized to access this page.');
        }

        return (int) $userId;
    }

    private function requireFaculty(): int
    {
        return $this->requireUser([
            self::ROLE_FACULTY
        ]);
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

    private function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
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
            exit('Invalid or expired security token. Please try again.');
        }
    }

    private function classroomRedirect(int $scheduleId): never
    {
        $this->redirect(
            '/classroom/show?id=' . $scheduleId
        );
    }

    /**
     * Display the classroom list.
     */
    public function index(): void
    {
        $userId = $this->requireUser([
            self::ROLE_FACULTY,
            self::ROLE_STUDENT
        ]);

        $roleId = (int) $_SESSION['role_id'];

        if ($roleId === self::ROLE_FACULTY) {
            $classes = $this->classroom->getFacultyClasses(
                $userId
            );

            $this->view('classroom/index', [
                'classes' => $classes,
                'userRole' => 'faculty',
                'pageTitle' => 'My Classes'
            ]);

            return;
        }

        $classes = $this->classroom->getStudentClasses(
            $userId
        );

        $this->view('classroom/index', [
            'classes' => $classes,
            'userRole' => 'student',
            'pageTitle' => 'My Classes'
        ]);
    }

    /**
     * Display one classroom and its contents.
     */
    public function show(): void
    {
        $userId = $this->requireUser([
            self::ROLE_FACULTY,
            self::ROLE_STUDENT
        ]);

        $scheduleId = $this->positiveInt(
            $_GET['id'] ?? null
        );

        if ($scheduleId === false) {
            http_response_code(404);
            exit('Classroom not found.');
        }

        $roleId = (int) $_SESSION['role_id'];

        if ($roleId === self::ROLE_FACULTY) {
            $hasAccess = $this->classroom->facultyOwnsClassroom(
                $scheduleId,
                $userId
            );
        } else {
            $hasAccess = $this->classroom->studentHasClassroomAccess(
                $scheduleId,
                $userId
            );
        }

        if (!$hasAccess) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $classroom = $this->classroom->findClassroom(
            $scheduleId
        );

        if (!$classroom) {
            http_response_code(404);
            exit('Classroom not found.');
        }

        $posts = $this->classroom->getPosts($scheduleId);

        $activities = $roleId === self::ROLE_FACULTY
            ? $this->classroom->getActivities($scheduleId)
            : $this->classroom->getStudentActivities(
                $scheduleId,
                $userId
            );

        $resources = $this->classroom->getResources($scheduleId);

        $messages = $this->classroom->getMessages(
            $scheduleId,
            $userId
        );

        $unreadMessageCount = $this->classroom->getUnreadMessageCount(
            $scheduleId,
            $userId
        );

        $this->view('classroom/show', [
            'classroom' => $classroom,
            'posts' => $posts,
            'activities' => $activities,
            'resources' => $resources,
            'messages' => $messages,
            'unreadMessageCount' => $unreadMessageCount,
            'userRole' => $roleId === self::ROLE_FACULTY
                ? 'faculty'
                : 'student',
            'currentUserId' => $userId,
            'csrfToken' => \Csrf::token(),
            'pageTitle' => 'Virtual Classroom'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ANNOUNCEMENTS AND DISCUSSIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Create a classroom announcement or discussion.
     */
    public function createPost(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $scheduleId = $this->positiveInt(
            $_POST['schedule_id'] ?? null
        );

        if ($scheduleId === false) {
            http_response_code(422);
            exit('Invalid classroom.');
        }

        if (
            !$this->classroom->facultyOwnsClassroom(
                $scheduleId,
                $userId
            )
        ) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        $postType = $_POST['post_type'] ?? 'announcement';

        if (
            $title === '' ||
            $content === '' ||
            !in_array(
                $postType,
                ['announcement', 'discussion'],
                true
            )
        ) {
            $this->redirect(
                '/classroom/show?id=' . $scheduleId . '&error=invalid_post'
            );
        }

        $postId = $this->classroom->createPost([
            'schedule_id' => $scheduleId,
            'author_user_id' => $userId,
            'post_type' => $postType,
            'title' => $title,
            'content' => $content
        ]);

        if ($postId === false) {
            $this->redirect(
                '/classroom/show?id=' . $scheduleId . '&error=post_failed'
            );
        }

        $this->redirect(
            '/classroom/show?id=' . $scheduleId . '&success=post_created'
        );
    }

    /**
     * Update a post created by the currently logged-in faculty member.
     */
    public function updatePost(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $postId = $this->positiveInt(
            $_POST['post_id'] ?? null
        );

        if ($postId === false) {
            http_response_code(404);
            exit('Post not found.');
        }

        $post = $this->classroom->findPost($postId);

        if (!$post) {
            http_response_code(404);
            exit('Post not found.');
        }

        $scheduleId = (int) $post['schedule_id'];

        if (
            !$this->classroom->facultyOwnsClassroom(
                $scheduleId,
                $userId
            )
        ) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($title === '' || $content === '') {
            $this->classroomRedirect($scheduleId);
        }

        $updated = $this->classroom->updatePost(
            $postId,
            $userId,
            $title,
            $content
        );

        $this->redirect(
            '/classroom/show?id=' . $scheduleId .
            ($updated ? '&success=post_updated' : '&error=post_update_failed')
        );
    }

    /**
     * Pin or unpin a post created by the current faculty member.
     */
    public function togglePostPin(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $postId = $this->positiveInt(
            $_POST['post_id'] ?? null
        );

        if ($postId === false) {
            http_response_code(404);
            exit('Post not found.');
        }

        $post = $this->classroom->findPost($postId);

        if (!$post) {
            http_response_code(404);
            exit('Post not found.');
        }

        $scheduleId = (int) $post['schedule_id'];

        if (
            !$this->classroom->facultyOwnsClassroom(
                $scheduleId,
                $userId
            )
        ) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $newPinnedState = (int) $post['is_pinned'] !== 1;

        $updated = $this->classroom->setPostPinned(
            $postId,
            $userId,
            $newPinnedState
        );

        $this->redirect(
            '/classroom/show?id=' . $scheduleId .
            ($updated ? '&success=post_pin_updated' : '&error=post_pin_failed')
        );
    }

    /**
     * Delete a post created by the current faculty member.
     */
    public function deletePost(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $postId = $this->positiveInt(
            $_POST['post_id'] ?? null
        );

        if ($postId === false) {
            http_response_code(404);
            exit('Post not found.');
        }

        $post = $this->classroom->findPost($postId);

        if (!$post) {
            http_response_code(404);
            exit('Post not found.');
        }

        $scheduleId = (int) $post['schedule_id'];

        if (
            !$this->classroom->facultyOwnsClassroom(
                $scheduleId,
                $userId
            )
        ) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $deleted = $this->classroom->deletePost(
            $postId,
            $userId
        );

        $this->redirect(
            '/classroom/show?id=' . $scheduleId .
            ($deleted ? '&success=post_deleted' : '&error=post_delete_failed')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CLASSROOM ACTIVITIES
    |--------------------------------------------------------------------------
    */

    /**
     * Create an activity for a classroom.
     */
    public function createActivity(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $scheduleId = $this->positiveInt(
            $_POST['schedule_id'] ?? null
        );

        if ($scheduleId === false) {
            http_response_code(422);
            exit('Invalid classroom.');
        }

        if (!$this->classroom->facultyOwnsClassroom($scheduleId, $userId)) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $title = trim($_POST['title'] ?? '');
        $activityType = $_POST['activity_type'] ?? 'assignment';
        $activityStatus = $_POST['activity_status'] ?? 'draft';

        if (
            $title === '' ||
            !in_array($activityType, ['assignment', 'quiz', 'project', 'other'], true) ||
            !in_array($activityStatus, ['draft', 'published'], true)
        ) {
            $this->redirect(
                '/classroom/show?id=' . $scheduleId . '&error=invalid_activity'
            );
        }

        $activityId = $this->classroom->createActivity([
            'schedule_id' => $scheduleId,
            'created_by' => $userId,
            'title' => $title,
            'description' => $_POST['description'] ?? '',
            'activity_type' => $activityType,
            'total_points' => $_POST['total_points'] ?? null,
            'available_from' => $_POST['available_from'] ?? null,
            'due_at' => $_POST['due_at'] ?? null,
            'allow_late_submission' => isset($_POST['allow_late_submission']),
            'activity_status' => $activityStatus
        ]);

        $this->redirect(
            '/classroom/show?id=' . $scheduleId .
            ($activityId !== false
                ? '&success=activity_created'
                : '&error=activity_create_failed')
        );
    }

    /**
     * Update an existing activity.
     */
    public function updateActivity(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $activityId = $this->positiveInt(
            $_POST['activity_id'] ?? null
        );

        if ($activityId === false) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $activity = $this->classroom->findActivity($activityId);

        if (!$activity) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $scheduleId = (int) $activity['schedule_id'];

        if (!$this->classroom->facultyOwnsClassroom($scheduleId, $userId)) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $updated = $this->classroom->updateActivity(
            $activityId,
            $userId,
            [
                'title' => $_POST['title'] ?? '',
                'description' => $_POST['description'] ?? '',
                'activity_type' => $_POST['activity_type'] ?? 'assignment',
                'total_points' => $_POST['total_points'] ?? null,
                'available_from' => $_POST['available_from'] ?? null,
                'due_at' => $_POST['due_at'] ?? null,
                'allow_late_submission' => isset($_POST['allow_late_submission'])
            ]
        );

        $this->redirect(
            '/classroom/show?id=' . $scheduleId .
            ($updated
                ? '&success=activity_updated'
                : '&error=activity_update_failed')
        );
    }

    /**
     * Change an activity's status.
     */
    public function toggleActivityStatus(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $activityId = $this->positiveInt(
            $_POST['activity_id'] ?? null
        );

        $status = $_POST['activity_status'] ?? '';

        if ($activityId === false) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $activity = $this->classroom->findActivity($activityId);

        if (!$activity) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $scheduleId = (int) $activity['schedule_id'];

        if (!$this->classroom->facultyOwnsClassroom($scheduleId, $userId)) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        if (!in_array($status, ['draft', 'published', 'closed'], true)) {
            $this->redirect(
                '/classroom/show?id=' . $scheduleId . '&error=invalid_activity_status'
            );
        }

        $updated = $this->classroom->setActivityStatus(
            $activityId,
            $userId,
            $status
        );

        $this->redirect(
            '/classroom/show?id=' . $scheduleId .
            ($updated
                ? '&success=activity_status_updated'
                : '&error=activity_status_failed')
        );
    }

    /**
     * Display submissions for an activity.
     */
    public function viewSubmissions(): void
    {
        $userId = $this->requireFaculty();

        $activityId = $this->positiveInt(
            $_GET['id'] ?? null
        );

        if ($activityId === false) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $activity = $this->classroom->findActivity($activityId);

        if (!$activity) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $scheduleId = (int) $activity['schedule_id'];

        if (!$this->classroom->facultyOwnsClassroom($scheduleId, $userId)) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $submissions = $this->classroom->getActivitySubmissions(
            $activityId,
            $userId
        );

        $this->view('classroom/submissions', [
            'activity' => $activity,
            'submissions' => $submissions,
            'csrfToken' => \Csrf::token(),
            'pageTitle' => 'Activity Submissions'
        ]);
    }

    /**
     * Grade or return a student's activity submission.
     */
    public function reviewSubmission(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $submissionId = $this->positiveInt(
            $_POST['submission_id'] ?? null
        );

        if ($submissionId === false) {
            http_response_code(404);
            exit('Submission not found.');
        }

        $submission = $this->classroom->findSubmissionForFaculty(
            $submissionId,
            $userId
        );

        if (!$submission) {
            http_response_code(404);
            exit('Submission not found.');
        }

        $scheduleId = (int) $submission['schedule_id'];
        $activityId = (int) $submission['activity_id'];

        if (!$this->classroom->facultyOwnsClassroom($scheduleId, $userId)) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $status = $_POST['submission_status'] ?? '';
        $feedback = trim($_POST['feedback'] ?? '');

        if (!in_array($status, ['graded', 'returned'], true)) {
            $this->redirect(
                '/classroom/activities/submissions?id=' . $activityId .
                '&error=invalid_review_status'
            );
        }

        $score = null;

        if ($status === 'graded') {
            $rawScore = $_POST['score'] ?? '';

            if ($rawScore === '' || !is_numeric($rawScore)) {
                $this->redirect(
                    '/classroom/activities/submissions?id=' . $activityId .
                    '&error=invalid_score'
                );
            }

            $score = (float) $rawScore;

            if (
                !is_finite($score) ||
                $score < 0 ||
                $score > (float) $submission['total_points']
            ) {
                $this->redirect(
                    '/classroom/activities/submissions?id=' . $activityId .
                    '&error=invalid_score'
                );
            }
        }

        if ($status === 'returned' && $feedback === '') {
            $this->redirect(
                '/classroom/activities/submissions?id=' . $activityId .
                '&error=feedback_required'
            );
        }

        $reviewed = $this->classroom->reviewSubmission(
            $submissionId,
            $userId,
            $status,
            $score,
            $feedback !== '' ? $feedback : null
        );

        $this->redirect(
            '/classroom/activities/submissions?id=' . $activityId .
            ($reviewed
                ? '&success=submission_reviewed'
                : '&error=review_failed')
        );
    }

    /**
     * Submit an activity as a student, with an optional file attachment.
     */
    public function submitActivity(): void
    {
        $userId = $this->requireUser([
            self::ROLE_STUDENT
        ]);

        $this->requirePostRequest();

        $activityId = $this->positiveInt(
            $_POST['activity_id'] ?? null
        );

        if ($activityId === false) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $activity = $this->classroom->findActivity($activityId);

        if (!$activity) {
            http_response_code(404);
            exit('Activity not found.');
        }

        $scheduleId = (int) $activity['schedule_id'];

        if (
            !$this->classroom->studentHasClassroomAccess(
                $scheduleId,
                $userId
            )
        ) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        if ($activity['activity_status'] !== 'published') {
            $this->redirect(
                '/classroom/show?id=' . $scheduleId .
                '&error=activity_not_available'
            );
        }

        $submissionText = trim(
            $_POST['submission_text'] ?? ''
        );

        $file = $_FILES['submission_file'] ?? null;

        $hasFile = is_array($file)
            && isset($file['error'])
            && $file['error'] !== UPLOAD_ERR_NO_FILE;

        $allowedMimeTypes = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png'
        ];

        $maxFileSize = 5 * 1024 * 1024;

        $storageDirectory = dirname(__DIR__, 4)
            . '/storage/app/classroom_submissions';

        $storedPath = null;
        $storedFilename = null;
        $originalFilename = null;
        $mimeType = null;
        $fileSize = null;

        try {
            if ($submissionText === '' && !$hasFile) {
                throw new RuntimeException(
                    'Please enter your submission or attach a file.'
                );
            }

            if ($hasFile) {
                if (
                    !is_array($file) ||
                    !isset(
                        $file['name'],
                        $file['tmp_name'],
                        $file['error'],
                        $file['size']
                    ) ||
                    !is_string($file['name']) ||
                    !is_string($file['tmp_name']) ||
                    !is_int($file['error'])
                ) {
                    throw new RuntimeException(
                        'Invalid file upload information.'
                    );
                }

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException(
                        'There was a problem uploading your file.'
                    );
                }

                if (
                    $file['tmp_name'] === '' ||
                    !is_uploaded_file($file['tmp_name'])
                ) {
                    throw new RuntimeException(
                        'Invalid uploaded file.'
                    );
                }

                $actualSize = filesize($file['tmp_name']);

                if (
                    $actualSize === false ||
                    $actualSize <= 0 ||
                    $actualSize > $maxFileSize
                ) {
                    throw new RuntimeException(
                        'The attached file must not exceed 5 MB.'
                    );
                }

                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $detectedMimeType = $finfo->file(
                    $file['tmp_name']
                );

                if (
                    !is_string($detectedMimeType) ||
                    !isset($allowedMimeTypes[$detectedMimeType])
                ) {
                    throw new RuntimeException(
                        'Only PDF, JPG, JPEG, and PNG files are allowed.'
                    );
                }

                $originalFilename = basename(
                    str_replace('\\', '/', $file['name'])
                );

                $originalFilename = mb_substr(
                    $originalFilename,
                    0,
                    255
                );

                if (
                    $originalFilename === '' ||
                    $originalFilename === '.' ||
                    preg_match(
                        '/[\x00-\x1F\x7F]/',
                        $originalFilename
                    )
                ) {
                    throw new RuntimeException(
                        'Invalid submission filename.'
                    );
                }

                if (
                    !is_dir($storageDirectory) &&
                    !mkdir($storageDirectory, 0700, true) &&
                    !is_dir($storageDirectory)
                ) {
                    throw new RuntimeException(
                        'Unable to create private submission storage.'
                    );
                }

                if (!is_writable($storageDirectory)) {
                    throw new RuntimeException(
                        'Submission storage is not writable.'
                    );
                }

                $extension = $allowedMimeTypes[$detectedMimeType];

                $storedFilename = bin2hex(random_bytes(24))
                    . '.'
                    . $extension;

                $storedPath = $storageDirectory
                    . DIRECTORY_SEPARATOR
                    . $storedFilename;

                if (!move_uploaded_file(
                    $file['tmp_name'],
                    $storedPath
                )) {
                    throw new RuntimeException(
                        'Unable to save your submission file.'
                    );
                }

                $mimeType = $detectedMimeType;
                $fileSize = $actualSize;
            }

            $submissionId = $this->classroom->saveSubmission([
                'activity_id' => $activityId,
                'student_user_id' => $userId,
                'submission_text' => $submissionText,
                'original_filename' => $originalFilename,
                'stored_filename' => $storedFilename,
                'mime_type' => $mimeType,
                'file_size' => $fileSize
            ]);

            if ($submissionId === false) {
                throw new RuntimeException(
                    'Unable to submit this activity. Please check whether the activity is still accepting submissions.'
                );
            }

            $this->redirect(
                '/classroom/show?id=' . $scheduleId .
                '&success=activity_submitted'
            );

        } catch (Throwable $e) {
            if (
                $storedPath !== null &&
                is_file($storedPath)
            ) {
                @unlink($storedPath);
            }

            error_log(
                'Classroom submission error: ' . $e->getMessage()
            );

            $this->redirect(
                '/classroom/show?id=' . $scheduleId .
                '&error=submission_failed'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CLASSROOM LEARNING RESOURCES
    |--------------------------------------------------------------------------
    */

    /**
     * Upload a learning resource for a classroom.
     */
    public function uploadResource(): void
    {
        $userId = $this->requireFaculty();
        $this->requirePostRequest();

        $scheduleId = $this->positiveInt(
            $_POST['schedule_id'] ?? null
        );

        if ($scheduleId === false) {
            http_response_code(422);
            exit('Invalid classroom.');
        }

        if (
            !$this->classroom->facultyOwnsClassroom(
                $scheduleId,
                $userId
            )
        ) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $file = $_FILES['resource_file'] ?? null;

        $allowedMimeTypes = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'text/plain' => 'txt',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx'
        ];

        $maxFileSize = 10 * 1024 * 1024;

        $storageDirectory = dirname(__DIR__, 4)
            . '/storage/app/classroom_resources';

        $storedPath = null;

        try {
            if ($title === '' || mb_strlen($title) > 200) {
                throw new RuntimeException(
                    'Please provide a valid resource title.'
                );
            }

            if (
                !is_array($file) ||
                !isset(
                    $file['name'],
                    $file['tmp_name'],
                    $file['error']
                ) ||
                !is_string($file['name']) ||
                !is_string($file['tmp_name']) ||
                !is_int($file['error'])
            ) {
                throw new RuntimeException(
                    'Please select a valid resource file.'
                );
            }

            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException(
                    'There was a problem uploading your resource.'
                );
            }

            if (
                $file['tmp_name'] === '' ||
                !is_uploaded_file($file['tmp_name'])
            ) {
                throw new RuntimeException(
                    'Invalid uploaded file.'
                );
            }

            $actualSize = filesize($file['tmp_name']);

            if (
                $actualSize === false ||
                $actualSize <= 0 ||
                $actualSize > $maxFileSize
            ) {
                throw new RuntimeException(
                    'The resource file must not exceed 10 MB.'
                );
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detectedMimeType = $finfo->file(
                $file['tmp_name']
            );

            if (
                !is_string($detectedMimeType) ||
                !isset($allowedMimeTypes[$detectedMimeType])
            ) {
                throw new RuntimeException(
                    'Unsupported file type. Please upload PDF, JPG, PNG, TXT, DOC, DOCX, PPT, PPTX, XLS, or XLSX.'
                );
            }

            $originalFilename = basename(
                str_replace('\\', '/', $file['name'])
            );

            $originalFilename = mb_substr(
                $originalFilename,
                0,
                255
            );

            if (
                $originalFilename === '' ||
                $originalFilename === '.' ||
                preg_match(
                    '/[\x00-\x1F\x7F]/',
                    $originalFilename
                )
            ) {
                throw new RuntimeException(
                    'Invalid resource filename.'
                );
            }

            if (
                !is_dir($storageDirectory) &&
                !mkdir($storageDirectory, 0700, true) &&
                !is_dir($storageDirectory)
            ) {
                throw new RuntimeException(
                    'Unable to create private resource storage.'
                );
            }

            if (!is_writable($storageDirectory)) {
                throw new RuntimeException(
                    'Resource storage is not writable.'
                );
            }

            $extension = $allowedMimeTypes[$detectedMimeType];

            $storedFilename = bin2hex(random_bytes(24))
                . '.'
                . $extension;

            $storedPath = $storageDirectory
                . DIRECTORY_SEPARATOR
                . $storedFilename;

            if (!move_uploaded_file(
                $file['tmp_name'],
                $storedPath
            )) {
                throw new RuntimeException(
                    'Unable to save the resource file.'
                );
            }

            $resourceId = $this->classroom->createResource([
                'schedule_id' => $scheduleId,
                'uploaded_by' => $userId,
                'title' => $title,
                'description' => $description,
                'original_filename' => $originalFilename,
                'stored_filename' => $storedFilename,
                'mime_type' => $detectedMimeType,
                'file_size' => $actualSize
            ]);

            if ($resourceId === false) {
                throw new RuntimeException(
                    'Unable to save the resource information.'
                );
            }

            $this->redirect(
                '/classroom/show?id=' . $scheduleId .
                '&success=resource_uploaded'
            );

        } catch (Throwable $e) {
            if (
                $storedPath !== null &&
                is_file($storedPath)
            ) {
                @unlink($storedPath);
            }

            error_log(
                'Classroom resource upload error: ' .
                $e->getMessage()
            );

            $this->redirect(
                '/classroom/show?id=' . $scheduleId .
                '&error=resource_upload_failed'
            );
        }
    }

    /**
     * Download a resource after verifying classroom access.
     */
    public function downloadResource(): void
    {
        $userId = $this->requireUser([
            self::ROLE_FACULTY,
            self::ROLE_STUDENT
        ]);

        $resourceId = $this->positiveInt(
            $_GET['id'] ?? null
        );

        if ($resourceId === false) {
            http_response_code(404);
            exit('Resource not found.');
        }

        $resource = $this->classroom->findResource(
            $resourceId
        );

        if (!$resource) {
            http_response_code(404);
            exit('Resource not found.');
        }

        $scheduleId = (int) $resource['schedule_id'];
        $roleId = (int) $_SESSION['role_id'];

        if ($roleId === self::ROLE_FACULTY) {
            $hasAccess = $this->classroom->facultyOwnsClassroom(
                $scheduleId,
                $userId
            );
        } else {
            $hasAccess = $this->classroom->studentHasClassroomAccess(
                $scheduleId,
                $userId
            );
        }

        if (!$hasAccess) {
            http_response_code(403);
            exit('You do not have access to this resource.');
        }

        $storedFilename = $resource['stored_filename'] ?? '';

        if (
            !is_string($storedFilename) ||
            !preg_match(
                '/\A[a-f0-9]{48}\.(pdf|jpg|png|txt|doc|docx|ppt|pptx|xls|xlsx)\z/i',
                $storedFilename
            )
        ) {
            http_response_code(404);
            exit('Resource file not found.');
        }

        $storageDirectory = dirname(__DIR__, 4)
            . '/storage/app/classroom_resources';

        $storedPath = $storageDirectory
            . DIRECTORY_SEPARATOR
            . $storedFilename;

        if (!is_file($storedPath) || !is_readable($storedPath)) {
            http_response_code(404);
            exit('Resource file not found.');
        }

        $allowedMimeTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'text/plain',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];

        $mimeType = $resource['mime_type'] ?? '';

        if (
            !is_string($mimeType) ||
            !in_array($mimeType, $allowedMimeTypes, true)
        ) {
            http_response_code(415);
            exit('Unsupported resource file type.');
        }

        $originalFilename = basename(
            str_replace(
                '\\',
                '/',
                (string) ($resource['original_filename'] ?? 'resource')
            )
        );

        $originalFilename = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '',
            $originalFilename
        );

        if ($originalFilename === '') {
            $originalFilename = 'resource';
        }

        $fileSize = filesize($storedPath);

        if ($fileSize === false) {
            http_response_code(500);
            exit('Unable to read resource file.');
        }

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . $fileSize);
        header(
            "Content-Disposition: attachment; filename=\"resource\"; filename*=UTF-8''" .
            rawurlencode($originalFilename)
        );
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');

        readfile($storedPath);
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | CLASSROOM MESSAGES
    |--------------------------------------------------------------------------
    */

    /**
     * Send a class-wide message.
     */
    public function sendMessage(): void
    {
        $userId = $this->requireUser([
            self::ROLE_FACULTY,
            self::ROLE_STUDENT
        ]);

        $this->requirePostRequest();

        $scheduleId = $this->positiveInt(
            $_POST['schedule_id'] ?? null
        );

        if ($scheduleId === false) {
            http_response_code(422);
            exit('Invalid classroom.');
        }

        $roleId = (int) $_SESSION['role_id'];

        if ($roleId === self::ROLE_FACULTY) {
            $hasAccess = $this->classroom->facultyOwnsClassroom(
                $scheduleId,
                $userId
            );
        } else {
            $hasAccess = $this->classroom->studentHasClassroomAccess(
                $scheduleId,
                $userId
            );
        }

        if (!$hasAccess) {
            http_response_code(403);
            exit('You do not have access to this classroom.');
        }

        $messageContent = $_POST['message_content'] ?? '';

        if (!is_string($messageContent)) {
            $this->redirect(
                '/classroom/show?id=' . $scheduleId .
                '&error=invalid_message'
            );
        }

        $messageContent = trim($messageContent);

        if (
            $messageContent === '' ||
            mb_strlen($messageContent) > 5000
        ) {
            $this->redirect(
                '/classroom/show?id=' . $scheduleId .
                '&error=invalid_message'
            );
        }

        $messageId = $this->classroom->sendMessage([
            'schedule_id' => $scheduleId,
            'sender_user_id' => $userId,
            'recipient_user_id' => null,
            'message_content' => $messageContent
        ]);

        $this->redirect(
            '/classroom/show?id=' . $scheduleId .
            ($messageId !== false
                ? '&success=message_sent'
                : '&error=message_send_failed')
        );
    }

}
