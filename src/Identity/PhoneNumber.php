<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppCloudApi\Identity;

use KeruStudio\WhatsAppCloudApi\Exceptions\InvalidIdentifier;

/**
 * @internal
 */
final class PhoneNumber
{
    /**
     * Digits only, with the country code, as WhatsApp's `wa_id`: `+256 772 123-456` → `256772123456`.
     */
    public static function normalise(string $phone): string
    {
        $digits = preg_replace('/[\s\-().]/', '', $phone) ?? '';
        $digits = ltrim($digits, '+');

        if (preg_match('/^[1-9]\d{6,14}$/', $digits) !== 1) {
            throw InvalidIdentifier::phone($phone);
        }

        return $digits;
    }
}
