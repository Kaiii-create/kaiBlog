<?php
use think\facade\Route;

Route::post('auth/register', 'Auth/register');
Route::post('auth/login', 'Auth/login');
Route::post('auth/email-code', 'Auth/sendEmailCode');
Route::post('auth/email-login', 'Auth/emailLogin');
Route::post('auth/reset-password', 'Auth/resetPassword');
Route::post('auth/bind-mobile', 'Auth/bindMobile');

Route::get('captcha', 'CaptchaController/index');
Route::get('home', 'HomeController/index');

Route::get('wx/event', 'WxController/event');
Route::post('wx/event', 'WxController/event');
Route::get('wx/config', 'WxController/config');
Route::get('wx/publish-menu', 'WxController/publishMenu');
Route::get('auth/wx-login', 'WxController/wxLogin');
Route::get('auth/wx-check', 'WxController/wxCheck');

Route::get('articles/:id', 'ArticleController/read');
Route::get('articles', 'ArticleController/index');

Route::get('categories/:id', 'CategoryController/read');
Route::get('categories', 'CategoryController/index');

Route::get('tutorials/:id/chapters', 'TutorialController/chapters');
Route::get('tutorials/:id', 'TutorialController/read');
Route::get('tutorials', 'TutorialController/index');
Route::get('chapters/:id', 'TutorialController/chapterRead');

Route::get('comments', 'CommentController/index');
Route::get('friend-links', 'FriendLinkController/index');
Route::get('ads', 'AdController/index');

Route::get('sitemap.xml', 'SeoController/sitemap');
Route::get('robots.txt', 'SeoController/robots');
Route::get('seo/render', 'SeoController/render');
Route::get('seo/:type/:id', 'SeoController/info');
Route::get('seo/:type', 'SeoController/info');

Route::get('config', 'ConfigController/index');

Route::group('user', function () {
    Route::get('profile', 'Auth/profile');
    Route::put('profile', 'Auth/updateProfile');
    Route::put('password', 'Auth/changePassword');
    Route::get('comments', 'Auth/myComments');
    Route::get('login-logs', 'Auth/loginLogs');
    Route::get('browse-history', 'Auth/browseHistory');
    Route::get('points-logs', 'Auth/pointsLogs');
    Route::get('points-summary', 'Auth/pointsSummary');
    Route::get('signin-logs', 'Auth/signinLogs');
    Route::post('signin', 'Auth/signin');
    Route::get('unlocked-articles', 'Auth/unlockedArticles');
    Route::get('unlocked-tutorials', 'Auth/unlockedTutorials');

    Route::post('articles/:id/like', 'ArticleController/like');
    Route::post('articles/:id/favorite', 'ArticleController/favorite');
    Route::post('articles/:id/unlock', 'ArticleController/unlock');
    Route::post('tutorials/:id/unlock', 'TutorialController/unlock');
    Route::get('favorites', 'ArticleController/favorites');

    Route::post('comments', 'CommentController/save');
    Route::post('upload', 'UploadController/upload');

    Route::get('messages/unread-count', 'MessageController/unreadCount');
    Route::put('messages/read-all', 'MessageController/markAllRead');
    Route::put('messages/:id/read', 'MessageController/markRead');
    Route::get('messages', 'MessageController/index');
    Route::delete('messages/:id', 'MessageController/delete');
})->middleware(\app\api\middleware\ApiAuth::class);
