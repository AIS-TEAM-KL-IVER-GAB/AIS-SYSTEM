<?php
require __DIR__ . '/_portal_styles.php';

$grades = $grades ?? [];

$groupedGrades = [];

foreach ($grades as $grade) {
    $schoolYear = $grade['school_year'] ?? 'N/A';
    $semester = $grade['semester_name'] ?? 'N/A';

    $groupKey = $schoolYear . ' - ' . $semester;

    if (!isset($groupedGrades[$groupKey])) {
        $groupedGrades[$groupKey] = [];
    }

    $groupedGrades[$groupKey][] = $grade;
}

function studentGradeStatus($remarks): string
{
    $remarks = strtolower(trim((string) $remarks));

    if ($remarks === '') {
        return 'Pending';
    }

    if (str_contains($remarks, 'pass')) {
        return 'Passed';
    }

    if (str_contains($remarks, 'fail')) {
        return 'Failed';
    }

    return ucfirst($remarks);
}

function studentGradeValue($value): string
{
    return $value !== null
        ? htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')
        : '—';
}
?>

<div class="sp">

    <h2>My Grades</h2>
    <p class="sp-lead">View your academic grades and subject results.</p>

    <?php if (empty($grades)): ?>

        <div class="sp-empty">
            <h3>No grades available</h3>
            <p>Your grades will appear here once your instructor has encoded them.</p>
        </div>

    <?php else: ?>

        <?php foreach ($groupedGrades as $groupName => $subjects): ?>

            <div class="sp-card">

                <div class="sp-card__head">
                    <h3 class="sp-card__title">
                        <?= htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                </div>

                <div class="sp-scroll">
                    <table class="sp-table">

                        <thead>
                            <tr>
                                <th>Subject code</th>
                                <th>Subject name</th>
                                <th class="sp-mid">Units</th>
                                <th>Section</th>
                                <th class="sp-num">Midterm</th>
                                <th class="sp-num">Final</th>
                                <th class="sp-num">Final grade</th>
                                <th class="sp-num">Grade figure</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($subjects as $grade): ?>

                                <?php $status = studentGradeStatus($grade['remarks'] ?? ''); ?>

                                <tr>
                                    <td class="sp-nowrap"><?= htmlspecialchars($grade['subject_code'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($grade['subject_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="sp-mid"><?= htmlspecialchars((string) ($grade['units'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="sp-nowrap"><?= htmlspecialchars($grade['section_code'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="sp-num"><?= studentGradeValue($grade['midterm']) ?></td>
                                    <td class="sp-num"><?= studentGradeValue($grade['final']) ?></td>
                                    <td class="sp-num"><?= studentGradeValue($grade['final_grade']) ?></td>
                                    <td class="sp-num"><?= studentGradeValue($grade['grade_figure']) ?></td>
                                    <td>
                                        <?php if ($status === 'Passed'): ?>
                                            <span class="sp-badge sp-badge--ok">Passed</span>
                                        <?php elseif ($status === 'Failed'): ?>
                                            <span class="sp-badge sp-badge--bad">Failed</span>
                                        <?php else: ?>
                                            <span class="sp-badge"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>
