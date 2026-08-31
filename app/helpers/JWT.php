<?php

namespace App\Helpers;

class JWT {

    // 1. Create Base64URL Encoder (JWT uses a special Base64 format)
    public static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    // Helper: Base64URL Decode
    public static function base64UrlDecode($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    // 2. Create the JWT
    public static function generateJWT($payload, $secret) {
        // Header
        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $base64UrlHeader = self::base64UrlEncode($header);

        // Payload
        $base64UrlPayload = self::base64UrlEncode(json_encode($payload));

        // Signature
        $signature = hash_hmac('sha256',
            $base64UrlHeader . "." . $base64UrlPayload,
            $secret,
            true);
        $base64UrlSignature = self::base64UrlEncode($signature);

        // Final token
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    // Verify JWT Function
    public static function verifyJWT($jwt, $secret) {
        // 1. Split token
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return false; // Invalid structure
        }

        $header = $parts[0];
        $payload = $parts[1];
        $signatureProvided = $parts[2];

        // 2. Decode header & payload
        $decodedHeader = json_decode(self::base64UrlDecode($header), true);
        $decodedPayload = json_decode(self::base64UrlDecode($payload), true);

        // 3. Recalculate signature
        $signature = hash_hmac('sha256', $header . "." . $payload, $secret, true);
        $base64UrlSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        // 4. Verify Signature
        if ($base64UrlSignature !== $signatureProvided) {
            return false; // Signature mismatch (token tampered)
        }

        // 5. Verify token expiry
        if (isset($decodedPayload['exp']) && time() >= $decodedPayload['exp']) {
            return false; // Token expired
        }

        // Token valid - return payload
        return $decodedPayload;
    }
}
