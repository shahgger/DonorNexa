<?php
namespace App\Traits;

/**
 * MasksPhoneNumber
 * Reusable privacy helper. Hides the middle digits of a phone number so
 * contact details are not exposed before a donor accepts a request.
 */
trait MasksPhoneNumber
{
    public function maskPhone(string $phone): string
    {
        // Example: 0300-1234567 -> 0300-***4567
        if (preg_match('/^(\d{4})-(.*?)(\d{4})$/', $phone, $m)) {
            return $m[1] . '-***' . $m[3];
        }
        if (strlen($phone) >= 8) {
            return substr($phone, 0, 4) . '****' . substr($phone, -3);
        }
        return '****-*******';
    }
}
