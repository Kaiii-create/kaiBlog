<?php
use think\facade\Route;

Route::post('auth/login', 'Auth/login')->middleware(\app\admin\middleware\OperationLogger::class);

Route::group('', function () {
    Route::get('auth/profile', 'Auth/profile');
    Route::get('dashboard', 'Dashboard/index');

    Route::resource('admins', 'AdminController');

    Route::put('roles/:id/permissions', 'RoleController/assignPermissions');
    Route::resource('roles', 'RoleController');
    Route::resource('permissions', 'PermissionController');

    Route::resource('categories', 'CategoryController');

    Route::delete('articles/batch', 'ArticleController/batchDelete');
    Route::get('articles/:id/unlock-logs', 'ArticleController/unlockLogs');
    Route::resource('articles', 'ArticleController');

    Route::resource('tags', 'TagController');
    Route::resource('friend-links', 'FriendLinkController');
    Route::resource('ad-slots', 'AdSlotController');
    Route::resource('ads', 'AdController');

    Route::get('tutorials/:id/unlock-logs', 'TutorialController/unlockLogs');
    Route::resource('tutorials', 'TutorialController');

    Route::put('chapters/sort', 'ChapterController/sort');
    Route::resource('chapters', 'ChapterController');

    Route::put('comments/:id/audit', 'CommentController/audit');
    Route::get('comments', 'CommentController/index');
    Route::delete('comments/:id', 'CommentController/delete');

    Route::put('users/:id/points', 'UserController/points');
    Route::get('users/:id/points-logs', 'UserController/pointsLogs');
    Route::put('users/:id/status', 'UserController/status');
    Route::get('users', 'UserController/index');
    Route::get('users/:id', 'UserController/read');

    Route::get('upload', 'UploadController/index');
    Route::post('upload', 'UploadController/upload');
    Route::delete('upload/:id', 'UploadController/delete');

    Route::post('config/test-cos', 'ConfigController/testCos');
    Route::get('config', 'ConfigController/index');
    Route::put('config', 'ConfigController/update');
    Route::post('config', 'ConfigController/save');
    Route::delete('config/:id', 'ConfigController/delete');

    Route::put('configGroups/sort', 'ConfigController/groupSort');
    Route::get('configGroups/:id', 'ConfigController/groupRead');
    Route::get('configGroups', 'ConfigController/groupIndex');
    Route::post('configGroups', 'ConfigController/groupSave');
    Route::put('configGroups/:id', 'ConfigController/groupUpdate');
    Route::delete('configGroups/:id', 'ConfigController/groupDelete');

    Route::get('messages/unread-count', 'MessageController/unreadCount');
    Route::put('messages/read-all', 'MessageController/markAllRead');
    Route::put('messages/:id/read', 'MessageController/markRead');
    Route::get('messages', 'MessageController/index');
    Route::delete('messages/:id', 'MessageController/delete');

    Route::get('system-logs', 'SystemLogController/index');

    Route::resource('redirects', 'RedirectController');

    Route::get('crawlers/stats', 'CrawlerController/stats');
    Route::get('crawlers/bot-types', 'CrawlerController/botTypes');
    Route::delete('crawlers/cleanup', 'CrawlerController/cleanup');
    Route::get('crawlers', 'CrawlerController/index');

    Route::post('ai-channels/:id/test', 'AiChannelController/test');
    Route::resource('ai-channels', 'AiChannelController');
    Route::resource('ai-templates', 'AiTemplateController');
    Route::resource('ai-topic-pools', 'AiTopicPoolController');
    Route::post('ai-schedules/:id/plan', 'AiScheduleController/plan');
    Route::get('ai-schedules/:id/slots', 'AiScheduleController/slots');
    Route::resource('ai-schedules', 'AiScheduleController');

    Route::post('ai-keywords/batch-generate', 'AiKeywordController/batchGenerate');
    Route::post('ai-keywords/:id/generate', 'AiKeywordController/generate');
    Route::resource('ai-keywords', 'AiKeywordController');

    Route::get('ai-tasks/stats', 'AiTaskController/stats');
    Route::post('ai-tasks/consume', 'AiTaskController/consume');
    Route::post('ai-tasks/batch-publish', 'AiTaskController/batchPublish');
    Route::delete('ai-tasks/cleanup', 'AiTaskController/cleanup');
    Route::post('ai-tasks/:id/run', 'AiTaskController/run');
    Route::post('ai-tasks/:id/publish', 'AiTaskController/publish');
    Route::resource('ai-tasks', 'AiTaskController');

    Route::get('ai-logs/stats', 'AiLogController/stats');
    Route::get('ai-logs', 'AiLogController/index');
})->middleware([\app\admin\middleware\AdminAuth::class, \app\admin\middleware\OperationLogger::class]);
