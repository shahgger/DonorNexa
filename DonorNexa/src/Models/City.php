<?php
namespace App\Models;

class City
{
    public ?int $id;
    public string $city_name;
    public string $province;

    public function __construct(array $data = [])
    {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->city_name = $data['city_name'] ?? '';
        $this->province = $data['province'] ?? '';
    }
}
