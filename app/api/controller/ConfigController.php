<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\Category;
use app\common\model\FriendLink;
use app\common\model\SystemConfig;
use app\common\trait_\ApiResponse;
use think\facade\Cache;

class ConfigController extends BaseController
{
    use ApiResponse;

    private const CONFIG_CACHE_KEY = 'site:public_config:v1';
    private const CONFIG_CACHE_TTL = 300;

    /**
     * 获取公开配置，供前端渲染使用
     * GET /api/config
     */
    public function index()
    {
        $cached = $this->getConfigCache();
        if (is_array($cached) && !empty($cached)) {
            return $this->success($cached);
        }

        SystemConfig::ensurePublicNavigationConfigs();

        $keys = [
            'site_name', 'site_description', 'site_keywords', 'site_logo', 'site_favicon', 'site_status', 'site_notice',
            'home_banner_enabled', 'home_banner_items', 'home_ad_enabled', 'home_ad_slots',
            'contact_email', 'contact_qq', 'contact_qq_group', 'contact_wechat', 'contact_wechat_qr',
            'contact_github', 'contact_gitee', 'contact_bilibili', 'contact_weibo', 'contact_douyin',
            'reward_enabled', 'reward_text', 'reward_wechat_qr', 'reward_alipay_qr',
            'footer_text', 'footer_copyright',
            'seo_home_title', 'seo_home_description', 'seo_home_keywords',
            'seo_og_image', 'seo_site_url', 'seo_google_analytics', 'seo_custom_head',
            'icp_number', 'social_links',
            'signin_points',
            'login_methods', 'login_bind_email_verify_required',
            'wechat_mp_app_id',
        ];

        $all = SystemConfig::getConfigs($keys);

        $socialLinks = $this->parseJson($all['social_links'] ?? '{}', []);
        $homeBannerItems = $this->parseJson($all['home_banner_items'] ?? '[]', []);
        $homeAdSlots = $this->parseJson($all['home_ad_slots'] ?? '[]', []);
        $loginMethods = is_array($all['login_methods'] ?? null) ? $all['login_methods'] : [];
        $wechatConfigured = in_array('wechat_mp', $loginMethods, true);

        $friendLinks = FriendLink::where('status', 1)
            ->order('sort', 'asc')
            ->order('id', 'desc')
            ->select()
            ->toArray();

        $payload = [
            'site' => [
                'name' => $all['site_name'] ?? '',
                'description' => $all['site_description'] ?? '',
                'keywords' => $all['site_keywords'] ?? '',
                'logo' => $all['site_logo'] ?? '',
                'favicon' => $all['site_favicon'] ?? '',
                'status' => ($all['site_status'] ?? true) == true,
                'notice' => $all['site_notice'] ?? '',
            ],
            'home' => [
                'banner_enabled' => ($all['home_banner_enabled'] ?? true) == true,
                'banner_items' => is_array($homeBannerItems) ? $homeBannerItems : [],
                'ad_enabled' => ($all['home_ad_enabled'] ?? false) == true,
                'ad_slots' => is_array($homeAdSlots) ? $homeAdSlots : [],
            ],
            'navigation' => [
                'header_enabled' => true,
                'header_items' => $this->buildCategoryNavigation(),
            ],
            'contact' => [
                'email' => $all['contact_email'] ?? '',
                'qq' => $all['contact_qq'] ?? '',
                'qq_group' => $all['contact_qq_group'] ?? '',
                'wechat' => $all['contact_wechat'] ?? '',
                'wechat_qr' => $all['contact_wechat_qr'] ?? '',
                'github' => $all['contact_github'] ?? '',
                'gitee' => $all['contact_gitee'] ?? '',
                'bilibili' => $all['contact_bilibili'] ?? '',
                'weibo' => $all['contact_weibo'] ?? '',
                'douyin' => $all['contact_douyin'] ?? '',
            ],
            'reward' => [
                'enabled' => ($all['reward_enabled'] ?? false) == true,
                'text' => $all['reward_text'] ?? '请作者喝杯咖啡',
                'wechat_qr' => $all['reward_wechat_qr'] ?? '',
                'alipay_qr' => $all['reward_alipay_qr'] ?? '',
            ],
            'footer' => [
                'text' => $all['footer_text'] ?? '',
                'copyright' => $all['footer_copyright'] ?? '',
                'links' => $friendLinks,
                'beian' => $all['icp_number'] ?? '',
                'icp' => $all['icp_number'] ?? '',
            ],
            'social' => is_array($socialLinks) ? $socialLinks : [],
            'auth' => [
                'login_methods' => $loginMethods,
                'email_enabled' => in_array('email', $loginMethods, true),
                'wechat_enabled' => $wechatConfigured,
                'mobile_enabled' => in_array('mobile', $loginMethods, true),
                'qq_enabled' => in_array('qq', $loginMethods, true),
                'email_verify_required' => (bool)($all['login_bind_email_verify_required'] ?? true),
            ],
            'signin' => [
                'points' => max(0, (int)($all['signin_points'] ?? 5)),
            ],
            'wx_login' => [
                'enabled' => $wechatConfigured,
                'app_id' => $all['wechat_mp_app_id'] ?? '',
            ],
            'seo' => [
                'home_title' => $all['seo_home_title'] ?? '',
                'home_description' => $all['seo_home_description'] ?? '',
                'home_keywords' => $all['seo_home_keywords'] ?? '',
                'og_image' => $all['seo_og_image'] ?? '',
                'site_url' => $all['seo_site_url'] ?? '',
                'google_analytics' => $all['seo_google_analytics'] ?? '',
                'custom_head' => $all['seo_custom_head'] ?? '',
            ],
        ];

        $this->setConfigCache($payload);

        return $this->success($payload);
    }

    private function parseJson(string $value, $default = null)
    {
        $decoded = json_decode($value, true);
        return $decoded ?? $default;
    }

    private function buildCategoryNavigation(): array
    {
        $rows = Category::where('status', 1)
            ->where('show_in_nav', 1)
            ->whereNull('deleted_at')
            ->order('parent_id', 'asc')
            ->order('nav_sort', 'asc')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $map = [];
        foreach ($rows as $row) {
            $row['children'] = [];
            $map[$row['id']] = $row;
        }

        $roots = [];
        foreach ($map as $id => $row) {
            if ((int)$row['parent_id'] > 0 && isset($map[$row['parent_id']])) {
                $map[$row['parent_id']]['children'][] = &$map[$id];
                continue;
            }
            $roots[] = &$map[$id];
        }

        return array_map(function ($item) {
            return $this->formatNavItem($item);
        }, $roots);
    }

    private function formatNavItem(array $item): array
    {
        $contentType = $item['content_type'] ?? 'article';
        if ($contentType === 'link' || $contentType === 'page') {
            $path = $item['link_url'] ?: '#';
            $target = $item['link_target'] ?: '_self';
            $external = preg_match('/^https?:\/\//i', $path) === 1;
        } else {
            $isTutorial = $contentType === 'tutorial';
            $path = $isTutorial
                ? '/tutorials?category_slug=' . $item['slug']
                : '/articles?category_slug=' . $item['slug'];
            $target = '';
            $external = false;
        }

        return [
            'title' => $item['nav_title'] ?: $item['name'],
            'path' => $path,
            'enabled' => true,
            'external' => $external,
            'target' => $target,
            'content_type' => $contentType,
            'children' => array_map(function ($child) {
                return $this->formatNavItem($child);
            }, $item['children'] ?? []),
        ];
    }

    private function getConfigCache(): ?array
    {
        try {
            $cached = Cache::store('redis')->get(self::CONFIG_CACHE_KEY);
            return is_array($cached) ? $cached : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function setConfigCache(array $payload): void
    {
        try {
            Cache::store('redis')->set(self::CONFIG_CACHE_KEY, $payload, self::CONFIG_CACHE_TTL);
        } catch (\Throwable $e) {
        }
    }
}
