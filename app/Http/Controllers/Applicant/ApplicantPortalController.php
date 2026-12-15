
<?php

class ApplicantPortalController extends \BaseController
{
    private \Applicant $applicant;
    private \ApplicantDocument $documents;

    public function __construct()
    {
        $this->applicant = new \Applicant();
        $this->documents = new \ApplicantDocument();
    }

    /**
     * Display the Applicant Portal dashboard.
     */
    public function index(): void
    {
        // Require valid authentication and Applicant role.
        \AuthMiddleware::handle(7);

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            http_response_code(403);
            exit('Unauthorized access.');
        }

        try {
            $profile = $this->applicant->findByUserId($userId);

            if (!$profile) {
                http_response_code(404);
                exit('Applicant profile not found.');
            }

            // Only applications owned by the authenticated applicant.
            $applications = $this->applicant->getMyApplications($userId);

            $statusCounts = [
                'draft' => 0,
                'submitted' => 0,
                'under_review' => 0,
                'returned' => 0,
                'approved' => 0,
                'rejected' => 0,
            ];

            $documentStats = [
                'required' => 0,
                'uploaded' => 0,
                'missing' => 0,
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0,
            ];

            $applicationProgress = [];
            $pendingRequirements = [];
            $recentUpdates = [];
            $nextSteps = [];

            $statusLabels = [
                'draft' => 'Draft',
                'submitted' => 'Submitted',
                'under_review' => 'Under Review',
                'returned' => 'Returned for Revision',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
            ];

            $documentLabels = [
                'birth_certificate' => 'Birth Certificate',
                'form_138' => 'Form 138',
                'good_moral' => 'Good Moral Certificate',
                'transfer_credentials' => 'Transfer Credentials',
                'id_picture' => 'ID Picture',
            ];

            foreach ($applications as $application) {
                $applicationId = (int) ($application['application_id'] ?? 0);

                if ($applicationId <= 0) {
                    continue;
                }

                $status = strtolower(
                    (string) ($application['application_status'] ?? 'draft')
                );

                if (isset($statusCounts[$status])) {
                    $statusCounts[$status]++;
                }

                $applicationNumber = (string) (
                    $application['application_number'] ?? 'Application #' . $applicationId
                );

                $statusLabel = $statusLabels[$status] ?? ucfirst($status);

                $applicantType = (string) (
                    $application['applicant_type'] ?? 'first_year'
                );

                if (!in_array($applicantType, ['first_year', 'transferee'], true)) {
                    $applicantType = 'first_year';
                }

                $requiredDocuments = $this->documents->getRequiredDocuments(
                    $applicantType
                );

                // getMyApplications() already restricts this list to the
                // authenticated applicant. Only those application IDs are used.
                $uploadedDocuments = $this->documents->getByApplication(
                    $applicationId
                );

                // getByApplication() returns newest document records first.
                // Keep only the latest uploaded version per document type.
                $latestDocuments = [];

                foreach ($uploadedDocuments as $document) {
                    $type = (string) ($document['document_type'] ?? '');

                    if (
                        $type !== '' &&
                        !isset($latestDocuments[$type])
                    ) {
                        $latestDocuments[$type] = $document;
                    }
                }

                $applicationDocumentSummary = [
                    'required' => count($requiredDocuments),
                    'uploaded' => 0,
                    'missing' => 0,
                    'pending' => 0,
                    'approved' => 0,
                    'rejected' => 0,
                ];

                foreach ($requiredDocuments as $documentType) {
                    $documentStats['required']++;
                    $applicationDocumentSummary['required']++;

                    $document = $latestDocuments[$documentType] ?? null;

                    if (!$document) {
                        $documentStats['missing']++;
                        $applicationDocumentSummary['missing']++;

                        if (in_array($status, ['draft', 'returned'], true)) {
                            $pendingRequirements[] = [
                                'application_id' => $applicationId,
                                'application_number' => $applicationNumber,
                                'document_type' => $documentType,
                                'document_label' => $documentLabels[$documentType]
                                    ?? ucfirst(str_replace('_', ' ', $documentType)),
                                'requirement_status' => 'Missing',
                            ];
                        }

                        continue;
                    }

                    $documentStatus = strtolower(
                        (string) ($document['document_status'] ?? '')
                    );

                    $documentStats['uploaded']++;
                    $applicationDocumentSummary['uploaded']++;

                    if ($documentStatus === 'approved') {
                        $documentStats['approved']++;
                        $applicationDocumentSummary['approved']++;
                    } elseif ($documentStatus === 'pending') {
                        $documentStats['pending']++;
                        $applicationDocumentSummary['pending']++;
                    } elseif ($documentStatus === 'rejected') {
                        $documentStats['rejected']++;
                        $applicationDocumentSummary['rejected']++;

                        if (in_array($status, ['draft', 'returned'], true)) {
                            $pendingRequirements[] = [
                                'application_id' => $applicationId,
                                'application_number' => $applicationNumber,
                                'document_type' => $documentType,
                                'document_label' => $documentLabels[$documentType]
                                    ?? ucfirst(str_replace('_', ' ', $documentType)),
                                'requirement_status' => 'Rejected - Re-upload Required',
                            ];
                        }
                    }
                }

                $applicationProgress[] = [
                    'application_id' => $applicationId,
                    'application_number' => $applicationNumber,
                    'program_name' => (string) (
                        $application['program_name'] ?? '—'
                    ),
                    'program_code' => (string) (
                        $application['program_code'] ?? ''
                    ),
                    'application_status' => $status,
                    'status_label' => $statusLabel,
                    'document_summary' => $applicationDocumentSummary,
                    'submitted_at' => $application['submitted_at'] ?? null,
                ];

                // Collect application history for recent updates.
                $history = $this->applicant->getApplicationHistory(
                    $applicationId
                );

                foreach ($history as $entry) {
                    $recentUpdates[] = [
                        'application_id' => $applicationId,
                        'application_number' => $applicationNumber,
                        'previous_status' => $entry['previous_status'] ?? null,
                        'new_status' => $entry['new_status'] ?? '',
                        'remarks' => $entry['remarks'] ?? '',
                        'changed_at' => $entry['changed_at'] ?? null,
                    ];
                }

                // Generate next steps based on the actual application state.
                if (in_array($status, ['draft', 'returned'], true)) {
                    if ($applicationDocumentSummary['missing'] > 0) {
                        $nextSteps[] = [
                            'application_id' => $applicationId,
                            'application_number' => $applicationNumber,
                            'message' => 'Upload the missing required documents.',
                            'action' => 'Upload Documents',
                            'url' => '/AIS/applicant-portal/application/documents?id=' . $applicationId,
                        ];
                    }

                    if ($applicationDocumentSummary['rejected'] > 0) {
                        $nextSteps[] = [
                            'application_id' => $applicationId,
                            'application_number' => $applicationNumber,
                            'message' => 'Replace rejected documents before submitting.',
                            'action' => 'Review Documents',
                            'url' => '/AIS/applicant-portal/application/documents?id=' . $applicationId,
                        ];
                    }

                    if (
                        $applicationDocumentSummary['missing'] === 0 &&
                        $applicationDocumentSummary['rejected'] === 0
                    ) {
                        $nextSteps[] = [
                            'application_id' => $applicationId,
                            'application_number' => $applicationNumber,
                            'message' => 'Your documents are ready. Review your application and submit it.',
                            'action' => 'View Application',
                            'url' => '/AIS/applicant-portal/application/show?id=' . $applicationId,
                        ];
                    }
                } elseif (in_array($status, ['submitted', 'under_review'], true)) {
                    $nextSteps[] = [
                        'application_id' => $applicationId,
                        'application_number' => $applicationNumber,
                        'message' => 'Your application is being processed. Check for updates.',
                        'action' => 'View Application',
                        'url' => '/AIS/applicant-portal/application/show?id=' . $applicationId,
                    ];
                } elseif ($status === 'approved') {
                    $nextSteps[] = [
                        'application_id' => $applicationId,
                        'application_number' => $applicationNumber,
                        'message' => 'Your application has been approved. Follow the enrollment instructions provided by the school.',
                        'action' => 'View Application',
                        'url' => '/AIS/applicant-portal/application/show?id=' . $applicationId,
                    ];
                } elseif ($status === 'rejected') {
                    $nextSteps[] = [
                        'application_id' => $applicationId,
                        'application_number' => $applicationNumber,
                        'message' => 'Your application was rejected. Review the decision and remarks.',
                        'action' => 'View Decision',
                        'url' => '/AIS/applicant-portal/application/show?id=' . $applicationId,
                    ];
                }
            }

            // Newest application updates first.
            usort(
                $recentUpdates,
                static function (array $a, array $b): int {
                    return strcmp(
                        (string) ($b['changed_at'] ?? ''),
                        (string) ($a['changed_at'] ?? '')
                    );
                }
            );

            $recentUpdates = array_slice($recentUpdates, 0, 8);
            $pendingRequirements = array_slice($pendingRequirements, 0, 10);
            $nextSteps = array_slice($nextSteps, 0, 6);

            $this->view('applicant/dashboard', [
                'title' => 'Applicant Portal - AIS',
                'profile' => $profile,
                'applications' => $applications,
                'email' => $_SESSION['email'] ?? '',
                'statusCounts' => $statusCounts,
                'documentStats' => $documentStats,
                'applicationProgress' => $applicationProgress,
                'pendingRequirements' => $pendingRequirements,
                'recentUpdates' => $recentUpdates,
                'nextSteps' => $nextSteps,
            ]);

        } catch (Throwable $e) {
            error_log(
                'Applicant Portal Error: ' . $e->getMessage()
            );

            http_response_code(500);
            exit(
                'Unable to load the Applicant Portal. Please try again later.'
            );
        }
    }
}
