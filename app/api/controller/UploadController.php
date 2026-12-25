<?php
namespace app\api\controller;

use app\BaseController;
use app\common\model\UploadFile;
use app\common\service\StorageService;
use app\common\trait_\ApiResponse;

class UploadController extends BaseController
{
    use ApiResponse;

    /**
     * 文件上传（需要用户登录）
     * POST /api/user/upload
     */
    public function upload()
    {
        $file = $this->request->file('file');
        if (!$file) {
            return $this->error('请选择文件');
        }

        $allowExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp', 'avif', 'pdf', 'doc', 'docx', 'zip', 'rar'];
        $ext = strtolower($file->getOriginalExtension());
        if (!in_array($ext, $allowExt, true)) {
            return $this->error('不支持的文件类型: ' . $ext);
        }

        $originalName = $file->getOriginalName();
        $originalMime = $file->getOriginalMime();
        $fileSize = $file->getSize();

        $maxSize = 10 * 1024 * 1024;
        if ($fileSize > $maxSize) {
            return $this->error('文件大小不能超过10MB');
        }

        try {
            $stored = StorageService::uploadUploadedFile($file, $ext, (string)$originalMime);

            $record = UploadFile::create([
                'user_id' => $this->request->user_id ?? null,
                'original_name' => $originalName,
                'file_name' => $stored['file_name'],
                'file_path' => $stored['file_path'],
                'file_url' => $stored['file_url'],
                'file_size' => $fileSize,
                'mime_type' => $originalMime,
                'extension' => $ext,
                'storage' => $stored['storage'],
            ]);

            return $this->success($record, '上传成功');
        } catch (\Throwable $e) {
            return $this->error('上传失败: ' . $e->getMessage());
        }
    }
}
