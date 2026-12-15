<?php

class ApplicantProfileController extends \BaseController
{
    private \Applicant $applicant;

    private const PROFILE_REGION = 'Region III - Central Luzon';

    private const PSGC_API = 'https://psgc.cloud/api/v2';

    private const CA_FILE = 'C:/php-8.5.11/extras/ssl/cacert.pem';

    private const DROPDOWN_OPTIONS = [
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

    public function __construct()
    {
        $this->applicant = new \Applicant();
    }

    /**
     * Record applicant profile activity.
     */
    private function recordApplicantProfileAudit(
        int $userId,
        string $action,
        string $description
    ): void {
        try {
            $username = (string) (
                $_SESSION['username']
                ?? $_SESSION['user_name']
                ?? 'Applicant'
            );

            $auditLog = new \AuditLog();

            $auditLog->log(
                $userId,
                $username,
                $action,
                'Applicant Profile',
                $description
            );

        } catch (\Throwable $e) {
            error_log(
                'Applicant Profile Audit Error: '
                . $e->getMessage()
            );
        }
    }

    /**
     * Display applicant personal information form.
     */
    public function edit(): void
    {
        \AuthMiddleware::handle(7);

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        try {
            $profile = $this->applicant->findByUserId($userId);

            if (!$profile) {
                http_response_code(404);
                exit('Applicant profile not found.');
            }

            if (
                !isset($_SESSION['applicant_profile_csrf']) ||
                !is_string($_SESSION['applicant_profile_csrf']) ||
                !preg_match(
                    '/\A[a-f0-9]{64}\z/',
                    $_SESSION['applicant_profile_csrf']
                )
            ) {
                $_SESSION['applicant_profile_csrf'] =
                    bin2hex(random_bytes(32));
            }

            $this->view('applicant/profile', [
                'title' => 'Personal Information - AIS',
                'profile' => $profile,
                'email' => $_SESSION['email'] ?? '',
                'csrfToken' => $_SESSION['applicant_profile_csrf']
            ]);

        } catch (\Throwable $e) {
            error_log(
                'Applicant Profile Error: ' . $e->getMessage()
            );

            http_response_code(500);
            exit('Unable to load personal information.');
        }
    }

    /**
     * Safely read scalar POST values.
     */
    private function collectProfileData(array &$errors): array
    {
        $fields = [
            'first_name',
            'middle_name',
            'last_name',
            'birth_date',
            'contact_number',
            'sex_at_birth',
            'birth_place',
            'civil_status',
            'citizenship',
            'religion',
            'province',
            'city',
            'barangay',
            'street_address',
            'zip_code'
        ];

        $data = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';

            if (!is_string($value)) {
                $errors[] = 'Invalid input received for '
                    . str_replace('_', ' ', $field) . '.';

                $data[$field] = '';
                continue;
            }

            $data[$field] = trim($value);
        }

        // Do not accept a user-supplied region value.
        $data['region'] = self::PROFILE_REGION;

        return $data;
    }

    /**
     * Validate field lengths against the database schema.
     */
    private function validateFieldLengths(array $data): array
    {
        $limits = [
            'first_name' => 100,
            'middle_name' => 100,
            'last_name' => 100,
            'contact_number' => 30,
            'sex_at_birth' => 30,
            'birth_place' => 150,
            'civil_status' => 50,
            'citizenship' => 100,
            'religion' => 100,
            'region' => 100,
            'province' => 100,
            'city' => 100,
            'barangay' => 100,
            'street_address' => 250,
            'zip_code' => 20
        ];

        $errors = [];

        foreach ($limits as $field => $limit) {
            if (mb_strlen($data[$field]) > $limit) {
                $errors[] = ucfirst(
                    str_replace('_', ' ', $field)
                ) . " must not exceed {$limit} characters.";
            }
        }

        return $errors;
    }

    /**
     * Validate dropdown selections.
     */
    private function validateDropdowns(array $data): array
    {
        $errors = [];

        foreach (self::DROPDOWN_OPTIONS as $field => $options) {
            $value = $data[$field];

            if (
                $value !== '' &&
                !in_array($value, $options, true)
            ) {
                $errors[] = 'Invalid selection for '
                    . str_replace('_', ' ', $field) . '.';
            }
        }

        return $errors;
    }

    /**
     * Validate birth date.
     */
    private function validateBirthDate(string $birthDate): array
    {
        if ($birthDate === '') {
            return [];
        }

        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $birthDate
        );

        $dateErrors = \DateTimeImmutable::getLastErrors();

        if (
            !$date ||
            $date->format('Y-m-d') !== $birthDate ||
            (
                $dateErrors !== false &&
                (
                    $dateErrors['warning_count'] > 0 ||
                    $dateErrors['error_count'] > 0
                )
            ) ||
            $date > new \DateTimeImmutable('today')
        ) {
            return ['Please provide a valid birth date.'];
        }

        return [];
    }

    /**
     * Validate contact number.
     */
    private function validateContactNumber(string $number): array
    {
        if ($number === '') {
            return [];
        }

        if (!preg_match('/\A[0-9+\-().\s]+\z/u', $number)) {
            return [
                'Contact number contains invalid characters.'
            ];
        }

        if (preg_match('/[0-9]/', $number) !== 1) {
            return [
                'Please provide a valid contact number.'
            ];
        }

        return [];
    }

    /**
     * Locate a usable CA certificate bundle.
     * Tries the configured path first, then php.ini settings.
     */
    private function getCaFile(): ?string
    {
        $candidates = [
            self::CA_FILE,
            (string) ini_get('curl.cainfo'),
            (string) ini_get('openssl.cafile'),
        ];

        foreach ($candidates as $path) {
            if ($path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Retrieve PSGC items securely.
     */
    private function getPsgcItems(string $endpoint): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException(
                'The address verification service is unavailable.'
            );
        }

        $caFile = $this->getCaFile();

        if ($caFile === null) {
            error_log(
                'Applicant PSGC CA certificate not found. Tried: '
                . self::CA_FILE
            );

            throw new \RuntimeException(
                'Address verification is temporarily unavailable.'
            );
        }

        $url = self::PSGC_API . $endpoint;

        $curl = curl_init($url);

        if ($curl === false) {
            throw new \RuntimeException(
                'Unable to connect to the address verification service.'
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
            ]
        ]);

        $response = curl_exec($curl);
        $httpCode = (int) curl_getinfo(
            $curl,
            CURLINFO_HTTP_CODE
        );

        $curlError = curl_error($curl);

        curl_close($curl);

        if ($response === false || $httpCode !== 200) {
            error_log(
                'Applicant PSGC API error: '
                . 'URL=' . $url
                . ' | HTTP=' . $httpCode
                . ' | cURL=' . $curlError
            );

            throw new \RuntimeException(
                'Unable to verify your address. Please try again later.'
            );
        }

        $decoded = json_decode($response, true);

        if (
            !is_array($decoded) ||
            !isset($decoded['data']) ||
            !is_array($decoded['data'])
        ) {
            error_log(
                'Invalid Applicant PSGC API response: ' . $url
            );

            throw new \RuntimeException(
                'Invalid address information received from PSGC.'
            );
        }

        return $decoded['data'];
    }

    /**
     * Find PSGC item by exact name.
     */
    private function findPsgcItemByName(
        array $items,
        string $name
    ): array|false {
        foreach ($items as $item) {
            if (
                isset($item['name'], $item['code']) &&
                is_string($item['name']) &&
                is_string($item['code']) &&
                mb_strtolower(trim($item['name'])) ===
                mb_strtolower(trim($name))
            ) {
                return $item;
            }
        }

        return false;
    }

    /**
     * Verify province, city, and barangay relationship.
     *
     * Address fields remain optional. However, if one is supplied,
     * all three must be completed and verified.
     */
    private function validateAddress(array $data): void
    {
        $province = $data['province'];
        $city = $data['city'];
        $barangay = $data['barangay'];

        if (
            $province === '' &&
            $city === '' &&
            $barangay === ''
        ) {
            return;
        }

        if (
            $province === '' ||
            $city === '' ||
            $barangay === ''
        ) {
            throw new \RuntimeException(
                'Please complete your Province, City/Municipality, and Barangay.'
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
            throw new \RuntimeException(
                'Invalid province selected.'
            );
        }

        $cities = $this->getPsgcItems(
            '/provinces/'
            . rawurlencode($provinceItem['code'])
            . '/cities-municipalities'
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

        $barangays = $this->getPsgcItems(
            '/cities-municipalities/'
            . rawurlencode($cityItem['code'])
            . '/barangays'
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

    /**
     * Render the profile form with validation errors.
     */
    private function showProfileWithErrors(
        int $userId,
        array $data,
        array $errors
    ): void {
        $profile = $this->applicant->findByUserId($userId) ?: [];

        $profile = array_merge($profile, $data);

        $this->view('applicant/profile', [
            'title' => 'Personal Information - AIS',
            'profile' => $profile,
            'email' => $_SESSION['email'] ?? '',
            'csrfToken' => $_SESSION['applicant_profile_csrf'],
            'errors' => $errors
        ]);
    }

    /**
     * Save applicant personal information.
     */
    public function update(): void
    {
        \AuthMiddleware::handle(7);

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $submittedToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['applicant_profile_csrf'] ?? '';

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $submittedToken) ||
            !preg_match('/\A[a-f0-9]{64}\z/', $sessionToken) ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(419);
            exit(
                'Invalid or expired form token. Please refresh the page.'
            );
        }

        $errors = [];

        $data = $this->collectProfileData($errors);

        $errors = array_merge(
            $errors,
            $this->validateFieldLengths($data),
            $this->validateDropdowns($data),
            $this->validateBirthDate($data['birth_date']),
            $this->validateContactNumber($data['contact_number'])
        );

        if ($data['first_name'] === '') {
            $errors[] = 'First name is required.';
        }

        if ($data['last_name'] === '') {
            $errors[] = 'Last name is required.';
        }

        if (!empty($errors)) {
            $this->showProfileWithErrors(
                $userId,
                $data,
                $errors
            );

            return;
        }

        try {
            $this->validateAddress($data);

            // Generate the next token before saving.
            $newToken = bin2hex(random_bytes(32));

            $updated = $this->applicant->updateProfile(
                $userId,
                $data
            );

            if (!$updated) {
                throw new \RuntimeException(
                    'Unable to update applicant profile.'
                );
            }

            $_SESSION['applicant_profile_csrf'] = $newToken;

            $this->recordApplicantProfileAudit(
                $userId,
                'UPDATE',
                'Updated applicant personal information.'
            );

            header(
                'Location: /AIS/applicant-portal/profile?updated=1'
            );

            exit;

        } catch (\Throwable $e) {
            error_log(
                'Applicant Profile Update Error: '
                . $e->getMessage()
            );

            $message = $e instanceof \RuntimeException
                ? $e->getMessage()
                : 'Unable to save your information. Please try again.';

            $this->showProfileWithErrors(
                $userId,
                $data,
                [$message]
            );
        }
    }
}