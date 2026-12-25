<?php
namespace app\common\service;

use app\common\model\SystemConfig;

class StorageService
{
    public static function getConfig(): array
    {
        $configs = SystemConfig::getConfigs([
            'storage_driver',
            'cos_secret_id',
            'cos_secret_key',
            'cos_region',
            'cos_bucket',
            'cos_domain',
            'cos_prefix',
        ]);

        return [
            'driver' => strtolower(trim((string)($configs['storage_driver'] ?? 'local'))) ?: 'local',
            'secret_id' => trim((string)($configs['cos_secret_id'] ?? '')),
            'secret_key' => trim((string)($configs['cos_secret_key'] ?? '')),
            'region' => trim((string)($configs['cos_region'] ?? '')),
            'bucket' => trim((string)($configs['cos_bucket'] ?? '')),
            'domain' => trim((string)($configs['cos_domain'] ?? '')),
            'prefix' => trim((string)($configs['cos_prefix'] ?? 'uploads'), '/'),
        ];
    }

    public static function isCosActive(?array $config = null): bool
    {
        $cfg = $config ?? self::getConfig();
        return ($cfg['driver'] ?? 'local') === 'cos'
            && ($cfg['secret_id'] ?? '') !== ''
            && ($cfg['secret_key'] ?? '') !== ''
            && ($cfg['region'] ?? '') !== ''
            && ($cfg['bucket'] ?? '') !== '';
    }

    public static function uploadUploadedFile($file, string $ext, string $mimeType = '', ?string $subDir = null): array
    {
        $cfg = self::getConfig();
        $dateDir = $subDir !== null ? trim($subDir, '/') : date('Ym');
        $saveName = date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $relativePath = ($dateDir !== '' ? $dateDir . '/' : '') . $saveName;

        if (($cfg['driver'] ?? 'local') === 'cos') {
            $client = new CosClient($cfg);
            $objectKey = self::joinPrefix($cfg['prefix'] ?? '', $relativePath);
            $tmpPath = $file->getRealPath();
            if (!$tmpPath || !is_file($tmpPath)) {
                $tmpPath = $file->getPathname();
            }

            $fileUrl = $client->putFile($objectKey, $tmpPath, $mimeType);

            return [
                'storage' => 'cos',
                'file_name' => $saveName,
                'file_path' => $objectKey,
                'file_url' => $fileUrl,
            ];
        }

        $savePath = app()->getRootPath() . 'public/uploads/' . ($dateDir !== '' ? $dateDir . '/' : '');
        if (!is_dir($savePath)) {
            mkdir($savePath, 0755, true);
        }

        $file->move($savePath, $saveName);

        return [
            'storage' => 'local',
            'file_name' => $saveName,
            'file_path' => $relativePath,
            'file_url' => '/uploads/' . $relativePath,
        ];
    }

    public static function uploadLocalFileToCos(string $localPath, string $relativeKey, string $mimeType = ''): array
    {
        $cfg = self::getConfig();
        $client = new CosClient($cfg);
        $objectKey = self::joinPrefix($cfg['prefix'] ?? '', ltrim($relativeKey, '/'));
        $fileUrl = $client->putFile($objectKey, $localPath, $mimeType);

        return [
            'storage' => 'cos',
            'file_path' => $objectKey,
            'file_url' => $fileUrl,
        ];
    }

    public static function delete(string $storage, string $filePath): void
    {
        if ($filePath === '') {
            return;
        }

        if ($storage === 'cos') {
            try {
                $cfg = self::getConfig();
                if ($cfg['secret_id'] !== '' && $cfg['secret_key'] !== '' && $cfg['region'] !== '' && $cfg['bucket'] !== '') {
                    $client = new CosClient($cfg);
                    $client->deleteObject($filePath);
                }
            } catch (\Throwable $e) {
                // COS 删除失败不阻断数据库记录清理
            }
            return;
        }

        $fullPath = app()->getRootPath() . 'public/uploads/' . ltrim($filePath, '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public static function testCosConnection(array $overrides = []): array
    {
        $saved = self::getConfig();

        $merged = [
            'secret_id' => self::resolveSecret($overrides['cos_secret_id'] ?? $overrides['secret_id'] ?? null, $saved['secret_id']),
            'secret_key' => self::resolveSecret($overrides['cos_secret_key'] ?? $overrides['secret_key'] ?? null, $saved['secret_key']),
            'region' => trim((string)($overrides['cos_region'] ?? $overrides['region'] ?? $saved['region'])),
            'bucket' => trim((string)($overrides['cos_bucket'] ?? $overrides['bucket'] ?? $saved['bucket'])),
            'domain' => trim((string)($overrides['cos_domain'] ?? $overrides['domain'] ?? $saved['domain'])),
            'prefix' => trim((string)($overrides['cos_prefix'] ?? $overrides['prefix'] ?? $saved['prefix']), '/'),
        ];

        $client = new CosClient($merged);
        $result = $client->headBucket();
        $result['sample_base_url'] = rtrim($client->buildPublicUrl(''), '/');

        return $result;
    }

    private static function resolveSecret($incoming, string $saved): string
    {
        $val = trim((string)($incoming ?? ''));
        if ($val === '' || $val === SystemConfig::MASKED_VALUE) {
            return $saved;
        }
        return $val;
    }

    private static function joinPrefix(string $prefix, string $relativePath): string
    {
        $prefix = trim($prefix, '/');
        $relativePath = ltrim($relativePath, '/');
        if ($prefix === '') {
            return $relativePath;
        }
        return $prefix . '/' . $relativePath;
    }
}
