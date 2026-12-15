
<?php

class AnnouncementController extends \BaseController
{
    private \Announcement $announcement;

    private const VIEW_ROLES = [1, 2, 3, 4, 5, 6];
    private const MANAGE_ROLES = [1, 3];

    public function __construct()
    {
        \AuthMiddleware::handle();

        $this->announcement = new \Announcement();
    }

    /**
     * Ensure the current user may manage announcements.
     */
    private function requireManager(): void
    {
        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        if (!in_array($roleId, self::MANAGE_ROLES, true)) {
            http_response_code(403);
            exit('You are not authorized to manage announcements.');
        }
    }

    /**
     * Get authenticated user ID.
     */
    private function getUserId(): int
    {
        $userId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        return $userId !== false && $userId > 0
            ? (int) $userId
            : 0;
    }

    /**
     * Generate announcement CSRF token.
     */
    private function csrfToken(): string
    {
        return \Csrf::token('announcement_csrf_token');
    }

    /**
     * Validate POST request and CSRF token.
     */
    private function requireValidPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        if (!\Csrf::validate(
            $_POST['csrf_token'] ?? null,
            'announcement_csrf_token'
        )) {
            http_response_code(403);
            exit('Invalid security token. Please refresh the page.');
        }
    }

    /**
     * Read a positive integer safely.
     */
    private function readPositiveInt(mixed $value): int
    {
        if (!is_string($value) && !is_int($value)) {
            return 0;
        }

        if (
            is_string($value) &&
            !preg_match('/\A[1-9][0-9]*\z/', $value)
        ) {
            return 0;
        }

        $result = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $result === false ? 0 : (int) $result;
    }

    /**
     * Display announcements visible to the current user.
     */
    public function index(): void
    {
        $userId = $this->getUserId();

        if ($userId <= 0) {
            http_response_code(401);
            exit('Unauthorized access.');
        }

        try {
            $announcements = $this->announcement->getVisibleToUser(
                $userId,
                100
            );

            $this->view('announcements.index', [
                'title' => 'Announcement Center',
                'announcements' => $announcements
            ]);

        } catch (\Throwable $error) {
            error_log(
                'Announcement index error: ' .
                $error->getMessage()
            );

            http_response_code(500);
            exit('Unable to load announcements.');
        }
    }

    /**
     * Display management list.
     */
    public function manage(): void
    {
        $this->requireManager();

        try {
            $filters = [
                'status' => trim((string) ($_GET['status'] ?? '')),
                'category' => trim((string) ($_GET['category'] ?? '')),
                'search' => trim((string) ($_GET['search'] ?? ''))
            ];

            $announcements = $this->announcement->getAll($filters);

            $this->view('announcements.manage', [
                'title' => 'Manage Announcements',
                'announcements' => $announcements,
                'filters' => $filters,
                'csrfToken' => $this->csrfToken()
            ]);

        } catch (\Throwable $error) {
            error_log(
                'Announcement management error: ' .
                $error->getMessage()
            );

            http_response_code(500);
            exit('Unable to load announcement management.');
        }
    }

    /**
     * Display create form.
     */
    public function create(): void
    {
        $this->requireManager();

        try {
            $options = $this->announcement->getAudienceOptions();

            $this->view('announcements.create', [
                'title' => 'Create Announcement',
                'options' => $options,
                'csrfToken' => $this->csrfToken()
            ]);

        } catch (\Throwable $error) {
            error_log(
                'Announcement create form error: ' .
                $error->getMessage()
            );

            http_response_code(500);
            exit('Unable to open announcement form.');
        }
    }

    /**
     * Store a new announcement.
     */
    public function store(): void
    {
        $this->requireManager();
        $this->requireValidPost();

        $userId = $this->getUserId();

        if ($userId <= 0) {
            http_response_code(401);
            exit('Unauthorized access.');
        }

        $data = $this->getFormData();
        $data['created_by'] = $userId;

        try {
            $announcementId = $this->announcement->create($data);

            if ($announcementId === false) {
                http_response_code(422);
                exit('Unable to create announcement. Please check the submitted information.');
            }

            $this->recordAudit(
                'CREATE',
                'Created announcement #' . $announcementId .
                ': ' . $data['title']
            );

            header('Location: /AIS/announcements/manage');
            exit;

        } catch (\Throwable $error) {
            error_log(
                'Announcement store error: ' .
                $error->getMessage()
            );

            http_response_code(500);
            exit('Unable to save announcement.');
        }
    }

    /**
     * Display edit form.
     */
    public function edit(): void
    {
        $this->requireManager();

        $id = $this->readPositiveInt($_GET['id'] ?? null);

        if ($id <= 0) {
            http_response_code(400);
            exit('Invalid announcement ID.');
        }

        try {
            $announcement = $this->announcement->find($id);

            if (!$announcement) {
                http_response_code(404);
                exit('Announcement not found.');
            }

            $this->view('announcements.edit', [
                'title' => 'Edit Announcement',
                'announcement' => $announcement,
                'audiences' => $this->announcement->getAudiences($id),
                'options' => $this->announcement->getAudienceOptions(),
                'csrfToken' => $this->csrfToken()
            ]);

        } catch (\Throwable $error) {
            error_log(
                'Announcement edit error: ' .
                $error->getMessage()
            );

            http_response_code(500);
            exit('Unable to load announcement.');
        }
    }

    /**
     * Update an announcement.
     */
    public function update(): void
    {
        $this->requireManager();
        $this->requireValidPost();

        $id = $this->readPositiveInt($_GET['id'] ?? null);

        if ($id <= 0) {
            http_response_code(400);
            exit('Invalid announcement ID.');
        }

        $userId = $this->getUserId();

        if ($userId <= 0) {
            http_response_code(401);
            exit('Unauthorized access.');
        }

        try {
            $existing = $this->announcement->find($id);

            if (!$existing) {
                http_response_code(404);
                exit('Announcement not found.');
            }

            $data = $this->getFormData();
            $data['created_by'] = $userId;

            if (!$this->announcement->update($id, $data)) {
                http_response_code(422);
                exit('Unable to update announcement. Please check the submitted information.');
            }

            $this->recordAudit(
                'UPDATE',
                'Updated announcement #' . $id .
                ': ' . $data['title']
            );

            header('Location: /AIS/announcements/manage');
            exit;

        } catch (\Throwable $error) {
            error_log(
                'Announcement update error: ' .
                $error->getMessage()
            );

            http_response_code(500);
            exit('Unable to update announcement.');
        }
    }

    /**
     * Publish an announcement.
     */
    public function publish(): void
    {
        $this->changeStatus('published', 'PUBLISH');
    }

    /**
     * Archive an announcement.
     */
    public function archive(): void
    {
        $this->changeStatus('archived', 'ARCHIVE');
    }

    /**
     * Return an announcement to draft.
     */
    public function unpublish(): void
    {
        $this->changeStatus('draft', 'UNPUBLISH');
    }

    /**
     * Handle announcement status changes.
     */
    private function changeStatus(
        string $status,
        string $action
    ): void {
        $this->requireManager();
        $this->requireValidPost();

        $id = $this->readPositiveInt($_POST['announcement_id'] ?? null);

        if ($id <= 0) {
            http_response_code(400);
            exit('Invalid announcement ID.');
        }

        try {
            $existing = $this->announcement->find($id);

            if (!$existing) {
                http_response_code(404);
                exit('Announcement not found.');
            }

            $success = match ($status) {
                'published' => $this->announcement->publish($id),
                'archived' => $this->announcement->archive($id),
                'draft' => $this->announcement->unpublish($id),
                default => false
            };

            if (!$success) {
                http_response_code(422);
                exit('Unable to change announcement status.');
            }

            $this->recordAudit(
                $action,
                $action . ' announcement #' . $id .
                ': ' . ($existing['title'] ?? 'Unknown')
            );

            header('Location: /AIS/announcements/manage');
            exit;

        } catch (\Throwable $error) {
            error_log(
                'Announcement status error: ' .
                $error->getMessage()
            );

            http_response_code(500);
            exit('Unable to change announcement status.');
        }
    }

    /**
     * Delete an announcement.
     */
    public function delete(): void
    {
        $this->requireManager();
        $this->requireValidPost();

        $id = $this->readPositiveInt($_POST['announcement_id'] ?? null);

        if ($id <= 0) {
            http_response_code(400);
            exit('Invalid announcement ID.');
        }

        try {
            $existing = $this->announcement->find($id);

            if (!$existing) {
                http_response_code(404);
                exit('Announcement not found.');
            }

            if (!$this->announcement->delete($id)) {
                http_response_code(500);
                exit('Unable to delete announcement.');
            }

            $this->recordAudit(
                'DELETE',
                'Deleted announcement #' . $id .
                ': ' . ($existing['title'] ?? 'Unknown')
            );

            header('Location: /AIS/announcements/manage');
            exit;

        } catch (\Throwable $error) {
            error_log(
                'Announcement delete error: ' .
                $error->getMessage()
            );

            http_response_code(500);
            exit('Unable to delete announcement.');
        }
    }

    /**
     * Collect and normalize submitted form data.
     */
    private function getFormData(): array
    {
        $title = $_POST['title'] ?? '';
        $message = $_POST['message'] ?? '';
        $category = $_POST['category'] ?? 'General';
        $status = $_POST['status'] ?? 'draft';

        $startDate = $this->normalizeFormDate(
            $_POST['start_date'] ?? ''
        );

        $endDate = $this->normalizeFormDate(
            $_POST['end_date'] ?? ''
        );

        return [
            'title' => is_string($title) ? trim($title) : '',
            'message' => is_string($message) ? trim($message) : '',
            'category' => is_string($category) ? trim($category) : '',
            'status' => is_string($status) ? trim($status) : 'draft',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'audiences' => $this->getSubmittedAudiences()
        ];
    }

    /**
     * Convert datetime-local form value into model format.
     */
    private function normalizeFormDate(mixed $value): string|null
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $value
        );

        $errors = \DateTimeImmutable::getLastErrors();

        if (
            !$date ||
            (
                $errors !== false &&
                (
                    $errors['warning_count'] > 0 ||
                    $errors['error_count'] > 0
                )
            ) ||
            $date->format('Y-m-d\TH:i') !== $value
        ) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Read and validate audience form arrays.
     */
    private function getSubmittedAudiences(): array
    {
        $raw = $_POST['audiences'] ?? [];

        if (!is_array($raw)) {
            return [];
        }

        $result = [];

        foreach ($raw as $item) {
            if (!is_array($item)) {
                return [];
            }

            $type = $item['type'] ?? '';

            if (!is_string($type)) {
                return [];
            }

            $audience = ['type' => $type];

            if ($type === 'role') {
                $audience['role_id'] = $this->readPositiveInt(
                    $item['role_id'] ?? null
                );
            } elseif ($type === 'program') {
                $audience['program_id'] = $this->readPositiveInt(
                    $item['program_id'] ?? null
                );
            } elseif ($type === 'department') {
                $audience['department_id'] = $this->readPositiveInt(
                    $item['department_id'] ?? null
                );
            }

            $result[] = $audience;
        }

        return $result;
    }

    /**
     * Record audit activity.
     */
    private function recordAudit(
        string $action,
        string $description
    ): void {
        try {
            $userId = $this->getUserId();
            $username = (string) ($_SESSION['username'] ?? 'System');

            $audit = new \AuditLog();

            $audit->log(
                $userId > 0 ? $userId : null,
                $username,
                $action,
                'Announcements',
                $description
            );

        } catch (\Throwable $error) {
            error_log(
                'Announcement audit error: ' .
                $error->getMessage()
            );
        }
    }
}
