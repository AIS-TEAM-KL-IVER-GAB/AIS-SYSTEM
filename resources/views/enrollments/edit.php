<?php
/** @var string $title */
/** @var array $enrollment */
/** @var array $students */
/** @var array $sections */
/** @var array $semesters */
/** @var array $subjects */
/** @var array $selectedSubjects */
/** @var array $curriculum */

$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$enrollment       = $enrollment ?? [];
$students         = $students ?? [];
$sections         = $sections ?? [];
$semesters        = $semesters ?? [];
$subjects         = $subjects ?? [];
$curriculum       = $curriculum ?? [];
$selectedSubjects = array_map('intval', $selectedSubjects ?? []);

$enrollmentId = (int) ($enrollment['enrollment_id'] ?? 0);

// Pre-calculate initial selected subjects count and total units
$initialCount = 0;
$initialUnits = 0.0;
foreach ($subjects as $sub) {
    if (in_array((int) ($sub['subject_id'] ?? 0), $selectedSubjects, true)) {
        $initialCount++;
        $initialUnits += (float) ($sub['units'] ?? 0);
    }
}
$initialUnitsDisplay = (fmod($initialUnits, 1.0) === 0.0)
    ? (string) (int) $initialUnits
    : number_format($initialUnits, 1);
?>

<section class="ais-page">

    <!-- Top Breadcrumb & Header -->
    <div class="page-header">
        <div>
            <a href="/AIS/enrollments/show?id=<?= $enrollmentId ?>" class="back-link">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>Back to Enrollment Details</span>
            </a>
            <span class="page-eyebrow">ENROLLMENT MANAGEMENT</span>
            <h1>Edit Enrollment<?= $enrollmentId > 0 ? ' #' . $enrollmentId : '' ?></h1>
            <p>Modify the student's section, semester, or enrolled subject load.</p>
        </div>
    </div>

    <form action="/AIS/enrollments/update" method="POST" class="ais-form-card" id="enrollmentEditForm">

        <!-- CSRF & Record ID -->
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e(\Csrf::token()) ?>"
        >
        <input
            type="hidden"
            name="enrollment_id"
            value="<?= $enrollmentId ?>"
        >

        <!-- Section 1: Student & Term Details -->
        <div class="form-section">
            <div class="section-heading">
                <span class="section-step">01</span>
                <div>
                    <h2>Student &amp; Term Assignment</h2>
                    <p>Update the student, class section, or academic semester.</p>
                </div>
            </div>

            <div class="form-grid form-grid-3">
                <div class="form-group">
                    <label for="student_id">Student <span class="req">*</span></label>
                    <select id="student_id" name="student_id" required>
                        <option value="">Select Student</option>
                        <?php foreach ($students as $student): ?>
                            <option
                                value="<?= (int) $student['student_id'] ?>"
                                data-program-id="<?= (int) ($student['program_id'] ?? 0) ?>"
                                <?= (int) $student['student_id'] === (int) ($enrollment['student_id'] ?? 0) ? 'selected' : '' ?>
                            >
                                <?= $e(($student['student_number'] ?? '') . ' - ' . ($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="section_id">Section <span class="req">*</span></label>
                    <select id="section_id" name="section_id" required>
                        <option value="">Select Section</option>
                        <?php foreach ($sections as $section): ?>
                            <option
                                value="<?= (int) $section['section_id'] ?>"
                                data-program-id="<?= (int) ($section['program_id'] ?? 0) ?>"
                                data-year-level="<?= (int) ($section['year_level'] ?? 0) ?>"
                                data-semester-id="<?= (int) ($section['semester_id'] ?? 0) ?>"
                                data-semester-name="<?= $e($section['semester_name'] ?? '') ?>"
                                <?= (int) $section['section_id'] === (int) ($enrollment['section_id'] ?? 0) ? 'selected' : '' ?>
                            >
                                <?= $e($section['section_code'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="semester_id">Semester <span class="req">*</span></label>
                    <select id="semester_id" name="semester_id" required>
                        <option value="">Select Semester</option>
                        <?php foreach ($semesters as $semester): ?>
                            <option
                                value="<?= (int) $semester['semester_id'] ?>"
                                <?= (int) $semester['semester_id'] === (int) ($enrollment['semester_id'] ?? 0) ? 'selected' : '' ?>
                            >
                                <?= $e($semester['semester_name'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <p id="enrollmentContextMessage" class="curriculum-message" role="status" aria-live="polite">
                Select a student and section to load the subjects included in the curriculum.
            </p>
        </div>

        <!-- Section 2: Subject Load Selection -->
        <div class="form-section">
            <div class="subjects-section-header">
                <div class="section-heading" style="margin-bottom: 0;">
                    <span class="section-step">02</span>
                    <div>
                        <h2>Select Subjects</h2>
                        <p>Check or uncheck subjects to update the student's load.</p>
                    </div>
                </div>

                <?php if (!empty($subjects)): ?>
                    <div class="subject-summary-bar">
                        <span class="load-pill">
                            <strong id="selectedSubjectsCount"><?= $initialCount ?></strong> Subject(s)
                        </span>
                        <span class="load-pill load-pill-blue">
                            <strong id="selectedUnitsTotal"><?= $e($initialUnitsDisplay) ?></strong> Total Units
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($subjects)): ?>

                <!-- Quick Search & Bulk Controls -->
                <div class="subject-tools">
                    <div class="ais-search" style="width: 290px;">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                        </svg>
                        <input type="search" id="subjectFilterInput" placeholder="Filter subject code or name..." autocomplete="off">
                    </div>

                    <div class="subject-bulk-actions">
                        <button type="button" class="btn-action btn-edit" id="selectAllSubjects">Select All</button>
                        <button type="button" class="btn-action btn-edit" id="clearAllSubjects">Clear</button>
                    </div>
                </div>

                <div class="subject-checklist-grid" id="subjectChecklistGrid">
                    <?php foreach ($subjects as $subject): ?>
                        <?php
                            $subId     = (int) ($subject['subject_id'] ?? 0);
                            $subCode   = (string) ($subject['subject_code'] ?? '');
                            $subName   = (string) ($subject['subject_name'] ?? '');
                            $subUnits  = (float) ($subject['units'] ?? 0);
                            $isChecked = in_array($subId, $selectedSubjects, true);
                        ?>
                        <label
                            class="subject-check-card<?= $isChecked ? ' is-selected' : '' ?>"
                            data-subject-id="<?= $subId ?>"
                            data-search="<?= $e(strtolower($subCode . ' ' . $subName)) ?>"
                        >
                            <input
                                type="checkbox"
                                name="subjects[]"
                                value="<?= $subId ?>"
                                data-units="<?= $e((string) $subUnits) ?>"
                                class="subject-checkbox"
                                <?= $isChecked ? 'checked' : '' ?>
                            >
                            <div class="subject-check-body">
                                <div class="subject-check-top">
                                    <span class="code-badge"><?= $e($subCode) ?></span>
                                    <span class="units-tag"><?= $e((string) $subject['units']) ?> unit<?= $subUnits == 1.0 ? '' : 's' ?></span>
                                </div>
                                <span class="subject-check-title"><?= $e($subName) ?></span>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>

                <p class="subject-no-match" id="subjectNoMatch" style="display: none;">
                    No subjects match your filter.
                </p>

                <p class="curriculum-message" id="noCurriculumSubjects" style="display: none;">
                    No curriculum subjects were found for this program, year level, and semester.
                    Please check the Curriculum Management records.
                </p>

            <?php else: ?>
                <div class="empty-subjects-box">
                    No active subjects available.
                </div>
            <?php endif; ?>
        </div>

        <!-- Form Actions -->
        <div class="form-footer">
            <a href="/AIS/enrollments/show?id=<?= $enrollmentId ?>" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6L9 17l-5-5"/>
                </svg>
                <span>Save Changes</span>
            </button>
        </div>

    </form>

</section>

<script type="application/json" id="curriculumData"><?= json_encode(
    $curriculum,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?></script>

<script>
(function () {
    'use strict';

    var form = document.getElementById('enrollmentEditForm');

    var studentSelect = document.getElementById('student_id');
    var sectionSelect = document.getElementById('section_id');
    var semesterSelect = document.getElementById('semester_id');

    var grid = document.getElementById('subjectChecklistGrid');
    var filterInput = document.getElementById('subjectFilterInput');
    var selectAll = document.getElementById('selectAllSubjects');
    var clearAll = document.getElementById('clearAllSubjects');

    var countEl = document.getElementById('selectedSubjectsCount');
    var unitsEl = document.getElementById('selectedUnitsTotal');

    var noMatch = document.getElementById('subjectNoMatch');
    var noCurriculum = document.getElementById('noCurriculumSubjects');
    var contextMessage = document.getElementById('enrollmentContextMessage');

    var curriculumElement = document.getElementById('curriculumData');

    if (!form || !grid || !studentSelect || !sectionSelect || !semesterSelect) {
        return;
    }

    var curriculum = [];

    try {
        curriculum = JSON.parse(
            curriculumElement ? curriculumElement.textContent : '[]'
        );

        if (!Array.isArray(curriculum)) {
            curriculum = [];
        }
    } catch (error) {
        console.error('Unable to read curriculum data:', error);
        curriculum = [];
    }

    // True when the chosen student/semester leaves no matching section.
    var noSectionsForFilter = false;

    function normalize(value) {
        return String(value || '').trim().toLowerCase();
    }

    function getSelectedOption(select) {
        if (!select || select.selectedIndex < 0) {
            return null;
        }

        return select.options[select.selectedIndex];
    }

    function updateTotals() {
        var count = 0;
        var units = 0;

        grid.querySelectorAll('.subject-check-card').forEach(function (card) {
            var checkbox = card.querySelector('.subject-checkbox');
            var checked = !!(checkbox && checkbox.checked);

            card.classList.toggle('is-selected', checked);

            if (checked) {
                count++;
                units += parseFloat(checkbox.dataset.units || '0') || 0;
            }
        });

        if (countEl) {
            countEl.textContent = count;
        }

        if (unitsEl) {
            unitsEl.textContent = Number.isInteger(units)
                ? units
                : units.toFixed(1);
        }
    }

    function clearSelectedSubjects() {
        grid.querySelectorAll('.subject-checkbox').forEach(function (checkbox) {
            checkbox.checked = false;
        });

        updateTotals();
    }

    function noCurriculumIsVisible() {
        return noCurriculum && noCurriculum.style.display !== 'none';
    }

    function applySearchFilter() {
        var query = filterInput ? filterInput.value.trim().toLowerCase() : '';
        var visible = 0;

        grid.querySelectorAll('.subject-check-card').forEach(function (card) {
            var checkbox = card.querySelector('.subject-checkbox');

            var eligible = checkbox && !checkbox.disabled;
            var matches = !query || card.dataset.search.indexOf(query) !== -1;

            var show = eligible && matches;

            card.style.display = show ? '' : 'none';

            if (show) {
                visible++;
            }
        });

        if (noMatch) {
            noMatch.style.display = visible === 0 && !noCurriculumIsVisible()
                ? 'block'
                : 'none';
        }
    }

    function updateSubjectAvailability() {
        var studentOption = getSelectedOption(studentSelect);
        var sectionOption = getSelectedOption(sectionSelect);

        var studentProgramId = studentOption
            ? parseInt(studentOption.dataset.programId || '0', 10)
            : 0;

        var sectionProgramId = sectionOption
            ? parseInt(sectionOption.dataset.programId || '0', 10)
            : 0;

        var yearLevel = sectionOption
            ? parseInt(sectionOption.dataset.yearLevel || '0', 10)
            : 0;

        var semesterName = sectionOption
            ? normalize(sectionOption.dataset.semesterName)
            : '';

        var hasStudent = !!(studentSelect.value && studentProgramId > 0);
        var hasSection = !!(
            sectionSelect.value &&
            sectionProgramId > 0 &&
            yearLevel > 0 &&
            semesterName
        );

        var matchingProgram = hasStudent &&
            hasSection &&
            studentProgramId === sectionProgramId;

        var eligibleSet = new Set();

        if (matchingProgram) {
            curriculum.forEach(function (item) {
                var itemProgramId = parseInt(item.program_id || '0', 10);
                var itemYearLevel = parseInt(item.year_level || '0', 10);
                var itemSemester = normalize(item.semester_name);
                var itemSubjectId = parseInt(item.subject_id || '0', 10);

                if (
                    itemProgramId === studentProgramId &&
                    itemProgramId === sectionProgramId &&
                    itemYearLevel === yearLevel &&
                    itemSemester === semesterName &&
                    itemSubjectId > 0
                ) {
                    eligibleSet.add(itemSubjectId);
                }
            });
        }

        var eligibleCount = 0;

        grid.querySelectorAll('.subject-check-card').forEach(function (card) {
            var checkbox = card.querySelector('.subject-checkbox');
            var subjectId = parseInt(card.dataset.subjectId || '0', 10);

            var eligible = matchingProgram && eligibleSet.has(subjectId);

            checkbox.disabled = !eligible;

            if (!eligible) {
                checkbox.checked = false;
            } else {
                eligibleCount++;
            }
        });

        if (noCurriculum) {
            noCurriculum.style.display =
                matchingProgram && eligibleCount === 0 ? 'block' : 'none';
        }

        if (contextMessage) {
            if (!hasStudent && !hasSection) {
                contextMessage.textContent =
                    'Select a student and section to load the subjects included in the curriculum.';
            } else if (!hasStudent) {
                contextMessage.textContent =
                    'Please select a student first.';
            } else if (!hasSection) {
                contextMessage.textContent = noSectionsForFilter
                    ? 'No section is available for this student and semester. Please check the Sections records.'
                    : 'Please select a section to load its curriculum subjects.';
            } else if (!matchingProgram) {
                contextMessage.textContent =
                    'The selected student and section belong to different programs. Please choose a matching section.';
            } else if (eligibleCount === 0) {
                contextMessage.textContent =
                    'No curriculum subjects are configured for this program, year level, and semester.';
            } else {
                contextMessage.textContent =
                    eligibleCount + ' curriculum subject(s) available for this section.';
            }
        }

        applySearchFilter();
        updateTotals();
    }

    /*
     * Show only the sections that match the selected student's program
     * and the selected semester. If exactly one section matches (and both
     * a student and a semester are chosen), it is selected automatically.
     * keepCurrent keeps the saved section on first load.
     */
    function filterSections(keepCurrent) {
        var studentOption = getSelectedOption(studentSelect);

        var studentProgramId = studentOption
            ? parseInt(studentOption.dataset.programId || '0', 10)
            : 0;

        var semesterId = semesterSelect.value || '';
        var visible = [];

        Array.prototype.forEach.call(sectionSelect.options, function (option) {
            if (!option.value) {
                return;
            }

            var optionProgramId = parseInt(option.dataset.programId || '0', 10);
            var optionSemesterId = option.dataset.semesterId || '';

            var matches =
                (studentProgramId === 0 || optionProgramId === studentProgramId) &&
                (semesterId === '' || optionSemesterId === semesterId);

            var isCurrent = option.value === sectionSelect.value;

            option.hidden = !matches && !(keepCurrent && isCurrent);
            option.disabled = !matches && !(keepCurrent && isCurrent);

            if (matches) {
                visible.push(option);
            }
        });

        var current = getSelectedOption(sectionSelect);

        if (!keepCurrent && sectionSelect.value && current && current.disabled) {
            sectionSelect.value = '';
        }

        noSectionsForFilter =
            visible.length === 0 &&
            (studentProgramId > 0 || semesterId !== '');

        if (
            !sectionSelect.value &&
            visible.length === 1 &&
            studentProgramId > 0 &&
            semesterId !== ''
        ) {
            sectionSelect.value = visible[0].value;
        }
    }

    function synchronizeSemester() {
        var sectionOption = getSelectedOption(sectionSelect);

        if (!sectionOption || !sectionSelect.value) {
            return;
        }

        var sectionSemesterId = sectionOption.dataset.semesterId || '';

        if (sectionSemesterId) {
            semesterSelect.value = sectionSemesterId;
        }
    }

    // Tick every curriculum subject that is currently available.
    function selectEligibleSubjects() {
        grid.querySelectorAll('.subject-checkbox:not(:disabled)')
            .forEach(function (checkbox) {
                checkbox.checked = true;
            });

        updateTotals();
    }

    // Reload the subject list and auto-select the curriculum subjects.
    function loadSubjects() {
        clearSelectedSubjects();
        synchronizeSemester();
        updateSubjectAvailability();
        selectEligibleSubjects();
    }

    studentSelect.addEventListener('change', function () {
        filterSections(false);
        loadSubjects();
    });

    sectionSelect.addEventListener('change', function () {
        loadSubjects();
    });

    semesterSelect.addEventListener('change', function () {
        filterSections(false);
        loadSubjects();
    });

    grid.addEventListener('change', function (event) {
        if (
            event.target &&
            event.target.classList.contains('subject-checkbox')
        ) {
            updateTotals();
        }
    });

    if (filterInput) {
        filterInput.addEventListener('input', applySearchFilter);
    }

    if (selectAll) {
        selectAll.addEventListener('click', function () {
            grid.querySelectorAll('.subject-check-card').forEach(function (card) {
                var checkbox = card.querySelector('.subject-checkbox');

                if (
                    checkbox &&
                    !checkbox.disabled &&
                    card.style.display !== 'none'
                ) {
                    checkbox.checked = true;
                }
            });

            updateTotals();
        });
    }

    if (clearAll) {
        clearAll.addEventListener('click', clearSelectedSubjects);
    }

    form.addEventListener('submit', function (event) {
        var studentOption = getSelectedOption(studentSelect);
        var sectionOption = getSelectedOption(sectionSelect);

        var studentProgramId = studentOption
            ? parseInt(studentOption.dataset.programId || '0', 10)
            : 0;

        var sectionProgramId = sectionOption
            ? parseInt(sectionOption.dataset.programId || '0', 10)
            : 0;

        if (!studentSelect.value || !sectionSelect.value || !semesterSelect.value) {
            event.preventDefault();
            alert('Please select a student, section, and semester.');
            return;
        }

        if (
            !studentProgramId ||
            !sectionProgramId ||
            studentProgramId !== sectionProgramId
        ) {
            event.preventDefault();
            alert('The selected student and section must belong to the same program.');
            return;
        }

        var sectionSemesterId = sectionOption.dataset.semesterId || '';

        if (
            sectionSemesterId &&
            semesterSelect.value !== sectionSemesterId
        ) {
            event.preventDefault();
            alert('The selected semester does not match the section semester.');
            return;
        }

        var selected = grid.querySelectorAll(
            '.subject-checkbox:checked:not(:disabled)'
        );

        if (selected.length === 0) {
            event.preventDefault();
            alert('Please select at least one curriculum subject.');
        }
    });

    // First load keeps the subjects already saved for this enrollment.
    filterSections(true);
    updateSubjectAvailability();

})();
</script>

<style>
.subjects-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.subject-summary-bar {
    display: flex;
    align-items: center;
    gap: 8px;
}

.load-pill {
    padding: 6px 12px;
    font-size: 12.5px;
    color: #334155;
    background: #f1f5f9;
    border-radius: 999px;
}

.load-pill-blue {
    color: #1f3c88;
    background: #edf3ff;
}

.subject-tools {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 16px;
}

.subject-bulk-actions {
    display: flex;
    gap: 6px;
}

.subject-checklist-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
    gap: 12px;
}

.subject-check-card {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 16px;
    background: #ffffff;
    border: 1.5px solid #dce3ee;
    border-radius: 12px;
    cursor: pointer;
    user-select: none;
    transition:
        transform 0.2s cubic-bezier(0.22, 1, 0.36, 1),
        border-color 0.2s ease,
        background-color 0.2s ease,
        box-shadow 0.2s ease;
}

.subject-check-card:hover {
    border-color: #93b4eb;
    background: #f8fbff;
    transform: translateY(-2px);
}

.subject-check-card.is-selected {
    border-color: #1f3c88;
    background: #f3f7ff;
    box-shadow: 0 4px 12px rgba(31, 60, 136, 0.08);
}

.subject-checkbox {
    width: 17px;
    height: 17px;
    margin-top: 2px;
    accent-color: #1f3c88;
    cursor: pointer;
    flex-shrink: 0;
}

.subject-check-body {
    flex: 1;
    min-width: 0;
}

.subject-check-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
}

.units-tag {
    font-size: 11.5px;
    font-weight: 700;
    color: #5b6e8c;
}

.subject-check-title {
    display: block;
    font-size: 13.5px;
    font-weight: 650;
    color: #1e293b;
    line-height: 1.4;
}

.subject-no-match,
.empty-subjects-box {
    padding: 24px;
    text-align: center;
    color: #64748b;
    font-size: 13.5px;
    background: #f8fafd;
    border: 1px dashed #cbd5e1;
    border-radius: 12px;
    margin: 0;
}
.curriculum-message {
    padding: 16px 20px;
    text-align: left;
    color: #64748b;
    font-size: 13.5px;
    background: #f8fafd;
    border: 1px dashed #cbd5e1;
    border-radius: 12px;
    margin: 12px 0 0;
}

.subject-check-card input:disabled {
    cursor: not-allowed;
}
</style>