<?php


class PaymentHistoryController extends \BaseController
{
    private \Payment $paymentModel;

    public function __construct()
    {
        $this->paymentModel = new \Payment();
    }

    public function index(): void
    {
        $payments = $this->paymentModel->getAll();

        $this->view('payments/history', [
            'title' => 'Payment History',
            'payments' => $payments
        ]);
    }
}