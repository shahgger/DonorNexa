<?php
namespace App\Controllers;

use App\Repositories\RequestRepository;
use App\Repositories\AuditRepository;
use App\Services\BloodCompatibilityService;

class HomeController extends BaseController
{
    private RequestRepository $requestRepo;
    private AuditRepository $auditRepo;

    public function __construct()
    {
        parent::__construct();
        $this->requestRepo = new RequestRepository($this->db);
        $this->auditRepo = new AuditRepository($this->db);
    }

    public function index(): void
    {
        $emergencies = $this->requestRepo->getPublicActiveEmergencies(8);
        $stats = $this->auditRepo->getLiveStats();

        // City list for public lookup
        $citiesStmt = $this->db->query("SELECT * FROM cities ORDER BY city_name ASC");
        $cities = $citiesStmt->fetchAll();

        $this->render('home', [
            'pageTitle' => 'Connecting Donors. Bridging Lives. Saving Hope.',
            'emergencies' => $emergencies,
            'stats' => $stats,
            'cities' => $cities,
            'bloodGroups' => BloodCompatibilityService::getAllBloodGroups()
        ]);
    }

    public function compatibility(): void
    {
        $allGroups = BloodCompatibilityService::getAllBloodGroups();
        $matrix = [];
        foreach ($allGroups as $donor) {
            foreach ($allGroups as $recipient) {
                $matrix[$donor][$recipient] = BloodCompatibilityService::isCompatible($donor, $recipient);
            }
        }

        $this->render('compatibility', [
            'pageTitle' => 'ABO & Rh Blood Compatibility Matrix',
            'groups' => $allGroups,
            'matrix' => $matrix
        ]);
    }
}
