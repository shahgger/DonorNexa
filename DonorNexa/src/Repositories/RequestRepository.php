<?php
namespace App\Repositories;

use PDO;
use App\Contracts\FindableByIdInterface;
use Exception;
use App\Models\BloodRequest;
use App\Models\RequestMatch;
use App\Exceptions\ConcurrencyException;
use App\Exceptions\ValidationException;

class RequestRepository implements FindableByIdInterface
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Auto-expires requests past their required_by timestamp
     * and marks unresponded matches as 'no_response'.
     */
    public function autoExpirePastRequests(): int
    {
        // 1. Mark expired requests
        $stmt = $this->db->prepare("
            UPDATE blood_requests 
            SET status = 'expired'
            WHERE status = 'open' AND required_by < NOW()
        ");
        $stmt->execute();
        $expiredCount = $stmt->rowCount();

        // 2. Mark pending matches of expired requests as 'no_response'
        $stmtMatches = $this->db->prepare("
            UPDATE request_matches rm
            JOIN blood_requests br ON rm.request_id = br.id
            SET rm.status = 'no_response'
            WHERE rm.status = 'notified' AND (br.status = 'expired' OR br.status = 'fulfilled' OR br.status = 'cancelled')
        ");
        $stmtMatches->execute();

        return $expiredCount;
    }

    public function findById(int $id): ?BloodRequest
    {
        $stmt = $this->db->prepare("
            SELECT br.*, h.hospital_name, h.phone as hospital_phone, c.city_name, c.province,
                   (SELECT COUNT(*) FROM request_matches rm WHERE rm.request_id = br.id) as match_count,
                   (SELECT COUNT(*) FROM request_matches rm WHERE rm.request_id = br.id AND rm.status IN ('accepted', 'donated')) as accepted_count
            FROM blood_requests br
            JOIN hospitals h ON br.hospital_id = h.id
            JOIN cities c ON h.city_id = c.id
            WHERE br.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new BloodRequest($row) : null;
    }

    public function create(array $data): int
    {
        // Anti-misuse check: Hospital cannot have more than 3 open Critical requests simultaneously
        if ($data['urgency'] === 'Critical') {
            $checkStmt = $this->db->prepare("
                SELECT COUNT(*) FROM blood_requests 
                WHERE hospital_id = :hid AND urgency = 'Critical' AND status = 'open'
            ");
            $checkStmt->execute(['hid' => $data['hospital_id']]);
            $openCritical = (int)$checkStmt->fetchColumn();

            if ($openCritical >= 3) {
                throw new ValidationException("Anti-misuse policy: Your hospital already has 3 open Critical emergency requests. Please fulfill or close existing emergencies first.");
            }
        }

        $stmt = $this->db->prepare("
            INSERT INTO blood_requests (hospital_id, blood_group, units_needed, units_fulfilled, urgency, required_by, ward_notes, status, created_at)
            VALUES (:hospital_id, :blood_group, :units_needed, 0, :urgency, :required_by, :ward_notes, 'open', NOW())
        ");
        $stmt->execute([
            'hospital_id' => $data['hospital_id'],
            'blood_group' => $data['blood_group'],
            'units_needed' => $data['units_needed'],
            'urgency' => $data['urgency'],
            'required_by' => $data['required_by'],
            'ward_notes' => $data['ward_notes'] ?? null
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Mandatory Concurrency Safety Logic (Section 5):
     * When donors accept simultaneously, units must NEVER be over-allocated.
     * Uses a PDO transaction with SELECT ... FOR UPDATE on blood_requests.
     */
    public function acceptMatchConcurrently(int $matchId, int $donorId): bool
    {
        $this->db->beginTransaction();

        try {
            // 1. Lock the match row and verify donor owns it
            $stmtMatch = $this->db->prepare("
                SELECT * FROM request_matches 
                WHERE id = :match_id AND donor_id = :donor_id 
                FOR UPDATE
            ");
            $stmtMatch->execute(['match_id' => $matchId, 'donor_id' => $donorId]);
            $match = $stmtMatch->fetch();

            if (!$match) {
                $this->db->rollBack();
                throw new ConcurrencyException("Matched request notification not found or invalid.");
            }

            if ($match['status'] === 'accepted' || $match['status'] === 'donated') {
                $this->db->commit();
                return true; // Already accepted
            }

            // 2. Lock the parent blood_request row with SELECT ... FOR UPDATE
            $stmtReq = $this->db->prepare("
                SELECT * FROM blood_requests 
                WHERE id = :req_id 
                FOR UPDATE
            ");
            $stmtReq->execute(['req_id' => $match['request_id']]);
            $request = $stmtReq->fetch();

            if (!$request) {
                $this->db->rollBack();
                throw new ConcurrencyException("The requested emergency could not be found.");
            }

            if ($request['status'] !== 'open') {
                $this->db->rollBack();
                throw new ConcurrencyException("This blood request is already {$request['status']}. Thank you for your readiness!");
            }

            // 3. Count already accepted matches to ensure quota is not exceeded
            $stmtAccepted = $this->db->prepare("
                SELECT COUNT(*) FROM request_matches 
                WHERE request_id = :req_id AND status IN ('accepted', 'donated')
                FOR UPDATE
            ");
            $stmtAccepted->execute(['req_id' => $match['request_id']]);
            $currentAccepted = (int)$stmtAccepted->fetchColumn();

            if ($currentAccepted >= (int)$request['units_needed']) {
                $this->db->rollBack();
                throw new ConcurrencyException("All required units for this emergency have already been fulfilled by other donors. Thank you for your willingness to help!");
            }

            // 4. Update match status to 'accepted'
            $stmtUpdateMatch = $this->db->prepare("
                UPDATE request_matches 
                SET status = 'accepted', responded_at = NOW() 
                WHERE id = :match_id
            ");
            $stmtUpdateMatch->execute(['match_id' => $matchId]);

            // 5. If all needed units are now accepted, update units_fulfilled
            $newAccepted = $currentAccepted + 1;
            if ($newAccepted >= (int)$request['units_needed']) {
                $stmtUpdateReq = $this->db->prepare("
                    UPDATE blood_requests 
                    SET units_fulfilled = :fulfilled
                    WHERE id = :req_id
                ");
                $stmtUpdateReq->execute([
                    'fulfilled' => $newAccepted,
                    'req_id' => $match['request_id']
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e instanceof ConcurrencyException) {
                throw $e;
            }
            throw new ConcurrencyException("Database error during concurrent allocation: " . $e->getMessage());
        }
    }

    public function declineMatch(int $matchId, int $donorId, ?string $reason = null): bool
    {
        $stmt = $this->db->prepare("
            UPDATE request_matches 
            SET status = 'declined', decline_reason = :reason, responded_at = NOW()
            WHERE id = :match_id AND donor_id = :donor_id
        ");
        return $stmt->execute([
            'reason' => $reason,
            'match_id' => $matchId,
            'donor_id' => $donorId
        ]);
    }

    public function getMatchesForRequest(int $requestId): array
    {
        $stmt = $this->db->prepare("
            SELECT rm.*, d.phone, d.blood_group as donor_blood_group, d.photo as donor_photo,
                   u.name as donor_name, u.email as donor_email, c.city_name as donor_city
            FROM request_matches rm
            JOIN donors d ON rm.donor_id = d.id
            JOIN users u ON d.user_id = u.id
            JOIN cities c ON d.city_id = c.id
            WHERE rm.request_id = :request_id
            ORDER BY rm.score DESC, rm.id ASC
        ");
        $stmt->execute(['request_id' => $requestId]);
        return $stmt->fetchAll();
    }

    /**
     * Completes a donation, records donation, triggers inventory & donor date updates.
     */
    public function completeDonation(int $matchId, int $verifierUserId, int $units = 1, ?string $notes = null): bool
    {
        $this->db->beginTransaction();

        try {
            // Check if donation already recorded
            $checkStmt = $this->db->prepare("SELECT id FROM donations WHERE match_id = :match_id");
            $checkStmt->execute(['match_id' => $matchId]);
            if ($checkStmt->fetch()) {
                $this->db->rollBack();
                return true;
            }

            // Insert donation record (trigger `trg_after_donation_insert` will update donor's last_donation_date and blood_inventory)
            $stmt = $this->db->prepare("
                INSERT INTO donations (match_id, units, donated_on, verified_by, notes)
                VALUES (:match_id, :units, NOW(), :verified_by, :notes)
            ");
            $stmt->execute([
                'match_id' => $matchId,
                'units' => $units,
                'verified_by' => $verifierUserId,
                'notes' => $notes
            ]);

            // Update parent request units_fulfilled
            // (each :placeholder is used once - PDO native prepares do not allow repeating a name)
            $updReq = $this->db->prepare("
                UPDATE blood_requests br
                JOIN request_matches rm ON br.id = rm.request_id
                SET br.units_fulfilled = LEAST(br.units_needed, br.units_fulfilled + :units)
                WHERE rm.id = :match_id
            ");
            $updReq->execute(['units' => $units, 'match_id' => $matchId]);

            // Mark the request fulfilled once enough units have been donated
            $updStatus = $this->db->prepare("
                UPDATE blood_requests br
                JOIN request_matches rm ON br.id = rm.request_id
                SET br.status = 'fulfilled'
                WHERE rm.id = :match_id AND br.units_fulfilled >= br.units_needed
            ");
            $updStatus->execute(['match_id' => $matchId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelRequest(int $requestId, int $hospitalId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE blood_requests 
            SET status = 'cancelled'
            WHERE id = :id AND hospital_id = :hid AND status = 'open'
        ");
        $success = $stmt->execute(['id' => $requestId, 'hid' => $hospitalId]);

        // Lower hospital trust score on cancellation (-5 points)
        if ($success && $stmt->rowCount() > 0) {
            $hospRepo = new HospitalRepository($this->db);
            $hospRepo->adjustTrustScore($hospitalId, -5);
        }

        return $success;
    }

    /**
     * Section 4.1 Requirement:
     * Public "Active Emergencies" board showing blood group, city, urgency,
     * and countdown timer only - NO patient names or phone numbers!
     */
    public function getPublicActiveEmergencies(int $limit = 10): array
    {
        $this->autoExpirePastRequests();

        $stmt = $this->db->prepare("
            SELECT br.id, br.blood_group, br.urgency, br.units_needed, br.units_fulfilled,
                   br.required_by, c.city_name, c.province,
                   TIMESTAMPDIFF(SECOND, NOW(), br.required_by) as seconds_remaining
            FROM blood_requests br
            JOIN hospitals h ON br.hospital_id = h.id
            JOIN cities c ON h.city_id = c.id
            WHERE br.status = 'open' AND br.required_by > NOW()
            ORDER BY 
                CASE br.urgency 
                    WHEN 'Critical' THEN 1 
                    WHEN 'Urgent' THEN 2 
                    ELSE 3 
                END ASC,
                br.required_by ASC
            LIMIT {$limit}
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getHospitalRequests(int $hospitalId): array
    {
        $this->autoExpirePastRequests();

        $stmt = $this->db->prepare("
            SELECT br.*, 
                   (SELECT COUNT(*) FROM request_matches rm WHERE rm.request_id = br.id) as match_count,
                   (SELECT COUNT(*) FROM request_matches rm WHERE rm.request_id = br.id AND rm.status IN ('accepted', 'donated')) as accepted_count
            FROM blood_requests br
            WHERE br.hospital_id = :hid
            ORDER BY br.id DESC
        ");
        $stmt->execute(['hid' => $hospitalId]);
        return $stmt->fetchAll();
    }
}
