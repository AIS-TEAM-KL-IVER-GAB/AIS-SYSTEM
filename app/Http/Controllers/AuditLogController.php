<?php

class AuditLogController extends BaseController
{
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->auditLog = new AuditLog();
    }

    public function index(): void
    {
        $filters = [
            'user' => trim($_GET['user'] ?? ''),
            'action' => trim($_GET['action'] ?? ''),
            'module' => trim($_GET['module'] ?? ''),
            'date_from' => trim($_GET['date_from'] ?? ''),
            'date_to' => trim($_GET['date_to'] ?? '')
        ];

        $logs = $this->auditLog->getAll($filters);
        $options = $this->auditLog->getFilterOptions();

        $this->view('audit_logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'options' => $options
        ]);
    }
}
