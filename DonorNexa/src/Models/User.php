<?php
namespace App\Models;

class User
{
    public ?int $id;
    public string $name;
    public string $email;
    public string $password_hash;
    public string $role; // admin, hospital, donor
    public string $status; // active, pending, blocked
    public ?string $remember_token;
    public ?string $created_at;

    public function __construct(array $data = [])
    {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->name = $data['name'] ?? '';
        $this->email = $data['email'] ?? '';
        $this->password_hash = $data['password_hash'] ?? '';
        $this->role = $data['role'] ?? 'donor';
        $this->status = $data['status'] ?? 'active';
        $this->remember_token = $data['remember_token'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isHospital(): bool
    {
        return $this->role === 'hospital';
    }

    public function isDonor(): bool
    {
        return $this->role === 'donor';
    }
}
