<?php
namespace App\Models;

class AuditLog
{
    public ?int $id;
    public ?int $user_id;
    public string $action;
    public string $entity;
    public ?string $old_value;
    public ?string $new_value;
    public ?string $ip_address;
    public ?string $created_at;

    public ?string $user_name = null;
    public ?string $user_email = null;
    public ?string $user_role = null;

    public function __construct(array $data = [])
    {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->user_id = isset($data['user_id']) ? (int)$data['user_id'] : null;
        $this->action = $data['action'] ?? '';
        $this->entity = $data['entity'] ?? '';
        $this->old_value = $data['old_value'] ?? null;
        $this->new_value = $data['new_value'] ?? null;
        $this->ip_address = $data['ip_address'] ?? null;
        $this->created_at = $data['created_at'] ?? null;

        $this->user_name = $data['user_name'] ?? null;
        $this->user_email = $data['user_email'] ?? null;
        $this->user_role = $data['user_role'] ?? null;
    }
}
