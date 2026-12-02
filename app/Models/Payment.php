
<?php


class Payment
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }


public function getAll(): array
{
    $sql = "
        SELECT
            p.payment_id,
            p.receipt_number,
            p.assessment_id,
            p.amount_paid,
            p.cash_received,
            p.change_amount,
            p.payment_reference,
            p.payment_date,
            p.payment_method,

            s.student_number,
            s.first_name,
            s.last_name,
            CONCAT(s.first_name, ' ', s.last_name) AS student_name,

            sec.section_code,
            a.total_amount,

            COALESCE(pt.total_paid, 0) AS total_paid,

            GREATEST(
                a.total_amount - COALESCE(pt.total_paid, 0),
                0
            ) AS remaining_balance,

            CASE
                WHEN COALESCE(pt.total_paid, 0) <= 0
                    THEN 'UNPAID'
                WHEN COALESCE(pt.total_paid, 0) >= a.total_amount
                    THEN 'PAID'
                ELSE 'PARTIAL'
            END AS payment_status

        FROM payments p

        INNER JOIN assessments a
            ON p.assessment_id = a.assessment_id

        INNER JOIN enrollments e
            ON a.enrollment_id = e.enrollment_id

        INNER JOIN students s
            ON e.student_id = s.student_id

        INNER JOIN sections sec
            ON e.section_id = sec.section_id

        LEFT JOIN (
            SELECT
                assessment_id,
                SUM(amount_paid) AS total_paid
            FROM payments
            GROUP BY assessment_id
        ) pt
            ON a.assessment_id = pt.assessment_id

        ORDER BY p.payment_date DESC
    ";

    $stmt = $this->db->query($sql);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    public function getAssessments(): array
    {
        $sql = "
            SELECT
                a.assessment_id,
                a.total_amount,
                s.student_number,
                s.first_name,
                s.last_name,
                sec.section_code,

                COALESCE(pt.total_paid, 0) AS total_paid,

                GREATEST(
                    a.total_amount - COALESCE(pt.total_paid, 0),
                    0
                ) AS remaining_balance

            FROM assessments a

            INNER JOIN enrollments e
                ON a.enrollment_id = e.enrollment_id

            INNER JOIN students s
                ON e.student_id = s.student_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            LEFT JOIN (
                SELECT
                    assessment_id,
                    SUM(amount_paid) AS total_paid
                FROM payments
                GROUP BY assessment_id
            ) pt
                ON a.assessment_id = pt.assessment_id

            ORDER BY s.last_name ASC, s.first_name ASC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM payments WHERE payment_id = ?"
        );

        $stmt->execute([$id]);

        $payment = $stmt->fetch(PDO::FETCH_ASSOC);

        return $payment ?: null;
    }


public function create(array $data): bool
{
    // Generate automatic Official Receipt Number
    $receiptNumber = 'OR-' . date('Ymd') . '-' .
        strtoupper(bin2hex(random_bytes(4)));

    // Generate automatic Payment Reference Number
    $referenceNumber = 'REF-' . date('Ymd') . '-' .
        strtoupper(bin2hex(random_bytes(4)));

    $stmt = $this->db->prepare("
        INSERT INTO payments (
            receipt_number,
            assessment_id,
            amount_paid,
            cash_received,
            change_amount,
            payment_reference,
            payment_method
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    return $stmt->execute([
        $receiptNumber,
        $data['assessment_id'],
        $data['amount_paid'],
        $data['cash_received'],
        $data['change_amount'],
        $referenceNumber,
        $data['payment_method']
    ]);
}


    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE payments
            SET
                assessment_id = ?,
                amount_paid = ?,
                payment_reference = ?,
                payment_date = ?,
                payment_method = ?
            WHERE payment_id = ?
        ");

        return $stmt->execute([
            $data['assessment_id'],
            $data['amount_paid'],
            $data['payment_reference'],
            $data['payment_date'],
            $data['payment_method'],
            $id
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM payments WHERE payment_id = ?"
        );

        return $stmt->execute([$id]);
    } 
public function getRemainingBalance(
    int $assessmentId,
    int $excludePaymentId = 0
): ?float {

    $stmt = $this->db->prepare("
        SELECT
            a.total_amount,
            COALESCE(SUM(p.amount_paid), 0) AS total_paid
        FROM assessments a
        LEFT JOIN payments p
            ON a.assessment_id = p.assessment_id
            AND p.payment_id != ?
        WHERE a.assessment_id = ?
        GROUP BY a.assessment_id, a.total_amount
    ");

    $stmt->execute([
        $excludePaymentId,
        $assessmentId
    ]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        return null;
    }

    return max(
        0,
        (float) $result['total_amount'] -
        (float) $result['total_paid']
    );
}

    // ==========================================
    // STUDENT PORTAL - MY PAYMENTS
    // ==========================================

    public function getMyPayments(int $userId): array
    {
        $sql = "
            SELECT
                p.payment_id,
                p.receipt_number,
                p.assessment_id,
                p.amount_paid,
                p.cash_received,
                p.change_amount,
                p.payment_reference,
                p.payment_date,
                p.payment_method,

                a.total_amount AS assessed_amount,

                s.student_number,
                s.first_name,
                s.last_name,

                sec.section_code,
                sem.semester_name,
                sy.school_year,

                COALESCE(pt.total_paid, 0) AS total_paid,

                GREATEST(
                    a.total_amount - COALESCE(pt.total_paid, 0),
                    0
                ) AS remaining_balance

            FROM payments p

            INNER JOIN assessments a
                ON p.assessment_id = a.assessment_id

            INNER JOIN enrollments e
                ON a.enrollment_id = e.enrollment_id

            INNER JOIN students s
                ON e.student_id = s.student_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            INNER JOIN semesters sem
                ON e.semester_id = sem.semester_id

            INNER JOIN school_years sy
                ON sem.school_year_id = sy.school_year_id

            LEFT JOIN (
                SELECT
                    assessment_id,
                    SUM(amount_paid) AS total_paid
                FROM payments
                GROUP BY assessment_id
            ) pt
                ON a.assessment_id = pt.assessment_id

            WHERE s.user_id = ?

            ORDER BY p.payment_date DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
