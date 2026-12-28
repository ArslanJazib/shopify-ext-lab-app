<?php

namespace App\Helpers;

/**
 * Masks personal data in webhook payloads before they are shown on screen.
 * Payloads are never logged at all; this is only for the webhook log page.
 */
class PiiMasker
{
    /**
     * Keys whose values are personal data, at any depth of the payload.
     *
     * @var list<string>
     */
    public const array PERSONAL_KEYS = [
        'email', 'phone', 'first_name', 'last_name', 'name',
        'address1', 'address2', 'city', 'zip', 'latitude', 'longitude',
        'company', 'note', 'browser_ip',
    ];

    private const string MASK = '••••';

    /**
     * Walks the payload recursively and masks every personal value.
     * Keys ending in _email or _phone (contact_email, customer_phone…) are masked too.
     *
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public static function mask(array $payload): array
    {
        $masked = [];

        foreach ($payload as $key => $value) {
            $masked[$key] = match (true) {
                is_array($value) => self::mask($value),
                $value === null || $value === '' || ! is_string($key) => $value,
                self::isEmailKey($key) => self::email((string) $value),
                self::isPhoneKey($key) => self::phone((string) $value),
                in_array(strtolower($key), self::PERSONAL_KEYS, true) => self::MASK,
                default => $value,
            };
        }

        return $masked;
    }

    /**
     * jane.doe@example.com → j***@example.com
     */
    public static function email(string $email): string
    {
        if (! str_contains($email, '@')) {
            return self::MASK;
        }

        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 1).'***@'.$domain;
    }

    /**
     * +923001234567 → ********4567
     */
    public static function phone(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        if (strlen($digits) <= 4) {
            return self::MASK;
        }

        return str_repeat('*', strlen($digits) - 4).substr($digits, -4);
    }

    private static function isEmailKey(string $key): bool
    {
        $key = strtolower($key);

        return $key === 'email' || str_ends_with($key, '_email');
    }

    private static function isPhoneKey(string $key): bool
    {
        $key = strtolower($key);

        return $key === 'phone' || str_ends_with($key, '_phone');
    }
}
