<?php
namespace App\Contracts;

/**
 * FindableByIdInterface
 * Contract for any repository that can load a single record by its
 * primary key. Each implementing repository returns its own model
 * (User, Donor, Hospital, BloodRequest) or null when nothing is found.
 */
interface FindableByIdInterface
{
    public function findById(int $id): ?object;
}
