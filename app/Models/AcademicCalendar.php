
<?php


class AcademicCalendar
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    // Get all academic calendar events
    public function getAll(): array
    {
        $sql = "
            SELECT
                ac.*,
                sy.school_year
            FROM academic_calendar ac
            INNER JOIN school_years sy
                ON ac.school_year_id = sy.school_year_id
            ORDER BY ac.start_date ASC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get all school years
    public function getSchoolYears(): array
    {
        $sql = "
            SELECT school_year_id, school_year
            FROM school_years
            ORDER BY start_date DESC
        ";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Find one event
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM academic_calendar
            WHERE event_id = ?
        ");

        $stmt->execute([$id]);

        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        return $event ?: null;
    }

    // Create event
    public function create(array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO academic_calendar (
                school_year_id,
                event_title,
                description,
                event_type,
                start_date,
                end_date,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        return $stmt->execute([
            $data['school_year_id'],
            $data['event_title'],
            $data['description'],
            $data['event_type'],
            $data['start_date'],
            $data['end_date'],
            $data['status']
        ]);
    }

    // Update event
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE academic_calendar
            SET
                school_year_id = ?,
                event_title = ?,
                description = ?,
                event_type = ?,
                start_date = ?,
                end_date = ?,
                status = ?
            WHERE event_id = ?
        ");

        return $stmt->execute([
            $data['school_year_id'],
            $data['event_title'],
            $data['description'],
            $data['event_type'],
            $data['start_date'],
            $data['end_date'],
            $data['status'],
            $id
        ]);
    }

    // Delete event
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM academic_calendar
            WHERE event_id = ?
        ");

        return $stmt->execute([$id]);
    }
}
