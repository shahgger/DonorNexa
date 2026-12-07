<?php
namespace App\Models;

class RequestMatch
{
    public ?int $id;
    public int $request_id;
    public int $donor_id;
    public float $score;
    public string $status; // notified, accepted, declined, no_response, donated
    public ?string $decline_reason;
    public ?string $responded_at;
    public ?string $created_at;

    // Joined donor information
    public ?string $donor_name = null;
    public ?string $donor_phone = null;
    public ?string $donor_email = null;
    public ?string $donor_city = null;
    public ?string $donor_blood_group = null;
    public ?string $donor_photo = null;

    // Joined request information
    public ?string $hospital_name = null;
    public ?string $urgency = null;
    public ?string $required_by = null;
    public ?int $units_needed = null;
    public ?int $units_fulfilled = null;

    public function __construct(array $data = [])
    {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->request_id = (int)($data['request_id'] ?? 0);
        $this->donor_id = (int)($data['donor_id'] ?? 0);
        $this->score = (float)($data['score'] ?? 0.0);
        $this->status = $data['status'] ?? 'notified';
        $this->decline_reason = $data['decline_reason'] ?? null;
        $this->responded_at = $data['responded_at'] ?? null;
        $this->created_at = $data['created_at'] ?? null;

        $this->donor_name = $data['donor_name'] ?? null;
        $this->donor_phone = $data['donor_phone'] ?? null;
        $this->donor_email = $data['donor_email'] ?? null;
        $this->donor_city = $data['donor_city'] ?? null;
        $this->donor_blood_group = $data['donor_blood_group'] ?? null;
        $this->donor_photo = $data['donor_photo'] ?? null;

        $this->hospital_name = $data['hospital_name'] ?? null;
        $this->urgency = $data['urgency'] ?? null;
        $this->required_by = $data['required_by'] ?? null;
        $this->units_needed = isset($data['units_needed']) ? (int)$data['units_needed'] : null;
        $this->units_fulfilled = isset($data['units_fulfilled']) ? (int)$data['units_fulfilled'] : null;
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted' || $this->status === 'donated';
    }
}
