<?php

$profile = $profile ?? [];
$errors = $errors ?? [];
$email = $email ?? '';
$csrfToken = $csrfToken ?? '';

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$sexOptions = ['Female', 'Male'];

$civilStatusOptions = [
    'Divorced',
    'Married',
    'Separated',
    'Single',
    'Widowed'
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

$region = 'Region III - Central Luzon';

$province = $profile['province'] ?? '';
$city = $profile['city'] ?? '';
$barangay = $profile['barangay'] ?? '';

// Single House No. / Lot No. / Street value.
// Falls back to the old two separate columns so existing records still show.
// Single House No. / Lot No. / Street value.
$streetAddress = $profile['house_lot_no']
    ?? $profile['street_address']
    ?? trim($profile['street'] ?? '');

?>

<style>
.applicant-profile-container {
    max-width: 1100px;
    margin: 0 auto;
}

.applicant-profile-container h2 {
    margin: 0 0 8px;
    color: #1f2937;
}

.applicant-profile-subtitle {
    color: #6b7280;
    margin-bottom: 22px;
}

.applicant-profile-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,.04);
}

.applicant-profile-section-title {
    font-size: 18px;
    font-weight: 700;
    margin: 0 0 18px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e5e7eb;
    color: #1f2937;
}

.applicant-profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.applicant-profile-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.applicant-profile-field.full-width {
    grid-column: 1 / -1;
}

.applicant-profile-field label {
    font-size: 14px;
    font-weight: 600;
    color: #374151;
}

.applicant-required {
    color: #dc2626;
}

.applicant-profile-field input,
.applicant-profile-field select {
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

.applicant-profile-field input:focus,
.applicant-profile-field select:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}

.applicant-profile-field input[readonly] {
    background: #f3f4f6;
    color: #6b7280;
    cursor: not-allowed;
}

.applicant-profile-field .field-error {
    border-color: #dc2626 !important;
    background: #fff7f7;
}

.applicant-profile-help {
    font-size: 12px;
    color: #6b7280;
}

.applicant-field-error-text {
    color: #dc2626;
    font-size: 12px;
    display: none;
}

.applicant-field-error-text.visible {
    display: block;
}

.applicant-profile-alert {
    padding: 14px 16px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.applicant-profile-alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.applicant-profile-alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.applicant-profile-alert ul {
    margin: 9px 0 0 20px;
    padding: 0;
}

.applicant-profile-alert li {
    margin-bottom: 4px;
}

.applicant-profile-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    flex-wrap: wrap;
    margin-top: 20px;
}

.applicant-profile-button {
    display: inline-block;
    border: 0;
    border-radius: 7px;
    padding: 10px 18px;
    font-weight: 600;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
}

.applicant-profile-button-primary {
    background: #2563eb;
    color: #fff;
}

.applicant-profile-button-secondary {
    background: #e5e7eb;
    color: #1f2937;
}

.applicant-profile-button:hover {
    opacity: .9;
}

@media (max-width: 700px) {
    .applicant-profile-grid {
        grid-template-columns: 1fr;
    }

    .applicant-profile-field.full-width {
        grid-column: auto;
    }

    .applicant-profile-card {
        padding: 16px;
    }
}
</style>

<div class="applicant-profile-container">

    <h2>Personal Information</h2>

    <p class="applicant-profile-subtitle">
        Please complete your personal information accurately.
    </p>

    <?php if (!empty($_GET['updated'])): ?>
        <div class="applicant-profile-alert applicant-profile-alert-success">
            <strong>Success!</strong>
            <div>Your personal information has been updated successfully.</div>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="applicant-profile-alert applicant-profile-alert-error">
            <strong>Please check your information.</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= $escape($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div
        id="applicantClientValidation"
        class="applicant-profile-alert applicant-profile-alert-error"
        style="display:none;"
        role="alert"
        aria-live="polite"
    >
        <strong>Please check the following information:</strong>
        <ul id="applicantClientMissingFields"></ul>
    </div>

    <form
        id="applicantProfileForm"
        action="/AIS/applicant-portal/profile/update"
        method="POST"
        novalidate
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= $escape($csrfToken) ?>"
        >

        <!-- PERSONAL INFORMATION -->
        <div class="applicant-profile-card">

            <h3 class="applicant-profile-section-title">
                Personal Information
            </h3>

            <div class="applicant-profile-grid">

                <div class="applicant-profile-field">
                    <label for="email">Registered Email Address</label>

                    <input
                        type="email"
                        id="email"
                        value="<?= $escape($email) ?>"
                        readonly
                    >

                    <span class="applicant-profile-help">
                        Your registered Gmail address cannot be changed here.
                    </span>
                </div>

                <div class="applicant-profile-field">
                    <label for="contact_number">Contact Number</label>

                    <input
                        type="tel"
                        name="contact_number"
                        id="contact_number"
                        maxlength="30"
                        value="<?= $escape($profile['contact_number'] ?? '') ?>"
                        placeholder="Enter contact number"
                    >
                </div>

                <div class="applicant-profile-field">
                    <label for="first_name">
                        First Name <span class="applicant-required">*</span>
                    </label>

                    <input
                        type="text"
                        name="first_name"
                        id="first_name"
                        maxlength="100"
                        value="<?= $escape($profile['first_name'] ?? '') ?>"
                        required
                        data-required="true"
                    >

                    <span class="applicant-field-error-text">
                        First Name is required.
                    </span>
                </div>

                <div class="applicant-profile-field">
                    <label for="middle_name">Middle Name</label>

                    <input
                        type="text"
                        name="middle_name"
                        id="middle_name"
                        maxlength="100"
                        value="<?= $escape($profile['middle_name'] ?? '') ?>"
                    >
                </div>

                <div class="applicant-profile-field">
                    <label for="last_name">
                        Last Name <span class="applicant-required">*</span>
                    </label>

                    <input
                        type="text"
                        name="last_name"
                        id="last_name"
                        maxlength="100"
                        value="<?= $escape($profile['last_name'] ?? '') ?>"
                        required
                        data-required="true"
                    >

                    <span class="applicant-field-error-text">
                        Last Name is required.
                    </span>
                </div>

                <div class="applicant-profile-field">
                    <label for="birth_date">Date of Birth</label>

                    <input
                        type="date"
                        name="birth_date"
                        id="birth_date"
                        value="<?= $escape($profile['birth_date'] ?? '') ?>"
                    >
                </div>

                <div class="applicant-profile-field">
                    <label for="sex_at_birth">Sex at Birth</label>

                    <select name="sex_at_birth" id="sex_at_birth">
                        <option value="">Select Sex at Birth</option>

                        <?php foreach ($sexOptions as $option): ?>
                            <option
                                value="<?= $escape($option) ?>"
                                <?= ($profile['sex_at_birth'] ?? '') === $option ? 'selected' : '' ?>
                            >
                                <?= $escape($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="applicant-profile-field">
                    <label for="birth_place">Place of Birth</label>

                    <input
                        type="text"
                        name="birth_place"
                        id="birth_place"
                        maxlength="150"
                        value="<?= $escape($profile['birth_place'] ?? '') ?>"
                    >
                </div>

                <div class="applicant-profile-field">
                    <label for="civil_status">Civil Status</label>

                    <select name="civil_status" id="civil_status">
                        <option value="">Select Civil Status</option>

                        <?php foreach ($civilStatusOptions as $option): ?>
                            <option
                                value="<?= $escape($option) ?>"
                                <?= ($profile['civil_status'] ?? '') === $option ? 'selected' : '' ?>
                            >
                                <?= $escape($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="applicant-profile-field">
                    <label for="citizenship">Citizenship</label>

                    <select name="citizenship" id="citizenship">
                        <option value="">Select Citizenship</option>

                        <?php foreach ($citizenshipOptions as $option): ?>
                            <option
                                value="<?= $escape($option) ?>"
                                <?= ($profile['citizenship'] ?? '') === $option ? 'selected' : '' ?>
                            >
                                <?= $escape($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="applicant-profile-field">
                    <label for="religion">Religion</label>

                    <input
                        type="text"
                        name="religion"
                        id="religion"
                        maxlength="100"
                        value="<?= $escape($profile['religion'] ?? '') ?>"
                    >
                </div>

            </div>
        </div>

        <!-- CURRENT ADDRESS -->
        <div class="applicant-profile-card">

            <h3 class="applicant-profile-section-title">
                Current Address
            </h3>

            <div class="applicant-profile-grid">

                <div class="applicant-profile-field">
                    <label for="region">Region</label>

                    <input
                        type="text"
                        name="region"
                        id="region"
                        value="<?= $escape($region) ?>"
                        readonly
                    >
                </div>

                <div class="applicant-profile-field">
                    <label for="province">Province</label>

                    <select name="province" id="province">
                        <option value="">Loading provinces...</option>
                    </select>
                </div>

                <div class="applicant-profile-field">
                    <label for="city">City / Municipality</label>

                    <select name="city" id="city" disabled>
                        <option value="">Select Province First</option>
                    </select>
                </div>

                <div class="applicant-profile-field">
                    <label for="barangay">Barangay</label>

                    <select name="barangay" id="barangay" disabled>
                        <option value="">Select City / Municipality First</option>
                    </select>
                </div>

                <!-- HOUSE NO. / LOT NO. / STREET (single field) -->
                <div class="applicant-profile-field full-width">
                    <label for="street_address">
                        House No. / Lot No. / Street
                    </label>

                    <input
                        type="text"
                        name="street_address"
                        id="street_address"
                        maxlength="250"
                        value="<?= $escape($streetAddress) ?>"
                        placeholder="e.g. Lot 5 Block 2, Rizal Street"
                    >
                </div>

                <div class="applicant-profile-field">
                    <label for="zip_code">ZIP Code</label>

                    <input
                        type="text"
                        name="zip_code"
                        id="zip_code"
                        maxlength="20"
                        value="<?= $escape($profile['zip_code'] ?? '') ?>"
                    >
                </div>

            </div>
        </div>

        <div class="applicant-profile-actions">

            <button
                type="reset"
                class="applicant-profile-button applicant-profile-button-secondary"
                id="resetApplicantProfile"
            >
                Reset Changes
            </button>

            <a
                href="/AIS/applicant-portal"
                class="applicant-profile-button applicant-profile-button-secondary"
            >
                Back to Portal
            </a>

            <button
                type="submit"
                class="applicant-profile-button applicant-profile-button-primary"
            >
                Save Changes
            </button>

        </div>

    </form>
</div>

<script>
function initializeApplicantProfile() {

    const PSGC_API = 'https://psgc.cloud/api/v2';
    const REGION_CODE = '0300000000';

    const form = document.getElementById('applicantProfileForm');

    const provinceSelect = document.getElementById('province');
    const citySelect = document.getElementById('city');
    const barangaySelect = document.getElementById('barangay');

    const savedProvince = <?= json_encode(
        (string) $province,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    const savedCity = <?= json_encode(
        (string) $city,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    const savedBarangay = <?= json_encode(
        (string) $barangay,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    const validationBox = document.getElementById(
        'applicantClientValidation'
    );

    const missingList = document.getElementById(
        'applicantClientMissingFields'
    );

    const requiredFields = [
        { id: 'first_name', label: 'First Name' },
        { id: 'last_name', label: 'Last Name' }
    ];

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

    async function loadBarangays(cityCode, selectedBarangay = '') {

        barangaySelect.disabled = true;
        barangaySelect.innerHTML =
            '<option value="">Loading barangays...</option>';

        try {

            const barangays = await fetchPsgc(
                '/cities-municipalities/' +
                encodeURIComponent(cityCode) +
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

    async function loadCities(provinceCode, selectedCity = '') {

        citySelect.disabled = true;
        barangaySelect.disabled = true;

        citySelect.innerHTML =
            '<option value="">Loading cities...</option>';

        barangaySelect.innerHTML =
            '<option value="">Select City / Municipality First</option>';

        try {

            const cities = await fetchPsgc(
                '/provinces/' +
                encodeURIComponent(provinceCode) +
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
                    await loadCities(
                        selectedProvince.code,
                        savedCity
                    );
                }
            }

        } catch (error) {

            provinceSelect.innerHTML =
                '<option value="">Unable to load provinces</option>';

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

    function clearFieldErrors() {

        requiredFields.forEach(function (field) {

            const element = document.getElementById(field.id);

            if (!element) {
                return;
            }

            element.classList.remove('field-error');
            element.removeAttribute('aria-invalid');

            const errorText = element.parentElement.querySelector(
                '.applicant-field-error-text'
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
            '.applicant-field-error-text'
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

            if (!element || String(element.value).trim() === '') {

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

            if (firstMissing) {
                firstMissing.focus();
            }
        }
    });

    requiredFields.forEach(function (field) {

        const element = document.getElementById(field.id);

        if (element) {
            element.addEventListener('input', clearFieldErrors);
            element.addEventListener('change', clearFieldErrors);
        }
    });

    document.getElementById('resetApplicantProfile')
        .addEventListener('click', function () {

            setTimeout(function () {

                clearFieldErrors();

                validationBox.style.display = 'none';
                missingList.innerHTML = '';

                loadProvinces();

            }, 0);
        });

    loadProvinces();
}

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        initializeApplicantProfile,
        { once: true }
    );
} else {
    initializeApplicantProfile();
}
</script>