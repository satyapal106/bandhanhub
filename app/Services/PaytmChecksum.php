<?php

namespace App\Services;

use Exception;

/**
 * Official Paytm Checksum Generation and Verification Utility.
 *
 * Implements the official Paytm checksum signature algorithm using SHA256 and AES-128-CBC
 * with Paytm's standard initialization vector (IV: @@@@&&&&####$$$$).
 *
 * @author Integration Dev Paytm / BandhanHub
 * @link https://paytmpayments.com/docs/checksum/
 */
class PaytmChecksum
{
    private static string $iv = '@@@@&&&&####$$$$';

    /**
     * Encrypt string using AES-128-CBC and Paytm IV.
     */
    public static function encrypt(string $input, string $key): string
    {
        $key = html_entity_decode($key);
        if (!function_exists('openssl_encrypt')) {
            throw new Exception('OpenSSL extension is not available. Please enable OpenSSL in php.ini.');
        }

        $data = openssl_encrypt($input, 'AES-128-CBC', $key, 0, self::$iv);
        if ($data === false) {
            throw new Exception('Failed to encrypt data using OpenSSL AES-128-CBC.');
        }

        return $data;
    }

    /**
     * Decrypt encrypted string using AES-128-CBC and Paytm IV.
     */
    public static function decrypt(string $encrypted, string $key): string
    {
        $key = html_entity_decode($key);
        if (!function_exists('openssl_decrypt')) {
            throw new Exception('OpenSSL extension is not available. Please enable OpenSSL in php.ini.');
        }

        $data = openssl_decrypt($encrypted, 'AES-128-CBC', $key, 0, self::$iv);
        if ($data === false) {
            return '';
        }

        return $data;
    }

    /**
     * Generate signature/checksum using parameters (associative array or raw JSON string).
     *
     * @param array|string $params Array of parameters or JSON string payload of body
     * @param string $key Merchant Key provided in Paytm Dashboard
     * @return string Base64 encoded checksum signature
     */
    public static function generateSignature(array|string $params, string $key): string
    {
        if (!is_array($params) && !is_string($params)) {
            throw new Exception('string or array expected, ' . gettype($params) . ' given');
        }

        if (is_array($params)) {
            $params = self::getStringByParams($params);
        }

        return self::generateSignatureByString($params, $key);
    }

    /**
     * Verify signature/checksum against parameters.
     *
     * @param array|string $params Array of parameters or JSON string payload
     * @param string $key Merchant Key
     * @param string $checksum The signature received from Paytm
     * @return bool True if valid, false otherwise
     */
    public static function verifySignature(array|string $params, string $key, string $checksum): bool
    {
        if (empty($checksum)) {
            return false;
        }

        if (!is_array($params) && !is_string($params)) {
            throw new Exception('string or array expected, ' . gettype($params) . ' given');
        }

        if (is_array($params)) {
            if (isset($params['CHECKSUMHASH'])) {
                unset($params['CHECKSUMHASH']);
            }
            if (isset($params['paytmChecksum'])) {
                unset($params['paytmChecksum']);
            }
            if (isset($params['checksum'])) {
                unset($params['checksum']);
            }
            $params = self::getStringByParams($params);
        }

        return self::verifySignatureByString($params, $key, $checksum);
    }

    private static function generateSignatureByString(string $params, string $key): string
    {
        $salt = self::generateRandomString(4);
        return self::calculateChecksum($params, $key, $salt);
    }

    private static function verifySignatureByString(string $params, string $key, string $checksum): bool
    {
        $paytm_hash = self::decrypt($checksum, $key);
        if (!$paytm_hash || strlen($paytm_hash) < 4) {
            return false;
        }

        $salt = substr($paytm_hash, -4);
        $finalString = $params . '|' . $salt;
        $generated_hash = hash('sha256', $finalString);
        return hash_equals($paytm_hash, $generated_hash . $salt);
    }

    private static function generateRandomString(int $length): string
    {
        $data = 'AbcDEfIJKlMnOpQRStuvWXYZ0123456789aBCdefghijklmnopQRSTUVWxyz0123456789';
        $max = strlen($data) - 1;
        $random = '';
        for ($i = 0; $i < $length; $i++) {
            $random .= $data[random_int(0, $max)];
        }
        return $random;
    }

    private static function getStringByParams(array $params): string
    {
        ksort($params);
        $params = array_map(function ($value) {
            return ($value !== null && strtolower((string)$value) !== 'null') ? (string)$value : '';
        }, $params);
        return implode('|', $params);
    }

    private static function calculateChecksum(string $params, string $key, string $salt): string
    {
        $count = hash('sha256', $params . '|' . $salt);
        $saltString = $count . $salt;
        return self::encrypt($saltString, $key);
    }
}
