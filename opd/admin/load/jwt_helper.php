<?php
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtHelper {

    private static function secret() {
        return 'zfJcSR8ZvQU-6uclbHnzDZt8iji7fan1SNZp6idUlEWaurk1YFv7H-k217Xhqgsxrvl25vf9npgYKe7oxsJclQ';
    }

    public static function generate(array $payload, int $expiryMinutes = 20): string {
        $now = time();

        $token = [
            "iss" => "imapdr",
            "aud" => "dicom-access",
            "iat" => $now,
            "exp" => $now + ($expiryMinutes * 60),
            "data" => $payload
        ];

        return JWT::encode($token, self::secret(), 'HS256');
    }
}
