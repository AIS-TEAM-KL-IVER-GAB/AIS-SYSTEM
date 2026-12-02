
<?php
$assessment = $assessment ?? [];
$enrollments = $enrollments ?? [];
?>

<div class="container">

    <h2>Edit Assessment</h2>

    <p>
        <a href="/AIS/assessments">Back to Assessment of Fees</a>
    </p>

    <form
        action="/AIS/assessments/update?id=<?= (int) ($assessment['assessment_id'] ?? 0) ?>"
        method="POST"
    >

        <div>
            <label for="enrollment_id">Select Student Enrollment:</label>

            <select
                name="enrollment_id"
                id="enrollment_id"
                required
            >
                <option value="">-- Select Enrollment --</option>

                <?php foreach ($enrollments as $enrollment): ?>

                    <option
                        value="<?= (int) $enrollment['enrollment_id'] ?>"
                        <?= (int) $enrollment['enrollment_id'] === (int) ($assessment['enrollment_id'] ?? 0) ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $enrollment['student_number'] . ' - ' .
                            $enrollment['first_name'] . ' ' .
                            $enrollment['last_name'] . ' - ' .
                            $enrollment['section_code']
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <br>

        <div>
            <label for="total_amount">Total Assessment Amount (₱):</label>

            <input
                type="number"
                name="total_amount"
                id="total_amount"
                min="0.01"
                max="9999999999.99"
                step="0.01"
                value="<?= htmlspecialchars((string) ($assessment['total_amount'] ?? '')) ?>"
                required
            >
        </div>

        <br>

        <div>
            <label for="assessment_date">Assessment Date:</label>

            <input
                type="date"
                name="assessment_date"
                id="assessment_date"
                value="<?= htmlspecialchars($assessment['assessment_date'] ?? '') ?>"
                required
            >
        </div>

        <br>

        <div>
            <label for="remarks">Remarks:</label>

            <textarea
                name="remarks"
                id="remarks"
                rows="4"
                placeholder="Enter assessment remarks (optional)"
            ><?= htmlspecialchars($assessment['remarks'] ?? '') ?></textarea>
        </div>

        <br>

        <button type="submit">Update Assessment</button>

        <a href="/AIS/assessments">Cancel</a>

    </form>

</div>
