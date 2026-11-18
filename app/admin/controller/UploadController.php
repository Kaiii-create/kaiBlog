<?php
namespace app\admin\controller;

use app\BaseController;
use app\common\trait_\ApiResponse;
use app\common\model\UploadFile;

class UploadController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $page = $this->request->get('page', 1);
        $pageSize = $this->request->get('page_size', $this->request->get('pageSize', 20));
        $keyword = trim((string)$this->request->get('keyword', ''));
        $type = trim((string)$this->request->get('type', ''));

        $query = UploadFile::order('id', 'desc');

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->whereLike('original_name', "%{$keyword}%")
                  ->whereOrLike('file_name', "%{$keyword}%")
                  ->whereOrLike('mime_type', "%{$keyword}%")
                  ->whereOrLike('extension', "%{$keyword}%");
            });
        }

        if ($type !== '') {
            switch ($type) {
                case 'image':
                    $query->where(function ($q) {
                        $q->whereLike('mime_type', 'image/%')
                          ->whereOr(function ($or) {
                              $or->where('extension', 'in', ['ico', 'svg', 'bmp', 'avif']);
                          });
                    });
                    break;
                case 'video':
                    $query->whereLike('mime_type', 'video/%');
                    break;
                case 'audio':
                    $query->whereLike('mime_type', 'audio/%');
                    break;
                case 'document':
                    $query->where(function ($q) {
                        $q->whereLike('mime_type', 'text/%')
                          ->whereOrLike('mime_type', '%pdf%')
                          ->whereOrLike('mime_type', '%word%')
                          ->whereOrLike('mime_type', '%excel%')
                          ->whereOrLike('mime_type', '%sheet%');
                    });
                    break;
                case 'archive':
                    $query->where(function ($q) {
                        $q->whereIn('extension', ['zip', 'rar', '7z'])
                          ->whereOrLike('mime_type', '%zip%')
                          ->whereOrLike('mime_type', '%rar%');
                    });
                    break;
                case 'other':
                    $query->where(function ($q) {
                        $q->whereNotLike('mime_type', 'image/%')
                          ->whereNotLike('mime_type', 'video/%')
                          ->whereNotLike('mime_type', 'audio/%')
                          ->whereNotLike('mime_type', 'text/%')
                          ->whereNotIn('extension', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'rar', '7z']);
                    });
                    break;
            }
        }

        return $this->paginate($query, $page, $pageSize);
    }

    /**
     * 上传文件（管理员）
     * POST /api/admin/upload
     */
    public function upload()
    {
        $file = $this->request->file('file');
        if (!$file) return $this->error('请选择文件');

        $allowExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp', 'avif', 'pdf', 'doc', 'docx', 'zip', 'rar', 'mp4', 'mp3'];
        $ext = strtolower($file->getOriginalExtension());
        if (!in_array($ext, $allowExt)) {
            return $this->error('不支持的文件类型: ' . $ext);
        }

        $originalName = $file->getOriginalName();
        $originalMime = $file->getOriginalMime();
        $fileSize = $file->getSize();

        try {
            $savePath = app()->getRootPath() . 'public/uploads/' . date('Ym') . '/';
            if (!is_dir($savePath)) {
                mkdir($savePath, 0755, true);
            }

            $saveName = date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $file->move($savePath, $saveName);

            $fileUrl = '/uploads/' . date('Ym') . '/' . $saveName;

            $record = UploadFile::create([
                'admin_id' => $this->request->admin_id,
                'original_name' => $originalName,
                'file_name' => $saveName,
                'file_path' => date('Ym') . '/' . $saveName,
                'file_url' => $fileUrl,
                'file_size' => $fileSize,
                'mime_type' => $originalMime,
                'extension' => $ext,
                'storage' => 'local',
            ]);

            return $this->success($record, '上传成功');
        } catch (\Exception $e) {
            return $this->error('上传失败：' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        $file = UploadFile::find($id);
        if (!$file) return $this->error('文件不存在', 404);

        $fullPath = app()->getRootPath() . 'public/uploads/' . $file->file_path;
        if (file_exists($fullPath)) unlink($fullPath);

        $file->delete();
        return $this->success(null, '删除成功');
    }
}
