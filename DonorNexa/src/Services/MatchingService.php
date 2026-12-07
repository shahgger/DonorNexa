<?php
namespace App\Services;

use PDO;
use App\Models\BloodRequest;

class MatchingService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Compute ranking score for a donor given a blood request and hospital city.
     */
    public function calculateScore(
        string $donorBloodGroup,
        string $requestBloodGroup,
        int $donorCityId,
        int $hospitalCityId,
        ?int $daysSinceLastDonation,
        float $responseRate
    ): float {
        $score = 0.0;

        // 1. Blood Compatibility & Exact Match Bonus
        if ($donorBloodGroup === $requestBloodGroup) {
            $score += 40.0; // Exact match bonus
        } elseif (BloodCompatibilityService::isCompatible($donorBloodGroup, $requestBloodGroup)) {
            $score += 20.0; // Compatible group match
        } else {
            return 0.0; // Not compatible
        }

        // 2. Geographic Proximity (Same City Bonus)
        if ($donorCityId === $hospitalCityId) {
            $score += 30.0;
        }

        // 3. Days Since Last Donation (Recency & Cooldown safety, capped at 20 points)
        if ($daysSinceLastDonation === null) {
            // First time donor bonus
            $score += 15.0;
        } else {
            // Give 1 point for every 15 days past the 90-day cooldown, capped at 20 points
            $daysPastCooldown = max(0, $daysSinceLastDonation - 90);
            $donationBonus = min(20.0, floor($daysPastCooldown / 15.0) * 2.0);
            $score += $donationBonus;
        }

        // 4. Response Rate Factor (Reliability score, up to 10 points)
        $score += min(10.0, $responseRate * 10.0);

        return round($score, 2);
    }

    /**
     * Finds eligible donors, ranks them, and persists top candidates to request_matches.
     */
    public function matchAndNotifyDonors(int $requestId, int $topN = 10): array
    {
        // 1. Fetch request details with hospital info
        $stmt = $this->db->prepare("
            SELECT br.*, h.city_id AS hospital_city_id, h.hospital_name
            FROM blood_requests br
            JOIN hospitals h ON br.hospital_id = h.id
            WHERE br.id = :id
        ");
        $stmt->execute(['id' => $requestId]);
        $request = $stmt->fetch();

        if (!$request) {
            return [];
        }

        $isCritical = ($request['urgency'] === 'Critical');
        $hospitalCityId = (int)$request['hospital_city_id'];
        $neededGroup = $request['blood_group'];

        // Determine candidate blood groups
        // If critical: widen pool to all compatible groups; else prefer exact + compatible
        $compatibleGroups = BloodCompatibilityService::canReceiveFrom($neededGroup);

        if (empty($compatibleGroups)) {
            $compatibleGroups = [$neededGroup];
        }

        // 2. Query eligible donors using the v_eligible_donors view
        $inClause = implode("','", array_map('addslashes', $compatibleGroups));
        
        $sql = "
            SELECT 
                ved.*,
                COALESCE(
                    (SELECT COUNT(*) FROM request_matches rm WHERE rm.donor_id = ved.donor_id AND rm.status = 'accepted') /
                    NULLIF((SELECT COUNT(*) FROM request_matches rm WHERE rm.donor_id = ved.donor_id), 0),
                    0.80
                ) AS response_rate
            FROM v_eligible_donors ved
            WHERE ved.blood_group IN ('{$inClause}')
        ";

        $nationwideSql = $sql; // kept for the fallback below

        // If not critical, prefer same city first
        if (!$isCritical) {
            $sql .= " AND ved.city_id = :hosp_city";
            $donorStmt = $this->db->prepare($sql);
            $donorStmt->execute(['hosp_city' => $hospitalCityId]);
        } else {
            $donorStmt = $this->db->query($sql);
        }

        $donors = $donorStmt->fetchAll();

        // Fallback: no eligible donor in the hospital's own city -> search nationwide
        // (same-city donors still get +30 in the score, so they rank first whenever they exist)
        if (!$isCritical && empty($donors)) {
            $donors = $this->db->query($nationwideSql)->fetchAll();
        }

        // 3. Rank donors using multi-factor scoring
        $rankedDonors = [];
        foreach ($donors as $d) {
            $score = $this->calculateScore(
                $d['blood_group'],
                $neededGroup,
                (int)$d['city_id'],
                $hospitalCityId,
                $d['last_donation_date'] ? (int)$d['days_since_last_donation'] : null,
                (float)$d['response_rate']
            );

            if ($score > 0) {
                $d['calculated_score'] = $score;
                $rankedDonors[] = $d;
            }
        }

        // Sort descending by score
        usort($rankedDonors, fn($a, $b) => $b['calculated_score'] <=> $a['calculated_score']);

        // Limit to Top-N
        $selectedDonors = array_slice($rankedDonors, 0, $topN);

        // 4. Save matches and send in-app notifications
        $matchInsert = $this->db->prepare("
            INSERT INTO request_matches (request_id, donor_id, score, status, created_at)
            VALUES (:request_id, :donor_id, :score, 'notified', NOW())
            ON DUPLICATE KEY UPDATE score = VALUES(score)
        ");

        $notifInsert = $this->db->prepare("
            INSERT INTO notifications (user_id, message, link, is_read, created_at)
            VALUES (:user_id, :message, :link, 0, NOW())
        ");

        foreach ($selectedDonors as $sel) {
            $matchInsert->execute([
                'request_id' => $requestId,
                'donor_id' => $sel['donor_id'],
                'score' => $sel['calculated_score']
            ]);

            $urgencyBadge = strtoupper($request['urgency']);
            $msg = "[{$urgencyBadge}] {$request['hospital_name']} needs {$request['units_needed']} unit(s) of {$neededGroup} blood urgently. You are a top matched lifesaver!";
            $notifInsert->execute([
                'user_id' => $sel['user_id'],
                'message' => $msg,
                'link' => 'donor_dashboard.php'
            ]);
        }

        return $selectedDonors;
    }
}
