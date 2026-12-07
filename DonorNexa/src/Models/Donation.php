<?php
namespace App\Models;

class Donation
{
    public ?int $id;
    public int $match_id;
    public int $units;
    public string $donated_on;
    public ?int $verified_by;
    public ?string $notes;

    public ?string $donor_name = null;
    public ?string $blood_group = null;
    public ?string $hospital_name = null;
    public ?string $verifier_name = null;

    public function __construct(array $data = [])
    {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->match_id = (int)($data['match_id'] ?? 0);
        $this->units = (int)($data['units'] ?? 1);
        $this->donated_on = $data['donated_on'] ?? date('Y-m-d H:i:s');
        $this->verified_by = isset($data['verified_by']) ? (int)$data['verified_by'] : null;
        $this->notes = $data['notes'] ?? null;

        $this->donor_name = $data['donor_name'] ?? null;
        $this->blood_group = $data['blood_group'] ?? null;
        $this->hospital_name = $data['hospital_name'] ?? null;
        $this->verifier_name = $data['verifier_name'] ?? null;
    }
}
