
<?php $grade = $grade ?? []; ?>

<div class="container">

    <h2>Edit Student Grade</h2>

    <form action="/AIS/grades/update?id=<?= (int) ($grade['grade_id'] ?? 0) ?>" method="POST">

        <div>
            <label for="midterm">Midterm Grade:</label>
            <input
                type="number"
                name="midterm"
                id="midterm"
                min="0"
                max="100"
                step="0.01"
                value="<?= htmlspecialchars($grade['midterm'] ?? '') ?>"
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
                value="<?= htmlspecialchars($grade['final'] ?? '') ?>"
                required
            >
        </div>

        <br>

        <p>
            <strong>Computed Term Grade:</strong>
            <span id="term_grade">
                <?= htmlspecialchars($grade['final_grade'] ?? '--') ?>
            </span>
        </p>

        <p>
            <strong>Grade Figure:</strong>
            <span id="grade_figure">
                <?= htmlspecialchars($grade['grade_figure'] ?? '--') ?>
            </span>
        </p>

        <p>
            <strong>Remarks:</strong>
            <span id="remarks">
                <?= htmlspecialchars($grade['remarks'] ?? '--') ?>
            </span>
        </p>

        <p>
            <small>
                Formula: (Midterm × 0.50) + (Final × 0.50)
            </small>
        </p>

        <br>

        <button type="submit">Update Grade</button>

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

        termGradeDisplay.textContent = termGrade.toFixed(2);

        let figure;

        if (conversionGrade >= 96) {
            figure = '1.00';
        } else if (conversionGrade >= 94) {
            figure = '1.25';
        } else if (conversionGrade >= 91) {
            figure = '1.50';
        } else if (conversionGrade >= 89) {
            figure = '1.75';
        } else if (conversionGrade >= 86) {
            figure = '2.00';
        } else if (conversionGrade >= 83) {
            figure = '2.25';
        } else if (conversionGrade >= 80) {
            figure = '2.50';
        } else if (conversionGrade >= 77) {
            figure = '2.75';
        } else if (conversionGrade >= 75) {
            figure = '3.00';
        } else {
            figure = '5.00';
        }

        gradeFigureDisplay.textContent = figure;

        remarksDisplay.textContent =
            conversionGrade >= 75 ? 'PASSED' : 'FAILED';
    }

    midtermInput.addEventListener('input', calculateGrade);
    finalInput.addEventListener('input', calculateGrade);

});
</script>
