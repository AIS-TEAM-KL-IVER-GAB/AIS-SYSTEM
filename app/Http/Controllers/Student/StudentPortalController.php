<?php

class StudentPortalController extends \BaseController
{
    private \Student $studentModel;
    private \Enrollment $enrollmentModel;
    private \Grade $gradeModel;
    private \Assessment $assessmentModel;
    private \Payment $paymentModel;
    private \ClassSchedule $scheduleModel;

    private const PROFILE_REGION = 'Region III (Central Luzon)';
    private const PSGC_API = 'https://psgc.cloud/api/v2';

    public function __construct()
    {
        $this->studentModel = new \Student();
        $this->enrollmentModel = new \Enrollment();
        $this->gradeModel = new \Grade();
        $this->assessmentModel = new \Assessment();
        $this->paymentModel = new \Payment();
        $this->scheduleModel = new \ClassSchedule();
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT ACCESS & VIEW HELPERS
    |--------------------------------------------------------------------------
    */

    private function checkStudentAccess(): int
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (
            !isset($_SESSION['user_id']) ||
            !isset($_SESSION['role_id']) ||
            (int) $_SESSION['role_id'] !== 5
        ) {
            header('Location: /login');
            exit;
        }

        return (int) $_SESSION['user_id'];
    }

    private function renderStudentView(string $viewName, array $data = []): void
    {
        $cleanName = trim($viewName, '/');
        $candidates = [$cleanName];

        if (str_starts_with($cleanName, 'student_portal/')) {
            $sub = substr($cleanName, strlen('student_portal/'));
            $candidates[] = 'student/' . $sub;
        } elseif (str_starts_with($cleanName, 'student/')) {
            $candidates[] = 'student_portal/' . substr($cleanName, strlen('student/'));
        } else {
            $candidates[] = 'student_portal/' . $cleanName;
            $candidates[] = 'student/' . $cleanName;
        }

        $candidates = array_values(array_unique($candidates));
        $baseDir = defined('BASE_PATH') ? rtrim((string) BASE_PATH, '/\\') . '/' : '';

        $roots = [
            $baseDir . 'resources/views/',
            $baseDir . 'app/Views/',
        ];

        foreach ($roots as $root) {
            foreach ($candidates as $candidate) {
                $fullPath = $root . str_replace('/', DIRECTORY_SEPARATOR, $candidate) . '.php';
                if (is_file($fullPath)) {
                    $this->view($candidate, $data);
                    return;
                }
            }
        }

        $this->view($cleanName, $data);
    }

    private function redirectToProfile(): void
    {
        header('Location: /student-portal/profile');
        exit;
    }

    private function setProfileMessage(
        string $message,
        string $type = 'success'
    ): void {
        $_SESSION['profile_message'] = $message;
        $_SESSION['profile_message_type'] = $type;
    }

    /*
    |--------------------------------------------------------------------------
    | REQUIRED FIELD VALIDATION
    |--------------------------------------------------------------------------
    */

    private function getMissingRequiredFields(array $data): array
    {
        $requiredFields = [
            'birth_date' => 'Date of Birth',
            'email' => 'Email Address',
            'contact_number' => 'Contact Number',
            'sex_at_birth' => 'Sex at Birth',
            'birth_place' => 'Place of Birth',
            'civil_status' => 'Civil Status',
            'citizenship' => 'Citizenship',
            'province' => 'Province',
            'city' => 'City / Municipality',
            'barangay' => 'Barangay',
            'house_lot_no' => 'House No. / Lot No. / Street',
            'zip_code' => 'ZIP Code',
        ];

        $missingFields = [];

        foreach ($requiredFields as $field => $label) {
            $value = trim((string) ($data[$field] ?? ''));

            if ($value === '') {
                $missingFields[] = $label;
            }
        }

        return $missingFields;
    }

    /*
    |--------------------------------------------------------------------------
    | CSRF PROTECTION
    |--------------------------------------------------------------------------
    */

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['profile_csrf_token'])) {
            $_SESSION['profile_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['profile_csrf_token'];
    }

    private function validateCsrfToken(): bool
    {
        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['profile_csrf_token'] ?? '';

        return is_string($submittedToken)
            && is_string($sessionToken)
            && $sessionToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    /*
    |--------------------------------------------------------------------------
    | PSGC API
    |--------------------------------------------------------------------------
    */

    
private function getPsgcItems(string $endpoint): array
{
    $url = self::PSGC_API . $endpoint;

    $caFile = 'C:/xampp/php/extras/ssl/cacert.pem';

    if (!is_file($caFile) || !is_readable($caFile)) {
        error_log(
            'PSGC CA certificate is missing or unreadable: ' . $caFile
        );

        throw new \RuntimeException(
            'PSGC SSL certificate file is missing or unreadable.'
        );
    }

    $curl = curl_init($url);

    if ($curl === false) {
        throw new \RuntimeException(
            'Unable to connect to the PSGC address service.'
        );
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_CAINFO => $caFile,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json'
        ],
    ]);

    $response = curl_exec($curl);

    $httpCode = (int) curl_getinfo(
        $curl,
        CURLINFO_HTTP_CODE
    );

    $curlError = curl_error($curl);

    curl_close($curl);

    if ($response === false) {
        error_log('PSGC API request failed: ' . $curlError);

        throw new \RuntimeException(
            'Unable to retrieve address information from the PSGC service.'
        );
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        error_log(
            'PSGC API returned HTTP status: ' . $httpCode
            . ' URL: ' . $url
        );

        throw new \RuntimeException(
            'The address verification service returned an error.'
        );
    }

    $data = json_decode($response, true);

    if (
        !is_array($data) ||
        !isset($data['data']) ||
        !is_array($data['data'])
    ) {
        throw new \RuntimeException(
            'Invalid response from the PSGC address service.'
        );
    }

    return $data['data'];
}


    /*
    |--------------------------------------------------------------------------
    | FIND PSGC ITEM BY NAME
    |--------------------------------------------------------------------------
    */

    private function findPsgcItemByName(
        array $items,
        string $name
    ): array|false {
        foreach ($items as $item) {
            if (
                isset($item['name'], $item['code']) &&
                mb_strtolower(trim($item['name'])) ===
                mb_strtolower(trim($name))
            ) {
                return $item;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | PROFILE DROPDOWN VALIDATION
    |--------------------------------------------------------------------------
    */

    private function validateProfileDropdowns(array $data): void
    {
        $allowedOptions = [
            'sex_at_birth' => [
                'Female',
                'Male'
            ],

            'civil_status' => [
                'Divorced',
                'Married',
                'Separated',
                'Single',
                'Widowed'
            ],

            'sexual_orientation' => [
                'Asexual',
                'Bisexual',
                'Gay',
                'Heterosexual',
                'Lesbian',
                'Pansexual',
                'Queer',
                'Questioning',
                'Other',
                'Decline to Answer'
            ],

            'gender_identity' => [
                'Agender',
                'Female/Woman',
                'Genderqueer',
                'Male/Man',
                'Man',
                'Non-binary',
                'Transgender Man',
                'Transgender Woman',
                'Woman',
                'Other',
                'Decline to Answer'
            ],

            'citizenship' => [
                'American',
                'Chinese',
                'Filipino',
                'German',
                'Indian',
                'Japanese',
                'Korean',
                'Taiwanese',
                'Others'
            ]
        ];

        foreach ($allowedOptions as $field => $options) {
            $value = trim((string) ($data[$field] ?? ''));

            if (
                $value !== '' &&
                !in_array($value, $options, true)
            ) {
                throw new \RuntimeException(
                    'Invalid selection for ' .
                    str_replace('_', ' ', $field) . '.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ADDRESS VALIDATION
    |--------------------------------------------------------------------------
    */

   private function validateAddress(array $data): void
{
    $province = trim((string) ($data['province'] ?? ''));
    $city = trim((string) ($data['city'] ?? ''));
    $barangay = trim((string) ($data['barangay'] ?? ''));

    if (
        $province === '' ||
        $city === '' ||
        $barangay === ''
    ) {
        throw new \RuntimeException(
            'Please complete your Province, City/Municipality, and Barangay.'
        );
    }

    if (
        mb_strlen($province) > 150 ||
        mb_strlen($city) > 150 ||
        mb_strlen($barangay) > 150
    ) {
        throw new \RuntimeException(
            'Invalid address information.'
        );
    }

    $regionPath = '/regions/' .
        rawurlencode(self::PROFILE_REGION);

    // Validate province.
    $provinces = $this->getPsgcItems(
        $regionPath . '/provinces'
    );

    $provinceItem = $this->findPsgcItemByName(
        $provinces,
        $province
    );

    if ($provinceItem === false) {
        throw new \RuntimeException(
            'Invalid province selected.'
        );
    }

    // Validate city or municipality under selected province.
    $provincePath = $regionPath .
        '/provinces/' .
        rawurlencode(trim($provinceItem['name']));

    $cities = $this->getPsgcItems(
        $provincePath . '/cities-municipalities'
    );

    $cityItem = $this->findPsgcItemByName(
        $cities,
        $city
    );

    if ($cityItem === false) {
        throw new \RuntimeException(
            'The selected city or municipality does not belong to the selected province.'
        );
    }

    // Validate barangay under selected city.
    $cityPath = $provincePath .
        '/cities-municipalities/' .
        rawurlencode(trim($cityItem['name']));

    $barangays = $this->getPsgcItems(
        $cityPath . '/barangays'
    );

    $barangayItem = $this->findPsgcItemByName(
        $barangays,
        $barangay
    );

    if ($barangayItem === false) {
        throw new \RuntimeException(
            'The selected barangay does not belong to the selected city or municipality.'
        );
    }
}

    /*
    |--------------------------------------------------------------------------
    | PROFILE PICTURE UPLOAD
    |--------------------------------------------------------------------------
    */

    private function uploadProfilePicture(
        ?string $oldPicture
    ): ?string {
        if (
            !isset($_FILES['profile_picture']) ||
            $_FILES['profile_picture']['error'] === UPLOAD_ERR_NO_FILE
        ) {
            return $oldPicture;
        }

        $file = $_FILES['profile_picture'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(
                'Profile picture upload failed.'
            );
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            throw new \RuntimeException(
                'Profile picture must not exceed 2MB.'
            );
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('Invalid uploaded file.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedTypes[$mimeType])) {
            throw new \RuntimeException(
                'Only JPG, PNG, and WEBP images are allowed.'
            );
        }

        if (getimagesize($file['tmp_name']) === false) {
            throw new \RuntimeException('Invalid image file.');
        }

        $uploadDirectory =
            BASE_PATH . '/public/uploads/profile_pictures';

        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true) &&
            !is_dir($uploadDirectory)
        ) {
            throw new \RuntimeException(
                'Unable to create upload directory.'
            );
        }

        $fileName = bin2hex(random_bytes(16))
            . '.'
            . $allowedTypes[$mimeType];

        $destination = $uploadDirectory . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new \RuntimeException(
                'Unable to save profile picture.'
            );
        }

        return $fileName;
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE OLD PROFILE PICTURE
    |--------------------------------------------------------------------------
    */

    private function deleteOldProfilePicture(
        ?string $oldPicture,
        ?string $newPicture
    ): void {
        if (
            !$oldPicture ||
            !$newPicture ||
            $oldPicture === $newPicture
        ) {
            return;
        }

        $uploadDirectory =
            BASE_PATH . '/public/uploads/profile_pictures';

        $oldPath = $uploadDirectory . '/' . basename($oldPicture);

        if (is_file($oldPath)) {
            unlink($oldPath);
        }
    }

    private function buildDeptCode(array $profile): string
    {
        foreach (['department_code', 'dept_code', 'college_code'] as $key) {
            $val = trim((string) ($profile[$key] ?? ''));
            if ($val !== '') {
                return strtoupper($val);
            }
        }

        $deptName = trim((string) ($profile['department_name'] ?? ''));
        if ($deptName === '') {
            return '';
        }

        $words = preg_split('/\s+/', $deptName) ?: [];
        $skipWords = ['of', 'the', 'and', 'in', 'for'];
        $initials = '';

        foreach ($words as $word) {
            $clean = preg_replace('/[^A-Za-z]/', '', $word);
            if ($clean !== '' && !in_array(strtolower($clean), $skipWords, true)) {
                $initials .= strtoupper(mb_substr($clean, 0, 1));
            }
        }

        return $initials;
    }

    private function resolveYearLevel(array $profile, array $enrollmentHistory): int
    {
        foreach (['year_level', 'current_year_level', 'year'] as $key) {
            if (isset($profile[$key]) && is_numeric($profile[$key])) {
                $yr = (int) $profile[$key];
                if ($yr > 0) {
                    return $yr;
                }
            }
        }

        foreach ($enrollmentHistory as $row) {
            foreach (['year_level', 'current_year_level', 'year'] as $key) {
                if (isset($row[$key]) && is_numeric($row[$key])) {
                    $yr = (int) $row[$key];
                    if ($yr > 0) {
                        return $yr;
                    }
                }
            }
        }

        return 0;
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT DASHBOARD
    |--------------------------------------------------------------------------
    */

    public function dashboard(): void
    {
        $userId = $this->checkStudentAccess();
        $db = \Database::connect();

        $profile = $this->studentModel->getMyProfile($userId);
        if (!is_array($profile)) {
            $profile = [];
        }

        try {
            $profileStmt = $db->prepare("
                SELECT
                    s.student_id,
                    s.user_id,
                    s.student_number,
                    s.first_name,
                    s.middle_name,
                    s.last_name,
                    s.contact_number,
                    s.profile_picture,
                    u.email,
                    p.program_code,
                    p.program_name,
                    d.department_name
                FROM students s
                LEFT JOIN users u
                    ON u.user_id = s.user_id
                LEFT JOIN programs p
                    ON p.program_id = s.program_id
                LEFT JOIN departments d
                    ON d.department_id = p.department_id
                WHERE s.user_id = :user_id
                LIMIT 1
            ");
            $profileStmt->execute([':user_id' => $userId]);
            $dbProfile = $profileStmt->fetch(\PDO::FETCH_ASSOC);

            if (is_array($dbProfile) && !empty($dbProfile)) {
                foreach ($dbProfile as $key => $val) {
                    if (
                        !isset($profile[$key]) ||
                        $profile[$key] === null ||
                        (is_string($profile[$key]) && trim($profile[$key]) === '')
                    ) {
                        $profile[$key] = $val;
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('Dashboard profile enrichment notice: ' . $e->getMessage());
        }

        $lastName = trim((string) ($profile['last_name'] ?? ''));
        $firstName = trim((string) ($profile['first_name'] ?? ''));
        $middleName = trim((string) ($profile['middle_name'] ?? ''));
        $nameParts = [];
        if ($lastName !== '' && $firstName !== '') {
            $nameParts[] = "{$lastName}, {$firstName}";
        } elseif ($lastName !== '') {
            $nameParts[] = $lastName;
        } elseif ($firstName !== '') {
            $nameParts[] = $firstName;
        }
        if ($middleName !== '') {
            $nameParts[] = $middleName;
        }
        $profile['full_name'] = implode(' ', $nameParts);

        $enrollmentHistory = $this->enrollmentModel->getMyEnrollments($userId);
        if (!is_array($enrollmentHistory)) {
            $enrollmentHistory = [];
        }

        foreach ($enrollmentHistory as &$row) {
            $sy = trim((string) ($row['school_year'] ?? ''));
            $sem = trim((string) ($row['semester_name'] ?? ''));
            if (empty($row['term_label'])) {
                $row['term_label'] = trim("{$sy}, {$sem}", ', ');
            }
        }
        unset($row);

        $deptCode = $this->buildDeptCode($profile);
        $progCode = strtoupper(trim((string) ($profile['program_code'] ?? $profile['course_code'] ?? '')));
        $yearLevel = $this->resolveYearLevel($profile, $enrollmentHistory);
        $yearLabel = $yearLevel > 0 ? "YEAR {$yearLevel}" : '';

        $deptProgYrParts = array_filter([
            $deptCode,
            $progCode,
            $yearLabel,
        ], static fn(string $v): bool => $v !== '');

        $profile['department_code'] = $deptCode;
        $profile['year_level'] = $yearLevel;
        $profile['dept_program_year'] = !empty($deptProgYrParts)
            ? implode(' / ', $deptProgYrParts)
            : 'N/A';

        if (empty($profile['photo_url']) && !empty($profile['profile_picture'])) {
            $profile['photo_url'] = '/uploads/profile_pictures/' . basename((string) $profile['profile_picture']);
        }

        $studentId = (int) ($profile['student_id'] ?? 0);

        $activeTerm = null;
        try {
            $activeTerm = $db->query("
                SELECT
                    sem.semester_id,
                    sem.semester_name,
                    sy.school_year_id,
                    sy.school_year
                FROM semesters sem
                INNER JOIN school_years sy
                    ON sy.school_year_id = sem.school_year_id
                ORDER BY
                    CASE
                        WHEN LOWER(COALESCE(sem.status, '')) IN ('active', 'current', 'open') THEN 0
                        WHEN LOWER(COALESCE(sy.status, '')) IN ('active', 'current', 'open') THEN 1
                        ELSE 2
                    END,
                    sy.school_year DESC,
                    sem.semester_id DESC
                LIMIT 1
            ")->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            error_log('Active term query notice: ' . $e->getMessage());
        }

        $schoolYearId = isset($activeTerm['school_year_id']) ? (int) $activeTerm['school_year_id'] : 0;
        $semesterId = isset($activeTerm['semester_id']) ? (int) $activeTerm['semester_id'] : 0;
        $activeTermLabel = trim(
            trim((string) ($activeTerm['school_year'] ?? '')) . ', ' .
            trim((string) ($activeTerm['semester_name'] ?? '')),
            ', '
        );
        if ($activeTermLabel === '') {
            $activeTermLabel = 'Current Term';
        }

        $clearanceItems = [];
        if ($studentId > 0 && $schoolYearId > 0 && $semesterId > 0) {
            try {
                $clearanceStmt = $db->prepare("
                    SELECT
                        co.clearance_office_id,
                        co.office_name,
                        co.room_location,
                        COALESCE(sc.status, 'not_yet_cleared') AS status,
                        sc.remarks,
                        sc.cleared_at
                    FROM clearance_offices co
                    LEFT JOIN student_clearances sc
                        ON sc.clearance_office_id = co.clearance_office_id
                        AND sc.student_id = :student_id
                        AND sc.school_year_id = :school_year_id
                        AND sc.semester_id = :semester_id
                    WHERE co.is_active = 1
                    ORDER BY co.sort_order ASC, co.clearance_office_id ASC
                ");
                $clearanceStmt->execute([
                    ':student_id'     => $studentId,
                    ':school_year_id' => $schoolYearId,
                    ':semester_id'    => $semesterId,
                ]);
                $clearanceItems = $clearanceStmt->fetchAll(\PDO::FETCH_ASSOC);

                foreach ($clearanceItems as &$item) {
                    $item['location'] = trim((string) ($item['room_location'] ?? ''));
                    $stLower = strtolower(trim((string) ($item['status'] ?? '')));
                    $item['status'] = match ($stLower) {
                        'cleared' => 'Cleared',
                        'not_yet_cleared', 'not yet cleared', 'pending', '' => 'Not Yet Cleared',
                        default => ucwords(str_replace('_', ' ', $stLower)),
                    };
                }
                unset($item);
            } catch (\PDOException $e) {
                if ($e->getCode() !== '42S02') {
                    throw $e;
                }
                error_log('Clearance table notice: ' . $e->getMessage());
                $clearanceItems = [];
            }
        }

        $flashSuccess = $_SESSION['flash_success'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $this->renderStudentView('student_portal/dashboard', [
            'title'             => 'Dashboard',
            'student'           => $profile,
            'enrollmentHistory' => $enrollmentHistory,
            'clearanceItems'    => $clearanceItems,
            'activeTermLabel'   => $activeTermLabel,
            'flashSuccess'      => $flashSuccess,
            'flashError'        => $flashError,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT PROFILE
    |--------------------------------------------------------------------------
    */
public function profile(): void
{
    $userId = $this->checkStudentAccess();

    $student = $this->studentModel->getMyProfile($userId);

    $message = $_SESSION['profile_message'] ?? null;
    $messageType = $_SESSION['profile_message_type'] ?? 'success';
    $missingFields = $_SESSION['profile_missing_fields'] ?? [];

    unset(
        $_SESSION['profile_message'],
        $_SESSION['profile_message_type'],
        $_SESSION['profile_missing_fields']
    );

    $csrfToken = $this->getCsrfToken();

    $this->renderStudentView('student_portal/profile', [
        'title' => 'My Profile',
        'student' => $student,
        'message' => $message,
        'messageType' => $messageType,
        'missingFields' => $missingFields,
        'csrfToken' => $csrfToken,
    ]);
}   
    
public function profileAddressOptions(): void
{
    $this->checkStudentAccess();

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');

    try {
        $type = trim((string) ($_GET['type'] ?? ''));
        $regionPath = '/regions/' .
            rawurlencode(self::PROFILE_REGION);

        if ($type === 'provinces') {
            $items = $this->getPsgcItems(
                $regionPath . '/provinces'
            );

        } elseif ($type === 'cities') {
            $province = trim((string) ($_GET['province'] ?? ''));

            if ($province === '') {
                http_response_code(400);
                echo json_encode(['error' => 'Province is required.']);
                return;
            }

            $provinces = $this->getPsgcItems(
                $regionPath . '/provinces'
            );

            $provinceItem = $this->findPsgcItemByName(
                $provinces,
                $province
            );

            if ($provinceItem === false) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid province.']);
                return;
            }

            $provincePath = $regionPath .
                '/provinces/' .
                rawurlencode(trim($provinceItem['name']));

            $items = $this->getPsgcItems(
                $provincePath . '/cities-municipalities'
            );

        } elseif ($type === 'barangays') {
            $province = trim((string) ($_GET['province'] ?? ''));
            $city = trim((string) ($_GET['city'] ?? ''));

            if ($province === '' || $city === '') {
                http_response_code(400);
                echo json_encode([
                    'error' => 'Province and city are required.'
                ]);
                return;
            }

            $provinces = $this->getPsgcItems(
                $regionPath . '/provinces'
            );

            $provinceItem = $this->findPsgcItemByName(
                $provinces,
                $province
            );

            if ($provinceItem === false) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid province.']);
                return;
            }

            $provincePath = $regionPath .
                '/provinces/' .
                rawurlencode(trim($provinceItem['name']));

            $cities = $this->getPsgcItems(
                $provincePath . '/cities-municipalities'
            );

            $cityItem = $this->findPsgcItemByName(
                $cities,
                $city
            );

            if ($cityItem === false) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid city or municipality.']);
                return;
            }

            $cityPath = $provincePath .
                '/cities-municipalities/' .
                rawurlencode(trim($cityItem['name']));

            $items = $this->getPsgcItems(
                $cityPath . '/barangays'
            );

        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid address request type.']);
            return;
        }

        $names = [];

        foreach ($items as $item) {
            if (isset($item['name'])) {
                $name = trim((string) $item['name']);

                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }

        echo json_encode(
            ['data' => $names],
            JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
            | JSON_THROW_ON_ERROR
        );

    } catch (\Throwable $e) {
        error_log(
            'Student Profile PSGC Error: ' . $e->getMessage()
        );

        http_response_code(500);

        echo json_encode([
            'error' => 'Unable to load address options.'
        ]);
    }
}


    /*
    |--------------------------------------------------------------------------
    | UPDATE STUDENT PROFILE
    |--------------------------------------------------------------------------
    */

    public function updateProfile(): void
    {
        $userId = $this->checkStudentAccess();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        if (!$this->validateCsrfToken()) {
            $this->setProfileMessage(
                'Your form session has expired. Please refresh the page and try again.',
                'error'
            );

            $this->redirectToProfile();
        }

        $student = $this->studentModel->getMyProfile($userId);

        if (!$student) {
            $this->setProfileMessage(
                'Student profile not found.',
                'error'
            );

            $this->redirectToProfile();
        }

        $rawContact = trim((string) ($_POST['contact_number'] ?? ''));
        $cleanContact = preg_replace('/^\+?63\s*/', '', $rawContact);

        $data = [
            'first_name' => $student['first_name'] ?? '',
            'middle_name' => trim((string) ($_POST['middle_name'] ?? '')),
            'last_name' => $student['last_name'] ?? '',
            'ext_name' => trim((string) ($_POST['ext_name'] ?? $student['ext_name'] ?? 'None')),

            'birth_date' => trim((string) ($student['birth_date'] ?? $_POST['birth_date'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'contact_number' => trim((string) $cleanContact),

            'sex_at_birth' => trim((string) ($_POST['sex_at_birth'] ?? '')),
            'birth_place' => trim((string) ($_POST['birth_place'] ?? '')),
            'civil_status' => trim((string) ($_POST['civil_status'] ?? '')),
            'sexual_orientation' => trim((string) ($_POST['sexual_orientation'] ?? '')),
            'gender_identity' => trim((string) ($_POST['gender_identity'] ?? '')),
            'citizenship' => trim((string) ($_POST['citizenship'] ?? '')),
            'religion' => trim((string) ($_POST['religion'] ?? '')),

            'region' => self::PROFILE_REGION,
            'province' => trim((string) ($_POST['province'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
            'barangay' => trim((string) ($_POST['barangay'] ?? '')),

            'house_lot_no' => trim((string) ($_POST['house_lot_no'] ?? '')),
            'street' => '',
            'zip_code' => trim((string) ($_POST['zip_code'] ?? ''))
        ];

        $missingFields = $this->getMissingRequiredFields($data);

        if (!empty($missingFields)) {
            $_SESSION['profile_missing_fields'] = $missingFields;

            $this->setProfileMessage(
                'Please complete all required fields before saving your profile.',
                'error'
            );

            $this->redirectToProfile();
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->setProfileMessage(
                'Please enter a valid email address.',
                'error'
            );

            $this->redirectToProfile();
        }

        $date = \DateTime::createFromFormat('Y-m-d', $data['birth_date']);

        if (
            !$date ||
            $date->format('Y-m-d') !== $data['birth_date']
        ) {
            $this->setProfileMessage(
                'Please enter a valid Date of Birth.',
                'error'
            );

            $this->redirectToProfile();
        }

        if ($data['birth_date'] > date('Y-m-d')) {
            $this->setProfileMessage(
                'Date of Birth cannot be in the future.',
                'error'
            );

            $this->redirectToProfile();
        }

        $newPicture = null;
        $oldPicture = $student['profile_picture'] ?? null;

        try {
            $this->validateProfileDropdowns($data);

            if (mb_strlen($data['house_lot_no']) > 300) {
                throw new \RuntimeException(
                    'House No. / Lot No. / Street must not exceed 300 characters.'
                );
            }

            if (mb_strlen($data['religion']) > 100) {
                throw new \RuntimeException(
                    'Religion must not exceed 100 characters.'
                );
            }

            if (mb_strlen($data['zip_code']) > 10) {
                throw new \RuntimeException(
                    'ZIP Code must not exceed 10 characters.'
                );
            }

            $this->validateAddress($data);

            $newPicture = $this->uploadProfilePicture($oldPicture);
            $data['profile_picture'] = $newPicture;

            $updated = $this->studentModel->updateMyProfile(
                $userId,
                $data
            );

            if (!$updated) {
                throw new \RuntimeException(
                    'Unable to update student profile.'
                );
            }

            $this->deleteOldProfilePicture(
                $oldPicture,
                $newPicture
            );

            $this->setProfileMessage(
                'Your profile has been updated successfully.',
                'success'
            );

        } catch (\Throwable $e) {
            if (
                $newPicture &&
                $newPicture !== $oldPicture
            ) {
                $newPath = BASE_PATH
                    . '/public/uploads/profile_pictures/'
                    . basename($newPicture);

                if (is_file($newPath)) {
                    unlink($newPath);
                }
            }

            error_log(
                'Student profile update error: ' .
                $e->getMessage()
            );

            $this->setProfileMessage(
                $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'An unexpected error occurred while updating your profile.',
                'error'
            );
        }

        $this->redirectToProfile();
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT ENROLLMENTS
    |--------------------------------------------------------------------------
    */

    public function enrollments(): void
    {
        $userId = $this->checkStudentAccess();

        $enrollments = $this->enrollmentModel->getMyEnrollments($userId);
        $student = $this->studentModel->getMyProfile($userId);

        $this->renderStudentView('student_portal/enrollments', [
            'title'       => 'My Enrollment',
            'enrollments' => is_array($enrollments) ? $enrollments : [],
            'student'     => is_array($student) ? $student : [],
        ]);
    }

    public function applyForEnrollment(): void
    {
        $this->checkStudentAccess();
        $_SESSION['flash_error'] = 'Enrollment application action is not yet implemented.';
        header('Location: /student-portal/enrollments');
        exit;
    }

    public function reuploadDocument(): void
    {
        $this->checkStudentAccess();
        $_SESSION['flash_error'] = 'Document reupload action is not yet implemented.';
        header('Location: /student-portal/profile');
        exit;
    }

    public function viewApplicantDocument(): void
    {
        $this->checkStudentAccess();
        http_response_code(404);
        echo 'Document preview not available.';
    }

    public function downloadApplicantDocument(): void
    {
        $this->checkStudentAccess();
        http_response_code(404);
        echo 'Document download not available.';
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT GRADES
    |--------------------------------------------------------------------------
    */

    public function grades(): void
    {
        $userId = $this->checkStudentAccess();

        $grades = $this->gradeModel->getMyGrades($userId);

        $this->renderStudentView('student_portal/grades', [
            'title' => 'My Grades',
            'grades' => is_array($grades) ? $grades : []
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT ASSESSMENTS
    |--------------------------------------------------------------------------
    */

    public function assessments(): void
    {
        $userId = $this->checkStudentAccess();

        $assessments = $this->assessmentModel->getMyAssessments($userId);

        $this->renderStudentView('student_portal/assessment', [
            'title' => 'My Assessment',
            'assessments' => is_array($assessments) ? $assessments : []
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT PAYMENTS
    |--------------------------------------------------------------------------
    */

    public function payments(): void
    {
        $userId = $this->checkStudentAccess();

        $payments = $this->paymentModel->getMyPayments($userId);

        $this->renderStudentView('student_portal/payments', [
            'title' => 'My Payments',
            'payments' => is_array($payments) ? $payments : []
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | STUDENT CLASS SCHEDULE
    |--------------------------------------------------------------------------
    */

    public function classSchedule(): void
    {
        $userId = $this->checkStudentAccess();

        $schedules = $this->scheduleModel->getMySchedule($userId);

        $this->renderStudentView('student_portal/class_schedule', [
            'title' => 'My Class Schedule',
            'schedules' => is_array($schedules) ? $schedules : []
        ]);
    }
}