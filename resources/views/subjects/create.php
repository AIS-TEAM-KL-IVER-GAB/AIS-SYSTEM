<?php
/**
 * @var string|null $title
 * @var string|null $csrfToken
 */

$pageTitle = isset($title) && trim((string) $title) !== ''
    ? (string) $title
    : 'Add New Subject';

$csrfToken = isset($csrfToken) && $csrfToken !== ''
    ? (string) $csrfToken
    : \Csrf::token();

$escape = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};
?>

<style>
    .sj-wrapper {
        --sj-surface: #ffffff;
        --sj-border: #e2e8f0;
        --sj-text: #0f172a;
        --sj-muted: #64748b;
        --sj-primary: var(--ais-primary, #1f3c88);
        --sj-primary-accent: #2b54b8;
        max-width: 820px;
        margin: 24px auto;
        padding: 0 20px 24px;
        color: var(--sj-text);
        font-family: inherit;
    }

    /* Header Card */
    .sj-header-card {
        background: var(--sj-surface);
        border: 1px solid var(--sj-border);
        border-radius: 12px;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        margin-bottom: 18px;
    }

    .sj-eyebrow {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--sj-primary);
        margin-bottom: 4px;
    }

    .sj-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--sj-text);
    }

    .sj-subtitle {
        margin: 4px 0 0;
        font-size: 13.5px;
        color: var(--sj-muted);
    }

    /* Main Form Card */
    .sj-card {
        background: var(--sj-surface);
        border: 1px solid var(--sj-border);
        border-top: 4px solid var(--sj-primary);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .sj-section-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        margin: 0 0 14px;
    }

    .sj-grid-two {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 18px;
    }

    .sj-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 18px;
    }

    .sj-grid-two .sj-field {
        margin-bottom: 0;
    }

    .sj-label {
        font-size: 13px;
        font-weight: 600;
        color: #1e293b;
    }

    .sj-req {
        color: #dc2626;
    }

    .sj-control {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: var(--sj-text);
        background: #ffffff;
        box-sizing: border-box;
        font-family: inherit;
        line-height: 1.4;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .sj-control:focus {
        outline: none;
        border-color: var(--sj-primary);
        box-shadow: 0 0 0 3px rgba(31, 60, 136, 0.12);
    }

    .sj-code-input {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 600;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .sj-textarea {
        resize: vertical;
        min-height: 104px;
    }

    .sj-hint {
        font-size: 12px;
        color: var(--sj-muted);
    }

    .sj-unit-presets {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 2px;
    }

    .sj-preset-btn {
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 6px;
        cursor: pointer;
        font-family: inherit;
        transition: all 0.12s ease;
    }

    .sj-preset-btn:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
    }

    /* Actions Footer */
    .sj-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        padding-top: 16px;
        margin-top: 6px;
        border-top: 1px solid #f1f5f9;
    }

    .sj-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px 18px;
        border-radius: 8px;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        font-size: 13.5px;
        font-weight: 600;
        font-family: inherit;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .sj-btn-primary {
        background: linear-gradient(120deg, var(--sj-primary) 0%, var(--sj-primary-accent) 100%);
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(31, 60, 136, 0.22);
    }

    .sj-btn-primary:hover {
        opacity: 0.94;
    }

    .sj-btn-outline {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }

    .sj-btn-outline:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    @media (max-width: 680px) {
        .sj-grid-two {
            grid-template-columns: 1fr;
        }
        .sj-wrapper {
            padding: 0 12px 20px;
        }
        .sj-card {
            padding: 18px;
        }
    }
</style>

<section class="sj-wrapper">

    <!-- Header Card -->
    <div class="sj-header-card">
        <div>
            <div class="sj-eyebrow">Academic Curriculum</div>
            <h1 class="sj-title"><?= $escape($pageTitle) ?></h1>
            <p class="sj-subtitle">Enter the details of the new academic subject.</p>
        </div>

        <a href="/AIS/subjects" class="sj-btn sj-btn-outline">
            &larr; Back to Subjects
        </a>
    </div>

    <!-- Form Card -->
    <div class="sj-card">

        <form action="/AIS/subjects/store" method="POST" id="createSubjectForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= $escape($csrfToken) ?>"
            >

            <div class="sj-section-title">Subject Identification</div>

            <div class="sj-grid-two">
                <div class="sj-field">
                    <label class="sj-label" for="subject_code">
                        Subject Code <span class="sj-req">*</span>
                    </label>
                    <input
                        type="text"
                        id="subject_code"
                        name="subject_code"
                        class="sj-control sj-code-input"
                        placeholder="e.g. CS101"
                        maxlength="30"
                        autocomplete="off"
                        required
                    >
                    <span class="sj-hint">Short unique code used in schedules and curricula.</span>
                </div>

                <div class="sj-field">
                    <label class="sj-label" for="status">
                        Status <span class="sj-req">*</span>
                    </label>
                    <select id="status" name="status" class="sj-control" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <span class="sj-hint">Active subjects can be assigned to class schedules.</span>
                </div>
            </div>

            <div class="sj-field">
                <label class="sj-label" for="subject_name">
                    Subject Name <span class="sj-req">*</span>
                </label>
                <input
                    type="text"
                    id="subject_name"
                    name="subject_name"
                    class="sj-control"
                    placeholder="e.g. Introduction to Computing"
                    maxlength="150"
                    required
                >
            </div>

            <div class="sj-field" style="max-width: 320px;">
                <label class="sj-label" for="units">
                    Units <span class="sj-req">*</span>
                </label>
                <input
                    type="number"
                    id="units"
                    name="units"
                    class="sj-control"
                    step="0.1"
                    min="1"
                    max="21"
                    value="3.0"
                    required
                >
                <div class="sj-unit-presets" aria-label="Quick unit presets">
                    <?php foreach (['1.0', '2.0', '3.0', '4.0', '5.0'] as $preset): ?>
                        <button
                            type="button"
                            class="sj-preset-btn"
                            data-unit-preset="<?= $escape($preset) ?>"
                        >
                            <?= $escape($preset) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <span class="sj-hint">Allowed range: 1.0 to 21.0 credit units.</span>
            </div>

            <div class="sj-field">
                <label class="sj-label" for="description">
                    Description
                </label>
                <textarea
                    id="description"
                    name="description"
                    class="sj-control sj-textarea"
                    rows="4"
                    placeholder="Optional summary of course scope, topics, or prerequisites..."
                ></textarea>
            </div>

            <div class="sj-actions">
                <button type="submit" class="sj-btn sj-btn-primary">
                    Save Subject
                </button>

                <a href="/AIS/subjects" class="sj-btn sj-btn-outline">
                    Cancel
                </a>
            </div>

        </form>

    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const codeInput = document.getElementById('subject_code');
    const unitsInput = document.getElementById('units');

    if (codeInput) {
        codeInput.addEventListener('input', function () {
            const start = codeInput.selectionStart;
            const end = codeInput.selectionEnd;
            codeInput.value = codeInput.value.toUpperCase();
            if (start !== null && end !== null) {
                codeInput.setSelectionRange(start, end);
            }
        });

        codeInput.addEventListener('blur', function () {
            codeInput.value = codeInput.value.trim().toUpperCase();
        });
    }

    if (unitsInput) {
        document.querySelectorAll('.sj-preset-btn[data-unit-preset]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                unitsInput.value = btn.getAttribute('data-unit-preset') || '3.0';
                unitsInput.focus();
            });
        });
    }
});
</script>