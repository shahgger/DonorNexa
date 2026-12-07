<?php
namespace App\Models;

class Hospital
{
    public ?int $id;
    public int $user_id;
    public string $hospital_name;
    public string $licence_no;
    public string $licence_file;
    public int $city_id;
    public string $phone;
    public string $address;
    public string $verification_status; // pending, verified, rejected
    public int $trust_score; // 0 - 100
    public ?string $created_at;

    // Relations
    public ?string $email = null;
    public ?string $city_name = null;
    public ?string $province = null;
    public ?int $open_critical_count = 0;

    public function __construct(array $data = [])
    {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->user_id = (int)($data['user_id'] ?? 0);
        $this->hospital_name = $data['hospital_name'] ?? '';
        $this->licence_no = $data['licence_no'] ?? '';
        $this->licence_file = $data['licence_file'] ?? '';
        $this->city_id = (int)($data['city_id'] ?? 1);
        $this->phone = $data['phone'] ?? '';
        $this->address = $data['address'] ?? '';
        $this->verification_status = $data['verification_status'] ?? 'pending';
        $this->trust_score = isset($data['trust_score']) ? (int)$data['trust_score'] : 100;
        $this->created_at = $data['created_at'] ?? null;

        $this->email = $data['email'] ?? null;
        $this->city_name = $data['city_name'] ?? null;
        $this->province = $data['province'] ?? null;
        $this->open_critical_count = isset($data['open_critical_count']) ? (int)$data['open_critical_count'] : 0;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }

    public function isPending(): bool
    {
        return $this->verification_status === 'pending';
    }

    public function canCreateCriticalRequest(int $limit = 3): bool
    {
        return $this->open_critical_count < $limit;
    }
}
