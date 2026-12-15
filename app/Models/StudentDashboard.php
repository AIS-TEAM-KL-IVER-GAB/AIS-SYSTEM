<?php

class StudentDashboard
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    public function getProfileByUserId(int $userId): ?array
    {
        $sql = "
            SELECT
                s.student_id,
                s.user_id,
                s.student_number,
                s.first_name,
                s.middle_name,
                s.last_name,
                s.year_level,
                s.phone_number,
                s.photo_url,
                u.email,
                p.program_code,
                p.program_name,
                d.department_code,
                d.department_name
            FROM students s
            INNER JOIN users u
                ON u.user_id = s.user_id
            LEFT JOIN programs p
                ON p.program_id = s.program_id
            LEFT JOIN departments d
                ON d.department_id = p.department_id
            WHERE s.user_id = :user_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$profile) {
            return null;
        }

        $lastName = trim((string) ($profile['last_name'] ?? ''));
        $firstName = trim((string) ($profile['first_name'] ?? ''));
        $middleName = trim((string) ($profile['middle_name'] ?? ''));

        $nameParts = [];
        if ($lastName !== '' && $firstName !== '') {
            $nameParts[] = "{$lastName}, {$firstName}";
        } elseif ($lastName !== '') {
            $nameParts[] = $lastName;
        } elseif ($firstName !== '') {
            $nameParts[] = $firstName;
        }
        if ($middleName !== '') {
            $nameParts[] = $middleName;
        }
        $profile['full_name'] = implode(' ', $nameParts);

        $yearLevel = (int) ($profile['year_level'] ?? 0);
        $yearLabel = $yearLevel > 0 ? "YEAR {$yearLevel}" : '';
        $deptProgYr = array_filter([
            trim((string) ($profile['department_code'] ?? '')),
            trim((string) ($profile['program_code'] ?? '')),
            $yearLabel,
        ], static fn(string $v): bool => $v !== '');
        $profile['dept_program_year'] = implode(' / ', $deptProgYr);

        return $profile;
    }

    public function getEnrollmentHistory(int $studentId): array
    {
        $sql = "
            SELECT
                e.enrollment_id,
                e.school_year_id,
                e.semester_id,
                e.enrollment_status,
                e.date_enlisted,
                e.date_enrolled,
                sy.school_year,
                sem.semester_name
            FROM enrollments e
            INNER JOIN school_years sy
                ON sy.school_year_id = e.school_year_id
            INNER JOIN semesters sem
                ON sem.semester_id = e.semester_id
            WHERE e.student_id = :student_id
            ORDER BY sy.school_year DESC, sem.semester_id DESC, e.enrollment_id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':student_id' => $studentId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $sy = trim((string) ($row['school_year'] ?? ''));
            $sem = trim((string) ($row['semester_name'] ?? ''));
            $row['term_label'] = trim("{$sy}, {$sem}", ', ');
            $row['enrollment_status'] = $this->formatEnrollmentStatus(
                (string) ($row['enrollment_status'] ?? '')
            );
        }
        unset($row);

        return $rows;
    }

    public function getActiveTerm(): ?array
    {
        $sql = "
            SELECT
                sem.semester_id,
                sem.semester_name,
                sy.school_year_id,
                sy.school_year
            FROM semesters sem
            INNER JOIN school_years sy
                ON sy.school_year_id = sem.school_year_id
            ORDER BY
                CASE
                    WHEN LOWER(COALESCE(sem.status, '')) IN ('active', 'current', 'open') THEN 0
                    WHEN LOWER(COALESCE(sy.status, '')) IN ('active', 'current', 'open') THEN 1
                    ELSE 2
                END,
                sy.school_year DESC,
                sem.semester_id DESC
            LIMIT 1
        ";

        $term = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
        if (!$term) {
            return null;
        }

        $sy = trim((string) ($term['school_year'] ?? ''));
        $sem = trim((string) ($term['semester_name'] ?? ''));
        $term['term_label'] = trim("{$sy}, {$sem}", ', ');

        return $term;
    }

    public function getTermClearance(int $studentId, ?int $schoolYearId, ?int $semesterId): array
    {
        if ($schoolYearId === null || $semesterId === null || $schoolYearId <= 0 || $semesterId <= 0) {
            return [];
        }

        $sql = "
            SELECT
                co.clearance_office_id,
                co.office_name,
                co.room_location,
                COALESCE(sc.status, 'not_yet_cleared') AS raw_status,
                sc.remarks,
                sc.cleared_at
            FROM clearance_offices co
            LEFT JOIN student_clearances sc
                ON sc.clearance_office_id = co.clearance_office_id
                AND sc.student_id = :student_id
                AND sc.school_year_id = :school_year_id
                AND sc.semester_id = :semester_id
            WHERE co.is_active = 1
            ORDER BY co.sort_order ASC, co.clearance_office_id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':student_id'     => $studentId,
            ':school_year_id' => $schoolYearId,
            ':semester_id'    => $semesterId,
        ]);

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($items as &$item) {
            $item['location'] = trim((string) ($item['room_location'] ?? ''));
            $item['status'] = $this->formatClearanceStatus(
                (string) ($item['raw_status'] ?? 'not_yet_cleared')
            );
        }
        unset($item);

        return $items;
    }

    private function formatEnrollmentStatus(string $raw): string
    {
        $normalized = strtolower(trim($raw));
        if ($normalized === '') {
            return 'Not Enlisted';
        }

        return match ($normalized) {
            'for_enlistment', 'for enlistment'                     => 'For Enlistment',
            'enlisted_for_scheduling', 'enlisted, for scheduling' => 'Enlisted, For Scheduling',
            'scheduled'                                            => 'Scheduled',
            'officially_enrolled', 'officially enrolled', 'approved' => 'Officially Enrolled',
            'will_not_enroll', 'will not enroll'                   => 'Will Not Enroll',
            'not_enlisted', 'not enlisted'                         => 'Not Enlisted',
            default                                                => ucwords(str_replace('_', ' ', $normalized)),
        };
    }

    private function formatClearanceStatus(string $raw): string
    {
        $normalized = strtolower(trim($raw));

        return match ($normalized) {
            'cleared'                                      => 'Cleared',
            'not_yet_cleared', 'not yet cleared', 'pending' => 'Not Yet Cleared',
            default                                        => ucwords(str_replace('_', ' ', $normalized)),
        };
    }
}