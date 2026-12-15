
<?php

class Grade
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Calculate final grade, grade figure and remarks.
     */
    private function calculateGradeValues(array $data): array
    {
        foreach (['midterm', 'final'] as $field) {
            if (
                !isset($data[$field]) ||
                !is_numeric($data[$field]) ||
                !is_finite((float) $data[$field])
            ) {
                throw new InvalidArgumentException(
                    'Both Midterm and Final grades are required.'
                );
            }

            $value = (float) $data[$field];

            if ($value < 0 || $value > 100) {
                throw new InvalidArgumentException(
                    ucfirst($field) . ' grade must be between 0 and 100.'
                );
            }
        }

        $midterm = (float) $data['midterm'];
        $final = (float) $data['final'];

        $finalGrade = round(
            ($midterm * 0.50) + ($final * 0.50),
            2
        );

        $conversionGrade = (int) round($finalGrade);

        if ($conversionGrade >= 96) {
            $gradeFigure = 1.00;
        } elseif ($conversionGrade >= 94) {
            $gradeFigure = 1.25;
        } elseif ($conversionGrade >= 91) {
            $gradeFigure = 1.50;
        } elseif ($conversionGrade >= 89) {
            $gradeFigure = 1.75;
        } elseif ($conversionGrade >= 86) {
            $gradeFigure = 2.00;
        } elseif ($conversionGrade >= 83) {
            $gradeFigure = 2.25;
        } elseif ($conversionGrade >= 80) {
            $gradeFigure = 2.50;
        } elseif ($conversionGrade >= 77) {
            $gradeFigure = 2.75;
        } elseif ($conversionGrade >= 75) {
            $gradeFigure = 3.00;
        } else {
            $gradeFigure = 5.00;
        }

        return [
            'midterm' => $midterm,
            'final' => $final,
            'final_grade' => $finalGrade,
            'grade_figure' => $gradeFigure,
            'remarks' => $conversionGrade >= 75
                ? 'PASSED'
                : 'FAILED'
        ];
    }

    /**
     * Record a grade submission status change.
     *
     * This method is intended to be called inside a transaction.
     */
    private function recordHistory(
        int $gradeId,
        ?string $previousStatus,
        string $newStatus,
        ?int $changedBy,
        ?string $remarks = null
    ): void {
        $allowedStatuses = [
            'Draft',
            'Submitted',
            'Approved',
            'Returned'
        ];

        if (
            $gradeId <= 0 ||
            !in_array($newStatus, $allowedStatuses, true) ||
            (
                $previousStatus !== null &&
                !in_array($previousStatus, $allowedStatuses, true)
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid grade history information.'
            );
        }

        $stmt = $this->db->prepare("
            INSERT INTO grade_submission_history (
                grade_id,
                previous_status,
                new_status,
                changed_by,
                remarks
            ) VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $gradeId,
            $previousStatus,
            $newStatus,
            $changedBy,
            $remarks
        ]);
    }

    /**
     * Get all grades.
     *
     * Optional faculty ownership restriction.
     */
    public function getAll(?int $facultyUserId = null): array
    {
        $sql = "
            SELECT
                g.*,
                s.student_number,
                s.first_name,
                s.last_name,
                sub.subject_code,
                sub.subject_name,
                sub.units,
                sec.section_code,
                reviewer.username AS reviewer_username

            FROM grades g

            INNER JOIN enrollment_details ed
                ON g.enrollment_detail_id = ed.enrollment_detail_id

            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id

            INNER JOIN students s
                ON e.student_id = s.student_id

            INNER JOIN subjects sub
                ON ed.subject_id = sub.subject_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            LEFT JOIN users reviewer
                ON g.reviewed_by = reviewer.user_id

            WHERE e.enrollment_status = 'approved'
        ";

        $params = [];

        if ($facultyUserId !== null) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = e.section_id
                      AND cs.subject_id = ed.subject_id
                )
            ";

            $params[] = $facultyUserId;
        }

        $sql .= "
            ORDER BY
                FIELD(g.submission_status,
                    'Submitted',
                    'Returned',
                    'Draft',
                    'Approved'
                ),
                s.last_name ASC,
                s.first_name ASC,
                sub.subject_code ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get academic standing.
     *
     * Only approved grades count as official grades.
     * Draft, submitted and returned grades are incomplete.
     */
    public function getAcademicStanding(
        ?int $facultyUserId = null
    ): array {
        $sql = "
            SELECT
                s.student_id,
                s.student_number,
                s.first_name,
                s.last_name,
                sec.section_code,

                COUNT(DISTINCT ed.enrollment_detail_id)
                    AS total_subjects,

                COUNT(DISTINCT CASE
                    WHEN g.submission_status = 'Approved'
                     AND g.remarks = 'PASSED'
                    THEN ed.enrollment_detail_id
                END) AS passed_subjects,

                COUNT(DISTINCT CASE
                    WHEN g.submission_status = 'Approved'
                     AND g.remarks = 'FAILED'
                    THEN ed.enrollment_detail_id
                END) AS failed_subjects,

                COUNT(DISTINCT CASE
                    WHEN g.grade_id IS NULL
                      OR g.submission_status <> 'Approved'
                      OR g.remarks = 'INCOMPLETE'
                    THEN ed.enrollment_detail_id
                END) AS incomplete_subjects,

                CASE
                    WHEN COUNT(DISTINCT CASE
                        WHEN g.grade_id IS NULL
                          OR g.submission_status <> 'Approved'
                          OR g.remarks = 'INCOMPLETE'
                        THEN ed.enrollment_detail_id
                    END) > 0
                    THEN 'INCOMPLETE'

                    WHEN COUNT(DISTINCT CASE
                        WHEN g.submission_status = 'Approved'
                         AND g.remarks = 'FAILED'
                        THEN ed.enrollment_detail_id
                    END) > 0
                    THEN 'AT RISK'

                    ELSE 'GOOD STANDING'
                END AS academic_standing

            FROM students s

            INNER JOIN enrollments e
                ON s.student_id = e.student_id

            INNER JOIN enrollment_details ed
                ON e.enrollment_id = ed.enrollment_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            LEFT JOIN grades g
                ON ed.enrollment_detail_id = g.enrollment_detail_id

            WHERE e.enrollment_status = 'approved'
        ";

        $params = [];

        if ($facultyUserId !== null) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = e.section_id
                      AND cs.subject_id = ed.subject_id
                )
            ";

            $params[] = $facultyUserId;
        }

        $sql .= "
            GROUP BY
                s.student_id,
                s.student_number,
                s.first_name,
                s.last_name,
                sec.section_code

            ORDER BY
                s.last_name ASC,
                s.first_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get approved enrollment subjects available for encoding.
     *
     * Subjects with an existing grade are excluded.
     */
    public function getEnrolledSubjects(
        ?int $facultyUserId = null
    ): array {
        $sql = "
            SELECT
                ed.enrollment_detail_id,
                e.enrollment_id,
                s.student_id,
                s.student_number,
                s.first_name,
                s.last_name,
                sub.subject_id,
                sub.subject_code,
                sub.subject_name,
                sub.units,
                sec.section_code,
                sem.semester_name,
                sy.school_year

            FROM enrollment_details ed

            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id

            INNER JOIN students s
                ON e.student_id = s.student_id

            INNER JOIN subjects sub
                ON ed.subject_id = sub.subject_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            INNER JOIN semesters sem
                ON e.semester_id = sem.semester_id

            INNER JOIN school_years sy
                ON sem.school_year_id = sy.school_year_id

            WHERE e.enrollment_status = 'approved'

              AND NOT EXISTS (
                  SELECT 1
                  FROM grades g
                  WHERE g.enrollment_detail_id =
                        ed.enrollment_detail_id
              )
        ";

        $params = [];

        if ($facultyUserId !== null) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = e.section_id
                      AND cs.subject_id = ed.subject_id
                )
            ";

            $params[] = $facultyUserId;
        }

        $sql .= "
            ORDER BY
                s.last_name ASC,
                s.first_name ASC,
                sub.subject_code ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find grade by ID.
     *
     * Optional faculty ownership verification.
     */
    public function find(
        int $id,
        ?int $facultyUserId = null
    ): ?array {
        $sql = "
            SELECT
                g.*,
                s.student_number,
                s.first_name,
                s.last_name,
                sub.subject_code,
                sub.subject_name,
                sec.section_code

            FROM grades g

            INNER JOIN enrollment_details ed
                ON g.enrollment_detail_id = ed.enrollment_detail_id

            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id

            INNER JOIN students s
                ON e.student_id = s.student_id

            INNER JOIN subjects sub
                ON ed.subject_id = sub.subject_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            WHERE g.grade_id = ?
              AND e.enrollment_status = 'approved'
        ";

        $params = [$id];

        if ($facultyUserId !== null) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = e.section_id
                      AND cs.subject_id = ed.subject_id
                )
            ";

            $params[] = $facultyUserId;
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Find grade by enrollment detail ID.
     */
    public function findByEnrollmentDetail(
        int $enrollmentDetailId,
        ?int $facultyUserId = null
    ): ?array {
        $sql = "
            SELECT g.*
            FROM grades g

            INNER JOIN enrollment_details ed
                ON g.enrollment_detail_id = ed.enrollment_detail_id

            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id

            WHERE g.enrollment_detail_id = ?
              AND e.enrollment_status = 'approved'
        ";

        $params = [$enrollmentDetailId];

        if ($facultyUserId !== null) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = e.section_id
                      AND cs.subject_id = ed.subject_id
                )
            ";

            $params[] = $facultyUserId;
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Create a new grade as Draft.
     *
     * The initial Draft status is recorded in history.
     */
    public function create(
        array $data,
        ?int $facultyUserId = null,
        ?int $createdBy = null
    ): bool {
        $enrollmentDetailId = filter_var(
            $data['enrollment_detail_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$enrollmentDetailId || $enrollmentDetailId <= 0) {
            throw new InvalidArgumentException(
                'Invalid enrollment detail.'
            );
        }

        if ($createdBy !== null && $createdBy <= 0) {
            throw new InvalidArgumentException(
                'Invalid user ID.'
            );
        }

        $values = $this->calculateGradeValues($data);

        $sql = "
            INSERT INTO grades (
                enrollment_detail_id,
                midterm,
                final,
                final_grade,
                grade_figure,
                remarks,
                submission_status
            )

            SELECT
                ed.enrollment_detail_id,
                ?,
                ?,
                ?,
                ?,
                ?,
                'Draft'

            FROM enrollment_details ed

            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id

            WHERE ed.enrollment_detail_id = ?
              AND e.enrollment_status = 'approved'

              AND NOT EXISTS (
                  SELECT 1
                  FROM grades existing_grade
                  WHERE existing_grade.enrollment_detail_id =
                        ed.enrollment_detail_id
              )
        ";

        $params = [
            $values['midterm'],
            $values['final'],
            $values['final_grade'],
            $values['grade_figure'],
            $values['remarks'],
            $enrollmentDetailId
        ];

        if ($facultyUserId !== null) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = e.section_id
                      AND cs.subject_id = ed.subject_id
                )
            ";

            $params[] = $facultyUserId;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $gradeId = (int) $this->db->lastInsertId();

            $this->recordHistory(
                $gradeId,
                null,
                'Draft',
                $createdBy,
                'Grade created as draft.'
            );

            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    /**
     * Update a grade.
     *
     * Submitted grades cannot be edited while awaiting review.
     * Editing an Approved grade changes its status to Draft.
     * Returned grades remain Returned until resubmitted.
     */
    public function update(
        int $id,
        array $data,
        ?int $facultyUserId = null,
        ?int $updatedBy = null
    ): bool {
        if ($id <= 0) {
            return false;
        }

        if ($updatedBy !== null && $updatedBy <= 0) {
            throw new InvalidArgumentException(
                'Invalid user ID.'
            );
        }

        $values = $this->calculateGradeValues($data);

        try {
            $this->db->beginTransaction();

            $existing = $this->find($id, $facultyUserId);

            if (
                $existing === null ||
                ($existing['submission_status'] ?? '') === 'Submitted'
            ) {
                $this->db->rollBack();
                return false;
            }

            $previousStatus = (string) $existing['submission_status'];

            $newStatus = $previousStatus === 'Approved'
                ? 'Draft'
                : $previousStatus;

            $stmt = $this->db->prepare("
                UPDATE grades
                SET
                    midterm = ?,
                    final = ?,
                    final_grade = ?,
                    grade_figure = ?,
                    remarks = ?,
                    submission_status = ?,

                    submitted_at = CASE
                        WHEN ? = 'Draft' THEN NULL
                        ELSE submitted_at
                    END,

                    reviewed_by = CASE
                        WHEN ? = 'Draft' THEN NULL
                        ELSE reviewed_by
                    END,

                    reviewed_at = CASE
                        WHEN ? = 'Draft' THEN NULL
                        ELSE reviewed_at
                    END,

                    review_remarks = CASE
                        WHEN ? = 'Draft' THEN NULL
                        ELSE review_remarks
                    END

                WHERE grade_id = ?
            ");

            $stmt->execute([
                $values['midterm'],
                $values['final'],
                $values['final_grade'],
                $values['grade_figure'],
                $values['remarks'],
                $newStatus,
                $newStatus,
                $newStatus,
                $newStatus,
                $newStatus,
                $id
            ]);

            if ($previousStatus !== $newStatus) {
                $this->recordHistory(
                    $id,
                    $previousStatus,
                    $newStatus,
                    $updatedBy,
                    'Previously approved grade edited. New approval is required.'
                );
            }

            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    /**
     * Submit a Draft or Returned grade for approval.
     */
    public function submitForApproval(
        int $gradeId,
        int $submittedBy
    ): bool {
        if ($gradeId <= 0 || $submittedBy <= 0) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT submission_status
                FROM grades
                WHERE grade_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$gradeId]);

            $grade = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$grade ||
                !in_array(
                    $grade['submission_status'],
                    ['Draft', 'Returned'],
                    true
                )
            ) {
                $this->db->rollBack();
                return false;
            }

            $previousStatus = $grade['submission_status'];

            $update = $this->db->prepare("
                UPDATE grades
                SET
                    submission_status = 'Submitted',
                    submitted_at = NOW(),
                    reviewed_by = NULL,
                    reviewed_at = NULL,
                    review_remarks = NULL
                WHERE grade_id = ?
            ");

            $update->execute([$gradeId]);

            $this->recordHistory(
                $gradeId,
                $previousStatus,
                'Submitted',
                $submittedBy,
                'Grade submitted for approval.'
            );

            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    /**
     * Retrieve grades waiting for approval.
     */
    public function getPendingApprovals(): array
    {
        $stmt = $this->db->query("
            SELECT
                g.*,

                s.student_id,
                s.student_number,
                s.first_name,
                s.middle_name,
                s.last_name,

                sub.subject_code,
                sub.subject_name,
                sub.units,

                sec.section_code,
                sec.year_level,

                e.enrollment_id,
                sem.semester_name,
                sy.school_year,

                f.user_id AS faculty_user_id,
                u.username AS faculty_username

            FROM grades g

            INNER JOIN enrollment_details ed
                ON g.enrollment_detail_id = ed.enrollment_detail_id

            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id

            INNER JOIN students s
                ON e.student_id = s.student_id

            INNER JOIN subjects sub
                ON ed.subject_id = sub.subject_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            INNER JOIN semesters sem
                ON e.semester_id = sem.semester_id

            INNER JOIN school_years sy
                ON sem.school_year_id = sy.school_year_id

            LEFT JOIN class_schedules cs
                ON cs.section_id = e.section_id
               AND cs.subject_id = ed.subject_id

            LEFT JOIN faculty f
                ON cs.faculty_id = f.faculty_id

            LEFT JOIN users u
                ON f.user_id = u.user_id

            WHERE e.enrollment_status = 'approved'
              AND g.submission_status = 'Submitted'

            ORDER BY
                g.submitted_at ASC,
                s.last_name ASC,
                s.first_name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Approve a submitted grade.
     */
    public function approve(
        int $gradeId,
        int $reviewerUserId,
        ?string $remarks = null
    ): bool {
        return $this->reviewSubmittedGrade(
            $gradeId,
            $reviewerUserId,
            'Approved',
            $remarks
        );
    }

    /**
     * Return a submitted grade for correction.
     */
    public function returnForCorrection(
        int $gradeId,
        int $reviewerUserId,
        string $remarks
    ): bool {
        $remarks = trim($remarks);

        if ($remarks === '') {
            throw new InvalidArgumentException(
                'Please provide remarks when returning a grade.'
            );
        }

        return $this->reviewSubmittedGrade(
            $gradeId,
            $reviewerUserId,
            'Returned',
            $remarks
        );
    }

    /**
     * Process approval or return.
     */
    private function reviewSubmittedGrade(
        int $gradeId,
        int $reviewerUserId,
        string $newStatus,
        ?string $remarks
    ): bool {
        if (
            $gradeId <= 0 ||
            $reviewerUserId <= 0 ||
            !in_array($newStatus, ['Approved', 'Returned'], true)
        ) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT submission_status
                FROM grades
                WHERE grade_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$gradeId]);

            $grade = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$grade ||
                $grade['submission_status'] !== 'Submitted'
            ) {
                $this->db->rollBack();
                return false;
            }

            $previousStatus = $grade['submission_status'];

            $update = $this->db->prepare("
                UPDATE grades
                SET
                    submission_status = ?,
                    reviewed_by = ?,
                    reviewed_at = NOW(),
                    review_remarks = ?
                WHERE grade_id = ?
            ");

            $update->execute([
                $newStatus,
                $reviewerUserId,
                $remarks,
                $gradeId
            ]);

            $this->recordHistory(
                $gradeId,
                $previousStatus,
                $newStatus,
                $reviewerUserId,
                $remarks
            );

            $this->db->commit();

            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    /**
     * Retrieve status history for a grade.
     */
    public function getHistory(int $gradeId): array
    {
        if ($gradeId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                h.*,
                u.username AS changed_by_username,
                u.email AS changed_by_email

            FROM grade_submission_history h

            LEFT JOIN users u
                ON h.changed_by = u.user_id

            WHERE h.grade_id = ?

            ORDER BY
                h.changed_at ASC,
                h.history_id ASC
        ");

        $stmt->execute([$gradeId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Delete grade.
     *
     * History is deleted automatically through the foreign key.
     */
    public function delete(
        int $id,
        ?int $facultyUserId = null
    ): bool {
        if ($id <= 0) {
            return false;
        }

        $sql = "
            DELETE g
            FROM grades g

            INNER JOIN enrollment_details ed
                ON g.enrollment_detail_id = ed.enrollment_detail_id

            INNER JOIN enrollments e
                ON ed.enrollment_id = e.enrollment_id

            WHERE g.grade_id = ?
              AND e.enrollment_status = 'approved'
        ";

        $params = [$id];

        if ($facultyUserId !== null) {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM class_schedules cs

                    INNER JOIN faculty f
                        ON cs.faculty_id = f.faculty_id

                    WHERE f.user_id = ?
                      AND cs.section_id = e.section_id
                      AND cs.subject_id = ed.subject_id
                )
            ";

            $params[] = $facultyUserId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() === 1;
    }

    /**
     * Get official grades of the logged-in student.
     *
     * Only Approved grades are returned.
     */
    public function getMyGrades(int $userId): array
    {
        $sql = "
            SELECT
                s.student_number,
                s.first_name,
                s.last_name,

                sub.subject_code,
                sub.subject_name,
                sub.units,

                sec.section_code,

                sem.semester_name,
                sy.school_year,

                e.enrollment_status,

                g.midterm,
                g.final,
                g.final_grade,
                g.grade_figure,
                g.remarks

            FROM students s

            INNER JOIN enrollments e
                ON s.student_id = e.student_id

            INNER JOIN enrollment_details ed
                ON e.enrollment_id = ed.enrollment_id

            INNER JOIN subjects sub
                ON ed.subject_id = sub.subject_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            INNER JOIN semesters sem
                ON e.semester_id = sem.semester_id

            INNER JOIN school_years sy
                ON sem.school_year_id = sy.school_year_id

            INNER JOIN grades g
                ON ed.enrollment_detail_id = g.enrollment_detail_id

            WHERE s.user_id = ?
              AND e.enrollment_status = 'approved'
              AND g.submission_status = 'Approved'

            ORDER BY
                sy.school_year DESC,
                sem.semester_name DESC,
                sub.subject_code ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
