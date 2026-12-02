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
}









    


?>

