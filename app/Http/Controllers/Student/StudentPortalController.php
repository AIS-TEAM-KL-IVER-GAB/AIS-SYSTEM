
<?php

class StudentPortalController extends \BaseController
{
    private \Student $studentModel;
    private \Enrollment $enrollmentModel;
    private \Grade $gradeModel;
    private \Assessment $assessmentModel;
    private \Payment $paymentModel;
    private \ClassSchedule $scheduleModel;
    private \Section $sectionModel;
    private \StudentDocument $documentModel;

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
        $this->sectionModel = new \Section();
        $this->documentModel = new \StudentDocument();
        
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
| ENROLLMENT AND DOCUMENT CSRF PROTECTION
|--------------------------------------------------------------------------
*/

private function getDocumentCsrfToken(): string
{
    if (empty($_SESSION['document_csrf_token'])) {
        $_SESSION['document_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['document_csrf_token'];
}

private function validateDocumentCsrfToken(): bool
{
    $submittedToken = $_POST['document_csrf_token'] ?? '';
    $sessionToken = $_SESSION['document_csrf_token'] ?? '';

    return is_string($submittedToken)
        && is_string($sessionToken)
        && $sessionToken !== ''
        && hash_equals($sessionToken, $submittedToken);
}

private function setEnrollmentMessage(
    string $message,
    string $type = 'success'
): void {
    $_SESSION['enrollment_message'] = $message;
    $_SESSION['enrollment_message_type'] = $type;
}

private function redirectToEnrollments(): void
{
    header('Location: /AIS/student-portal/enrollments');
    exit;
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

    $student = $this->studentModel->getMyProfile($userId);

    $enrollments = $this->enrollmentModel->getMyEnrollments($userId);

    /*
    |--------------------------------------------------------------------------
    | LOAD DOCUMENTS FOR EACH ENROLLMENT
    |--------------------------------------------------------------------------
    |
    | Applicant admission documents:
    |   applicant_documents
    |   applicant_document_reviews
    |
    | Legacy enrollment documents:
    |   student_documents
    |   document_reviews
    |
    */

    foreach ($enrollments as $index => $enrollment) {

        $enrollmentId = (int) ($enrollment['enrollment_id'] ?? 0);

        $applicationId = (int) (
            $enrollment['source_application_id'] ?? 0
        );

        if ($applicationId > 0) {

            // Documents submitted during applicant registration.
            $enrollments[$index]['latest_documents'] =
                $this->documentModel->getLatestApplicantDocuments(
                    $applicationId
                );

            // Applicant document review history.
            $enrollments[$index]['document_history'] =
                $this->documentModel->getApplicantDocumentHistory(
                    $applicationId
                );

            $enrollments[$index]['document_source'] = 'applicant';

        } else {

            // Preserve the existing student enrollment document workflow.
            $enrollments[$index]['latest_documents'] =
                $this->documentModel->getLatestDocuments(
                    $enrollmentId
                );

            $enrollments[$index]['document_history'] =
                $this->documentModel->getDocumentHistory(
                    $enrollmentId
                );

            $enrollments[$index]['document_source'] = 'student';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | AVAILABLE SECTIONS
    |--------------------------------------------------------------------------
    */

    $availableSections = [];

    if ($student) {
        $availableSections = $this->sectionModel->getAvailableForStudent(
            (int) $student['student_id']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SESSION MESSAGES
    |--------------------------------------------------------------------------
    */

    $message = $_SESSION['enrollment_message'] ?? null;

    $messageType = $_SESSION['enrollment_message_type'] ?? 'success';

    unset(
        $_SESSION['enrollment_message'],
        $_SESSION['enrollment_message_type']
    );

    /*
    |--------------------------------------------------------------------------
    | LOAD VIEW
    |--------------------------------------------------------------------------
    */

    $this->view('student_portal/enrollments', [
        'student' => $student,
        'enrollments' => $enrollments,
        'availableSections' => $availableSections,
        'documentCsrfToken' => $this->getDocumentCsrfToken(),
        'message' => $message,
        'messageType' => $messageType,
    ]);
}


/*
|--------------------------------------------------------------------------
| STUDENT ENROLLMENT APPLICATION
|--------------------------------------------------------------------------
*/

public function applyForEnrollment(): void
{
    $userId = $this->checkStudentAccess();
    $storedPaths = [];

    try {
        // Validate request method.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new RuntimeException('Invalid request method.');
        }

        // Validate CSRF token.
        if (!$this->validateDocumentCsrfToken()) {
            throw new RuntimeException(
                'Your session has expired. Please try again.'
            );
        }

        // Resolve student using the logged-in account.
        $student = $this->studentModel->getMyProfile($userId);

        if (!$student) {
            throw new RuntimeException(
                'Student profile not found.'
            );
        }

        // Validate selected section.
        $sectionId = filter_var(
            $_POST['section_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$sectionId || $sectionId < 1) {
            throw new RuntimeException(
                'Please select a valid section.'
            );
        }

        // Required document types.
        $requiredDocuments = [
            'birth_certificate',
            'form_138',
            'good_moral',
            'transfer_credentials',
            'id_picture',
        ];

        if (
            !isset($_FILES['documents']) ||
            !is_array($_FILES['documents'])
        ) {
            throw new RuntimeException(
                'Please upload all required documents.'
            );
        }

        $fileInput = $_FILES['documents'];
        $validatedUploads = [];

        $maxFileSize = 5 * 1024 * 1024;

        $mimeExtensions = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ];

        // Validate all files before moving any file.
        foreach ($requiredDocuments as $type) {

            if (
                !isset(
                    $fileInput['name'][$type],
                    $fileInput['tmp_name'][$type],
                    $fileInput['error'][$type],
                    $fileInput['size'][$type]
                )
            ) {
                throw new RuntimeException(
                    'Missing required document: ' . $type
                );
            }

            $originalName = (string) $fileInput['name'][$type];
            $temporaryPath = (string) $fileInput['tmp_name'][$type];
            $uploadError = (int) $fileInput['error'][$type];
            $fileSize = (int) $fileInput['size'][$type];

            if ($uploadError !== UPLOAD_ERR_OK) {
                throw new RuntimeException(
                    'There was a problem uploading ' . $type .
                    '. Please check the file and try again.'
                );
            }

            if (
                $temporaryPath === '' ||
                !is_uploaded_file($temporaryPath)
            ) {
                throw new RuntimeException(
                    'Invalid uploaded file: ' . $type
                );
            }

            if ($fileSize <= 0 || $fileSize > $maxFileSize) {
                throw new RuntimeException(
                    'Each document must not exceed 5 MB.'
                );
            }

            // Detect actual MIME type.
            $finfo = finfo_open(FILEINFO_MIME_TYPE);

            if ($finfo === false) {
                throw new RuntimeException(
                    'Unable to validate uploaded files.'
                );
            }

            $mimeType = finfo_file($finfo, $temporaryPath);
            finfo_close($finfo);

           

            if (
                !is_string($mimeType) ||
                !isset($mimeExtensions[$mimeType])
            ) {
                throw new RuntimeException(
                    'Only PDF, JPG, JPEG, and PNG files are allowed.'
                );
            }

            // ID picture must be an image.
            if (
                $type === 'id_picture' &&
                !in_array($mimeType, [
                    'image/jpeg',
                    'image/png'
                ], true)
            ) {
                throw new RuntimeException(
                    'The ID Picture must be JPG, JPEG, or PNG.'
                );
            }

            // Sanitize original filename.
            $originalName = basename(
                str_replace('\\', '/', $originalName)
            );

            $originalName = substr($originalName, 0, 255);

            if ($originalName === '') {
                throw new RuntimeException(
                    'Invalid original filename.'
                );
            }

            $validatedUploads[$type] = [
                'temporary_path' => $temporaryPath,
                'original_filename' => $originalName,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'extension' => $mimeExtensions[$mimeType],
            ];
        }

        // Private document storage directory.
        $storageDirectory = dirname(__DIR__, 4)
            . '/storage/app/student_documents';

        if (
            !is_dir($storageDirectory) &&
            !mkdir($storageDirectory, 0700, true) &&
            !is_dir($storageDirectory)
        ) {
            throw new RuntimeException(
                'Unable to create private document storage.'
            );
        }

        if (!is_writable($storageDirectory)) {
            throw new RuntimeException(
                'Private document storage is not writable.'
            );
        }

        $documentRecords = [];

        // Move validated files to private storage.
        foreach ($validatedUploads as $type => $upload) {

            $storedFilename = bin2hex(random_bytes(16))
                . '.'
                . $upload['extension'];

            $destination = $storageDirectory
                . DIRECTORY_SEPARATOR
                . $storedFilename;

            if (
                !move_uploaded_file(
                    $upload['temporary_path'],
                    $destination
                )
            ) {
                throw new RuntimeException(
                    'Unable to save one of the uploaded documents.'
                );
            }

            $storedPaths[] = $destination;

            $documentRecords[] = [
                'document_type' => $type,
                'original_filename' => $upload['original_filename'],
                'stored_filename' => $storedFilename,
                'mime_type' => $upload['mime_type'],
                'file_size' => $upload['file_size'],
            ];
        }

        // Create enrollment and all document records
        // in one database transaction.
        $enrollmentId = $this->enrollmentModel
            ->createStudentApplication(
                (int) $student['student_id'],
                (int) $sectionId,
                $documentRecords
            );

        // Rotate CSRF token after successful submission.
        unset($_SESSION['document_csrf_token']);

        $this->setEnrollmentMessage(
            'Your enrollment application and required documents '
            . 'have been submitted successfully. '
            . 'Please wait for the Registrar to review your documents.',
            'success'
        );

    } catch (Throwable $e) {

        // Remove moved files if the application failed.
        foreach ($storedPaths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        error_log(
            'Student enrollment application error: '
            . $e->getMessage()
        );

        $message = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to submit your enrollment application. Please try again.';

        $this->setEnrollmentMessage($message, 'error');
    }

    $this->redirectToEnrollments();
}

    /*
    |--------------------------------------------------------------------------
    | STUDENT GRADES
    |--------------------------------------------------------------------------
    */



/*
|--------------------------------------------------------------------------
| RE-UPLOAD REJECTED STUDENT DOCUMENT
|--------------------------------------------------------------------------
*/

public function reuploadDocument(): void
{
    $userId = $this->checkStudentAccess();
    $storedPath = null;

    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new RuntimeException('Invalid request method.');
        }

        if (!$this->validateDocumentCsrfToken()) {
            throw new RuntimeException(
                'Your session has expired. Please try again.'
            );
        }

        $documentId = filter_var(
            $_POST['document_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$documentId || $documentId < 1) {
            throw new RuntimeException('Invalid document information.');
        }

        // Verify that the document belongs to the logged-in student.
        $document = $this->documentModel->findForStudent(
            (int) $documentId,
            $userId
        );

        if (!$document) {
            throw new RuntimeException('Document not found.');
        }

        // Only rejected documents may be re-uploaded.
        if (strtolower($document['document_status']) !== 'rejected') {
            throw new RuntimeException(
                'Only rejected documents can be re-uploaded.'
            );
        }

        // Do not allow re-upload after the enrollment is no longer pending.
        if (strtolower($document['enrollment_status']) !== 'pending') {
            throw new RuntimeException(
                'Documents can only be re-uploaded while the application is pending.'
            );
        }

        $enrollmentId = (int) $document['enrollment_id'];
        $documentType = $document['document_type'];

        // Verify that this is still the latest upload of this document type.
        $latestDocuments = $this->documentModel->getLatestDocuments(
            $enrollmentId
        );

        $isLatest = false;

        foreach ($latestDocuments as $latest) {
            if (
                $latest['document_type'] === $documentType &&
                (int) $latest['document_id'] === (int) $documentId
            ) {
                $isLatest = true;
                break;
            }
        }

        if (!$isLatest) {
            throw new RuntimeException(
                'This document has already been replaced. Please refresh the page.'
            );
        }

        // Validate uploaded file.
        if (
            !isset($_FILES['document_file']) ||
            !is_array($_FILES['document_file'])
        ) {
            throw new RuntimeException('Please select a file to upload.');
        }

        $file = $_FILES['document_file'];

        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        $originalName = (string) ($file['name'] ?? '');
        $fileSize = (int) ($file['size'] ?? 0);

        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new RuntimeException(
                'There was a problem uploading the document. Please try again.'
            );
        }

        if (
            $temporaryPath === '' ||
            !is_uploaded_file($temporaryPath)
        ) {
            throw new RuntimeException('Invalid uploaded file.');
        }

        $maxFileSize = 5 * 1024 * 1024;

        if ($fileSize <= 0 || $fileSize > $maxFileSize) {
            throw new RuntimeException(
                'The document must not exceed 5 MB.'
            );
        }

        $mimeExtensions = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            throw new RuntimeException(
                'Unable to validate the uploaded file.'
            );
        }

        $mimeType = finfo_file($finfo, $temporaryPath);
        finfo_close($finfo);

        if (
            !is_string($mimeType) ||
            !isset($mimeExtensions[$mimeType])
        ) {
            throw new RuntimeException(
                'Only PDF, JPG, JPEG, and PNG files are allowed.'
            );
        }

        // ID pictures must be image files.
        if (
            $documentType === 'id_picture' &&
            !in_array($mimeType, ['image/jpeg', 'image/png'], true)
        ) {
            throw new RuntimeException(
                'The ID Picture must be JPG, JPEG, or PNG.'
            );
        }

        $originalName = basename(
            str_replace('\\', '/', $originalName)
        );

        $originalName = substr($originalName, 0, 255);

        if ($originalName === '') {
            throw new RuntimeException('Invalid original filename.');
        }

        // Use the same private storage directory as the initial upload.
        $storageDirectory = dirname(__DIR__, 4)
            . '/storage/app/student_documents';

        if (
            !is_dir($storageDirectory) &&
            !mkdir($storageDirectory, 0700, true) &&
            !is_dir($storageDirectory)
        ) {
            throw new RuntimeException(
                'Unable to create private document storage.'
            );
        }

        if (!is_writable($storageDirectory)) {
            throw new RuntimeException(
                'Private document storage is not writable.'
            );
        }

        $storedFilename = bin2hex(random_bytes(16))
            . '.'
            . $mimeExtensions[$mimeType];

        $destination = $storageDirectory
            . DIRECTORY_SEPARATOR
            . $storedFilename;

        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException(
                'Unable to save the uploaded document.'
            );
        }

        $storedPath = $destination;

        // Create a NEW document record.
        // The previous rejected upload and review history are preserved.
        $this->documentModel->create([
            'enrollment_id' => $enrollmentId,
            'document_type' => $documentType,
            'original_filename' => $originalName,
            'stored_filename' => $storedFilename,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ]);

        unset($_SESSION['document_csrf_token']);

        $this->setEnrollmentMessage(
            'Your replacement document has been uploaded successfully. '
            . 'Please wait for the Registrar to review it.',
            'success'
        );

    } catch (Throwable $e) {

        if ($storedPath !== null && is_file($storedPath)) {
            unlink($storedPath);
        }

        error_log(
            'Student document re-upload error: '
            . $e->getMessage()
        );

        $message = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to re-upload the document. Please try again.';

        $this->setEnrollmentMessage($message, 'error');
    }

    $this->redirectToEnrollments();
}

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
    /*
    |--------------------------------------------------------------------------
    | VIEW / DOWNLOAD APPLICANT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function viewApplicantDocument(): void
    {
        $this->serveApplicantDocument(false);
    }

    public function downloadApplicantDocument(): void
    {
        $this->serveApplicantDocument(true);
    }

    private function serveApplicantDocument(bool $download): void
    {
        // Verify that the logged-in account is a Student.
        $userId = $this->checkStudentAccess();

        $documentId = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if (!$documentId || $documentId <= 0) {
            http_response_code(404);
            exit('Document not found.');
        }

        // Verify document ownership before accessing the private file.
        $applicantDocumentModel = new \ApplicantDocument();

        $document = $applicantDocumentModel->findOwnedDocument(
            (int) $documentId,
            $userId
        );

        if (!$document) {
            http_response_code(404);
            exit('Document not found.');
        }

        // Applicant documents are stored outside the public directory.
        $storageDirectory = BASE_PATH . '/storage/applicant_documents';

        $realDirectory = realpath($storageDirectory);

        if ($realDirectory === false) {
            http_response_code(404);
            exit('Document file not found.');
        }

        $storedFilename = (string) $document['stored_filename'];

        // Reject filenames containing directory traversal.
        if (
            $storedFilename === '' ||
            basename($storedFilename) !== $storedFilename
        ) {
            http_response_code(404);
            exit('Document file not found.');
        }

        $filePath = realpath(
            $realDirectory . DIRECTORY_SEPARATOR . $storedFilename
        );

        // Ensure the resolved file remains inside the private directory.
        if (
            $filePath === false ||
            !str_starts_with(
                $filePath,
                $realDirectory . DIRECTORY_SEPARATOR
            ) ||
            !is_file($filePath) ||
            !is_readable($filePath)
        ) {
            http_response_code(404);
            exit('Document file not found.');
        }

        // Verify the actual file MIME type.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($filePath);

        $allowedMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ];

        if (!in_array($mimeType, $allowedMimes, true)) {
            http_response_code(415);
            exit('Unsupported document type.');
        }

        $originalFilename = (string) (
            $document['original_filename'] ?? 'document'
        );

        $originalFilename = basename(
            str_replace('\\', '/', $originalFilename)
        );

        if ($originalFilename === '') {
            $originalFilename = 'document';
        }

        // Provide a safe fallback filename for older browsers.
        $fallbackFilename = preg_replace(
            '/[^A-Za-z0-9._-]/',
            '_',
            $originalFilename
        );

        if (!$fallbackFilename) {
            $fallbackFilename = 'document';
        }

        // Prevent accidental output from corrupting the file response.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $mimeType);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Pragma: no-cache');

        header(
            'Content-Disposition: '
            . ($download ? 'attachment' : 'inline')
            . '; filename="' . $fallbackFilename . '"'
            . "; filename*=UTF-8''" . rawurlencode($originalFilename)
        );

        header('Content-Length: ' . filesize($filePath));

        readfile($filePath);
        exit;
    }
}
