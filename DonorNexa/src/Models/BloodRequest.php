<?php
namespace App\Models;

use DateTime;

class BloodRequest
{
    public ?int $id;
    public int $hospital_id;
    public string $blood_group;
    public int $units_needed;
    public int $units_fulfilled;
    public string $urgency; // Critical, Urgent, Normal
    public string $required_by;
    public ?string $ward_notes;
    public string $status; // open, fulfilled, expired, cancelled
    public ?string $created_at;

    // Joined fields
    public ?string $hospital_name = null;
    public ?string $hospital_phone = null;
    public ?string $city_name = null;
    public ?string $province = null;
    public ?int $match_count = 0;
    public ?int $accepted_count = 0;

    public function __construct(array $data = [])
    {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->hospital_id = (int)($data['hospital_id'] ?? 0);
        $this->blood_group = $data['blood_group'] ?? 'O+';
        $this->units_needed = (int)($data['units_needed'] ?? 1);
        $this->units_fulfilled = (int)($data['units_fulfilled'] ?? 0);
        $this->urgency = $data['urgency'] ?? 'Normal';
        $this->required_by = $data['required_by'] ?? date('Y-m-d H:i:s', strtotime('+24 hours'));
        $this->ward_notes = $data['ward_notes'] ?? null;
        $this->status = $data['status'] ?? 'open';
        $this->created_at = $data['created_at'] ?? null;

        $this->hospital_name = $data['hospital_name'] ?? null;
        $this->hospital_phone = $data['hospital_phone'] ?? null;
        $this->city_name = $data['city_name'] ?? null;
        $this->province = $data['province'] ?? null;
        $this->match_count = isset($data['match_count']) ? (int)$data['match_count'] : 0;
        $this->accepted_count = isset($data['accepted_count']) ? (int)$data['accepted_count'] : 0;
    }

    public function isExpired(): bool
    {
        if ($this->status === 'expired') {
            return true;
        }
        $reqTime = new DateTime($this->required_by);
        $now = new DateTime();
        return $now > $reqTime && $this->status === 'open';
    }

    public function getUnitsRemaining(): int
    {
        return max(0, $this->units_needed - $this->units_fulfilled);
    }

    public function isFulfilled(): bool
    {
        return $this->units_fulfilled >= $this->units_needed;
    }

    public function getRemainingSeconds(): int
    {
        $reqTime = strtotime($this->required_by);
        $now = time();
        return max(0, $reqTime - $now);
    }
}
