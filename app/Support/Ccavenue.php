<?php

namespace App\Support;

class Ccavenue
{
    public static function configured(): bool
    {
        return self::merchantId() !== ''
            && self::accessCode() !== ''
            && self::workingKey() !== '';
    }

    public static function merchantId(): string
    {
        return trim((string) config('services.ccavenue.merchant_id'));
    }

    public static function accessCode(): string
    {
        return trim((string) config('services.ccavenue.access_code'));
    }

    public static function workingKey(): string
    {
        return trim((string) config('services.ccavenue.working_key'));
    }

    public static function amount(): string
    {
        $amount = (float) config('services.ccavenue.amount', 350);

        return number_format($amount > 0 ? $amount : 350, 2, '.', '');
    }

    public static function gatewayUrl(): string
    {
        $mode = strtolower(trim((string) config('services.ccavenue.mode', 'live')));

        if ($mode === 'test') {
            return 'https://test.ccavenue.com/transaction/transaction.do?command=initiateTransaction';
        }

        return 'https://secure.ccavenue.com/transaction/transaction.do?command=initiateTransaction';
    }

    /**
     * @param  array<string, scalar|null>  $fields
     */
    public static function encryptFields(array $fields): string
    {
        $pairs = [];
        foreach ($fields as $key => $value) {
            $pairs[] = $key.'='.self::plain((string) $value);
        }

        return self::encrypt(implode('&', $pairs));
    }

    /**
     * @return array<string, string>
     */
    public static function decryptResponse(string $encrypted): array
    {
        $plain = self::decrypt($encrypted);
        if ($plain === '') {
            return [];
        }

        $data = [];
        foreach (explode('&', $plain) as $pair) {
            if (! str_contains($pair, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $pair, 2);
            $data[$key] = $value;
        }

        return $data;
    }

    public static function encrypt(string $plainText): string
    {
        $encrypted = openssl_encrypt(
            $plainText,
            'AES-128-CBC',
            self::secretKey(),
            OPENSSL_RAW_DATA,
            self::initVector()
        );

        return $encrypted === false ? '' : bin2hex($encrypted);
    }

    public static function decrypt(string $encryptedText): string
    {
        $raw = hex2bin($encryptedText);
        if ($raw === false) {
            return '';
        }

        $plain = openssl_decrypt(
            $raw,
            'AES-128-CBC',
            self::secretKey(),
            OPENSSL_RAW_DATA,
            self::initVector()
        );

        return $plain === false ? '' : $plain;
    }

    private static function secretKey(): string
    {
        return hex2bin(md5(self::workingKey()));
    }

    private static function initVector(): string
    {
        return pack('C*', 0x00, 0x01, 0x02, 0x03, 0x04, 0x05, 0x06, 0x07, 0x08, 0x09, 0x0a, 0x0b, 0x0c, 0x0d, 0x0e, 0x0f);
    }

    private static function plain(string $value): string
    {
        return trim(str_replace(['&', '=', "\r", "\n"], ' ', $value));
    }
}
