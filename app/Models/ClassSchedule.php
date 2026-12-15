<?php

class ClassSchedule
{
    private const WEEKDAYS = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
        'Sunday',
    ];

    private const DAY_ALIAS_MAP = [
        'm'         => 'Monday',
        'mon'       => 'Monday',
        'monday'    => 'Monday',
        't'         => 'Tuesday',
        'tue'       => 'Tuesday',
        'tues'      => 'Tuesday',
        'tuesday'   => 'Tuesday',
        'w'         => 'Wednesday',
        'wed'       => 'Wednesday',
        'wednesday' => 'Wednesday',
        'th'        => 'Thursday',
        'thu'       => 'Thursday',
        'thur'      => 'Thursday',
        'thurs'     => 'Thursday',
        'thursday'  => 'Thursday',
        'f'         => 'Friday',
        'fri'       => 'Friday',
        'friday'    => 'Friday',
        'sat'       => 'Saturday',
        'saturday'  => 'Saturday',
        'sun'       => 'Sunday',
        'sunday'    => 'Sunday',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    private function normalizeDays(array $days): array
    {
        $normalized = [];

        foreach ($days as $day) {
            $key = strtolower(trim((string) $day));
            if ($key === '') {
                continue;
            }
            $canonical = self::DAY_ALIAS_MAP[$key] ?? null;
            if ($canonical !== null) {
                $normalized[$canonical] = true;
            }
        }

        if (empty($normalized)) {
            return [];
        }

        $ordered = [];
        foreach (self::WEEKDAYS as $weekday) {
            if (isset($normalized[$weekday])) {
                $ordered[] = $weekday;
            }
        }

        return $ordered;
    }

    // ==========================================
    // GET ALL CLASS SCHEDULES
    // ==========================================

    public function getAll(): array
    {
        $sql = "
            SELECT
                cs.schedule_id,
                cs.section_id,
                cs.subject_id,
                cs.faculty_id,
                cs.room,
                cs.day_of_week,
                cs.start_time,
                cs.end_time,
                sec.section_code,
                sub.subject_code,
                sub.subject_name,
                f.employee_number,
                f.first_name,
                f.last_name,
                (
                    SELECT GROUP_CONCAT(
                        csd.day_of_week
                        ORDER BY FIELD(
                            csd.day_of_week,
                            'Monday', 'Tuesday', 'Wednesday',
                            'Thursday', 'Friday', 'Saturday', 'Sunday'
                        )
                        SEPARATOR ', '
                    )
                    FROM class_schedule_days csd
                    WHERE csd.schedule_id = cs.schedule_id
                ) AS days
            FROM class_schedules cs
            INNER JOIN sections sec
                ON cs.section_id = sec.section_id
            INNER JOIN subjects sub
                ON cs.subject_id = sub.subject_id
            INNER JOIN faculty f
                ON cs.faculty_id = f.faculty_id
            ORDER BY cs.start_time
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // GET SCHEDULES ASSIGNED TO SPECIFIC FACULTY
    // ==========================================

    public function getByFacultyUserId(int $userId): array
    {
        $sql = "
            SELECT
                cs.schedule_id,
                cs.section_id,
                cs.subject_id,
                cs.faculty_id,
                cs.room,
                cs.day_of_week,
                cs.start_time,
                cs.end_time,
                sec.section_code,
                sub.subject_code,
                sub.subject_name,
                f.employee_number,
                f.first_name,
                f.last_name,
                (
                    SELECT GROUP_CONCAT(
                        csd.day_of_week
                        ORDER BY FIELD(
                            csd.day_of_week,
                            'Monday', 'Tuesday', 'Wednesday',
                            'Thursday', 'Friday', 'Saturday', 'Sunday'
                        )
                        SEPARATOR ', '
                    )
                    FROM class_schedule_days csd
                    WHERE csd.schedule_id = cs.schedule_id
                ) AS days
            FROM class_schedules cs
            INNER JOIN sections sec
                ON cs.section_id = sec.section_id
            INNER JOIN subjects sub
                ON cs.subject_id = sub.subject_id
            INNER JOIN faculty f
                ON cs.faculty_id = f.faculty_id
            WHERE f.user_id = ?
            ORDER BY cs.start_time
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // GET SECTIONS
    // ==========================================

    public function getSections(): array
    {
        $sql = "
            SELECT section_id, section_code
            FROM sections
            ORDER BY section_code
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // GET SUBJECTS
    // ==========================================

    public function getSubjects(): array
    {
        $sql = "
            SELECT subject_id, subject_code, subject_name
            FROM subjects
            WHERE status = 'active'
            ORDER BY subject_code
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // GET FACULTY
    // ==========================================

    public function getFaculty(): array
    {
        $sql = "
            SELECT faculty_id, employee_number, first_name, last_name
            FROM faculty
            ORDER BY last_name, first_name
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // FIND SCHEDULE
    // ==========================================

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                schedule_id,
                section_id,
                subject_id,
                faculty_id,
                room,
                day_of_week,
                start_time,
                end_time
            FROM class_schedules
            WHERE schedule_id = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return null;
        }

        $dayStmt = $this->db->prepare("
            SELECT day_of_week
            FROM class_schedule_days
            WHERE schedule_id = ?
            ORDER BY FIELD(
                day_of_week,
                'Monday', 'Tuesday', 'Wednesday',
                'Thursday', 'Friday', 'Saturday', 'Sunday'
            )
        ");

        $dayStmt->execute([$id]);
        $days = $dayStmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($days) && !empty($result['day_of_week'])) {
            $days = $this->normalizeDays([$result['day_of_week']]);
        }

        $result['days'] = $days;

        return $result;
    }

    // ==========================================
    // CHECK SCHEDULE CONFLICTS
    // ==========================================

    public function hasConflict(
        int $sectionId,
        int $facultyId,
        string $room,
        array $days,
        string $startTime,
        string $endTime,
        int $excludeId = 0
    ): bool {
        $days = $this->normalizeDays($days);

        if (empty($days)) {
            return false;
        }

        $cleanRoom = strtolower(trim($room));
        $placeholders = implode(',', array_fill(0, count($days), '?'));

        $sql = "
            SELECT COUNT(*)
            FROM class_schedules cs
            INNER JOIN class_schedule_days csd
                ON cs.schedule_id = csd.schedule_id
            WHERE csd.day_of_week IN ($placeholders)
            AND cs.schedule_id != ?
            AND cs.start_time < ?
            AND cs.end_time > ?
            AND (
                cs.section_id = ?
                OR cs.faculty_id = ?
                OR (
                    ? <> ''
                    AND cs.room IS NOT NULL
                    AND LOWER(TRIM(cs.room)) = ?
                )
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute(array_merge(
            $days,
            [
                $excludeId,
                $endTime,
                $startTime,
                $sectionId,
                $facultyId,
                $cleanRoom,
                $cleanRoom,
            ]
        ));

        return (int) $stmt->fetchColumn() > 0;
    }

    // ==========================================
    // CREATE SCHEDULE
    // ==========================================

    public function create(array $data): bool
    {
        $days = $this->normalizeDays($data['days'] ?? []);

        if (empty($days)) {
            return false;
        }

        $room = trim((string) ($data['room'] ?? ''));

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO class_schedules (
                    section_id,
                    subject_id,
                    faculty_id,
                    room,
                    day_of_week,
                    start_time,
                    end_time
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                (int) $data['section_id'],
                (int) $data['subject_id'],
                (int) $data['faculty_id'],
                $room !== '' ? $room : null,
                $days[0],
                $data['start_time'],
                $data['end_time'],
            ]);

            $scheduleId = (int) $this->db->lastInsertId();

            $dayStmt = $this->db->prepare("
                INSERT INTO class_schedule_days (
                    schedule_id,
                    day_of_week
                ) VALUES (?, ?)
            ");

            foreach ($days as $day) {
                $dayStmt->execute([$scheduleId, $day]);
            }

            $this->db->commit();

            return true;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // ==========================================
    // UPDATE SCHEDULE
    // ==========================================

    public function update(int $id, array $data): bool
    {
        $days = $this->normalizeDays($data['days'] ?? []);

        if (empty($days)) {
            return false;
        }

        $room = trim((string) ($data['room'] ?? ''));

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                UPDATE class_schedules
                SET
                    section_id = ?,
                    subject_id = ?,
                    faculty_id = ?,
                    room = ?,
                    day_of_week = ?,
                    start_time = ?,
                    end_time = ?
                WHERE schedule_id = ?
            ");

            $stmt->execute([
                (int) $data['section_id'],
                (int) $data['subject_id'],
                (int) $data['faculty_id'],
                $room !== '' ? $room : null,
                $days[0],
                $data['start_time'],
                $data['end_time'],
                $id,
            ]);

            $deleteDays = $this->db->prepare("
                DELETE FROM class_schedule_days
                WHERE schedule_id = ?
            ");

            $deleteDays->execute([$id]);

            $insertDay = $this->db->prepare("
                INSERT INTO class_schedule_days (
                    schedule_id,
                    day_of_week
                ) VALUES (?, ?)
            ");

            foreach ($days as $day) {
                $insertDay->execute([$id, $day]);
            }

            $this->db->commit();

            return true;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // ==========================================
    // DELETE SCHEDULE
    // ==========================================

    public function delete(int $id): bool
    {
        try {
            $this->db->beginTransaction();

            $deleteDays = $this->db->prepare("
                DELETE FROM class_schedule_days
                WHERE schedule_id = ?
            ");
            $deleteDays->execute([$id]);

            $stmt = $this->db->prepare("
                DELETE FROM class_schedules
                WHERE schedule_id = ?
            ");
            $stmt->execute([$id]);

            $this->db->commit();

            return true;
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // ==========================================
    // STUDENT PORTAL - MY CLASS SCHEDULE
    // ==========================================

    public function getMySchedule(int $userId): array
    {
        $sql = "
            SELECT DISTINCT
                cs.schedule_id,
                sub.subject_code,
                sub.subject_name,
                sub.units,
                sec.section_code,
                f.employee_number,
                f.first_name AS faculty_first_name,
                f.last_name AS faculty_last_name,
                cs.room,
                cs.start_time,
                cs.end_time,

                (
                    SELECT GROUP_CONCAT(
                        csd.day_of_week
                        ORDER BY FIELD(
                            csd.day_of_week,
                            'Monday', 'Tuesday', 'Wednesday',
                            'Thursday', 'Friday', 'Saturday', 'Sunday'
                        )
                        SEPARATOR ', '
                    )
                    FROM class_schedule_days csd
                    WHERE csd.schedule_id = cs.schedule_id
                ) AS days,

                sem.semester_name,
                sy.school_year

            FROM students s

            INNER JOIN enrollments e
                ON s.student_id = e.student_id

            INNER JOIN enrollment_details ed
                ON e.enrollment_id = ed.enrollment_id

            INNER JOIN sections sec
                ON e.section_id = sec.section_id

            INNER JOIN class_schedules cs
                ON cs.section_id = e.section_id
                AND cs.subject_id = ed.subject_id

            INNER JOIN subjects sub
                ON cs.subject_id = sub.subject_id

            INNER JOIN faculty f
                ON cs.faculty_id = f.faculty_id

            INNER JOIN semesters sem
                ON e.semester_id = sem.semester_id

            INNER JOIN school_years sy
                ON sem.school_year_id = sy.school_year_id

            WHERE s.user_id = ?
                AND e.enrollment_status = 'approved'

            ORDER BY
                FIELD(
                    (
                        SELECT MIN(csd2.day_of_week)
                        FROM class_schedule_days csd2
                        WHERE csd2.schedule_id = cs.schedule_id
                    ),
                    'Monday', 'Tuesday', 'Wednesday',
                    'Thursday', 'Friday', 'Saturday', 'Sunday'
                ),
                cs.start_time
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}