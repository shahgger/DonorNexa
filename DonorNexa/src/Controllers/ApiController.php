<?php
namespace App\Controllers;

use App\Repositories\AuditRepository;
use App\Repositories\RequestRepository;
use App\Repositories\DonorRepository;

class ApiController extends BaseController
{
    private AuditRepository $auditRepo;
    private RequestRepository $requestRepo;
    private DonorRepository $donorRepo;

    public function __construct()
    {
        parent::__construct();
        $this->auditRepo = new AuditRepository($this->db);
        $this->requestRepo = new RequestRepository($this->db);
        $this->donorRepo = new DonorRepository($this->db);
    }

    public function stats(): void
    {
        $stats = $this->auditRepo->getLiveStats();
        $this->json([
            'status' => 'success',
            'data' => $stats,
            'timestamp' => date('c')
        ]);
    }

    public function emergencies(): void
    {
        $emergencies = $this->requestRepo->getPublicActiveEmergencies(12);
        $this->json([
            'status' => 'success',
            'count' => count($emergencies),
            'data' => $emergencies,
            'timestamp' => date('c')
        ]);
    }

    public function searchDonors(): void
    {
        $bg = $_GET['blood_group'] ?? null;
        $cityId = !empty($_GET['city_id']) ? (int)$_GET['city_id'] : null;
        $q = $_GET['q'] ?? null;

        $filters = [
            'blood_group' => $bg,
            'city_id' => $cityId,
            'is_available' => 1,
            'q' => $q
        ];

        $donors = $this->donorRepo->search($filters, 20);
        $formatted = [];
        foreach ($donors as $d) {
            $formatted[] = [
                'id' => $d->id,
                'name' => $d->name,
                'blood_group' => $d->blood_group,
                'city' => $d->city_name,
                'province' => $d->province,
                'is_available' => $d->is_available,
                'masked_phone' => $d->getMaskedPhone(),
                'eligible_again' => $d->getEligibleAgainDate()
            ];
        }

        $this->json([
            'status' => 'success',
            'data' => $formatted
        ]);
    }
}
