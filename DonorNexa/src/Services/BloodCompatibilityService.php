<?php
namespace App\Services;

/**
 * BloodCompatibilityService
 * Implements complete data-driven ABO / Rh blood compatibility matrix.
 * No hardcoded if/else chains - uses lookup maps as required by Section 5.
 */
class BloodCompatibilityService
{
    /**
     * Map of donor blood group to compatible recipient blood groups.
     */
    private static array $donorToRecipientMap = [
        'O-'  => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'], // Universal donor
        'O+'  => ['O+', 'A+', 'B+', 'AB+'],
        'A-'  => ['A-', 'A+', 'AB-', 'AB+'],
        'A+'  => ['A+', 'AB+'],
        'B-'  => ['B-', 'B+', 'AB-', 'AB+'],
        'B+'  => ['B+', 'AB+'],
        'AB-' => ['AB-', 'AB+'],
        'AB+' => ['AB+']
    ];

    /**
     * Map of recipient blood group to compatible donor blood groups.
     */
    private static array $recipientToDonorMap = [
        'AB+' => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'], // Universal recipient
        'AB-' => ['O-', 'A-', 'B-', 'AB-'],
        'A+'  => ['O-', 'O+', 'A-', 'A+'],
        'A-'  => ['O-', 'A-'],
        'B+'  => ['O-', 'O+', 'B-', 'B+'],
        'B-'  => ['O-', 'B-'],
        'O+'  => ['O-', 'O+'],
        'O-'  => ['O-']
    ];

    public static function getAllBloodGroups(): array
    {
        return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    }

    public static function canDonateTo(string $donorGroup): array
    {
        return self::$donorToRecipientMap[$donorGroup] ?? [];
    }

    public static function canReceiveFrom(string $recipientGroup): array
    {
        return self::$recipientToDonorMap[$recipientGroup] ?? [];
    }

    public static function isCompatible(string $donorGroup, string $recipientGroup): bool
    {
        $compatibleRecipients = self::canDonateTo($donorGroup);
        return in_array($recipientGroup, $compatibleRecipients, true);
    }
}
