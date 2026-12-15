
<?php


class SchoolYear
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::connect();
    }

    public function getAll(): array
    {
        $sql = "SELECT *
                FROM school_years
                ORDER BY school_year_id DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}
