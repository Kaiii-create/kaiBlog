<?php
namespace app\common\model;

use think\Model;

class ArticleUnlockLog extends Model
{
    protected $table = 'article_unlock_logs';

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }
}
