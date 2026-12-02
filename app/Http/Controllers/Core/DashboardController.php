
<?php


class DashboardController extends \BaseController
{
    public function index(): void
    {
        $this->view('dashboard', [
            'title' => 'Admin Dashboard - AIS',
            'username' => $_SESSION['username'],
            'role_id' => $_SESSION['role_id']
        ]);
    }
}
