<?php
namespace App\Controllers;

use Exception;
use App\Repositories\HospitalRepository;
use App\Repositories\RequestRepository;
use App\Services\MatchingService;
use App\Services\AuditService;
use App\Services\BloodCompatibilityService;
use App\Exceptions\ValidationException;
use App\Services\AuthService;

class HospitalController extends BaseController
{
    private HospitalRepository $hospitalRepo;
    private RequestRepository $requestRepo;
    private MatchingService $matchingService;
    private AuditService $auditService;

    public function __construct()
    {
        parent::__construct();
        $this->requireRole('hospital');
        $this->hospitalRepo = new HospitalRepository($this->db);
        $this->requestRepo = new RequestRepository($this->db);
        $this->matchingService = new MatchingService($this->db);
        $this->auditService = new AuditService($this->db);

        $this->ensureHospitalStillAllowed();
    }

    /**
     * Re-checks the hospital on every page load. If the admin rejected or
     * blocked it after it logged in, the session is ended immediately.
     */
    private function ensureHospitalStillAllowed(): void
    {
        $hospital = $this->hospitalRepo->findByUserId($this->currentUser->id);

        if ($hospital && $hospital->verification_status === 'rejected') {
            (new AuthService($this->db))->logout();
            session_start(); // new session so the flash message survives
            $this->setFlash('error', 'Your hospital registration was rejected by the DonorNexa administration. You have been signed out.');
            $this->redirect('login.php');
        }
    }

    public function dashboard(): void
    {
        $hospital = $this->hospitalRepo->findByUserId($this->currentUser->id);
        if (!$hospital) {
            $this->setFlash('error', 'Hospital profile not found.');
            $this->redirect('index.php');
        }

        $requests = $this->requestRepo->getHospitalRequests($hospital->id);
        $inventory = $this->hospitalRepo->getInventory($hospital->id);

        $this->render('hospital/dashboard', [
            'pageTitle' => 'Hospital Emergency Portal - DonorNexa',
            'hospital' => $hospital,
            'requests' => $requests,
            'inventory' => $inventory,
            'bloodGroups' => BloodCompatibilityService::getAllBloodGroups()
        ]);
    }

    public function createRequest(): void
    {
        $this->validateCsrf();

        $hospital = $this->hospitalRepo->findByUserId($this->currentUser->id);
        if (!$hospital || !$hospital->isVerified()) {
            $this->setFlash('error', 'Only verified hospitals can broadcast blood requests.');
            $this->redirect('hospital_dashboard.php');
        }

        $bloodGroup = $_POST['blood_group'] ?? '';
        $unitsNeeded = (int)($_POST['units_needed'] ?? 1);
        $urgency = $_POST['urgency'] ?? 'Normal';
        $requiredBy = $_POST['required_by'] ?? '';
        $wardNotes = trim($_POST['ward_notes'] ?? '');

        try {
            if (empty($requiredBy)) {
                throw new ValidationException("Required-by date and time is mandatory.");
            }

            $requestId = $this->requestRepo->create([
                'hospital_id' => $hospital->id,
                'blood_group' => $bloodGroup,
                'units_needed' => $unitsNeeded,
                'urgency' => $urgency,
                'required_by' => $requiredBy,
                'ward_notes' => $wardNotes
            ]);

            // Run intelligent matching engine to rank and notify top-N donors
            $matchedDonors = $this->matchingService->matchAndNotifyDonors($requestId, 10);

            $this->auditService->log(
                $this->currentUser->id,
                'CREATE_BLOOD_REQUEST',
                'blood_requests:' . $requestId,
                null,
                "Created {$urgency} request for {$unitsNeeded} units of {$bloodGroup}. Matched " . count($matchedDonors) . " donors."
            );

            $this->setFlash('success', "Blood request #{$requestId} created! We have intelligently matched and notified " . count($matchedDonors) . " eligible donors.");
            $this->redirect('hospital_request.php?id=' . $requestId);
        } catch (ValidationException $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect('hospital_dashboard.php');
        } catch (Exception $e) {
            $this->setFlash('error', 'Error creating request: ' . $e->getMessage());
            $this->redirect('hospital_dashboard.php');
        }
    }

    public function viewRequest(): void
    {
        $requestId = (int)($_GET['id'] ?? 0);
        $hospital = $this->hospitalRepo->findByUserId($this->currentUser->id);
        $request = $this->requestRepo->findById($requestId);

        if (!$request || $request->hospital_id !== $hospital->id) {
            $this->setFlash('error', 'Request not found.');
            $this->redirect('hospital_dashboard.php');
        }

        $matches = $this->requestRepo->getMatchesForRequest($requestId);

        // Privacy Control (Section 5):
        // Donor phone numbers remain masked UNLESS donor has accepted.
        // If hospital views an accepted donor's contact, log reveal event to audit_logs!
        foreach ($matches as $match) {
            if ($match['status'] === 'accepted' || $match['status'] === 'donated') {
                $this->auditService->log(
                    $this->currentUser->id,
                    'REVEAL_DONOR_CONTACT',
                    'donors:' . $match['donor_id'],
                    'phone:MASKED',
                    'phone:REVEALED_TO_HOSPITAL_' . $hospital->id
                );
            }
        }

        $this->render('hospital/request_detail', [
            'pageTitle' => "Request #{$requestId} - Donor Matches",
            'hospital' => $hospital,
            'request' => $request,
            'matches' => $matches
        ]);
    }

    public function completeDonation(): void
    {
        $this->validateCsrf();

        $matchId = (int)($_POST['match_id'] ?? 0);
        $requestId = (int)($_POST['request_id'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        try {
            $this->requestRepo->completeDonation($matchId, $this->currentUser->id, 1, $notes);
            $this->auditService->log(
                $this->currentUser->id,
                'COMPLETE_DONATION',
                'donations',
                "match_id:{$matchId}",
                "Donation verified and blood inventory replenished"
            );

            $this->setFlash('success', 'Donation marked as completed! Hospital blood inventory updated and donor cooldown refreshed.');
        } catch (Exception $e) {
            $this->setFlash('error', 'Error recording donation: ' . $e->getMessage());
        }

        $this->redirect('hospital_request.php?id=' . $requestId);
    }

    public function cancelRequest(): void
    {
        $this->validateCsrf();

        $requestId = (int)($_POST['request_id'] ?? 0);
        $hospital = $this->hospitalRepo->findByUserId($this->currentUser->id);

        if ($hospital) {
            $this->requestRepo->cancelRequest($requestId, $hospital->id);
            $this->auditService->log(
                $this->currentUser->id,
                'CANCEL_REQUEST',
                'blood_requests:' . $requestId,
                'status:open',
                'status:cancelled (Trust score penalty applied)'
            );
            $this->setFlash('info', 'Request cancelled. Repeated cancellations reduce hospital trust score.');
        }

        $this->redirect('hospital_dashboard.php');
    }
}
