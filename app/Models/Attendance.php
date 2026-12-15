
<?php

class Attendance
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    /**
     * Get class schedules assigned to a faculty member.
     * Admin and Academic Coordinator may view all schedules.
     */
    public function getClassSchedules(?int $facultyUserId = null): array
    {
        $sql = "
            SELECT
                cs.schedule_id,
                cs.section_id,
                cs.subject_id,
                cs.faculty_id,
                cs.room,
                cs.start_time,
                cs.end_time,
                s.section_code,
                sub.subject_code,
                sub.subject_name,
                f.user_id,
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
            INNER JOIN sections s
                ON s.section_id = cs.section_id
            INNER JOIN subjects sub
                ON sub.subject_id = cs.subject_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
        ";

        $params = [];

        if ($facultyUserId !== null) {
            $sql .= " WHERE f.user_id = ? ";
            $params[] = $facultyUserId;
        }

        $sql .= "
            ORDER BY
                s.section_code ASC,
                sub.subject_code ASC,
                cs.start_time ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find one class schedule.
     */
    public function findClassSchedule(int $scheduleId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                cs.schedule_id,
                cs.section_id,
                cs.subject_id,
                cs.faculty_id,
                cs.room,
                cs.start_time,
                cs.end_time,
                s.section_code,
                sub.subject_code,
                sub.subject_name,
                f.user_id,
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
            INNER JOIN sections s
                ON s.section_id = cs.section_id
            INNER JOIN subjects sub
                ON sub.subject_id = cs.subject_id
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE cs.schedule_id = ?
            LIMIT 1
        ");

        $stmt->execute([$scheduleId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Check whether a faculty member owns a class schedule.
     */
    public function facultyOwnsSchedule(
        int $scheduleId,
        int $facultyUserId
    ): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM class_schedules cs
            INNER JOIN faculty f
                ON f.faculty_id = cs.faculty_id
            WHERE cs.schedule_id = ?
              AND f.user_id = ?
        ");

        $stmt->execute([$scheduleId, $facultyUserId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Get approved students enrolled in the subject
     * associated with the selected class schedule.
     */
    public function getStudentsBySchedule(int $scheduleId): array
    {
        $schedule = $this->findClassSchedule($scheduleId);

        if (!$schedule) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                ed.enrollment_detail_id,
                st.student_id,
                st.student_number,
                st.first_name,
                st.middle_name,
                st.last_name,
                a.attendance_id,
                a.attendance_status,
                a.remarks,
                a.attendance_date
            FROM enrollment_details ed
            INNER JOIN enrollments e
                ON e.enrollment_id = ed.enrollment_id
            INNER JOIN students st
                ON st.student_id = e.student_id
            LEFT JOIN attendance a
                ON a.enrollment_detail_id = ed.enrollment_detail_id
               AND a.attendance_date = ?
            WHERE e.section_id = ?
              AND ed.subject_id = ?
              AND e.enrollment_status = 'approved'
            ORDER BY
                st.last_name ASC,
                st.first_name ASC
        ");

        $stmt->execute([
            date('Y-m-d'),
            $schedule['section_id'],
            $schedule['subject_id']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get students and attendance records for a selected date.
     */
    public function getStudentsByScheduleAndDate(
        int $scheduleId,
        string $attendanceDate
    ): array {
        $schedule = $this->findClassSchedule($scheduleId);

        if (!$schedule) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                ed.enrollment_detail_id,
                st.student_id,
                st.student_number,
                st.first_name,
                st.middle_name,
                st.last_name,
                a.attendance_id,
                a.attendance_status,
                a.remarks,
                a.attendance_date
            FROM enrollment_details ed
            INNER JOIN enrollments e
                ON e.enrollment_id = ed.enrollment_id
            INNER JOIN students st
                ON st.student_id = e.student_id
            LEFT JOIN attendance a
                ON a.enrollment_detail_id = ed.enrollment_detail_id
               AND a.attendance_date = ?
            WHERE e.section_id = ?
              AND ed.subject_id = ?
              AND e.enrollment_status = 'approved'
            ORDER BY
                st.last_name ASC,
                st.first_name ASC
        ");

        $stmt->execute([
            $attendanceDate,
            $schedule['section_id'],
            $schedule['subject_id']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Save or update one attendance record.
     */
    public function saveAttendance(
        int $enrollmentDetailId,
        string $attendanceDate,
        string $attendanceStatus,
        ?string $remarks = null
    ): bool {
        $allowedStatuses = [
            'present',
            'absent',
            'late',
            'excused'
        ];

        if (!in_array($attendanceStatus, $allowedStatuses, true)) {
            return false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO attendance (
                enrollment_detail_id,
                attendance_date,
                attendance_status,
                remarks
            )
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                attendance_status = VALUES(attendance_status),
                remarks = VALUES(remarks)
        ");

        return $stmt->execute([
            $enrollmentDetailId,
            $attendanceDate,
            $attendanceStatus,
            $remarks
        ]);
    }

    /**
     * Get attendance history for a class schedule.
     */
    public function getAttendanceHistory(int $scheduleId): array
    {
        $schedule = $this->findClassSchedule($scheduleId);

        if (!$schedule) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                a.attendance_id,
                a.attendance_date,
                a.attendance_status,
                a.remarks,
                st.student_number,
                st.first_name,
                st.middle_name,
                st.last_name,
                sub.subject_code,
                sub.subject_name,
                s.section_code
            FROM attendance a
            INNER JOIN enrollment_details ed
                ON ed.enrollment_detail_id = a.enrollment_detail_id
            INNER JOIN enrollments e
                ON e.enrollment_id = ed.enrollment_id
            INNER JOIN students st
                ON st.student_id = e.student_id
            INNER JOIN subjects sub
                ON sub.subject_id = ed.subject_id
            INNER JOIN sections s
                ON s.section_id = e.section_id
            WHERE e.section_id = ?
              AND ed.subject_id = ?
              AND e.enrollment_status = 'approved'
            ORDER BY
                a.attendance_date DESC,
                st.last_name ASC,
                st.first_name ASC
        ");

        $stmt->execute([
            $schedule['section_id'],
            $schedule['subject_id']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get attendance summary for a class schedule.
     */
    public function getAttendanceSummary(int $scheduleId): array
    {
        $schedule = $this->findClassSchedule($scheduleId);

        if (!$schedule) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT
                a.attendance_status,
                COUNT(*) AS total
            FROM attendance a
            INNER JOIN enrollment_details ed
                ON ed.enrollment_detail_id = a.enrollment_detail_id
            INNER JOIN enrollments e
                ON e.enrollment_id = ed.enrollment_id
            WHERE e.section_id = ?
              AND ed.subject_id = ?
              AND e.enrollment_status = 'approved'
            GROUP BY a.attendance_status
        ");

        $stmt->execute([
            $schedule['section_id'],
            $schedule['subject_id']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
