<?php
namespace app\common\service;

use app\common\model\SystemConfig;
use app\common\model\User;
use app\common\model\WxLoginSession;
use app\common\model\WxUser;

class WxService
{
    public static function verifySignature(string $signature, string $timestamp, string $nonce): bool
    {
        $token = self::getMpToken();
        if ($token === '') {
            return false;
        }
        $tmpArr = [$token, $timestamp, $nonce];
        sort($tmpArr, SORT_STRING);
        $tmpStr = sha1(implode($tmpArr));
        return hash_equals($tmpStr, $signature);
    }

    public static function parseMessage(string $xml): ?array
    {
        $data = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (!$data) {
            return null;
        }

        $result = [];
        foreach ($data as $key => $value) {
            $result[(string)$key] = (string)$value;
        }
        return $result;
    }

    public static function buildReply(string $toUser, string $fromUser, string $content, string $msgType = 'text'): string
    {
        $time = time();
        if ($msgType === 'text') {
            return <<<XML
<xml>
<ToUserName><![CDATA[{$toUser}]]></ToUserName>
<FromUserName><![CDATA[{$fromUser}]]></FromUserName>
<CreateTime>{$time}</CreateTime>
<MsgType><![CDATA[text]]></MsgType>
<Content><![CDATA[{$content}]]></Content>
</xml>
XML;
        }
        return 'success';
    }

    public static function handleMessage(array $msg): string
    {
        $msgType = $msg['MsgType'] ?? '';
        $fromUser = $msg['FromUserName'] ?? '';
        $toUser = $msg['ToUserName'] ?? '';

        if ($msgType === 'event') {
            $event = $msg['Event'] ?? '';
            return self::handleEvent($event, $fromUser, $toUser, $msg);
        }

        if ($msgType === 'text') {
            $content = trim($msg['Content'] ?? '');
            return self::handleTextMessage($content, $fromUser, $toUser);
        }

        return 'success';
    }

    public static function getAccessToken(): ?string
    {
        $config = SystemConfig::where('config_key', 'wx_access_token')->find();
        if ($config && $config->updated_at > date('Y-m-d H:i:s', time() - 7000)) {
            return $config->config_value;
        }

        $url = 'https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential'
            . '&appid=' . self::getMpAppId()
            . '&secret=' . self::getMpAppSecret();

        $response = self::httpGet($url);
        $data = json_decode($response, true);
        if (!isset($data['access_token'])) {
            return null;
        }

        if ($config) {
            $config->config_value = $data['access_token'];
            $config->save();
        } else {
            SystemConfig::create([
                'config_key' => 'wx_access_token',
                'config_value' => $data['access_token'],
                'config_type' => 'string',
                'config_group' => 'seo',
                'description' => '微信access_token(自动缓存)',
                'sort' => 99,
            ]);
        }

        return $data['access_token'];
    }

    public static function createQrCode(string $sceneValue): ?array
    {
        $accessToken = self::getAccessToken();
        if (!$accessToken) {
            return null;
        }

        $url = "https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token={$accessToken}";
        $postData = [
            'expire_seconds' => 300,
            'action_name' => 'QR_STR_SCENE',
            'action_info' => [
                'scene' => ['scene_str' => $sceneValue],
            ],
        ];

        $response = self::postJson($url, $postData);
        $data = json_decode($response, true);
        if (!isset($data['ticket'])) {
            return null;
        }

        return [
            'ticket' => $data['ticket'],
            'url' => 'https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket=' . urlencode($data['ticket']),
            'expire' => $data['expire_seconds'] ?? 300,
        ];
    }

    public static function publishDefaultMenu(string $miniAppId, string $miniPagePath, ?string $siteUrl = null): array
    {
        $siteUrl = rtrim(trim((string)($siteUrl ?: SystemConfig::getConfig('seo_site_url', ''))), '/');
        if ($siteUrl === '') {
            return ['ok' => false, 'message' => 'site_url is required', 'response' => null, 'payload' => []];
        }

        $payload = [
            'button' => [
                [
                    'type' => 'miniprogram',
                    'name' => '打开小程序',
                    'url' => $siteUrl . '/',
                    'appid' => trim($miniAppId),
                    'pagepath' => trim($miniPagePath),
                ],
                [
                    'type' => 'view',
                    'name' => '网站首页',
                    'url' => $siteUrl . '/',
                ],
            ],
        ];

        return self::createMenu($payload);
    }

    public static function createMenu(array $payload): array
    {
        $accessToken = self::getAccessToken();
        if (!$accessToken) {
            return [
                'ok' => false,
                'message' => 'failed to get access_token',
                'response' => null,
                'payload' => $payload,
            ];
        }

        $url = "https://api.weixin.qq.com/cgi-bin/menu/create?access_token={$accessToken}";
        $response = self::postJson($url, $payload);
        $decoded = json_decode($response, true);

        return [
            'ok' => is_array($decoded) && (int)($decoded['errcode'] ?? -1) === 0,
            'message' => is_array($decoded) ? (string)($decoded['errmsg'] ?? '') : 'invalid response',
            'response' => $decoded ?: $response,
            'payload' => $payload,
        ];
    }

    public static function getMpToken(): string
    {
        return trim((string)SystemConfig::getConfig('wechat_mp_token', ''));
    }

    private static function getMpAppId(): string
    {
        return trim((string)SystemConfig::getConfig('wechat_mp_app_id', ''));
    }

    private static function getMpAppSecret(): string
    {
        return trim((string)SystemConfig::getConfig('wechat_mp_app_secret', ''));
    }

    private static function handleEvent(string $event, string $openid, string $toUser, array $msg): string
    {
        $wxUser = WxUser::where('openid', $openid)->find();

        switch ($event) {
            case 'subscribe':
                if (!$wxUser) {
                    $wxUser = WxUser::create([
                        'openid' => $openid,
                        'subscribe' => 1,
                        'subscribe_at' => date('Y-m-d H:i:s'),
                    ]);
                } else {
                    $wxUser->subscribe = 1;
                    $wxUser->subscribe_at = date('Y-m-d H:i:s');
                    $wxUser->unsubscribe_at = null;
                    $wxUser->save();
                }

                $eventKey = $msg['EventKey'] ?? '';
                if (strpos($eventKey, 'qrscene_') === 0) {
                    $sessionKey = substr($eventKey, 8);
                    if (self::tryConfirmLogin($sessionKey, $openid)) {
                        return self::buildReply($openid, $toUser, "欢迎关注\n\n登录成功，请返回浏览器查看。");
                    }
                }

                return self::buildReply($openid, $toUser, "欢迎关注 KaiBlog\n\n如需登录博客，请在登录页获取动态码后发送给我。");

            case 'unsubscribe':
                if ($wxUser) {
                    $wxUser->subscribe = 0;
                    $wxUser->unsubscribe_at = date('Y-m-d H:i:s');
                    $wxUser->save();
                }
                return 'success';

            case 'SCAN':
                $eventKey = $msg['EventKey'] ?? '';
                if (self::tryConfirmLogin($eventKey, $openid)) {
                    return self::buildReply($openid, $toUser, "登录成功，请返回浏览器查看。");
                }
                return self::buildReply($openid, $toUser, "欢迎回来，如需登录，请在登录页获取动态码后发送给我。");

            default:
                return 'success';
        }
    }

    private static function handleTextMessage(string $content, string $openid, string $toUser): string
    {
        $content = trim($content, " \t\n\r\0\x0B\"'");

        $session = WxLoginSession::where('session_key', $content)
            ->where('status', 'pending')
            ->where('expired_at', '>', date('Y-m-d H:i:s'))
            ->find();

        if (!$session) {
            return 'success';
        }

        if (self::tryConfirmLogin($content, $openid)) {
            return self::buildReply($openid, $toUser, "登录成功，请返回浏览器查看。");
        }

        return self::buildReply($openid, $toUser, "登录验证失败，请重新获取动态码。");
    }

    private static function tryConfirmLogin(string $sessionKey, string $openid): bool
    {
        $session = WxLoginSession::where('session_key', $sessionKey)
            ->where('status', 'pending')
            ->where('expired_at', '>', date('Y-m-d H:i:s'))
            ->find();

        if (!$session) {
            return false;
        }

        $wxUser = WxUser::where('openid', $openid)->find();
        if (!$wxUser) {
            $wxUser = WxUser::create([
                'openid' => $openid,
                'subscribe' => 1,
                'subscribe_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $userId = $wxUser->user_id;
        if (!$userId) {
            $user = User::create([
                'username' => 'wx_' . substr($openid, -8),
                'nickname' => '微信用户',
                'password' => sha1(uniqid('', true)),
            ]);
            $userId = $user->id;
            $wxUser->user_id = $userId;
        }

        $wxUser->last_login_at = date('Y-m-d H:i:s');
        $wxUser->login_count += 1;
        $wxUser->save();

        $session->status = 'confirmed';
        $session->user_id = $userId;
        $session->openid = $openid;
        $session->save();

        return true;
    }

    private static function httpGet(string $url): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 10,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        return is_string($response) ? $response : '';
    }

    private static function postJson(string $url, array $payload): string
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 15,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        return is_string($response) ? $response : '';
    }
}
