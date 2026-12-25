<?php
namespace app\common\service;

class CosClient
{
    private $secretId;
    private $secretKey;
    private $region;
    private $bucket;
    private $domain;
    private $timeout;

    public function __construct(array $config)
    {
        $this->secretId = trim((string)($config['secret_id'] ?? ''));
        $this->secretKey = trim((string)($config['secret_key'] ?? ''));
        $this->region = trim((string)($config['region'] ?? ''));
        $this->bucket = trim((string)($config['bucket'] ?? ''));
        $this->domain = trim((string)($config['domain'] ?? ''));
        $this->timeout = max(5, (int)($config['timeout'] ?? 30));

        if ($this->secretId === '' || $this->secretKey === '' || $this->region === '' || $this->bucket === '') {
            throw new \RuntimeException('COS 配置不完整，请填写 SecretId、SecretKey、Region 和 Bucket');
        }
    }

    public function getHost(): string
    {
        return sprintf('%s.cos.%s.myqcloud.com', $this->bucket, $this->region);
    }

    public function buildPublicUrl(string $objectKey): string
    {
        $key = ltrim($objectKey, '/');
        $encodedPath = $this->encodePath($key);

        if ($this->domain !== '') {
            $base = rtrim($this->domain, '/');
            if (!preg_match('#^https?://#i', $base)) {
                $base = 'https://' . $base;
            }
            return $base . '/' . $encodedPath;
        }

        return 'https://' . $this->getHost() . '/' . $encodedPath;
    }

    public function headBucket(): array
    {
        $response = $this->request('HEAD', '/');
        $status = $response['status'];

        if ($status >= 200 && $status < 300) {
            return [
                'ok' => true,
                'status' => $status,
                'host' => $this->getHost(),
                'message' => 'COS 存储桶连接成功',
            ];
        }

        throw new \RuntimeException($this->formatErrorMessage($status, $response['body']));
    }

    public function putObject(string $objectKey, string $content, string $contentType = 'application/octet-stream'): string
    {
        $uriPath = '/' . ltrim($objectKey, '/');
        $headers = [
            'Content-Type' => $contentType !== '' ? $contentType : 'application/octet-stream',
        ];

        $response = $this->request('PUT', $uriPath, $content, $headers);
        $status = $response['status'];

        if ($status >= 200 && $status < 300) {
            return $this->buildPublicUrl($objectKey);
        }

        throw new \RuntimeException($this->formatErrorMessage($status, $response['body']));
    }

    public function putFile(string $objectKey, string $localFilePath, string $contentType = ''): string
    {
        if (!is_file($localFilePath) || !is_readable($localFilePath)) {
            throw new \RuntimeException('本地文件不存在或不可读：' . $localFilePath);
        }

        $content = file_get_contents($localFilePath);
        if ($content === false) {
            throw new \RuntimeException('读取本地文件失败：' . $localFilePath);
        }

        if ($contentType === '') {
            $contentType = self::guessMimeType($localFilePath);
        }

        return $this->putObject($objectKey, $content, $contentType);
    }

    public function deleteObject(string $objectKey): bool
    {
        $uriPath = '/' . ltrim($objectKey, '/');
        $response = $this->request('DELETE', $uriPath);
        $status = $response['status'];

        if ($status >= 200 && $status < 300 || $status === 404) {
            return true;
        }

        throw new \RuntimeException($this->formatErrorMessage($status, $response['body']));
    }

    private function request(string $method, string $uriPath, ?string $body = null, array $extraHeaders = []): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('服务器未启用 PHP cURL 扩展，无法连接 COS');
        }

        $method = strtoupper($method);
        $host = $this->getHost();
        $cleanPath = '/' . ltrim($uriPath, '/');
        $encodedPath = '/' . $this->encodePath(ltrim($cleanPath, '/'));
        $url = 'https://' . $host . ($encodedPath === '/' ? '/' : $encodedPath);

        $authorization = $this->buildAuthorization($method, $cleanPath, ['host' => $host]);

        $curlHeaders = [
            'Host: ' . $host,
            'Authorization: ' . $authorization,
            'Expect:',
        ];

        foreach ($extraHeaders as $name => $value) {
            $curlHeaders[] = $name . ': ' . $value;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(10, $this->timeout));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);

        if ($method === 'HEAD') {
            curl_setopt($ch, CURLOPT_NOBODY, true);
        }

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $hasCaBundle = (bool)ini_get('curl.cainfo') || (bool)ini_get('openssl.cafile');
        if (DIRECTORY_SEPARATOR === '\\' && !$hasCaBundle) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        } else {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        }

        $responseBody = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new \RuntimeException('COS 网络请求失败：' . $error);
        }

        return [
            'status' => $status,
            'body' => is_string($responseBody) ? $responseBody : '',
        ];
    }

    private function buildAuthorization(string $method, string $uriPath, array $headers = [], array $queryParams = []): string
    {
        $now = time();
        $signTime = ($now - 60) . ';' . ($now + 600);
        $signKey = hash_hmac('sha1', $signTime, $this->secretKey);

        $normalizedHeaders = [];
        foreach ($headers as $k => $v) {
            $normalizedHeaders[strtolower(trim((string)$k))] = trim((string)$v);
        }
        ksort($normalizedHeaders);

        $headerListParts = [];
        $httpHeadersParts = [];
        foreach ($normalizedHeaders as $k => $v) {
            $headerListParts[] = $k;
            $httpHeadersParts[] = rawurlencode($k) . '=' . rawurlencode($v);
        }

        $normalizedParams = [];
        foreach ($queryParams as $k => $v) {
            $normalizedParams[strtolower((string)$k)] = (string)$v;
        }
        ksort($normalizedParams);

        $paramListParts = [];
        $httpParamsParts = [];
        foreach ($normalizedParams as $k => $v) {
            $paramListParts[] = $k;
            $httpParamsParts[] = rawurlencode($k) . '=' . rawurlencode($v);
        }

        $headerList = implode(';', $headerListParts);
        $httpHeaders = implode('&', $httpHeadersParts);
        $urlParamList = implode(';', $paramListParts);
        $httpParams = implode('&', $httpParamsParts);

        $httpString = strtolower($method) . "\n" . $uriPath . "\n" . $httpParams . "\n" . $httpHeaders . "\n";
        $stringToSign = "sha1\n" . $signTime . "\n" . sha1($httpString) . "\n";
        $signature = hash_hmac('sha1', $stringToSign, $signKey);

        return sprintf(
            'q-sign-algorithm=sha1&q-ak=%s&q-sign-time=%s&q-key-time=%s&q-header-list=%s&q-url-param-list=%s&q-signature=%s',
            $this->secretId,
            $signTime,
            $signTime,
            $headerList,
            $urlParamList,
            $signature
        );
    }

    private function encodePath(string $path): string
    {
        if ($path === '') {
            return '';
        }

        $segments = explode('/', $path);
        return implode('/', array_map('rawurlencode', $segments));
    }

    private function formatErrorMessage(int $status, string $body): string
    {
        $code = '';
        $message = '';

        if ($body !== '' && preg_match('/<Code>(.*?)<\/Code>/s', $body, $m)) {
            $code = trim($m[1]);
        }
        if ($body !== '' && preg_match('/<Message>(.*?)<\/Message>/s', $body, $m)) {
            $message = trim($m[1]);
        }

        if ($code !== '' || $message !== '') {
            return sprintf('COS 请求失败 (HTTP %d): %s %s', $status, $code, $message);
        }

        if ($status === 403) {
            return 'COS 鉴权失败 (HTTP 403)，请检查 SecretId、SecretKey 及存储桶权限';
        }
        if ($status === 404) {
            return 'COS 存储桶或路径不存在 (HTTP 404)，请检查 Bucket 名称（需含 AppId）和 Region';
        }

        return sprintf('COS 请求失败 (HTTP %d)', $status);
    }

    public static function guessMimeType(string $filePath): string
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $map = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'bmp' => 'image/bmp',
            'avif' => 'image/avif',
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            'mp4' => 'video/mp4',
            'mp3' => 'audio/mpeg',
        ];
        if (isset($map[$ext])) {
            return $map[$ext];
        }

        if (function_exists('mime_content_type') && is_file($filePath)) {
            $detected = @mime_content_type($filePath);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        return 'application/octet-stream';
    }
}
