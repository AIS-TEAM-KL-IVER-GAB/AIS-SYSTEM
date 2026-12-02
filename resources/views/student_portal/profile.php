
<?php
/** @var array $student */
/** @var string $csrfToken */
/** @var string|null $message */
/** @var string $messageType */
/** @var array $missingFields */

$student = $student ?? [];
$csrfToken = $csrfToken ?? '';
$message = $message ?? '';
$messageType = $messageType ?? 'success';
$missingFields = $missingFields ?? [];

function profileEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$firstName = $student['first_name'] ?? '';
$middleName = $student['middle_name'] ?? '';
$lastName = $student['last_name'] ?? '';
$birthDate = $student['birth_date'] ?? '';
$email = $student['email'] ?? '';
$contactNumber = $student['contact_number'] ?? '';
$sexAtBirth = $student['sex_at_birth'] ?? '';
$birthPlace = $student['birth_place'] ?? '';
$civilStatus = $student['civil_status'] ?? '';
$sexualOrientation = $student['sexual_orientation'] ?? '';
$genderIdentity = $student['gender_identity'] ?? '';
$citizenship = $student['citizenship'] ?? '';
$religion = $student['religion'] ?? '';

$region = 'Region III - Central Luzon';
$province = $student['province'] ?? '';
$city = $student['city'] ?? '';
$barangay = $student['barangay'] ?? '';

$houseLotStreet = trim(
    (string) ($student['house_lot_no'] ?? '') . ' ' .
    (string) ($student['street'] ?? '')
);

$zipCode = $student['zip_code'] ?? '';

$profilePicture = $student['profile_picture'] ?? '';
$pictureUrl = '';

if ($profilePicture !== '') {
    if (
        str_starts_with($profilePicture, 'http://') ||
        str_starts_with($profilePicture, 'https://')
    ) {
        $pictureUrl = $profilePicture;
    } else {
        $pictureUrl = '/uploads/profile_pictures/' .
            rawurlencode(basename($profilePicture));
    }
}

$sexOptions = [
    'Female',
    'Male'
];

$civilStatusOptions = [
    'Divorced',
    'Married',
    'Separated',
    'Single',
    'Widowed'
];

$sexualOrientationOptions = [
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
];

$genderIdentityOptions = [
    'Man',
    'Woman',
    'Agender',
    'Genderqueer',
    'Non-binary',
    'Transgender Man',
    'Transgender Woman',
    'Other',
    'Decline to Answer'
];

$citizenshipOptions = [
    'American',
    'Chinese',
    'Filipino',
    'German',
    'Indian',
    'Japanese',
    'Korean',
    'Taiwanese',
    'Others'
];

$requiredFieldNames = [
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
    'zip_code' => 'ZIP Code'
];
?>

<style>
.profile-container {
    max-width: 1100px;
    margin: 0 auto;
}

.profile-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
}

.profile-section-title {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 18px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5e7eb;
    color: #1f2937;
}

.profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.profile-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.profile-field.full-width {
    grid-column: 1 / -1;
}

.profile-field label {
    font-size: 14px;
    font-weight: 600;
    color: #374151;
}

.required-mark {
    color: #dc2626;
    font-weight: 700;
}

.profile-field input,
.profile-field select {
    width: 100%;
    min-height: 42px;
    padding: 9px 12px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #fff;
    color: #111827;
    font-size: 14px;
    box-sizing: border-box;
}

.profile-field input:focus,
.profile-field select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}

.profile-field input[readonly],
.profile-field input:disabled,
.profile-field select:disabled {
    background: #f3f4f6;
    color: #6b7280;
    cursor: not-allowed;
}

.profile-field .field-error {
    border-color: #dc2626 !important;
    background: #fff7f7;
}

.field-error-text {
    color: #dc2626;
    font-size: 12px;
    display: none;
}

.field-error-text.visible {
    display: block;
}

.profile-picture-area {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.profile-picture-preview {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #e5e7eb;
    background: #f3f4f6;
}

.profile-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    flex-wrap: wrap;
    margin-top: 20px;
}

.profile-button {
    border: 0;
    border-radius: 7px;
    padding: 10px 18px;
    font-weight: 600;
    cursor: pointer;
    font-size: 14px;
}

.profile-button-primary {
    background: #2563eb;
    color: #fff;
}

.profile-button-secondary {
    background: #e5e7eb;
    color: #1f2937;
}

.profile-button:hover {
    opacity: .9;
}

.profile-alert {
    padding: 14px 16px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.profile-alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.profile-alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.profile-alert ul {
    margin: 9px 0 0 20px;
    padding: 0;
}

.profile-alert li {
    margin-bottom: 4px;
}

.profile-help {
    font-size: 12px;
    color: #6b7280;
}

@media (max-width: 700px) {
    .profile-grid {
        grid-template-columns: 1fr;
    }

    .profile-field.full-width {
        grid-column: auto;
    }

    .profile-card {
        padding: 16px;
    }
}
</style>

<div class="profile-container">

    <h2 style="margin-bottom:20px;">My Profile</h2>

    <?php if ($message !== ''): ?>
        <div class="profile-alert <?= $messageType === 'error' ? 'profile-alert-error' : 'profile-alert-success' ?>">
            <strong>
                <?= $messageType === 'error' ? 'Please check your information.' : 'Success!' ?>
            </strong>

            <div><?= profileEscape($message) ?></div>

            <?php if (!empty($missingFields)): ?>
                <strong style="display:block;margin-top:12px;">
                    The following fields are required:
                </strong>

                <ul>
                    <?php foreach ($missingFields as $field): ?>
                        <li><?= profileEscape($field) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div
        id="clientValidationMessage"
        class="profile-alert profile-alert-error"
        style="display:none;"
        role="alert"
        aria-live="polite"
    >
        <strong>Please complete the required fields.</strong>
        <div>The following fields are missing:</div>
        <ul id="clientMissingFields"></ul>
    </div>

    <form
        id="studentProfileForm"
        action="/AIS/student-portal/profile/update"
        method="POST"
        enctype="multipart/form-data"
        novalidate
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= profileEscape($csrfToken) ?>"
        >

        <!-- PROFILE PICTURE -->
        <div class="profile-card">
            <h3 class="profile-section-title">Profile Picture</h3>

            <div class="profile-picture-area">

                <?php if ($pictureUrl !== ''): ?>

                    <img
                        id="profilePicturePreview"
                        class="profile-picture-preview"
                        src="<?= profileEscape($pictureUrl) ?>"
                        alt="Profile Picture"
                    >

                <?php else: ?>

                    <div
                        id="profilePicturePlaceholder"
                        class="profile-picture-preview"
                        style="display:flex;align-items:center;justify-content:center;"
                    >
                        <span style="font-size:42px;color:#9ca3af;">&#128100;</span>
                    </div>

                    <img
                        id="profilePicturePreview"
                        class="profile-picture-preview"
                        src=""
                        alt="Profile Picture Preview"
                        style="display:none;"
                    >

                <?php endif; ?>

                <div class="profile-field">
                    <label for="profile_picture">Upload Profile Picture</label>

                    <input
                        type="file"
                        name="profile_picture"
                        id="profile_picture"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <span class="profile-help">
                        JPG, PNG, or WEBP. Maximum file size: 2MB.
                    </span>
                </div>

            </div>
        </div>

        <!-- PERSONAL INFORMATION -->
        <div class="profile-card">
            <h3 class="profile-section-title">Personal Information</h3>

            <div class="profile-grid">

                <div class="profile-field">
                    <label for="first_name">First Name</label>
                    <input
                        type="text"
                        id="first_name"
                        value="<?= profileEscape($firstName) ?>"
                        readonly
                    >
                </div>

                <div class="profile-field">
                    <label for="middle_name">Middle Name</label>
                    <input
                        type="text"
                        name="middle_name"
                        id="middle_name"
                        value="<?= profileEscape($middleName) ?>"
                        maxlength="100"
                    >
                </div>

                <div class="profile-field">
                    <label for="last_name">Last Name</label>
                    <input
                        type="text"
                        id="last_name"
                        value="<?= profileEscape($lastName) ?>"
                        readonly
                    >
                </div>

                <div class="profile-field">
                    <label for="birth_date">
                        Date of Birth <span class="required-mark">*</span>
                    </label>

                    <input
                        type="date"
                        name="birth_date"
                        id="birth_date"
                        value="<?= profileEscape($birthDate) ?>"
                        data-required="true"
                    >

                    <span class="field-error-text">Date of Birth is required.</span>
                </div>

                <div class="profile-field">
                    <label for="email">
                        Email Address <span class="required-mark">*</span>
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="<?= profileEscape($email) ?>"
                        maxlength="150"
                        data-required="true"
                    >

                    <span class="field-error-text">Email Address is required.</span>
                </div>

                <div class="profile-field">
                    <label for="contact_number">
                        Contact Number <span class="required-mark">*</span>
                    </label>

                    <input
                        type="text"
                        name="contact_number"
                        id="contact_number"
                        value="<?= profileEscape($contactNumber) ?>"
                        maxlength="30"
                        data-required="true"
                    >

                    <span class="field-error-text">Contact Number is required.</span>
                </div>

                <div class="profile-field">
                    <label for="sex_at_birth">
                        Sex at Birth <span class="required-mark">*</span>
                    </label>

                    <select
                        name="sex_at_birth"
                        id="sex_at_birth"
                        data-required="true"
                    >
                        <option value="">Select Sex at Birth</option>

                        <?php foreach ($sexOptions as $option): ?>
                            <option
                                value="<?= profileEscape($option) ?>"
                                <?= $sexAtBirth === $option ? 'selected' : '' ?>
                            >
                                <?= profileEscape($option) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <span class="field-error-text">Sex at Birth is required.</span>
                </div>

                <div class="profile-field">
                    <label for="birth_place">
                        Place of Birth <span class="required-mark">*</span>
                    </label>

                    <input
                        type="text"
                        name="birth_place"
                        id="birth_place"
                        value="<?= profileEscape($birthPlace) ?>"
                        maxlength="150"
                        data-required="true"
                    >

                    <span class="field-error-text">Place of Birth is required.</span>
                </div>

                <div class="profile-field">
                    <label for="civil_status">
                        Civil Status <span class="required-mark">*</span>
                    </label>

                    <select
                        name="civil_status"
                        id="civil_status"
                        data-required="true"
                    >
                        <option value="">Select Civil Status</option>

                        <?php foreach ($civilStatusOptions as $option): ?>
                            <option
                                value="<?= profileEscape($option) ?>"
                                <?= $civilStatus === $option ? 'selected' : '' ?>
                            >
                                <?= profileEscape($option) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <span class="field-error-text">Civil Status is required.</span>
                </div>

                <div class="profile-field">
                    <label for="sexual_orientation">Sexual Orientation</label>

                    <select
                        name="sexual_orientation"
                        id="sexual_orientation"
                    >
                        <option value="">Select Sexual Orientation</option>

                        <?php foreach ($sexualOrientationOptions as $option): ?>
                            <option
                                value="<?= profileEscape($option) ?>"
                                <?= $sexualOrientation === $option ? 'selected' : '' ?>
                            >
                                <?= profileEscape($option) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="profile-field">
                    <label for="gender_identity">Gender Identity</label>

                    <select
                        name="gender_identity"
                        id="gender_identity"
                    >
                        <option value="">Select Gender Identity</option>

                        <?php foreach ($genderIdentityOptions as $option): ?>
                            <option
                                value="<?= profileEscape($option) ?>"
                                <?= $genderIdentity === $option ? 'selected' : '' ?>
                            >
                                <?= profileEscape($option) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="profile-field">
                    <label for="citizenship">
                        Citizenship <span class="required-mark">*</span>
                    </label>

                    <select
                        name="citizenship"
                        id="citizenship"
                        data-required="true"
                    >
                        <option value="">Select Citizenship</option>

                        <?php foreach ($citizenshipOptions as $option): ?>
                            <option
                                value="<?= profileEscape($option) ?>"
                                <?= $citizenship === $option ? 'selected' : '' ?>
                            >
                                <?= profileEscape($option) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <span class="field-error-text">Citizenship is required.</span>
                </div>

                <div class="profile-field">
                    <label for="religion">Religion</label>

                    <input
                        type="text"
                        name="religion"
                        id="religion"
                        value="<?= profileEscape($religion) ?>"
                        maxlength="100"
                    >
                </div>

            </div>
        </div>

        <!-- CURRENT ADDRESS -->
        <div class="profile-card">
            <h3 class="profile-section-title">Current Address</h3>

            <div class="profile-grid">

                <div class="profile-field">
                    <label for="region">Region</label>

                    <input
                        type="text"
                        name="region"
                        id="region"
                        value="<?= profileEscape($region) ?>"
                        readonly
                    >
                </div>

                <div class="profile-field">
                    <label for="province">
                        Province <span class="required-mark">*</span>
                    </label>

                    <select
                        name="province"
                        id="province"
                        data-required="true"
                    >
                        <option value="">Loading provinces...</option>
                    </select>

                    <span class="field-error-text">Province is required.</span>
                </div>

                <div class="profile-field">
                    <label for="city">
                        City / Municipality <span class="required-mark">*</span>
                    </label>

                    <select
                        name="city"
                        id="city"
                        data-required="true"
                        disabled
                    >
                        <option value="">Select Province First</option>
                    </select>

                    <span class="field-error-text">City / Municipality is required.</span>
                </div>

                <div class="profile-field">
                    <label for="barangay">
                        Barangay <span class="required-mark">*</span>
                    </label>

                    <select
                        name="barangay"
                        id="barangay"
                        data-required="true"
                        disabled
                    >
                        <option value="">Select City / Municipality First</option>
                    </select>

                    <span class="field-error-text">Barangay is required.</span>
                </div>

                <div class="profile-field full-width">
                    <label for="house_lot_no">
                        House No. / Lot No. / Street
                        <span class="required-mark">*</span>
                    </label>

                    <input
                        type="text"
                        name="house_lot_no"
                        id="house_lot_no"
                        value="<?= profileEscape($houseLotStreet) ?>"
                        maxlength="300"
                        placeholder="Enter House No. / Lot No. / Street"
                        data-required="true"
                    >

                    <span class="field-error-text">
                        House No. / Lot No. / Street is required.
                    </span>
                </div>

                <div class="profile-field">
                    <label for="zip_code">
                        ZIP Code <span class="required-mark">*</span>
                    </label>

                    <input
                        type="text"
                        name="zip_code"
                        id="zip_code"
                        value="<?= profileEscape($zipCode) ?>"
                        maxlength="10"
                        data-required="true"
                    >

                    <span class="field-error-text">ZIP Code is required.</span>
                </div>

            </div>
        </div>

        <!-- ACADEMIC INFORMATION -->
        <div class="profile-card">
            <h3 class="profile-section-title">Academic Information</h3>

            <div class="profile-grid">

                <div class="profile-field">
                    <label for="student_number">Student Number</label>

                    <input
                        type="text"
                        id="student_number"
                        value="<?= profileEscape($student['student_number'] ?? '') ?>"
                        readonly
                    >
                </div>

                <div class="profile-field">
                    <label for="program">Program</label>

                    <input
                        type="text"
                        id="program"
                        value="<?= profileEscape($student['program_name'] ?? $student['program'] ?? '') ?>"
                        readonly
                    >
                </div>

                <div class="profile-field">
                    <label for="department">Department</label>

                    <input
                        type="text"
                        id="department"
                        value="<?= profileEscape($student['department_name'] ?? $student['department'] ?? '') ?>"
                        readonly
                    >
                </div>

                <div class="profile-field">
                    <label for="student_status">Student Status</label>

                    <input
                        type="text"
                        id="student_status"
                        value="<?= profileEscape($student['student_status'] ?? '') ?>"
                        readonly
                    >
                </div>

            </div>
        </div>

        <div class="profile-actions">

            <button
                type="reset"
                class="profile-button profile-button-secondary"
                id="resetProfileButton"
            >
                Reset Changes
            </button>

            <button
                type="submit"
                class="profile-button profile-button-primary"
            >
                Save Changes
            </button>

        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const PSGC_API = 'https://psgc.cloud/api/v2';
    const REGION_CODE = '0300000000';

    const form = document.getElementById('studentProfileForm');

    const provinceSelect = document.getElementById('province');
    const citySelect = document.getElementById('city');
    const barangaySelect = document.getElementById('barangay');

    const savedProvince = <?= json_encode((string) $province) ?>;
    const savedCity = <?= json_encode((string) $city) ?>;
    const savedBarangay = <?= json_encode((string) $barangay) ?>;

    function sortAlphabetically(items) {
        return items.sort(function (a, b) {
            return String(a.name).localeCompare(
                String(b.name),
                'en',
                { sensitivity: 'base' }
            );
        });
    }

    function setOptions(selectElement, items, placeholder, selectedValue = '') {

        selectElement.innerHTML = '';

        const placeholderOption = document.createElement('option');
        placeholderOption.value = '';
        placeholderOption.textContent = placeholder;

        selectElement.appendChild(placeholderOption);

        sortAlphabetically(items);

        items.forEach(function (item) {

            const option = document.createElement('option');

            option.value = item.name;
            option.textContent = item.name;
            option.dataset.code = item.code;

            if (item.name === selectedValue) {
                option.selected = true;
            }

            selectElement.appendChild(option);
        });
    }

    async function fetchPsgc(endpoint) {

        const response = await fetch(PSGC_API + endpoint, {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error('Unable to retrieve address information.');
        }

        const result = await response.json();

        if (!result || !Array.isArray(result.data)) {
            throw new Error('Invalid address information received.');
        }

        return result.data;
    }

    async function loadProvinces() {

        provinceSelect.disabled = true;

        provinceSelect.innerHTML =
            '<option value="">Loading provinces...</option>';

        try {

            const provinces = await fetchPsgc(
                '/regions/' + REGION_CODE + '/provinces'
            );

            setOptions(
                provinceSelect,
                provinces,
                'Select Province',
                savedProvince
            );

            provinceSelect.disabled = false;

            if (savedProvince !== '') {

                const selectedProvince = provinces.find(function (item) {
                    return item.name === savedProvince;
                });

                if (selectedProvince) {
                    await loadCities(selectedProvince.code, savedCity);
                }
            }

        } catch (error) {

            provinceSelect.innerHTML =
                '<option value="">Unable to load provinces</option>';

            console.error(error);
        }
    }

    async function loadCities(provinceCode, selectedCity = '') {

        citySelect.disabled = true;
        barangaySelect.disabled = true;

        citySelect.innerHTML =
            '<option value="">Loading cities...</option>';

        barangaySelect.innerHTML =
            '<option value="">Select City / Municipality First</option>';

        try {

            const cities = await fetchPsgc(
                '/provinces/' + encodeURIComponent(provinceCode) +
                '/cities-municipalities'
            );

            setOptions(
                citySelect,
                cities,
                'Select City / Municipality',
                selectedCity
            );

            citySelect.disabled = false;

            if (selectedCity !== '') {

                const selectedItem = cities.find(function (item) {
                    return item.name === selectedCity;
                });

                if (selectedItem) {
                    await loadBarangays(
                        selectedItem.code,
                        savedBarangay
                    );
                }
            }

        } catch (error) {

            citySelect.innerHTML =
                '<option value="">Unable to load cities</option>';

            console.error(error);
        }
    }

    async function loadBarangays(cityCode, selectedBarangay = '') {

        barangaySelect.disabled = true;

        barangaySelect.innerHTML =
            '<option value="">Loading barangays...</option>';

        try {

            const barangays = await fetchPsgc(
                '/cities-municipalities/' + encodeURIComponent(cityCode) +
                '/barangays'
            );

            setOptions(
                barangaySelect,
                barangays,
                'Select Barangay',
                selectedBarangay
            );

            barangaySelect.disabled = false;

        } catch (error) {

            barangaySelect.innerHTML =
                '<option value="">Unable to load barangays</option>';

            console.error(error);
        }
    }

    provinceSelect.addEventListener('change', async function () {

        const selectedOption =
            provinceSelect.options[provinceSelect.selectedIndex];

        const provinceCode = selectedOption.dataset.code || '';

        citySelect.innerHTML =
            '<option value="">Select Province First</option>';

        barangaySelect.innerHTML =
            '<option value="">Select City / Municipality First</option>';

        citySelect.disabled = true;
        barangaySelect.disabled = true;

        if (provinceCode !== '') {
            await loadCities(provinceCode);
        }
    });

    citySelect.addEventListener('change', async function () {

        const selectedOption =
            citySelect.options[citySelect.selectedIndex];

        const cityCode = selectedOption.dataset.code || '';

        barangaySelect.innerHTML =
            '<option value="">Select City / Municipality First</option>';

        barangaySelect.disabled = true;

        if (cityCode !== '') {
            await loadBarangays(cityCode);
        }
    });

    // REQUIRED FIELD VALIDATION

    const validationBox = document.getElementById(
        'clientValidationMessage'
    );

    const missingList = document.getElementById(
        'clientMissingFields'
    );

    const requiredFields = [
        { id: 'birth_date', label: 'Date of Birth' },
        { id: 'email', label: 'Email Address' },
        { id: 'contact_number', label: 'Contact Number' },
        { id: 'sex_at_birth', label: 'Sex at Birth' },
        { id: 'birth_place', label: 'Place of Birth' },
        { id: 'civil_status', label: 'Civil Status' },
        { id: 'citizenship', label: 'Citizenship' },
        { id: 'province', label: 'Province' },
        { id: 'city', label: 'City / Municipality' },
        { id: 'barangay', label: 'Barangay' },
        { id: 'house_lot_no', label: 'House No. / Lot No. / Street' },
        { id: 'zip_code', label: 'ZIP Code' }
    ];

    function clearFieldErrors() {

        requiredFields.forEach(function (field) {

            const element = document.getElementById(field.id);

            if (!element) {
                return;
            }

            element.classList.remove('field-error');
            element.removeAttribute('aria-invalid');

            const errorText = element.parentElement.querySelector(
                '.field-error-text'
            );

            if (errorText) {
                errorText.classList.remove('visible');
            }
        });
    }

    function markFieldError(field) {

        const element = document.getElementById(field.id);

        if (!element) {
            return;
        }

        element.classList.add('field-error');
        element.setAttribute('aria-invalid', 'true');

        const errorText = element.parentElement.querySelector(
            '.field-error-text'
        );

        if (errorText) {
            errorText.classList.add('visible');
        }
    }

    form.addEventListener('submit', function (event) {

        clearFieldErrors();

        validationBox.style.display = 'none';
        missingList.innerHTML = '';

        const missingFields = [];

        requiredFields.forEach(function (field) {

            const element = document.getElementById(field.id);

            if (!element || element.disabled) {

                missingFields.push(field);
                markFieldError(field);

                return;
            }

            if (String(element.value).trim() === '') {

                missingFields.push(field);
                markFieldError(field);
            }
        });

        if (missingFields.length > 0) {

            event.preventDefault();

            missingFields.forEach(function (field) {

                const listItem = document.createElement('li');

                listItem.textContent = field.label;

                missingList.appendChild(listItem);
            });

            validationBox.style.display = 'block';

            validationBox.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            const firstMissing = document.getElementById(
                missingFields[0].id
            );

            if (firstMissing && !firstMissing.disabled) {
                firstMissing.focus();
            }

            return;
        }

        const emailInput = document.getElementById('email');

        if (!emailInput.checkValidity()) {

            event.preventDefault();

            emailInput.classList.add('field-error');
            emailInput.setAttribute('aria-invalid', 'true');

            validationBox.style.display = 'block';
            missingList.innerHTML = '';

            const item = document.createElement('li');

            item.textContent = 'Please enter a valid Email Address.';

            missingList.appendChild(item);

            validationBox.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            emailInput.focus();
        }
    });

    requiredFields.forEach(function (field) {

        const element = document.getElementById(field.id);

        if (!element) {
            return;
        }

        element.addEventListener('input', clearFieldErrors);
        element.addEventListener('change', clearFieldErrors);
    });

    // PROFILE PICTURE PREVIEW

    const pictureInput = document.getElementById('profile_picture');

    const picturePreview = document.getElementById(
        'profilePicturePreview'
    );

    const picturePlaceholder = document.getElementById(
        'profilePicturePlaceholder'
    );

    pictureInput.addEventListener('change', function () {

        const file = this.files && this.files[0];

        if (!file) {
            return;
        }

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {

            alert('Please select a JPG, PNG, or WEBP image.');

            this.value = '';

            return;
        }

        if (file.size > 2 * 1024 * 1024) {

            alert('Profile picture must not exceed 2MB.');

            this.value = '';

            return;
        }

        const reader = new window.FileReader();

        reader.onload = function (event) {

            picturePreview.src = event.target.result;
            picturePreview.style.display = 'block';

            if (picturePlaceholder) {
                picturePlaceholder.style.display = 'none';
            }
        };

        reader.readAsDataURL(file);
    });

    // RESET FORM AND RELOAD ADDRESS OPTIONS

    document.getElementById('resetProfileButton')
        .addEventListener('click', function () {

            setTimeout(function () {

                clearFieldErrors();

                validationBox.style.display = 'none';
                missingList.innerHTML = '';

                if (picturePlaceholder) {
                    picturePlaceholder.style.display = 'flex';
                }

                picturePreview.src = <?= json_encode($pictureUrl) ?>;

                <?php if ($pictureUrl !== ''): ?>
                    picturePreview.style.display = 'block';
                <?php else: ?>
                    picturePreview.style.display = 'none';
                <?php endif; ?>

                loadProvinces();

            }, 0);
        });

    // LOAD ADDRESS DROPDOWNS

    loadProvinces();

});
</script>
