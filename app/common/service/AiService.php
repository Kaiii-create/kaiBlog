<?php
namespace app\common\service;

use app\common\model\AiChannel;
use think\facade\Cache;

class AiService
{
    public static function generateText(AiChannel $channel, string $prompt, ?string $systemPrompt = null): array
    {
        $startTime = microtime(true);

        $messages = [];
        if ($systemPrompt) {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $result = self::callApi($channel, $messages);
        $costTime = intval((microtime(true) - $startTime) * 1000);

        $channel->consume();

        return [
            'content' => $result['content'] ?? '',
            'input_tokens' => $result['input_tokens'] ?? 0,
            'output_tokens' => $result['output_tokens'] ?? 0,
            'cost_time' => $costTime,
        ];
    }

    public static function generate(AiChannel $channel, string $prompt, ?string $systemPrompt = null): array
    {
        $result = self::generateText($channel, $prompt, $systemPrompt);

        $parsed = self::parseResponse($result['content']);
        $parsed['input_tokens'] = $result['input_tokens'] ?? 0;
        $parsed['output_tokens'] = $result['output_tokens'] ?? 0;
        $parsed['cost_time'] = $result['cost_time'] ?? 0;

        return $parsed;
    }

    private static function callApi(AiChannel $channel, array $messages): array
    {
        $type = (string)$channel->type;
        $apiUrl = $channel->getApiUrl();
        $apiKey = (string)$channel->api_key;
        $model = $channel->resolveModelName();
        $maxTokens = (int)$channel->max_tokens;
        $temperature = (float)$channel->temperature;

        switch ($type) {
            case 'deepseek':
            case 'openai':
            case 'qianwen':
                return self::callOpenAICompatible($apiUrl, $apiKey, $model, $messages, $maxTokens, $temperature);

            case 'wenxin':
                return self::callWenxin($apiKey, $model, $apiUrl, $messages, $maxTokens, $temperature);

            default:
                return self::callOpenAICompatible($apiUrl, $apiKey, $model, $messages, $maxTokens, $temperature);
        }
    }

    private static function callOpenAICompatible(string $url, string $apiKey, string $model, array $messages, int $maxTokens, float $temperature): array
    {
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ];

        $postData = [
            'model' => $model,
            'messages' => $messages,
        ];

        if ($maxTokens > 0) {
            $postData['max_tokens'] = $maxTokens;
        }

        if (!self::shouldOmitTemperature($model)) {
            $postData['temperature'] = $temperature;
        }

        $response = self::curlJson($url, $postData, $headers);
        $data = self::decodeJsonResponse($response['body'], 'API');

        // 自动兼容不支持 temperature / max_tokens 的新模型或中转站
        if ($response['http_code'] === 400 || isset($data['error_code'])) {
            $errMsg = (string)($data['error']['message'] ?? $data['message'] ?? '');
            $retryData = $postData;
            $needRetry = false;

            if (array_key_exists('temperature', $retryData) && stripos($errMsg, 'temperature') !== false) {
                unset($retryData['temperature']);
                $needRetry = true;
            }

            if (
                array_key_exists('max_tokens', $retryData)
                && stripos($errMsg, 'max_tokens') !== false
                && stripos($errMsg, 'max_completion_tokens') !== false
            ) {
                $retryData['max_completion_tokens'] = $retryData['max_tokens'];
                unset($retryData['max_tokens']);
                $needRetry = true;
            }

            if ($needRetry) {
                $response = self::curlJson($url, $retryData, $headers);
                $data = self::decodeJsonResponse($response['body'], 'API');
            }
        }

        if ($response['http_code'] !== 200 || isset($data['error_code'])) {
            $errMsg = $data['error']['message'] ?? $data['message'] ?? '未知错误';
            throw new \Exception("API错误 (HTTP {$response['http_code']}): {$errMsg}");
        }

        $content = $data['choices'][0]['message']['content'] ?? '';
        if ($content === '') {
            throw new \Exception('API返回内容为空');
        }

        return [
            'content' => $content,
            'input_tokens' => $data['usage']['prompt_tokens'] ?? 0,
            'output_tokens' => $data['usage']['completion_tokens'] ?? 0,
        ];
    }

    private static function shouldOmitTemperature(string $model): bool
    {
        $m = strtolower(trim($model));
        return (bool)preg_match('/(^|[\/:_ -])(gpt-5|o1|o3|o4)/', $m);
    }

    private static function callWenxin(string $apiKey, string $model, string $apiUrl, array $messages, int $maxTokens, float $temperature): array
    {
        $messages = self::normalizeWenxinMessages($messages);
        $credentials = self::parseWenxinCredentials($apiKey);
        $accessToken = self::resolveWenxinAccessToken($apiKey);
        $data = self::requestWenxin($model, $apiUrl, $accessToken, $messages, $maxTokens, $temperature);

        if (isset($data['error_code']) && (int)$data['error_code'] === 110 && $credentials !== null) {
            self::forgetWenxinCachedToken($credentials['client_id']);
            $accessToken = self::getWenxinToken($credentials['client_id'], $credentials['client_secret'], true);
            $data = self::requestWenxin($model, $apiUrl, $accessToken, $messages, $maxTokens, $temperature);
        }

        if (isset($data['error_code'])) {
            $errMsg = $data['error_msg'] ?? $data['message'] ?? '未知错误';
            throw new \Exception("文心API错误: {$errMsg}");
        }

        $content = $data['result'] ?? '';
        if ($content === '') {
            throw new \Exception('文心API返回内容为空');
        }

        return [
            'content' => $content,
            'input_tokens' => $data['usage']['prompt_tokens'] ?? 0,
            'output_tokens' => $data['usage']['completion_tokens'] ?? 0,
        ];
    }

    private static function normalizeWenxinMessages(array $messages): array
    {
        if (empty($messages)) {
            return [['role' => 'user', 'content' => '你好']];
        }

        $normalized = [];
        $systemParts = [];

        foreach ($messages as $message) {
            $role = (string)($message['role'] ?? 'user');
            $content = trim((string)($message['content'] ?? ''));
            if ($content === '') {
                continue;
            }

            if ($role === 'system') {
                $systemParts[] = $content;
                continue;
            }

            $normalized[] = [
                'role' => in_array($role, ['user', 'assistant'], true) ? $role : 'user',
                'content' => $content,
            ];
        }

        if (empty($normalized)) {
            $normalized[] = ['role' => 'user', 'content' => '你好'];
        }

        if (!empty($systemParts)) {
            $prefix = implode("\n\n", $systemParts);
            $normalized[0]['content'] = $prefix . "\n\n" . $normalized[0]['content'];
        }

        if ($normalized[0]['role'] !== 'user' && $normalized[0]['role'] !== 'assistant') {
            $normalized[0]['role'] = 'user';
        }

        return $normalized;
    }

    private static function resolveWenxinAccessToken(string $apiKey): string
    {
        $apiKey = trim($apiKey);
        if ($apiKey === '') {
            throw new \Exception('文心 API Key 不能为空');
        }

        $credentials = self::parseWenxinCredentials($apiKey);
        if ($credentials !== null) {
            return self::getWenxinToken($credentials['client_id'], $credentials['client_secret']);
        }

        return $apiKey;
    }

    private static function parseWenxinCredentials(string $apiKey): ?array
    {
        $parts = explode(':', trim($apiKey), 2);
        if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
            return [
                'client_id' => $parts[0],
                'client_secret' => $parts[1],
            ];
        }

        return null;
    }

    private static function resolveWenxinUrl(string $model, string $apiUrl, string $accessToken): string
    {
        $apiUrl = trim($apiUrl);
        if ($apiUrl !== '') {
            if (strpos($apiUrl, 'access_token=') !== false) {
                return $apiUrl;
            }

            $separator = strpos($apiUrl, '?') === false ? '?' : '&';
            return $apiUrl . $separator . 'access_token=' . $accessToken;
        }

        $modelMap = [
            'ERNIE-Lite-8K' => 'ernie-lite-8k',
            'ERNIE-Speed-128K' => 'ernie-speed-128k',
            'ERNIE-Bot' => 'completions',
            'ERNIE-Bot-turbo' => 'eb-instant',
            'ERNIE-Bot 4.0' => 'completions_pro',
            'ERNIE-4.0-8K' => 'ernie-4.0-8k',
            'ernie-4.0-8k' => 'ernie-4.0-8k',
            'Llama-2-13b-chat' => 'llama_2_13b',
            'Llama-2-70b-chat' => 'llama_2_70b',
            'ChatGLM2-6B-32K' => 'chatglm2_6b_32k',
        ];

        $endpoint = $modelMap[$model] ?? $modelMap['ernie-4.0-8k'];
        return "https://aip.baidubce.com/rpc/2.0/ai_custom/v1/wenxinworkshop/chat/{$endpoint}?access_token={$accessToken}";
    }

    private static function getWenxinToken(string $clientId, string $clientSecret, bool $forceRefresh = false): string
    {
        $cacheKey = self::buildWenxinTokenCacheKey($clientId);
        if (!$forceRefresh) {
            $cached = self::getRedisCache($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $url = 'https://aip.baidubce.com/oauth/2.0/token';
        $response = self::curlForm($url, [
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ]);

        $data = self::decodeJsonResponse($response['body'], '文心 access_token');
        if ($response['http_code'] !== 200 || empty($data['access_token'])) {
            $errMsg = $data['error_description'] ?? $data['error_msg'] ?? '未知错误';
            throw new \Exception('获取文心 access_token 失败: ' . $errMsg);
        }

        $token = (string)$data['access_token'];
        $expiresIn = max(60, ((int)($data['expires_in'] ?? 0)) - 600);
        self::setRedisCache($cacheKey, $token, $expiresIn);

        return $token;
    }

    private static function requestWenxin(string $model, string $apiUrl, string $accessToken, array $messages, int $maxTokens, float $temperature): array
    {
        $url = self::resolveWenxinUrl($model, $apiUrl, $accessToken);

        $postData = [
            'messages' => $messages,
            'temperature' => $temperature,
            'max_output_tokens' => $maxTokens,
        ];

        $response = self::curlJson($url, $postData, [
            'Content-Type: application/json',
        ]);

        return self::decodeJsonResponse($response['body'], '文心API');
    }

    private static function curlJson(string $url, array $postData, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($postData, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception("请求失败: {$error}");
        }

        return [
            'http_code' => $httpCode,
            'body' => (string)$body,
        ];
    }

    private static function curlForm(string $url, array $postData): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postData),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception("请求失败: {$error}");
        }

        return [
            'http_code' => $httpCode,
            'body' => (string)$body,
        ];
    }

    private static function decodeJsonResponse(string $body, string $label): array
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new \Exception("{$label} 响应解析失败: " . substr($body, 0, 200));
        }

        return $data;
    }

    private static function parseResponse(string $content): array
    {
        $default = [
            'title' => '未命名文章',
            'content' => '',
            'summary' => '',
            'tags' => '',
            'seo_title' => '',
            'seo_keywords' => '',
            'seo_description' => '',
        ];

        $jsonStr = trim($content);
        if (preg_match('/```(?:json)?\s*\n?([\s\S]*?)\n?```/s', $jsonStr, $matches)) {
            $jsonStr = trim($matches[1]);
        } else {
            // 兼容开头写了 ```json 但末尾被截断没闭合的情况
            $jsonStr = preg_replace('/^```(?:json)?\s*\n?/i', '', $jsonStr);
            $jsonStr = preg_replace('/\n?```\s*$/', '', $jsonStr);
            $jsonStr = trim($jsonStr);
        }

        $parsed = json_decode($jsonStr, true);
        if (is_array($parsed)) {
            return self::finalizeParsedArticle($default, $parsed);
        }

        $objectStr = self::extractJsonObject($jsonStr);
        if ($objectStr !== '') {
            $parsed = json_decode($objectStr, true);
            if (is_array($parsed)) {
                return self::finalizeParsedArticle($default, $parsed);
            }
        }

        $recovered = self::recoverJsonFields($jsonStr);
        if ($recovered !== [] && !empty($recovered['content'])) {
            return self::finalizeParsedArticle($default, $recovered);
        }

        if (preg_match('/"title"\s*:\s*"([^"]+)"/', $content, $matches)) {
            $default['title'] = self::decodeJsonStringFragment($matches[1]);
        }

        $fallbackBody = self::normalizeBodyContent($jsonStr);
        $default['content'] = self::ensureHtmlContent($fallbackBody);
        $default['summary'] = mb_substr(trim(strip_tags($default['content'])), 0, 160);

        return $default;
    }

    private static function finalizeParsedArticle(array $default, array $parsed): array
    {
        $merged = array_merge($default, $parsed);

        if (isset($merged['tags']) && is_array($merged['tags'])) {
            $merged['tags'] = implode(',', array_filter(array_map('trim', $merged['tags'])));
        }

        foreach (['title', 'summary', 'tags', 'seo_title', 'seo_keywords', 'seo_description'] as $key) {
            if (isset($merged[$key]) && is_string($merged[$key])) {
                $merged[$key] = trim(str_replace(['\\n', '\\r'], ' ', $merged[$key]));
            }
        }

        $body = self::normalizeBodyContent((string)($merged['content'] ?? ''));
        $merged['content'] = self::ensureHtmlContent($body);

        if (trim((string)$merged['summary']) === '' && $merged['content'] !== '') {
            $merged['summary'] = mb_substr(trim(strip_tags($merged['content'])), 0, 160);
        }
        if (trim((string)$merged['seo_title']) === '' && trim((string)$merged['title']) !== '') {
            $merged['seo_title'] = $merged['title'];
        }
        if (trim((string)$merged['seo_description']) === '' && trim((string)$merged['summary']) !== '') {
            $merged['seo_description'] = $merged['summary'];
        }

        return $merged;
    }

    private static function normalizeBodyContent(string $body): string
    {
        $body = trim($body);
        if ($body === '') {
            return '';
        }

        // 还原字面量 \n / \r\n / \t（避免文章正文里直接渲染出 "\n" 字符）
        $body = str_replace(["\\r\\n", "\\n", "\\r", "\\t"], ["\n", "\n", '', '    '], $body);
        $body = str_replace(['\\"', "\\'"], ['"', "'"], $body);
        $body = preg_replace('/\r\n|\r/', "\n", $body);

        return trim($body);
    }

    private static function ensureHtmlContent(string $body): string
    {
        if ($body === '') {
            return '';
        }

        // 如果已经是结构化 HTML，直接清理多余的纯文本换行并返回
        if (preg_match('/<(p|h[1-6]|div|section|article|ul|ol|pre|table)\b/i', $body)) {
            return $body;
        }

        return self::markdownToHtml($body);
    }

    private static function markdownToHtml(string $md): string
    {
        $md = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $md);
        $md = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $md);
        $md = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $md);
        $md = preg_replace('/```(\w*)\n(.*?)```/s', '<pre><code class="language-$1">$2</code></pre>', $md);
        $md = preg_replace('/`([^`]+)`/', '<code>$1</code>', $md);
        $md = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $md);
        $md = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $md);
        $md = preg_replace('/^\- (.+)$/m', '<li>$1</li>', $md);
        $md = preg_replace('/\n{2,}/', '</p><p>', $md);
        $md = '<p>' . $md . '</p>';
        return str_replace(['<p></p>', '<p><h', '</h1></p>', '</h2></p>', '</h3></p>'], ['', '<h', '</h1>', '</h2>', '</h3>'], $md);
    }

    private static function extractJsonObject(string $content): string
    {
        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        if ($start === false || $end === false || $end <= $start) {
            return '';
        }

        return trim(substr($content, $start, $end - $start + 1));
    }

    private static function recoverJsonFields(string $content): array
    {
        $fields = [];

        foreach (['title', 'summary', 'tags', 'seo_title', 'seo_keywords', 'seo_description'] as $field) {
            $value = self::extractJsonStringField($content, $field);
            if ($value !== null) {
                $fields[$field] = $value;
            }
        }

        $body = self::extractContentField($content);
        if ($body !== null) {
            $fields['content'] = $body;
        }

        return $fields;
    }

    private static function extractJsonStringField(string $content, string $field): ?string
    {
        $pattern = '/"' . preg_quote($field, '/') . '"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/su';
        if (!preg_match($pattern, $content, $matches)) {
            return null;
        }

        return self::decodeJsonStringFragment($matches[1]);
    }

    private static function extractContentField(string $content): ?string
    {
        if (preg_match('/"content"\s*:\s*"([\s\S]*?)"\s*,\s*"[a-zA-Z0-9_]+"\s*:/u', $content, $matches)) {
            return self::decodeJsonStringFragment($matches[1]);
        }

        if (preg_match('/"content"\s*:\s*"([\s\S]*?)"\s*}\s*$/u', $content, $matches)) {
            return self::decodeJsonStringFragment($matches[1]);
        }

        // 兼容输出被 max_tokens 截断导致 JSON 末尾未闭合的情况，避免原始 JSON 壳子漏进正文
        if (preg_match('/"content"\s*:\s*"([\s\S]+)$/u', $content, $matches)) {
            $raw = rtrim($matches[1]);
            $raw = preg_replace('/["}\s,]+$/', '', $raw);
            if ($raw !== '') {
                return self::decodeJsonStringFragment($raw);
            }
        }

        return null;
    }

    private static function decodeJsonStringFragment(string $value): string
    {
        $decoded = json_decode('"' . $value . '"', true);
        if (is_string($decoded)) {
            return $decoded;
        }

        // 安全还原常见 JSON 转义与 \uXXXX，避免 stripcslashes 破坏 UTF-8 中文
        $value = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($m) {
            return mb_convert_encoding(pack('H*', $m[1]), 'UTF-8', 'UCS-2BE');
        }, $value);

        return strtr($value, [
            '\\r\\n' => "\n",
            '\\n' => "\n",
            '\\r' => '',
            '\\t' => "\t",
            '\\"' => '"',
            '\\/' => '/',
            '\\\\' => '\\',
        ]);
    }

    private static function buildWenxinTokenCacheKey(string $clientId): string
    {
        return 'ai:wenxin:token:' . md5($clientId);
    }

    private static function forgetWenxinCachedToken(string $clientId): void
    {
        try {
            Cache::store('redis')->delete(self::buildWenxinTokenCacheKey($clientId));
        } catch (\Throwable $e) {
        }
    }

    private static function getRedisCache(string $key)
    {
        try {
            return Cache::store('redis')->get($key);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function setRedisCache(string $key, string $value, int $ttl): void
    {
        try {
            Cache::store('redis')->set($key, $value, $ttl);
        } catch (\Throwable $e) {
        }
    }
}
