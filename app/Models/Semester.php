
<?php


class Semester
{
    private PDO $db;

    public function __construct()
    {
        $this->db =\Database::connect();
    }

    public function getAll(): array
    {
        $sql = "SELECT
                    semesters.*,
                    school_years.school_year
                FROM semesters
                INNER JOIN school_years
                    ON semesters.school_year_id = school_years.school_year_id
                ORDER BY semesters.semester_id ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBySchoolYear(int $schoolYearId): array
    {
        $sql = "SELECT *
                FROM semesters
                WHERE school_year_id = ?
                ORDER BY semester_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$schoolYearId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
