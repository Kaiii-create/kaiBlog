<?php
namespace app\common\model;

use think\Model;

class SystemConfig extends Model
{
    protected $table = 'system_configs';

    public const MASKED_VALUE = '******';

    public static function ensureSiteBrandingConfigs(): void
    {
        self::ensureConfigs([
            'site_favicon' => [
                'config_value' => '',
                'config_type' => 'image',
                'config_group' => 'basic',
                'description' => '站点图标',
                'sort' => 4,
            ],
        ]);
    }

    public static function ensurePublicNavigationConfigs(): void
    {
        self::ensureSiteBrandingConfigs();
        self::ensureGroup('homepage', '首页配置', 'HomeFilled', '首页轮播位、广告位与展示开关', 3);
        self::ensureGroup('navigation', '导航配置', 'Menu', '前台顶部导航、多级菜单与显示开关', 4);
        self::ensureGroup('login_auth', '登录方式', 'User', '前台登录方式、验证码与第三方登录参数', 5);
        self::ensureGroup('signin', '签到配置', 'Calendar', '前台每日签到与积分奖励配置', 6);
        self::ensureGroup('storage', '对象存储', 'UploadFilled', '文件上传存储方式、腾讯云 COS 与文章随机封面背景图配置', 7);

        self::ensureConfigs([
            'home_banner_enabled' => [
                'config_value' => '1',
                'config_type' => 'switch',
                'config_group' => 'homepage',
                'description' => '首页轮播位开关',
                'sort' => 1,
            ],
            'home_banner_items' => [
                'config_value' => json_encode([], JSON_UNESCAPED_UNICODE),
                'config_type' => 'textarea',
                'config_group' => 'homepage',
                'description' => '首页轮播 JSON，支持 title/subtitle/summary/image/link/enabled',
                'sort' => 2,
            ],
            'home_ad_enabled' => [
                'config_value' => '0',
                'config_type' => 'switch',
                'config_group' => 'homepage',
                'description' => '首页广告位开关',
                'sort' => 3,
            ],
            'home_ad_slots' => [
                'config_value' => json_encode([], JSON_UNESCAPED_UNICODE),
                'config_type' => 'textarea',
                'config_group' => 'homepage',
                'description' => '首页广告位 JSON，支持 title/subtitle/link/badge/enabled',
                'sort' => 4,
            ],
            'header_nav_enabled' => [
                'config_value' => '1',
                'config_type' => 'switch',
                'config_group' => 'navigation',
                'description' => '启用前台顶部导航',
                'sort' => 1,
            ],
            'header_nav_items' => [
                'config_value' => json_encode([
                    ['title' => '首页', 'path' => '/', 'enabled' => true],
                    ['title' => '文章', 'path' => '/articles', 'enabled' => true],
                    ['title' => '教程', 'path' => '/tutorials', 'enabled' => true],
                    ['title' => '搜索', 'path' => '/search', 'enabled' => true],
                ], JSON_UNESCAPED_UNICODE),
                'config_type' => 'textarea',
                'config_group' => 'navigation',
                'description' => '头部导航 JSON，支持 children / enabled / external / target',
                'sort' => 2,
            ],
            'login_methods' => [
                'config_value' => json_encode(['wechat_mp', 'email', 'qq', 'mobile'], JSON_UNESCAPED_UNICODE),
                'config_type' => 'checkbox',
                'config_group' => 'login_auth',
                'description' => '启用登录方式',
                'sort' => 1,
                'extra' => json_encode([
                    ['label' => '公众号登录', 'value' => 'wechat_mp'],
                    ['label' => '邮箱登录', 'value' => 'email'],
                    ['label' => 'QQ 登录', 'value' => 'qq'],
                    ['label' => '手机号登录', 'value' => 'mobile'],
                ], JSON_UNESCAPED_UNICODE),
            ],
            'login_bind_mobile_required' => [
                'config_value' => '1',
                'config_type' => 'switch',
                'config_group' => 'login_auth',
                'description' => '第三方登录后强制绑定手机号',
                'sort' => 2,
            ],
            'login_bind_email_verify_required' => [
                'config_value' => '1',
                'config_type' => 'switch',
                'config_group' => 'login_auth',
                'description' => '邮箱登录前要求完成邮箱验证码校验',
                'sort' => 3,
            ],
            'wechat_mp_app_id' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => '公众号 AppID',
                'sort' => 10,
            ],
            'wechat_mp_app_secret' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'login_auth',
                'description' => '公众号 AppSecret',
                'sort' => 11,
            ],
            'wechat_mp_token' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'login_auth',
                'description' => '公众号 Token',
                'sort' => 12,
            ],
            'wechat_mp_aes_key' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'login_auth',
                'description' => '公众号 EncodingAESKey',
                'sort' => 13,
            ],
            'wechat_mp_redirect_uri' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => '公众号回调地址',
                'sort' => 14,
            ],
            'email_smtp_host' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => '邮箱 SMTP 主机',
                'sort' => 20,
            ],
            'email_smtp_port' => [
                'config_value' => '465',
                'config_type' => 'number',
                'config_group' => 'login_auth',
                'description' => '邮箱 SMTP 端口',
                'sort' => 21,
            ],
            'email_smtp_username' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => '邮箱 SMTP 用户名',
                'sort' => 22,
            ],
            'email_smtp_password' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'login_auth',
                'description' => '邮箱 SMTP 密码',
                'sort' => 23,
            ],
            'email_smtp_encryption' => [
                'config_value' => 'ssl',
                'config_type' => 'radio',
                'config_group' => 'login_auth',
                'description' => '邮箱加密方式',
                'sort' => 24,
                'extra' => json_encode([
                    ['label' => 'SSL', 'value' => 'ssl'],
                    ['label' => 'TLS', 'value' => 'tls'],
                    ['label' => '无', 'value' => 'none'],
                ], JSON_UNESCAPED_UNICODE),
            ],
            'email_from_name' => [
                'config_value' => 'KaiBlog',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => '邮件发件人名称',
                'sort' => 25,
            ],
            'email_from_address' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => '邮件发件人地址',
                'sort' => 26,
            ],
            'email_code_expire_minutes' => [
                'config_value' => '10',
                'config_type' => 'number',
                'config_group' => 'login_auth',
                'description' => '邮箱验证码有效期（分钟）',
                'sort' => 27,
            ],
            'email_code_daily_limit' => [
                'config_value' => '20',
                'config_type' => 'number',
                'config_group' => 'login_auth',
                'description' => '邮箱验证码每日发送上限',
                'sort' => 28,
            ],
            'sms_provider' => [
                'config_value' => 'aliyun',
                'config_type' => 'radio',
                'config_group' => 'login_auth',
                'description' => '短信服务渠道',
                'sort' => 30,
                'extra' => json_encode([
                    ['label' => '阿里云短信', 'value' => 'aliyun'],
                ], JSON_UNESCAPED_UNICODE),
            ],
            'sms_sign_name' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => '短信签名',
                'sort' => 31,
            ],
            'sms_template_code_login' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => '登录验证码模板 CODE',
                'sort' => 32,
            ],
            'sms_access_key_id' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'login_auth',
                'description' => '阿里云 AccessKey ID',
                'sort' => 33,
            ],
            'sms_access_key_secret' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'login_auth',
                'description' => '阿里云 AccessKey Secret',
                'sort' => 34,
            ],
            'sms_code_expire_minutes' => [
                'config_value' => '5',
                'config_type' => 'number',
                'config_group' => 'login_auth',
                'description' => '短信验证码有效期（分钟）',
                'sort' => 35,
            ],
            'sms_code_daily_limit' => [
                'config_value' => '20',
                'config_type' => 'number',
                'config_group' => 'login_auth',
                'description' => '短信验证码每日发送上限',
                'sort' => 36,
            ],
            'qq_app_id' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => 'QQ 互联 AppID',
                'sort' => 40,
            ],
            'qq_app_key' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'login_auth',
                'description' => 'QQ 互联 AppKey',
                'sort' => 41,
            ],
            'qq_redirect_uri' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => 'QQ 登录回调地址',
                'sort' => 42,
            ],
            'qq_scope' => [
                'config_value' => 'get_user_info',
                'config_type' => 'string',
                'config_group' => 'login_auth',
                'description' => 'QQ 授权范围',
                'sort' => 43,
            ],
            'signin_points' => [
                'config_value' => '5',
                'config_type' => 'number',
                'config_group' => 'signin',
                'description' => '每日签到赠送积分',
                'sort' => 1,
            ],
            'storage_driver' => [
                'config_value' => 'local',
                'config_type' => 'radio',
                'config_group' => 'storage',
                'description' => '存储方式',
                'sort' => 1,
                'extra' => json_encode([
                    ['label' => '本地存储', 'value' => 'local'],
                    ['label' => '腾讯云 COS', 'value' => 'cos'],
                ], JSON_UNESCAPED_UNICODE),
            ],
            'cos_secret_id' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'storage',
                'description' => 'COS SecretId',
                'sort' => 10,
            ],
            'cos_secret_key' => [
                'config_value' => '',
                'config_type' => 'password',
                'config_group' => 'storage',
                'description' => 'COS SecretKey',
                'sort' => 11,
            ],
            'cos_region' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'storage',
                'description' => 'COS 所属地域 (Region)',
                'sort' => 12,
            ],
            'cos_bucket' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'storage',
                'description' => 'COS 存储桶 (Bucket)',
                'sort' => 13,
            ],
            'cos_domain' => [
                'config_value' => '',
                'config_type' => 'string',
                'config_group' => 'storage',
                'description' => '自定义访问域名 / CDN',
                'sort' => 14,
            ],
            'cos_prefix' => [
                'config_value' => 'uploads',
                'config_type' => 'string',
                'config_group' => 'storage',
                'description' => 'COS 存储目录前缀',
                'sort' => 15,
            ],
            'article_cover_backgrounds' => [
                'config_value' => '',
                'config_type' => 'textarea',
                'config_group' => 'storage',
                'description' => '文章随机封面背景图列表',
                'sort' => 30,
            ],
        ]);
    }

    public static function getConfig(string $key, $default = null)
    {
        self::ensurePublicNavigationConfigs();

        $config = self::where('config_key', $key)->find();
        if (!$config) {
            return $default;
        }

        return self::parseValue($config);
    }

    public static function getConfigs(array $keys = []): array
    {
        self::ensurePublicNavigationConfigs();

        $query = self::order('sort', 'asc')->order('id', 'asc');
        if (!empty($keys)) {
            $query->whereIn('config_key', $keys);
        }

        $configs = $query->select();
        $result = [];
        foreach ($configs as $config) {
            $result[$config->config_key] = self::parseValue($config);
        }

        return $result;
    }

    public static function getConfigList(): array
    {
        self::ensurePublicNavigationConfigs();

        $groupRows = SystemConfigGroup::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        $groupMap = [];
        foreach ($groupRows as $group) {
            if (in_array(($group['name'] ?? ''), ['homepage', 'navigation'], true)) {
                continue;
            }
            $groupMap[$group['name']] = [
                'id' => $group['id'],
                'name' => $group['name'],
                'label' => $group['label'],
                'icon' => $group['icon'],
                'description' => $group['description'],
                'sort' => $group['sort'],
            ];
        }

        $configs = self::order('config_group', 'asc')->order('sort', 'asc')->order('id', 'asc')->select();
        $configGroups = [];
        foreach ($groupMap as $groupName => $groupInfo) {
            $configGroups[$groupName] = [];
        }

        foreach ($configs as $config) {
            $group = $config->config_group ?: 'basic';
            if (in_array($group, ['homepage', 'navigation'], true)) {
                continue;
            }
            if (in_array(($config->config_key ?? ''), ['footer_links', 'footer_beian', 'header_nav_items', 'header_nav_enabled'], true)) {
                continue;
            }
            if (!isset($configGroups[$group])) {
                $configGroups[$group] = [];
            }

            $configGroups[$group][] = [
                'id' => $config->id,
                'key' => $config->config_key,
                'value' => self::displayValue($config),
                'type' => $config->config_type,
                'group' => $config->config_group,
                'description' => $config->description,
                'sort' => $config->sort,
                'extra' => $config->extra ? json_decode($config->extra, true) : null,
            ];
        }

        return [
            'groups' => array_values($groupMap),
            'configs' => $configGroups,
        ];
    }

    private static function ensureGroup(string $name, string $label, string $icon, string $description, int $sort): void
    {
        $group = SystemConfigGroup::where('name', $name)->find();
        if ($group) {
            return;
        }

        SystemConfigGroup::create([
            'name' => $name,
            'label' => $label,
            'icon' => $icon,
            'description' => $description,
            'sort' => $sort,
        ]);
    }

    private static function ensureConfigs(array $defaults): void
    {
        foreach ($defaults as $key => $payload) {
            $exists = self::where('config_key', $key)->find();
            if ($exists) {
                continue;
            }

            self::create(array_merge($payload, [
                'config_key' => $key,
            ]));
        }
    }

    private static function parseValue($config)
    {
        $value = $config->config_value;
        switch ($config->config_type) {
            case 'switch':
                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            case 'number':
                return is_numeric($value) ? $value + 0 : $value;
            case 'checkbox':
                return json_decode($value, true) ?? [];
            default:
                return $value;
        }
    }

    private static function displayValue($config)
    {
        if (self::isSensitiveConfig($config)) {
            return $config->config_value === '' ? '' : self::MASKED_VALUE;
        }

        return self::parseValue($config);
    }

    public static function isSensitiveConfig($config): bool
    {
        $type = strtolower((string)($config->config_type ?? ''));
        if ($type === 'password') {
            return true;
        }

        $key = strtolower((string)($config->config_key ?? ''));
        $patterns = ['password', 'passwd', 'pwd', 'secret', 'token', 'api_key', 'access_key', 'private_key'];
        foreach ($patterns as $pattern) {
            if (strpos($key, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }
}
