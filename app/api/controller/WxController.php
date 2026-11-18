<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\SystemConfig;
use app\common\model\User;
use app\common\model\UserLoginLog;
use app\common\model\WxLoginSession;
use app\common\service\WxService;
use app\common\trait_\ApiResponse;
use app\common\util\Jwt;

class WxController extends BaseController
{
    use ApiResponse;

    public function event()
    {
        if ($this->request->isGet()) {
            $signature = $this->request->get('signature', '');
            $timestamp = $this->request->get('timestamp', '');
            $nonce = $this->request->get('nonce', '');
            $echostr = $this->request->get('echostr', '');

            if (WxService::verifySignature($signature, $timestamp, $nonce)) {
                header('Content-Type: text/plain; charset=utf-8');
                echo $echostr;
                exit;
            }
            header('Content-Type: text/plain');
            http_response_code(403);
            echo 'invalid';
            exit;
        }

        $xml = $this->request->getContent();
        $msg = WxService::parseMessage($xml);
        if (!$msg) {
            header('Content-Type: text/plain');
            echo 'success';
            exit;
        }

        $reply = WxService::handleMessage($msg);
        header('Content-Type: text/xml; charset=utf-8');
        echo $reply;
        exit;
    }

    public function wxLogin()
    {
        $session = WxLoginSession::createSession();
        $key = $session->session_key;
        $qrResult = WxService::createQrCode($key);

        if ($qrResult) {
            return $this->success([
                'key' => $key,
                'qr_url' => $qrResult['url'],
                'qr_type' => 'wechat',
                'expire' => $qrResult['expire'],
                'tip' => '请使用微信扫描二维码，关注公众号后自动登录。',
            ]);
        }

        return $this->success([
            'key' => $key,
            'qr_url' => null,
            'qr_type' => 'manual',
            'expire' => 300,
            'tip' => "请关注公众号「KaiBlog」后，发送以下动态码：{$key}",
        ]);
    }

    public function wxCheck()
    {
        $key = $this->request->get('key', '');
        if ($key === '') {
            return $this->error('missing key');
        }

        $session = WxLoginSession::where('session_key', $key)->find();
        if (!$session) {
            return $this->error('session not found', 400);
        }

        if ($session->expired_at < date('Y-m-d H:i:s')) {
            $session->status = 'expired';
            $session->save();
            return $this->error('session expired', 410);
        }

        if ($session->status === 'pending') {
            return $this->success(['status' => 'pending'], 'waiting');
        }

        if ($session->status === 'confirmed' && $session->user_id) {
            $user = User::find($session->user_id);
            if (!$user) {
                return $this->error('user not found', 404);
            }

            $bindRequired = (bool)SystemConfig::getConfig('login_bind_mobile_required', 1);
            if ($bindRequired && empty($user->mobile)) {
                return $this->success([
                    'status' => 'bind_required',
                    'bind_token' => $session->session_key,
                    'user' => $user,
                ], 'bind required');
            }

            $token = Jwt::encode([
                'user_id' => $user->id,
                'username' => $user->username,
            ]);

            $user->last_login_ip = request()->ip();
            $user->last_login_at = date('Y-m-d H:i:s');
            $user->save();

            try {
                UserLoginLog::create([
                    'user_id' => $user->id,
                    'login_type' => 'wechat',
                    'status' => 1,
                    'ip' => request()->ip(),
                    'user_agent' => (string)request()->server('HTTP_USER_AGENT', ''),
                    'remark' => '微信公众号登录',
                ]);
            } catch (\Throwable $e) {
            }

            $session->status = 'used';
            $session->save();

            return $this->success([
                'status' => 'confirmed',
                'token' => $token,
                'user' => $user,
            ], 'success');
        }

        return $this->success(['status' => $session->status]);
    }

    public function config()
    {
        $appId = trim((string)SystemConfig::getConfig('wechat_mp_app_id', ''));
        return $this->success([
            'enabled' => $appId !== '',
            'app_id' => $appId,
            'name' => SystemConfig::getConfig('site_name', 'KaiBlog'),
        ]);
    }

    public function publishMenu()
    {
        $key = trim((string)$this->request->get('key', ''));
        if ($key === '' || !hash_equals(WxService::getMpToken(), $key)) {
            return $this->error('invalid key', 403);
        }

        $miniAppId = trim((string)$this->request->get('mini_appid', ''));
        $pagePath = trim((string)$this->request->get('pagepath', ''));
        $siteUrl = trim((string)$this->request->get('site_url', SystemConfig::getConfig('seo_site_url', '')));

        if ($miniAppId === '') {
            return $this->error('mini_appid is required');
        }
        if ($pagePath === '') {
            return $this->error('pagepath is required');
        }

        $result = WxService::publishDefaultMenu($miniAppId, $pagePath, $siteUrl);
        if (!($result['ok'] ?? false)) {
            return $this->error($result['message'] ?: 'publish menu failed', 500, $result);
        }

        return $this->success($result, 'publish menu success');
    }
}
