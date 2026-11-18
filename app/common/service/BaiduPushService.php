<?php
namespace app\common\service;

use app\common\model\Article;
use app\common\model\SystemConfig;
use app\common\model\Tutorial;
use app\common\model\TutorialChapter;

class BaiduPushService
{
    public static function submitPendingUrls(int $limit = 200): array
    {
        $submitUrl = self::resolveSubmitUrl();
        if ($submitUrl === '') {
            return [
                'enabled' => false,
                'pending' => 0,
                'submitted' => 0,
                'message' => 'baidu submit url is empty',
                'batches' => [],
            ];
        }

        $pendingItems = self::collectPendingItems($limit);
        $pendingCount = count($pendingItems);
        if (empty($pendingItems)) {
            return [
                'enabled' => true,
                'pending' => 0,
                'submitted' => 0,
                'message' => 'no pending urls',
                'batches' => [],
            ];
        }

        $batches = [];
        $submitted = 0;
        foreach (array_chunk($pendingItems, 100) as $chunk) {
            $urls = array_column($chunk, 'url');
            $response = self::postUrls($submitUrl, $urls);
            $batches[] = $response;

            if (($response['ok'] ?? false) !== true) {
                continue;
            }

            self::markItemsSubmitted($chunk);
            $submitted += count($chunk);
        }

        return [
            'enabled' => true,
            'pending' => $pendingCount,
            'submitted' => $submitted,
            'message' => $submitted > 0 ? 'submitted' : self::resolveFailureMessage($batches),
            'batches' => $batches,
        ];
    }

    public static function resetArticle(int $id): void
    {
        if ($id > 0) {
            Article::where('id', $id)->update(['baidu_push_at' => null]);
        }
    }

    public static function resetTutorial(int $id): void
    {
        if ($id > 0) {
            Tutorial::where('id', $id)->update(['baidu_push_at' => null]);
        }
    }

    public static function resetChapter(int $id): void
    {
        if ($id > 0) {
            TutorialChapter::where('id', $id)->update(['baidu_push_at' => null]);
        }
    }

    private static function resolveSubmitUrl(): string
    {
        $submitUrl = trim((string)SystemConfig::getConfig('seo_baidu_submit_url', ''));
        if ($submitUrl !== '') {
            return $submitUrl;
        }

        $token = trim((string)SystemConfig::getConfig('seo_baidu_token', ''));
        $siteUrl = rtrim(trim((string)SystemConfig::getConfig('seo_site_url', '')), '/');
        if ($token === '' || $siteUrl === '') {
            return '';
        }

        return 'http://data.zz.baidu.com/urls?site=' . $siteUrl . '&token=' . $token;
    }

    private static function collectPendingItems(int $limit): array
    {
        $siteUrl = rtrim(trim((string)SystemConfig::getConfig('seo_site_url', '')), '/');
        $items = [];

        $articles = Article::where('status', 1)
            ->whereNull('baidu_push_at')
            ->order('updated_at', 'desc')
            ->limit($limit)
            ->select();
        foreach ($articles as $article) {
            $items[] = [
                'type' => 'article',
                'id' => (int)$article->id,
                'url' => $siteUrl . '/articles/' . $article->id,
            ];
        }

        if (count($items) < $limit) {
            $remaining = $limit - count($items);
            $tutorials = Tutorial::where('status', 1)
                ->whereNull('baidu_push_at')
                ->order('updated_at', 'desc')
                ->limit($remaining)
                ->select();
            foreach ($tutorials as $tutorial) {
                $items[] = [
                    'type' => 'tutorial',
                    'id' => (int)$tutorial->id,
                    'url' => $siteUrl . '/tutorials/' . $tutorial->id,
                ];
            }
        }

        if (count($items) < $limit) {
            $remaining = $limit - count($items);
            $chapters = TutorialChapter::where('status', 1)
                ->whereNull('baidu_push_at')
                ->order('updated_at', 'desc')
                ->limit($remaining)
                ->select();
            foreach ($chapters as $chapter) {
                $tutorialId = (int)$chapter->tutorial_id;
                if ($tutorialId <= 0) {
                    continue;
                }
                $items[] = [
                    'type' => 'chapter',
                    'id' => (int)$chapter->id,
                    'url' => $siteUrl . '/tutorials/' . $tutorialId . '/chapter/' . $chapter->id,
                ];
            }
        }

        return $items;
    }

    private static function postUrls(string $submitUrl, array $urls): array
    {
        $body = implode("\n", $urls);
        $ch = curl_init($submitUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: text/plain'],
            CURLOPT_TIMEOUT => 20,
        ]);

        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        return [
            'ok' => $error === '' && $httpCode >= 200 && $httpCode < 300 && is_array($decoded) && !isset($decoded['error']),
            'http_code' => $httpCode,
            'error' => $error,
            'response' => $decoded ?: $raw,
            'count' => count($urls),
        ];
    }

    private static function markItemsSubmitted(array $items): void
    {
        $now = date('Y-m-d H:i:s');
        $articleIds = [];
        $tutorialIds = [];
        $chapterIds = [];

        foreach ($items as $item) {
            if ($item['type'] === 'article') {
                $articleIds[] = (int)$item['id'];
            } elseif ($item['type'] === 'tutorial') {
                $tutorialIds[] = (int)$item['id'];
            } elseif ($item['type'] === 'chapter') {
                $chapterIds[] = (int)$item['id'];
            }
        }

        if (!empty($articleIds)) {
            Article::whereIn('id', array_values(array_unique($articleIds)))->update(['baidu_push_at' => $now]);
        }
        if (!empty($tutorialIds)) {
            Tutorial::whereIn('id', array_values(array_unique($tutorialIds)))->update(['baidu_push_at' => $now]);
        }
        if (!empty($chapterIds)) {
            TutorialChapter::whereIn('id', array_values(array_unique($chapterIds)))->update(['baidu_push_at' => $now]);
        }
    }

    private static function resolveFailureMessage(array $batches): string
    {
        if (empty($batches)) {
            return 'no urls submitted';
        }

        $first = $batches[0];
        $httpCode = (int)($first['http_code'] ?? 0);
        $error = trim((string)($first['error'] ?? ''));
        $response = $first['response'] ?? null;

        if ($error !== '') {
            return 'curl error: ' . $error;
        }

        if (is_array($response)) {
            return 'baidu response: ' . json_encode($response, JSON_UNESCAPED_UNICODE);
        }

        if ($httpCode > 0) {
            return 'http ' . $httpCode . ': ' . (string)$response;
        }

        return 'no urls submitted';
    }
}
