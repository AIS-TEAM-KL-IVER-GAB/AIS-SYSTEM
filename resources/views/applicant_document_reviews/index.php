
<?php

$applications = $applications ?? [];
$csrfToken = $csrfToken ?? '';

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatName = static function (array $application): string {
    $parts = [
        $application['first_name'] ?? '',
        $application['middle_name'] ?? '',
        $application['last_name'] ?? '',
    ];

    return trim(implode(' ', array_filter(
        $parts,
        static fn ($part) => trim((string) $part) !== ''
    )));
};

$departmentGroups = [];

foreach ($applications as $application) {
    $departmentName = trim(
        (string) ($application['department_name'] ?? '')
    );

    if ($departmentName === '') {
        $departmentName = 'Unassigned Department';
    }

    $departmentId = (string) (
        $application['department_id'] ?? 'unassigned'
    );

    $groupKey = $departmentId . '|' . $departmentName;

    if (!isset($departmentGroups[$groupKey])) {
        $departmentGroups[$groupKey] = [
            'name' => $departmentName,
            'applications' => [],
        ];
    }

    $departmentGroups[$groupKey]['applications'][] = $application;
}

?>

<div class="container-fluid py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Applicant Document Review</h2>
            <p class="text-muted mb-0">
                Review applicant applications and submitted requirements by department.
            </p>
        </div>

        <a href="/AIS/dashboard" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    <!-- Summary -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">
                        Applications Waiting for Review
                    </div>

                    <h3 class="mb-0">
                        <?= count($applications) ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">
                        Departments
                    </div>

                    <h3 class="mb-0">
                        <?= count($departmentGroups) ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">
                        Pending Documents
                    </div>

                    <h3 class="mb-0">
                        <?= array_sum(array_map(
                            static fn ($application) =>
                                (int) ($application['pending_documents'] ?? 0),
                            $applications
                        )) ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Search and Department Filter -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <div class="row g-3">

                <div class="col-lg-7">
                    <label for="applicantSearch" class="form-label fw-semibold">
                        Search Applicant
                    </label>

                    <input
                        type="search"
                        id="applicantSearch"
                        class="form-control"
                        placeholder="Search name, application number, email, or program..."
                    >
                </div>

                <div class="col-lg-5">
                    <label for="departmentFilter" class="form-label fw-semibold">
                        Filter by Department
                    </label>

                    <select
                        id="departmentFilter"
                        class="form-select"
                    >
                        <option value="">All Departments</option>

                        <?php foreach ($departmentGroups as $group): ?>
                            <option value="<?= $escape($group['name']) ?>">
                                <?= $escape($group['name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="small text-muted mt-2" id="searchResultCount">
                Showing <?= count($applications) ?> application(s).
            </div>

        </div>
    </div>

    <?php if (empty($applications)): ?>

        <div class="alert alert-info">
            <h5 class="alert-heading">No Pending Applications</h5>

            <p class="mb-0">
                There are currently no applicant applications waiting for
                document review.
            </p>
        </div>

    <?php else: ?>

        <?php foreach ($departmentGroups as $groupKey => $group): ?>

            <?php
            $groupId = 'department-' . substr(
                hash('sha256', $groupKey),
                0,
                12
            );
            ?>

            <div
                class="card shadow-sm mb-4 department-group"
                data-department-group="<?= $escape($group['name']) ?>"
                id="<?= $escape($groupId) ?>"
            >

                <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center">

                    <div>
                        <h5 class="mb-0">
                            <?= $escape($group['name']) ?>
                        </h5>

                        <small class="text-muted">
                            Applicant applications under this department
                        </small>
                    </div>

                    <span class="badge bg-primary">
                        <?= count($group['applications']) ?> Applicant(s)
                    </span>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Applicant</th>
                                <th>Application No.</th>
                                <th>Applicant Type</th>
                                <th>Program</th>
                                <th>Email</th>
                                <th>Pending Docs</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($group['applications'] as $application): ?>

                                <?php
                                $applicantName = $formatName($application);

                                $applicationNumber = (string) (
                                    $application['application_number'] ?? ''
                                );

                                $programName = (string) (
                                    $application['program_name'] ?? 'Not assigned'
                                );

                                $email = (string) (
                                    $application['applicant_email'] ?? ''
                                );

                                $applicantType = (
                                    $application['applicant_type'] ?? ''
                                ) === 'transferee'
                                    ? 'Transferee'
                                    : 'First-Year';

                                $pendingCount = (int) (
                                    $application['pending_documents'] ?? 0
                                );

                                $applicationStatus = ucwords(
                                    str_replace(
                                        '_',
                                        ' ',
                                        (string) (
                                            $application['application_status'] ?? ''
                                        )
                                    )
                                );

                                $applicationId = (int) (
                                    $application['application_id'] ?? 0
                                );

                                $searchText = implode(' ', [
                                    $applicantName,
                                    $applicationNumber,
                                    $programName,
                                    $email,
                                    $group['name'],
                                ]);
                                ?>

                                <tr
                                    class="applicant-row"
                                    data-search="<?= $escape($searchText) ?>"
                                    data-department="<?= $escape($group['name']) ?>"
                                >

                                    <td>
                                        <strong>
                                            <?= $escape($applicantName) ?>
                                        </strong>

                                        <div class="small text-muted">
                                            ID: <?= (int) ($application['applicant_id'] ?? 0) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?= $escape($applicationNumber) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-info text-dark">
                                            <?= $escape($applicantType) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= $escape($programName) ?>
                                    </td>

                                    <td>
                                        <?= $escape($email) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            <?= $pendingCount ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= $escape($applicationStatus) ?>
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <a
                                            href="/AIS/applicant-document-reviews/show?id=<?= $applicationId ?>"
                                            class="btn btn-primary btn-sm"
                                        >
                                            <i class="bi bi-folder2-open"></i>
                                            View Documents
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        <?php endforeach; ?>

        <div
            class="alert alert-warning"
            id="noSearchResults"
            style="display: none;"
        >
            No applicant applications match your search or selected department.
        </div>

    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('applicantSearch');
    const departmentFilter = document.getElementById('departmentFilter');
    const resultCount = document.getElementById('searchResultCount');
    const noResults = document.getElementById('noSearchResults');

    if (!searchInput || !departmentFilter) {
        return;
    }

    function filterApplicants() {

        const searchValue = searchInput.value
            .trim()
            .toLowerCase();

        const selectedDepartment = departmentFilter.value;

        const rows = document.querySelectorAll('.applicant-row');
        const groups = document.querySelectorAll('.department-group');

        let visibleCount = 0;

        rows.forEach(function (row) {

            const searchText = (
                row.dataset.search || ''
            ).toLowerCase();

            const department = row.dataset.department || '';

            const matchesSearch = searchText.includes(searchValue);

            const matchesDepartment =
                selectedDepartment === '' ||
                department === selectedDepartment;

            const visible = matchesSearch && matchesDepartment;

            row.style.display = visible ? '' : 'none';

            if (visible) {
                visibleCount++;
            }

        });

        groups.forEach(function (group) {

            const visibleRows = group.querySelectorAll(
                '.applicant-row:not([style*="display: none"])'
            );

            group.style.display =
                visibleRows.length > 0 ? '' : 'none';

        });

        if (resultCount) {
            resultCount.textContent =
                'Showing ' + visibleCount + ' application(s).';
        }

        if (noResults) {
            noResults.style.display =
                visibleCount === 0 ? 'block' : 'none';
        }
    }

    searchInput.addEventListener('input', filterApplicants);

    departmentFilter.addEventListener('change', filterApplicants);

});
</script>
