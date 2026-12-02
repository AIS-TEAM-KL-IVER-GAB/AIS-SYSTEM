
<div class="container">

    <h2>Encode Student Grade</h2>

    <form action="/AIS/grades/store" method="POST">

        <div>
            <label for="enrollment_detail_id">
                Student - Subject:
            </label>

            <select
                name="enrollment_detail_id"
                id="enrollment_detail_id"
                required
            >
                <option value="">-- Select Student and Subject --</option>

                <?php foreach (($enrolledSubjects ?? []) as $item): ?>

                    <option value="<?= (int) $item['enrollment_detail_id'] ?>">
                        <?= htmlspecialchars($item['student_number']) ?>
                        -
                        <?= htmlspecialchars(
                            $item['first_name'] . ' ' .
                            $item['last_name']
                        ) ?>
                        |
                        <?= htmlspecialchars($item['section_code']) ?>
                        |
                        <?= htmlspecialchars($item['subject_code']) ?>
                        -
                        <?= htmlspecialchars($item['subject_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <br>

        <div>
            <label for="midterm">Midterm Grade:</label>
            <input
                type="number"
                name="midterm"
                id="midterm"
                min="0"
                max="100"
                step="0.01"
                required
            >
        </div>

        <br>

        <div>
            <label for="final">Final Grade:</label>
            <input
                type="number"
                name="final"
                id="final"
                min="0"
                max="100"
                step="0.01"
                required
            >
        </div>

        <br>

        <div>
            <label>Computed Term Grade:</label>
            <strong id="term_grade">--</strong>
        </div>

        <div>
            <label>Grade Figure:</label>
            <strong id="grade_figure">--</strong>
        </div>

        <div>
            <label>Remarks:</label>
            <strong id="remarks">--</strong>
        </div>

        <p>
            <small>
                Formula: (Midterm × 0.50) + (Final × 0.50)
            </small>
        </p>

        <br>

        <button type="submit">Save Grade</button>

        <a href="/AIS/grades">Cancel</a>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const midtermInput = document.getElementById('midterm');
    const finalInput = document.getElementById('final');

    const termGradeDisplay = document.getElementById('term_grade');
    const gradeFigureDisplay = document.getElementById('grade_figure');
    const remarksDisplay = document.getElementById('remarks');

    function calculateGrade() {

        const midterm = parseFloat(midtermInput.value);
        const final = parseFloat(finalInput.value);

        if (
            midtermInput.value === '' ||
            finalInput.value === '' ||
            isNaN(midterm) ||
            isNaN(final) ||
            midterm < 0 || midterm > 100 ||
            final < 0 || final > 100
        ) {
            termGradeDisplay.textContent = '--';
            gradeFigureDisplay.textContent = '--';
            remarksDisplay.textContent = '--';
            return;
        }

        const termGrade = (midterm * 0.50) + (final * 0.50);
        const conversionGrade = Math.round(termGrade);

        let gradeFigure;

        if (conversionGrade >= 96) {
            gradeFigure = '1.00';
        } else if (conversionGrade >= 94) {
            gradeFigure = '1.25';
        } else if (conversionGrade >= 91) {
            gradeFigure = '1.50';
        } else if (conversionGrade >= 89) {
            gradeFigure = '1.75';
        } else if (conversionGrade >= 86) {
            gradeFigure = '2.00';
        } else if (conversionGrade >= 83) {
            gradeFigure = '2.25';
        } else if (conversionGrade >= 80) {
            gradeFigure = '2.50';
        } else if (conversionGrade >= 77) {
            gradeFigure = '2.75';
        } else if (conversionGrade >= 75) {
            gradeFigure = '3.00';
        } else {
            gradeFigure = '5.00';
        }

        termGradeDisplay.textContent = termGrade.toFixed(2);
        gradeFigureDisplay.textContent = gradeFigure;

        remarksDisplay.textContent =
            conversionGrade >= 75 ? 'PASSED' : 'FAILED';
    }

    midtermInput.addEventListener('input', calculateGrade);
    finalInput.addEventListener('input', calculateGrade);

});
</script>
