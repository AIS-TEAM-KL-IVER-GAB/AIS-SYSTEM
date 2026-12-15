
<?php

class HomeController extends \BaseController
{
    public function index(): void
    {
        $this->view('home', [
            'title' => 'Welcome to AIS',
            'description' => 'Academic Information System'
        ]);
    }

    public function about(): void
    {
        $this->view('about', [
            'title' => 'About AIS',
            'description' => 'Academic Information System built with PHP OOP.'
        ]);
    }

    public function login(): void
    {
        $this->view('login', [
            'title' => 'Login to AIS',
            'description' => 'Please enter your credentials to access the Academic Information System.'
        ]);
    }

    public function welcome(): void
    {
        $announcements = [];
        $academicEvents = [];

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId > 0) {
            try {
                $announcementModel = new \Announcement();

                $announcements = $announcementModel->getVisibleToUser(
                    $userId,
                    5
                );
            } catch (\Throwable $e) {
                error_log(
                    'Welcome page announcement loading error: '
                    . $e->getMessage()
                );

                $announcements = [];
            }

            try {
                $calendarModel = new \AcademicCalendar();
                $allEvents = $calendarModel->getAll();

                $today = date('Y-m-d');

                $academicEvents = array_values(array_filter(
                    $allEvents,
                    static function (array $event) use ($today): bool {
                        $status = strtolower(trim(
                            (string) ($event['status'] ?? '')
                        ));

                        $endDate = trim(
                            (string) ($event['end_date'] ?? '')
                        );

                        return $status === 'active'
                            && $endDate !== ''
                            && $endDate >= $today;
                    }
                ));

                usort(
                    $academicEvents,
                    static function (array $a, array $b): int {
                        return strcmp(
                            (string) ($a['start_date'] ?? ''),
                            (string) ($b['start_date'] ?? '')
                        );
                    }
                );

                $academicEvents = array_slice($academicEvents, 0, 5);

            } catch (\Throwable $e) {
                error_log(
                    'Welcome page academic calendar loading error: '
                    . $e->getMessage()
                );

                $academicEvents = [];
            }
        }

        $this->view('welcome', [
            'title' => 'Welcome - AIS',
            'username' => $_SESSION['username'] ?? 'User',
            'announcements' => $announcements,
            'academicEvents' => $academicEvents,
        ]);
    }
}
