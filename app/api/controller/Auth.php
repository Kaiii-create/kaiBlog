<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\ArticleUnlockLog;
use app\common\model\BrowseHistory;
use app\common\model\Comment;
use app\common\model\Favorite;
use app\common\model\Like;
use app\common\model\PointsLog;
use app\common\model\SystemConfig;
use app\common\model\TutorialUnlockLog;
use app\common\model\User;
use app\common\model\UserLoginLog;
use app\common\model\UserSigninLog;
use app\common\model\WxLoginSession;
use app\common\model\WxUser;
use app\common\trait_\ApiResponse;
use app\common\util\Jwt;
use app\common\util\SmtpMailer;
use think\facade\Cache;
use think\facade\Db;

class Auth extends BaseController
{
    use ApiResponse;

    private const EMAIL_CODE_PURPOSE_REGISTER = 'register';
    private const EMAIL_CODE_PURPOSE_LOGIN = 'login';
    private const EMAIL_CODE_PURPOSE_RESET = 'reset_password';

    public function sendEmailCode()
    {
        $email = trim((string)$this->request->post('email', ''));
        $purpose = $this->normalizeEmailCodePurpose((string)$this->request->post('purpose', self::EMAIL_CODE_PURPOSE_REGISTER));

        $validate = new \think\Validate([
            'email' => 'require|email',
        ], [
            'email.require' => '请输入邮箱地址',
            'email.email' => '请输入正确的邮箱格式',
        ]);

        if (!$validate->check(['email' => $email])) {
            return $this->error($validate->getError());
        }

        if (!$this->emailConfigReady()) {
            return $this->error('邮箱服务未配置，请联系管理员');
        }

        $user = User::where('email', $email)->find();
        if ($purpose === self::EMAIL_CODE_PURPOSE_REGISTER && $user) {
            return $this->error('该邮箱已注册');
        }
        if (in_array($purpose, [self::EMAIL_CODE_PURPOSE_LOGIN, self::EMAIL_CODE_PURPOSE_RESET], true) && !$user) {
            return $this->error('该邮箱尚未注册');
        }

        $dailyLimit = max(1, (int)SystemConfig::getConfig('email_code_daily_limit', 20));
        $expireMinutes = max(1, (int)SystemConfig::getConfig('email_code_expire_minutes', 10));
        $countKey = $this->buildEmailStoreKey('count', $purpose, $email, date('Ymd'));
        $cooldownKey = $this->buildEmailStoreKey('cooldown', $purpose, $email);

        if ((int)$this->readEmailStore($countKey, 0) >= $dailyLimit) {
            return $this->error('该邮箱今日验证码发送次数已达上限');
        }

        if ($this->readEmailStore($cooldownKey)) {
            return $this->error('发送过于频繁，请稍后再试');
        }

        $code = (string)random_int(100000, 999999);
        [$subject, $intro] = $this->buildEmailPurposeContent($purpose);

        try {
            $this->buildMailer()->send(
                $email,
                $subject,
                $this->buildEmailCodeHtml($subject, $intro, $code, $expireMinutes),
                sprintf('%s 验证码：%s，有效期 %d 分钟。', $subject, $code, $expireMinutes)
            );
        } catch (\Throwable $e) {
            return $this->error('验证码发送失败：' . $e->getMessage());
        }

        $this->writeEmailStore(
            $this->buildEmailStoreKey('code', $purpose, $email),
            password_hash($code, PASSWORD_DEFAULT),
            $expireMinutes * 60
        );
        $this->writeEmailStore($cooldownKey, 1, 60);
        $this->writeEmailStore(
            $countKey,
            (int)$this->readEmailStore($countKey, 0) + 1,
            max(60, strtotime(date('Y-m-d 23:59:59')) - time())
        );

        return $this->success([
            'expire_seconds' => $expireMinutes * 60,
            'cooldown_seconds' => 60,
        ], '验证码已发送');
    }

    public function register()
    {
        $data = $this->request->post();
        $rules = [
            'username' => 'require|alphaDash|length:3,50|unique:users',
            'email' => 'require|email|unique:users',
            'email_code' => 'require|length:6',
            'password' => 'require|length:6,32',
        ];
        $messages = [
            'username.require' => '请输入用户名',
            'username.alphaDash' => '用户名只能包含字母、数字、下划线和破折号',
            'username.length' => '用户名长度为 3-50 个字符',
            'username.unique' => '用户名已存在',
            'email.require' => '请输入邮箱地址',
            'email.email' => '请输入正确的邮箱格式',
            'email.unique' => '该邮箱已注册',
            'email_code.require' => '请输入邮箱验证码',
            'email_code.length' => '邮箱验证码格式不正确',
            'password.require' => '请输入密码',
            'password.length' => '密码长度为 6-32 个字符',
        ];
        $validate = new \think\Validate($rules, $messages);
        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        if (!$this->verifyEmailCode((string)$data['email'], (string)$data['email_code'], self::EMAIL_CODE_PURPOSE_REGISTER)) {
            return $this->error('邮箱验证码错误或已过期');
        }

        $user = User::create([
            'username' => $data['username'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'nickname' => $data['nickname'] ?? $data['username'],
            'email' => $data['email'],
        ]);

        return $this->success($this->buildAuthPayload($user), '注册成功');
    }

    public function login()
    {
        $data = $this->request->post();

        if (!CaptchaController::verify($data['captcha_key'] ?? '', $data['captcha'] ?? '')) {
            return $this->error('验证码错误或已过期');
        }

        if (empty($data['username']) || empty($data['password'])) {
            return $this->error('请输入用户名和密码');
        }

        $account = trim((string)$data['username']);
        $user = User::where('username', $account)->whereOr('email', $account)->find();
        $passwordValid = $user && (
            password_verify($data['password'], (string)$user->password)
            || hash_equals((string)$user->password, sha1($data['password']))
        );
        if (!$passwordValid) {
            return $this->error('用户名、邮箱或密码错误');
        }
        if (password_needs_rehash((string)$user->password, PASSWORD_DEFAULT)) {
            $user->password = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if ((int)$user->status !== 1) {
            return $this->error('账号已被禁用');
        }

        $this->touchLoginInfo($user);
        return $this->success($this->buildAuthPayload($user), '登录成功');
    }

    public function emailLogin()
    {
        $data = $this->request->post();

        if (!CaptchaController::verify($data['captcha_key'] ?? '', $data['captcha'] ?? '')) {
            return $this->error('验证码错误或已过期');
        }

        $validate = new \think\Validate([
            'email' => 'require|email',
            'email_code' => 'require|length:6',
        ], [
            'email.require' => '请输入邮箱地址',
            'email.email' => '请输入正确的邮箱格式',
            'email_code.require' => '请输入邮箱验证码',
            'email_code.length' => '邮箱验证码格式不正确',
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $user = User::where('email', trim((string)$data['email']))->find();
        if (!$user) {
            return $this->error('该邮箱尚未注册');
        }

        if ((int)$user->status !== 1) {
            return $this->error('账号已被禁用');
        }

        if (!$this->verifyEmailCode((string)$data['email'], (string)$data['email_code'], self::EMAIL_CODE_PURPOSE_LOGIN)) {
            return $this->error('邮箱验证码错误或已过期');
        }

        $this->touchLoginInfo($user);
        return $this->success($this->buildAuthPayload($user), '登录成功');
    }

    public function resetPassword()
    {
        $data = $this->request->post();

        $validate = new \think\Validate([
            'email' => 'require|email',
            'email_code' => 'require|length:6',
            'password' => 'require|length:6,32',
        ], [
            'email.require' => '请输入邮箱地址',
            'email.email' => '请输入正确的邮箱格式',
            'email_code.require' => '请输入邮箱验证码',
            'email_code.length' => '邮箱验证码格式不正确',
            'password.require' => '请输入新密码',
            'password.length' => '新密码长度为 6-32 个字符',
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $user = User::where('email', trim((string)$data['email']))->find();
        if (!$user) {
            return $this->error('该邮箱尚未注册');
        }

        if (!$this->verifyEmailCode((string)$data['email'], (string)$data['email_code'], self::EMAIL_CODE_PURPOSE_RESET)) {
            return $this->error('邮箱验证码错误或已过期');
        }

        $user->password = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        $user->save();

        return $this->success(null, '密码重置成功，请重新登录');
    }

    public function profile()
    {
        $user = User::find($this->request->user_id);
        if (!$user) {
            return $this->error('用户不存在');
        }

        $userId = $user->id;
        $data = $user->toArray();
        $data['comment_count'] = Comment::where('user_id', $userId)->count();
        $data['favorite_count'] = Favorite::where('user_id', $userId)->where('target_type', 'article')->count();
        $data['like_count'] = Like::where('user_id', $userId)->where('target_type', 'article')->count();
        $data['last_login_at'] = $user->last_login_at;
        $data['last_login_ip'] = $user->last_login_ip;
        $data['points'] = (int)$user->points;
        $data['signin'] = $this->buildSigninSummary($userId, (int)$user->points);

        return $this->success($data);
    }

    public function updateProfile()
    {
        $data = $this->request->post();
        $user = User::find($this->request->user_id);
        if (!$user) {
            return $this->error('用户不存在');
        }

        $allowFields = ['nickname', 'email', 'mobile', 'avatar', 'bio'];
        $updateData = array_intersect_key($data, array_flip($allowFields));

        $user->save($updateData);
        return $this->success($user, '更新成功');
    }

    public function changePassword()
    {
        $data = $this->request->post();
        if (empty($data['old_password']) || empty($data['new_password'])) {
            return $this->error('请输入当前密码和新密码');
        }

        $user = User::find($this->request->user_id);
        if (!$user) {
            return $this->error('用户不存在');
        }

        if (!password_verify($data['old_password'], (string)$user->password)
            && !hash_equals((string)$user->password, sha1($data['old_password']))) {
            return $this->error('当前密码不正确');
        }

        if (strlen($data['new_password']) < 10 || strlen($data['new_password']) > 72) {
            return $this->error('新密码长度需为 10-72 位');
        }

        $user->password = password_hash($data['new_password'], PASSWORD_DEFAULT);
        $user->save();

        return $this->success(null, '密码修改成功');
    }

    public function bindMobile()
    {
        $bindToken = trim((string)$this->request->post('bind_token', ''));
        $mobile = trim((string)$this->request->post('mobile', ''));

        if ($bindToken === '' || $mobile === '') {
            return $this->error('????????????');
        }

        if (!preg_match('/^1\d{10}$/', $mobile)) {
            return $this->error('?????????');
        }

        $session = WxLoginSession::where('session_key', $bindToken)
            ->where('status', 'confirmed')
            ->where('expired_at', '>', date('Y-m-d H:i:s'))
            ->find();

        if (!$session || !$session->user_id || !$session->openid) {
            return $this->error('?????????????');
        }

        $wxUser = WxUser::where('openid', $session->openid)->find();
        if (!$wxUser) {
            return $this->error('???????????????');
        }

        $currentUser = User::find($session->user_id);
        if (!$currentUser) {
            return $this->error('???????????????');
        }

        $targetUser = User::where('mobile', $mobile)->find();
        if ($targetUser && (int)$targetUser->status !== 1) {
            return $this->error('??????????????????');
        }

        if ($targetUser && (int)$targetUser->id !== (int)$currentUser->id) {
            $wxUser->user_id = $targetUser->id;
            $wxUser->save();

            $targetUser->mobile = $mobile;
            $targetUser->last_login_ip = $this->request->ip();
            $targetUser->last_login_at = date('Y-m-d H:i:s');
            $targetUser->save();

            $session->user_id = $targetUser->id;
            $session->status = 'used';
            $session->save();

            $this->recordLoginLog($targetUser, 'wechat', 1, '??????????????');
            return $this->success($this->buildAuthPayload($targetUser), '????????????????');
        }

        $currentUser->mobile = $mobile;
        $currentUser->last_login_ip = $this->request->ip();
        $currentUser->last_login_at = date('Y-m-d H:i:s');
        $currentUser->save();

        $session->status = 'used';
        $session->save();

        $this->recordLoginLog($currentUser, 'wechat', 1, '??????????????');
        return $this->success($this->buildAuthPayload($currentUser), '???????');
    }

    public function loginLogs()
    {
        $page = (int)$this->request->get('page', 1);
        $pageSize = (int)$this->request->get('page_size', $this->request->get('pageSize', 10));

        $query = UserLoginLog::where('user_id', $this->request->user_id)
            ->order('id', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    public function myComments()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = Comment::where('user_id', $this->request->user_id)
            ->order('created_at', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    public function browseHistory()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = BrowseHistory::where('user_id', $this->request->user_id)
            ->order('created_at', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    public function pointsLogs()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = PointsLog::where('user_id', $this->request->user_id)
            ->order('id', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    public function pointsSummary()
    {
        $user = User::find($this->request->user_id);
        if (!$user) {
            return $this->error('用户不存在');
        }

        return $this->success($this->buildSigninSummary((int)$user->id, (int)$user->points));
    }

    public function signinLogs()
    {
        $page = (int)$this->request->get('page', 1);
        $pageSize = (int)$this->request->get('page_size', $this->request->get('pageSize', 10));
        $startDate = trim((string)$this->request->get('start_date', ''));
        $endDate = trim((string)$this->request->get('end_date', ''));

        $query = UserSigninLog::where('user_id', $this->request->user_id)
            ->order('sign_date', 'desc')
            ->order('id', 'desc');

        if ($startDate !== '') {
            $query->where('sign_date', '>=', $startDate);
        }
        if ($endDate !== '') {
            $query->where('sign_date', '<=', $endDate);
        }

        return $this->paginate($query, $page, $pageSize);
    }

    public function signin()
    {
        $user = User::find($this->request->user_id);
        if (!$user) {
            return $this->error('用户不存在');
        }

        $userId = (int)$user->id;
        $today = date('Y-m-d');
        $rewardPoints = max(0, (int)SystemConfig::getConfig('signin_points', 5));

        $alreadySigned = UserSigninLog::where('user_id', $userId)
            ->where('sign_date', $today)
            ->find();
        if ($alreadySigned) {
            return $this->error('今日已签到', 400, $this->buildSigninSummary($userId, (int)$user->points));
        }

        try {
            Db::transaction(function () use ($userId, $today, $rewardPoints) {
                $exists = UserSigninLog::where('user_id', $userId)
                    ->where('sign_date', $today)
                    ->lock(true)
                    ->find();
                if ($exists) {
                    throw new \RuntimeException('今日已签到');
                }

                $freshUser = User::lock(true)->find($userId);
                if (!$freshUser) {
                    throw new \RuntimeException('用户不存在');
                }

                $freshUser->points = (int)$freshUser->points + $rewardPoints;
                $freshUser->save();

                $signinLog = UserSigninLog::create([
                    'user_id' => $freshUser->id,
                    'sign_date' => $today,
                    'points_reward' => $rewardPoints,
                    'remark' => '每日签到',
                ]);

                PointsLog::create([
                    'user_id' => $freshUser->id,
                    'change_type' => 'signin',
                    'change_amount' => $rewardPoints,
                    'balance_after' => (int)$freshUser->points,
                    'related_type' => 'signin',
                    'related_id' => $signinLog->id,
                    'remark' => '每日签到奖励',
                ]);
            });
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage(), 400, $this->buildSigninSummary($userId, (int)$user->points));
        }

        $freshUser = User::find($userId);
        return $this->success($this->buildSigninSummary($userId, (int)($freshUser->points ?? 0)), '签到成功');
    }

    public function unlockedArticles()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = ArticleUnlockLog::with(['article.category'])
            ->where('user_id', $this->request->user_id)
            ->where('status', 1)
            ->order('id', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    public function unlockedTutorials()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', 10);

        $query = TutorialUnlockLog::with(['tutorial.category'])
            ->where('user_id', $this->request->user_id)
            ->where('status', 1)
            ->order('id', 'desc');

        return $this->paginate($query, $page, $pageSize);
    }

    private function verifyEmailCode(string $email, string $code, string $purpose): bool
    {
        if ($email === '' || $code === '') {
            return false;
        }

        $storeKey = $this->buildEmailStoreKey('code', $purpose, $email);
        $hashedCode = $this->readEmailStore($storeKey, '');
        if (!$hashedCode || !password_verify($code, $hashedCode)) {
            return false;
        }

        $this->deleteEmailStore($storeKey);
        return true;
    }

    private function buildEmailStoreKey(string $prefix, string $purpose, string $email, string $suffix = ''): string
    {
        $base = 'email_verify:' . $prefix . ':' . $purpose . ':' . md5(strtolower($email));
        return $suffix !== '' ? $base . ':' . $suffix : $base;
    }

    private function readEmailStore(string $key, $default = null)
    {
        if ($this->canUseRedisStore()) {
            try {
                return Cache::store('redis')->get($key, $default);
            } catch (\Throwable $e) {
            }
        }

        $file = $this->getEmailStoreFile($key);
        if (!is_file($file)) {
            return $default;
        }

        $payload = json_decode((string)file_get_contents($file), true);
        if (!is_array($payload)) {
            @unlink($file);
            return $default;
        }

        $expireAt = (int)($payload['expire_at'] ?? 0);
        if ($expireAt > 0 && $expireAt < time()) {
            @unlink($file);
            return $default;
        }

        return $payload['value'] ?? $default;
    }

    private function writeEmailStore(string $key, $value, int $ttlSeconds): void
    {
        if ($this->canUseRedisStore()) {
            try {
                Cache::store('redis')->set($key, $value, $ttlSeconds);
                return;
            } catch (\Throwable $e) {
            }
        }

        $dir = $this->getEmailStoreDir();
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new \RuntimeException('无法创建邮箱验证码缓存目录');
        }

        $payload = json_encode([
            'expire_at' => time() + max(1, $ttlSeconds),
            'value' => $value,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (file_put_contents($this->getEmailStoreFile($key), $payload, LOCK_EX) === false) {
            throw new \RuntimeException('无法写入邮箱验证码缓存');
        }
    }

    private function deleteEmailStore(string $key): void
    {
        if ($this->canUseRedisStore()) {
            try {
                Cache::store('redis')->delete($key);
            } catch (\Throwable $e) {
            }
        }

        $file = $this->getEmailStoreFile($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function canUseRedisStore(): bool
    {
        return extension_loaded('redis');
    }

    private function getEmailStoreDir(): string
    {
        return app()->getRuntimePath() . 'email_verify' . DIRECTORY_SEPARATOR;
    }

    private function getEmailStoreFile(string $key): string
    {
        return $this->getEmailStoreDir() . md5($key) . '.json';
    }

    private function normalizeEmailCodePurpose(string $purpose): string
    {
        $allowed = [
            self::EMAIL_CODE_PURPOSE_REGISTER,
            self::EMAIL_CODE_PURPOSE_LOGIN,
            self::EMAIL_CODE_PURPOSE_RESET,
        ];

        return in_array($purpose, $allowed, true) ? $purpose : self::EMAIL_CODE_PURPOSE_REGISTER;
    }

    private function emailConfigReady(): bool
    {
        return (string)SystemConfig::getConfig('email_smtp_host', '') !== ''
            && (string)SystemConfig::getConfig('email_smtp_username', '') !== ''
            && (string)SystemConfig::getConfig('email_smtp_password', '') !== '';
    }

    private function buildMailer(): SmtpMailer
    {
        return new SmtpMailer([
            'host' => SystemConfig::getConfig('email_smtp_host', ''),
            'port' => SystemConfig::getConfig('email_smtp_port', 465),
            'username' => SystemConfig::getConfig('email_smtp_username', ''),
            'password' => SystemConfig::getConfig('email_smtp_password', ''),
            'encryption' => SystemConfig::getConfig('email_smtp_encryption', 'ssl'),
            'from_name' => SystemConfig::getConfig('email_from_name', 'KaiBlog'),
            'from_address' => SystemConfig::getConfig('email_from_address', SystemConfig::getConfig('email_smtp_username', '')),
        ]);
    }

    private function buildEmailPurposeContent(string $purpose): array
    {
        switch ($purpose) {
            case self::EMAIL_CODE_PURPOSE_LOGIN:
                return ['邮箱登录验证码', '您正在使用邮箱验证码登录账号，本次验证码为：'];
            case self::EMAIL_CODE_PURPOSE_RESET:
                return ['重置密码验证码', '您正在重置账号密码，本次验证码为：'];
            default:
                return ['注册验证码', '您正在注册账号，本次验证码为：'];
        }
    }

    private function buildEmailCodeHtml(string $subject, string $intro, string $code, int $expireMinutes): string
    {
        return sprintf(
            '<div style="font-family:-apple-system,BlinkMacSystemFont,Segoe UI,sans-serif;line-height:1.7;color:#111827;">'
            . '<h2 style="margin:0 0 12px;font-size:20px;">%s</h2>'
            . '<p style="margin:0 0 16px;">%s</p>'
            . '<div style="display:inline-block;padding:12px 18px;border-radius:10px;background:#111827;color:#ffffff;font-size:28px;font-weight:700;letter-spacing:6px;">%s</div>'
            . '<p style="margin:16px 0 0;color:#4b5563;">验证码 %d 分钟内有效，请勿泄露给他人。</p>'
            . '</div>',
            htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($intro, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($code, ENT_QUOTES, 'UTF-8'),
            $expireMinutes
        );
    }

    private function touchLoginInfo(User $user, string $loginType = 'password', string $remark = '登录成功'): void
    {
        $user->last_login_ip = $this->request->ip();
        $user->last_login_at = date('Y-m-d H:i:s');
        $user->save();
        $this->recordLoginLog($user, $loginType, 1, $remark);
    }

    private function buildSigninSummary(int $userId, int $points): array
    {
        $today = date('Y-m-d');
        $todayLog = UserSigninLog::where('user_id', $userId)
            ->where('sign_date', $today)
            ->find();
        $lastLog = UserSigninLog::where('user_id', $userId)
            ->order('sign_date', 'desc')
            ->order('id', 'desc')
            ->find();

        return [
            'points' => $points,
            'signin_points' => max(0, (int)SystemConfig::getConfig('signin_points', 5)),
            'signed_in_today' => (bool)$todayLog,
            'today_signin_reward' => $todayLog ? (int)$todayLog->points_reward : 0,
            'last_signin_at' => $lastLog ? (string)$lastLog->created_at : '',
            'total_signin_days' => (int)UserSigninLog::where('user_id', $userId)->count(),
        ];
    }

    private function recordLoginLog(User $user, string $loginType, int $status, string $remark = ''): void
    {
        try {
            UserLoginLog::create([
                'user_id' => $user->id,
                'login_type' => $loginType,
                'status' => $status,
                'ip' => $this->request->ip(),
                'user_agent' => (string)$this->request->server('HTTP_USER_AGENT', ''),
                'remark' => $remark,
            ]);
        } catch (\Throwable $e) {
        }
    }

    private function buildAuthPayload(User $user): array
    {
        $token = Jwt::encode([
            'user_id' => $user->id,
            'username' => $user->username,
        ]);

        return [
            'token' => $token,
            'user' => $user,
        ];
    }
}
