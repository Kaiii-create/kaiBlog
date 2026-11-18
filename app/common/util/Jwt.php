<?php
namespace app\common\util;

class Jwt
{
    private static $secret;
    private static $expire = 2592000; // 30天

    public static function setSecret($secret)
    {
        self::$secret = $secret;
    }

    public static function setExpire($expire)
    {
        self::$expire = $expire;
    }

    public static function encode(array $payload): string
    {
        $secret = self::secret();
        $header = self::base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload['iat'] = time();
        $payload['exp'] = time() + self::$expire;
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));
        $signature = self::base64UrlEncode(hash_hmac('sha256', "$header.$payloadEncoded", $secret, true));
        return "$header.$payloadEncoded.$signature";
    }

    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        try {
            $secret = self::secret();
        } catch (\RuntimeException $e) {
            return null;
        }

        [$header, $payload, $signature] = $parts;
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', "$header.$payload", $secret, true));
        if (!hash_equals($expectedSig, $signature)) {
            return null;
        }

        $data = json_decode(self::base64UrlDecode($payload), true);
        if (!$data || !isset($data['exp']) || $data['exp'] < time()) {
            return null;
        }
        return $data;
    }

    private static function secret(): string
    {
        $secret = self::$secret ?: (string)env('security.jwt_secret', '');
        if (strlen($secret) < 32) {
            throw new \RuntimeException('JWT_SECRET 未配置；请先运行安装向导。');
        }
        return $secret;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
