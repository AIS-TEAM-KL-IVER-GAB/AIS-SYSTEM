
<?php

class StudentPortalController extends \BaseController
{
    private \Student $studentModel;
    private \Enrollment $enrollmentModel;
    private \Grade $gradeModel;
    private \Assessment $assessmentModel;
    private \Payment $paymentModel;
    private \ClassSchedule $scheduleModel;

    private const PROFILE_REGION = 'Region III - Central Luzon';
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
    | STUDENT ACCESS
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
            header('Location: /AIS/login');
            exit;
        }

        return (int) $_SESSION['user_id'];
    }

    private function redirectToProfile(): void
    {
        header('Location: /AIS/student-portal/profile');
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
        $caFile = 'C:/php-8.5.11/extras/ssl/cacert.pem';

        if (!file_exists($caFile)) {
            error_log('PSGC CA certificate not found: ' . $caFile);

            throw new RuntimeException(
                'PSGC SSL certificate file is missing.'
            );
        }

        $curl = curl_init($url);

        if ($curl === false) {
            throw new RuntimeException(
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
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);

        

        if ($response === false || $httpCode !== 200) {
            error_log(
                'PSGC API error: URL=' . $url .
                ' | HTTP=' . $httpCode .
                ' | cURL=' . $curlError
            );

            throw new RuntimeException(
                'Unable to verify your address. Please try again later.'
            );
        }

        $decoded = json_decode($response, true);

        if (
            !is_array($decoded) ||
            !isset($decoded['data']) ||
            !is_array($decoded['data'])
        ) {
            error_log('Invalid PSGC API response: ' . $url);

            throw new RuntimeException(
                'Invalid address information received from PSGC.'
            );
        }

        return $decoded['data'];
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
                'Genderqueer',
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
                throw new RuntimeException(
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
            throw new RuntimeException(
                'Please complete your Province, City/Municipality, and Barangay.'
            );
        }

        if (
            mb_strlen($province) > 150 ||
            mb_strlen($city) > 150 ||
            mb_strlen($barangay) > 150
        ) {
            throw new RuntimeException(
                'Invalid address information.'
            );
        }

        $provinces = $this->getPsgcItems(
            '/regions/0300000000/provinces'
        );

        $provinceItem = $this->findPsgcItemByName(
            $provinces,
            $province
        );

        if ($provinceItem === false) {
            throw new RuntimeException('Invalid province selected.');
        }

        $cities = $this->getPsgcItems(
            '/provinces/' .
            rawurlencode($provinceItem['code']) .
            '/cities-municipalities'
        );

        $cityItem = $this->findPsgcItemByName(
            $cities,
            $city
        );

        if ($cityItem === false) {
            throw new RuntimeException(
                'The selected city or municipality does not belong to the selected province.'
            );
        }

        $barangays = $this->getPsgcItems(
            '/cities-municipalities/' .
            rawurlencode($cityItem['code']) .
            '/barangays'
        );

        $barangayItem = $this->findPsgcItemByName(
            $barangays,
            $barangay
        );

        if ($barangayItem === false) {
            throw new RuntimeException(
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
            throw new RuntimeException(
                'Profile picture upload failed.'
            );
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            throw new RuntimeException(
                'Profile picture must not exceed 2MB.'
            );
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Invalid uploaded file.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedTypes[$mimeType])) {
            throw new RuntimeException(
                'Only JPG, PNG, and WEBP images are allowed.'
            );
        }

        if (getimagesize($file['tmp_name']) === false) {
            throw new RuntimeException('Invalid image file.');
        }

        $uploadDirectory =
            BASE_PATH . '/public/uploads/profile_pictures';

        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true) &&
            !is_dir($uploadDirectory)
        ) {
            throw new RuntimeException(
                'Unable to create upload directory.'
            );
        }

        $fileName = bin2hex(random_bytes(16))
            . '.'
            . $allowedTypes[$mimeType];

        $destination = $uploadDirectory . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException(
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

    /*
    |--------------------------------------------------------------------------
    | STUDENT PROFILE
    |--------------------------------------------------------------------------
    */

    public function profile(): void
    {
        $userId = $this->checkStudentAccess();

        $student = $this->studentModel->getMyProfile($userId);

        if (!$student) {
            $this->view('student_portal/profile', [
                'student' => false,
                'message' => 'Student profile not found.',
                'messageType' => 'error',
                'missingFields' => []
            ]);

            return;
        }

        $message = $_SESSION['profile_message'] ?? null;
        $messageType = $_SESSION['profile_message_type'] ?? 'success';
        $missingFields = $_SESSION['profile_missing_fields'] ?? [];

        unset(
            $_SESSION['profile_message'],
            $_SESSION['profile_message_type'],
            $_SESSION['profile_missing_fields']
        );

        $this->view('student_portal/profile', [
            'student' => $student,
            'message' => $message,
            'messageType' => $messageType,
            'missingFields' => $missingFields,
            'csrfToken' => $this->getCsrfToken()
        ]);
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

        $data = [
            'first_name' => $student['first_name'] ?? '',
            'middle_name' => trim((string) ($_POST['middle_name'] ?? '')),
            'last_name' => $student['last_name'] ?? '',

            'birth_date' => trim((string) ($_POST['birth_date'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'contact_number' => trim((string) ($_POST['contact_number'] ?? '')),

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

        // Check every required field and report all missing fields.
        $missingFields = $this->getMissingRequiredFields($data);

        if (!empty($missingFields)) {
            $_SESSION['profile_missing_fields'] = $missingFields;

            $this->setProfileMessage(
                'Please complete all required fields before saving your profile.',
                'error'
            );

            $this->redirectToProfile();
        }

        // Validate email.
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->setProfileMessage(
                'Please enter a valid email address.',
                'error'
            );

            $this->redirectToProfile();
        }

        // Validate birth date.
        $date = DateTime::createFromFormat('Y-m-d', $data['birth_date']);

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
                throw new RuntimeException(
                    'House No. / Lot No. / Street must not exceed 300 characters.'
                );
            }

            if (mb_strlen($data['religion']) > 100) {
                throw new RuntimeException(
                    'Religion must not exceed 100 characters.'
                );
            }

            if (mb_strlen($data['zip_code']) > 10) {
                throw new RuntimeException(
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
                throw new RuntimeException(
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

        } catch (Throwable $e) {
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
                $e instanceof RuntimeException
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

        $this->view('student_portal/enrollments', [
            'enrollments' => $enrollments
        ]);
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

        $this->view('student_portal/grades', [
            'grades' => $grades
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

        $this->view('student_portal/assessment', [
            'assessments' => $assessments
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

        $this->view('student_portal/payments', [
            'payments' => $payments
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

        $this->view('student_portal/class_schedule', [
            'schedules' => $schedules
        ]);
    }
}
