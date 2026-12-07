<?php
namespace App\Models;

use DateTime;
use App\Traits\MasksPhoneNumber;

class Donor
{
    use MasksPhoneNumber;

    public ?int $id;
    public int $user_id;
    public string $blood_group;
    public string $dob;
    public float $weight;
    public int $city_id;
    public string $phone;
    public string $cnic;
    public ?string $last_donation_date;
    public bool $is_available;
    public ?string $photo;
    public ?string $created_at;

    // Additional relation fields
    public ?string $name = null;
    public ?string $email = null;
    public ?string $city_name = null;
    public ?string $province = null;
    public ?int $total_donations = 0;

    public function __construct(array $data = [])
    {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->user_id = (int)($data['user_id'] ?? 0);
        $this->blood_group = $data['blood_group'] ?? 'O+';
        $this->dob = $data['dob'] ?? '2000-01-01';
        $this->weight = (float)($data['weight'] ?? 0.0);
        $this->city_id = (int)($data['city_id'] ?? 1);
        $this->phone = $data['phone'] ?? '';
        $this->cnic = $data['cnic'] ?? '';
        $this->last_donation_date = $data['last_donation_date'] ?? null;
        $this->is_available = !empty($data['is_available']);
        $this->photo = $data['photo'] ?? null;
        $this->created_at = $data['created_at'] ?? null;

        $this->name = $data['name'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->city_name = $data['city_name'] ?? null;
        $this->province = $data['province'] ?? null;
        $this->total_donations = isset($data['total_donations']) ? (int)$data['total_donations'] : 0;
    }

    public function getAge(): int
    {
        $birthDate = new DateTime($this->dob);
        $today = new DateTime();
        return $today->diff($birthDate)->y;
    }

    public function getDaysSinceLastDonation(): ?int
    {
        if (empty($this->last_donation_date)) {
            return null;
        }
        $last = new DateTime($this->last_donation_date);
        $today = new DateTime();
        return $today->diff($last)->days;
    }

    public function getEligibleAgainDate(int $cooldownDays = 90): ?string
    {
        if (empty($this->last_donation_date)) {
            return 'Immediately (Ready to Donate)';
        }
        $last = new DateTime($this->last_donation_date);
        $last->modify("+{$cooldownDays} days");
        return $last->format('Y-m-d');
    }

    public function isMedicallyEligible(int $cooldownDays = 90): bool
    {
        $age = $this->getAge();
        if ($age < 18 || $age > 60) {
            return false;
        }
        if ($this->weight < 50.0) {
            return false;
        }
        if (!$this->is_available) {
            return false;
        }
        if (!empty($this->last_donation_date)) {
            $days = $this->getDaysSinceLastDonation();
            if ($days !== null && $days < $cooldownDays) {
                return false;
            }
        }
        return true;
    }

    public function getBadges(): array
    {
        $badges = [];
        $count = $this->total_donations;

        if ($count >= 1) {
            $badges[] = [
                'name' => 'First Pulse',
                'title' => 'Life Starter (1st Donation)',
                'class' => 'badge-bronze',
                'icon' => 'fa-shield-heart',
                'desc' => 'Made their first lifesaving emergency donation'
            ];
        }
        if ($count >= 5) {
            $badges[] = [
                'name' => 'Guardian of Life',
                'title' => 'Silver Champion (5+ Donations)',
                'class' => 'badge-silver',
                'icon' => 'fa-medal',
                'desc' => 'Saved 5+ lives through consistent donations'
            ];
        }
        if ($count >= 10) {
            $badges[] = [
                'name' => 'Centurion Lifesaver',
                'title' => 'Gold Hero (10+ Donations)',
                'class' => 'badge-gold',
                'icon' => 'fa-crown',
                'desc' => 'Honorary veteran blood hero in Pakistan'
            ];
        }
        return $badges;
    }

    public function getMaskedPhone(): string
    {
        // Masking logic lives in the MasksPhoneNumber trait
        return $this->maskPhone($this->phone);
    }
}
