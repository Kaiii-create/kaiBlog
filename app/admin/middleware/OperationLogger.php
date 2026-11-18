<?php
namespace app\admin\middleware;

use app\common\model\Admin;
use app\common\model\SystemLog;

class OperationLogger
{
    private array $controllerMap = [
        'Auth' => '管理员认证',
        'AuthController' => '管理员认证',
        'AdminController' => '管理员管理',
        'RoleController' => '角色管理',
        'PermissionController' => '权限管理',
        'ConfigController' => '系统配置',
        'MessageController' => '消息管理',
        'CategoryController' => '栏目管理',
        'TagController' => '标签管理',
        'ArticleController' => '文章管理',
        'TutorialController' => '教程管理',
        'ChapterController' => '章节管理',
        'CommentController' => '评论管理',
        'UserController' => '用户管理',
        'UploadController' => '文件管理',
        'SystemLogController' => '系统日志',
        'RedirectController' => '重定向管理',
        'CrawlerController' => '爬虫记录',
        'AiChannelController' => 'AI 渠道管理',
        'AiTemplateController' => 'AI 模板管理',
        'AiKeywordController' => 'AI 关键词管理',
        'AiTaskController' => 'AI 任务管理',
        'AiLogController' => 'AI 调用日志',
    ];

    private array $actionMap = [
        'login' => '登录',
        'save' => '新增',
        'update' => '更新',
        'delete' => '删除',
        'assignPermissions' => '分配权限',
        'audit' => '审核',
        'status' => '状态变更',
        'sort' => '排序',
        'groupSave' => '新增分组',
        'groupUpdate' => '更新分组',
        'groupDelete' => '删除分组',
        'groupSort' => '分组排序',
        'markRead' => '标记已读',
        'markAllRead' => '全部已读',
        'upload' => '上传文件',
        'test' => '连接测试',
        'generate' => '生成内容',
        'batchGenerate' => '批量生成',
        'run' => '执行任务',
        'consume' => '批量执行',
        'publish' => '发布内容',
        'batchPublish' => '批量发布',
        'cleanup' => '清理数据',
        'points' => '调整积分',
    ];

    public function handle($request, \Closure $next)
    {
        $method = strtoupper((string)$request->method());
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $response = $next($request);

        try {
            $payload = json_decode((string)$response->getContent(), true);
            if (!is_array($payload)) {
                return $response;
            }

            $controller = $this->extractControllerName((string)$request->controller());
            $action = (string)$request->action();
            $moduleName = $this->controllerMap[$controller] ?? $controller;
            $actionName = $this->actionMap[$action] ?? $this->methodToActionName($method);
            $operator = $this->resolveOperator($request, $payload, $controller, $action);
            $resultStatus = (int)($payload['code'] ?? 1) === 0 ? 1 : 0;

            SystemLog::create([
                'admin_id' => $operator['admin_id'],
                'admin_name' => $operator['admin_name'],
                'module_name' => $moduleName,
                'action_name' => $actionName,
                'operation_name' => $moduleName . ' - ' . $actionName,
                'controller_name' => $controller,
                'method_name' => $action,
                'http_method' => $method,
                'route_path' => (string)$request->pathinfo(),
                'request_data' => $this->normalizePayload($request),
                'ip' => (string)$request->ip(),
                'user_agent' => mb_substr((string)$request->header('user-agent', ''), 0, 255),
                'result_status' => $resultStatus,
                'result_message' => mb_substr((string)($payload['message'] ?? ($resultStatus ? '操作成功' : '操作失败')), 0, 255),
            ]);
        } catch (\Throwable $e) {
        }

        return $response;
    }

    private function extractControllerName(string $controller): string
    {
        $controller = str_replace('/', '\\', $controller);
        if (strpos($controller, '\\') === false) {
            return $controller;
        }

        $parts = explode('\\', $controller);
        $name = end($parts);
        return $name ?: $controller;
    }

    private function resolveOperator($request, array $payload, string $controller, string $action): array
    {
        $adminId = (int)($request->admin_id ?? 0);
        $adminName = '管理员';

        if ($adminId > 0) {
            $adminName = $this->resolveAdminNameById($adminId);
            return [
                'admin_id' => $adminId,
                'admin_name' => $adminName,
            ];
        }

        if ($controller === 'Auth' && $action === 'login') {
            $username = trim((string)$request->post('username', ''));
            if ($username !== '') {
                $admin = Admin::where('username', $username)->find();
                if ($admin) {
                    return [
                        'admin_id' => (int)$admin->id,
                        'admin_name' => $this->resolveAdminNameById((int)$admin->id),
                    ];
                }

                return [
                    'admin_id' => 0,
                    'admin_name' => $username,
                ];
            }
        }

        if (!empty($payload['data']['admin']['username'])) {
            return [
                'admin_id' => (int)($payload['data']['admin']['id'] ?? 0),
                'admin_name' => (string)$payload['data']['admin']['username'],
            ];
        }

        return [
            'admin_id' => 0,
            'admin_name' => $adminName,
        ];
    }

    private function methodToActionName(string $method): string
    {
        switch ($method) {
            case 'POST':
                return '提交';
            case 'PUT':
            case 'PATCH':
                return '更新';
            case 'DELETE':
                return '删除';
            default:
                return '操作';
        }
    }

    private function normalizePayload($request): string
    {
        $filtered = $this->filterArray((array)$request->param());
        $json = json_encode($filtered, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return '{}';
        }

        if (strlen($json) > 4000) {
            return mb_substr($json, 0, 4000) . '...';
        }

        return $json;
    }

    private function filterArray(array $data): array
    {
        $maskedKeys = ['password', 'old_password', 'new_password', 'token', 'authorization'];

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string)$key), $maskedKeys, true)) {
                $data[$key] = '******';
                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->filterArray($value);
                if ($this->looksLikeConfigItem($data[$key])) {
                    $configKey = (string)($data[$key]['key'] ?? $data[$key]['config_key'] ?? '');
                    if ($this->isSensitiveKey($configKey)) {
                        $data[$key]['value'] = '******';
                    }
                }
                continue;
            }

            if (is_object($value)) {
                $data[$key] = '[object]';
                continue;
            }

            if (is_string($value) && mb_strlen($value) > 500) {
                $data[$key] = mb_substr($value, 0, 500) . '...';
            }
        }

        return $data;
    }

    private function resolveAdminNameById(int $adminId): string
    {
        $admin = Admin::find($adminId);
        if (!$admin) {
            return '管理员';
        }

        $nickname = trim((string)($admin->nickname ?? ''));
        if ($nickname !== '') {
            return $nickname;
        }

        $username = trim((string)($admin->username ?? ''));
        if ($username !== '') {
            return $username;
        }

        return '管理员';
    }

    private function looksLikeConfigItem(array $item): bool
    {
        return (isset($item['key']) || isset($item['config_key'])) && array_key_exists('value', $item);
    }

    private function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);
        $patterns = ['password', 'passwd', 'pwd', 'secret', 'token', 'api_key', 'access_key', 'private_key'];

        foreach ($patterns as $pattern) {
            if (strpos($key, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }
}
