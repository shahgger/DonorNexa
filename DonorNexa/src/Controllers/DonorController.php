<?php
namespace App\Controllers;

use App\Repositories\DonorRepository;
use App\Repositories\RequestRepository;
use App\Services\AuditService;
use App\Exceptions\ConcurrencyException;

class DonorController extends BaseController
{
    private DonorRepository $donorRepo;
    private RequestRepository $requestRepo;
    private AuditService $auditService;

    public function __construct()
    {
        parent::__construct();
        $this->requireRole('donor');
        $this->donorRepo = new DonorRepository($this->db);
        $this->requestRepo = new RequestRepository($this->db);
        $this->auditService = new AuditService($this->db);
    }

    public function dashboard(): void
    {
        $donor = $this->donorRepo->findByUserId($this->currentUser->id);
        if (!$donor) {
            $this->setFlash('error', 'Donor profile not found.');
            $this->redirect('index.php');
        }

        $matchedRequests = $this->donorRepo->getMatchedRequests($donor->id);
        $donationHistory = $this->donorRepo->getDonationHistory($donor->id);
        $badges = $donor->getBadges();
        $cooldownDays = 90;

        $this->render('donor/dashboard', [
            'pageTitle' => 'Donor Portal - DonorNexa',
            'donor' => $donor,
            'matches' => $matchedRequests,
            'history' => $donationHistory,
            'badges' => $badges,
            'cooldownDays' => $cooldownDays
        ]);
    }

    public function toggleAvailability(): void
    {
        $this->validateCsrf();

        $donor = $this->donorRepo->findByUserId($this->currentUser->id);
        if ($donor) {
            $oldVal = $donor->is_available ? '1' : '0';
            $this->donorRepo->toggleAvailability($donor->id);
            $newVal = $donor->is_available ? '0' : '1';

            $this->auditService->log(
                $this->currentUser->id,
                'TOGGLE_AVAILABILITY',
                'donors:' . $donor->id,
                "is_available:{$oldVal}",
                "is_available:{$newVal}"
            );

            // If AJAX request
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                $this->json(['success' => true, 'is_available' => ($newVal === '1')]);
            }
        }

        $this->redirect('donor_dashboard.php');
    }

    public function respondMatch(): void
    {
        $this->validateCsrf();

        $matchId = (int)($_POST['match_id'] ?? 0);
        $action = $_POST['action'] ?? ''; // 'accept' or 'decline'
        $reason = trim($_POST['decline_reason'] ?? '');

        $donor = $this->donorRepo->findByUserId($this->currentUser->id);
        if (!$donor) {
            $this->setFlash('error', 'Donor record missing.');
            $this->redirect('donor_dashboard.php');
        }

        if ($action === 'accept') {
            try {
                // Mandatory concurrency-safe allocation
                $this->requestRepo->acceptMatchConcurrently($matchId, $donor->id);
                $this->auditService->log($this->currentUser->id, 'ACCEPT_MATCH', "request_matches:{$matchId}", 'notified', 'accepted');
                $this->setFlash('success', 'Thank you! You have accepted this blood request. The hospital team has been alerted and your contact is now verified.');
            } catch (ConcurrencyException $e) {
                $this->setFlash('error', $e->getMessage());
            }
        } elseif ($action === 'decline') {
            $this->requestRepo->declineMatch($matchId, $donor->id, $reason);
            $this->auditService->log($this->currentUser->id, 'DECLINE_MATCH', "request_matches:{$matchId}", 'notified', 'declined: ' . $reason);
            $this->setFlash('info', 'You have declined this request. Your notification has been updated.');
        }

        $this->redirect('donor_dashboard.php');
    }

    public function updateProfile(): void
    {
        $this->validateCsrf();

        $donor = $this->donorRepo->findByUserId($this->currentUser->id);
        if (!$donor) {
            $this->redirect('donor_dashboard.php');
        }

        $weight = (float)($_POST['weight'] ?? $donor->weight);
        $cityId = (int)($_POST['city_id'] ?? $donor->city_id);
        $phone = trim($_POST['phone'] ?? $donor->phone);

        $updateData = [
            'weight' => $weight,
            'city_id' => $cityId,
            'phone' => $phone
        ];

        // Profile Photo Upload handling
        if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['photo'];

            // Max 2MB check
            if ($file['size'] > 2 * 1024 * 1024) {
                $this->setFlash('error', 'Profile photo must be 2MB or less.');
                $this->redirect('donor_dashboard.php');
                return;
            }

            // MIME check
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $allowedMimes = ['image/jpeg', 'image/png'];
            if (!in_array($mime, $allowedMimes, true)) {
                $this->setFlash('error', 'Only JPG or PNG profile photos are accepted.');
                $this->redirect('donor_dashboard.php');
                return;
            }

            $ext = ($mime === 'image/png') ? 'png' : 'jpg';
            $filename = 'donor_' . $donor->id . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../../uploads/photos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $destination = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $updateData['photo'] = 'uploads/photos/' . $filename;
            }
        }

        $this->donorRepo->updateProfile($donor->id, $updateData);
        $this->auditService->log($this->currentUser->id, 'UPDATE_PROFILE', 'donors:' . $donor->id, null, 'Updated profile details');

        $this->setFlash('success', 'Profile updated successfully.');
        $this->redirect('donor_dashboard.php');
    }
}
