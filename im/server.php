<?php

require __DIR__ . '/bootstrap.php';

if (!class_exists('\Workerman\Worker')) {
    echo "Workerman is not installed. Run composer require workerman/workerman in back/ first.\n";
    exit(1);
}

use Workerman\Connection\TcpConnection;
use Workerman\Worker;

$repository = new ChatRepository();
$summaryService = new FinanceSummaryService();
$qwenClient = new QwenClient();
$queryParser = new QueryParser();
$skillExecutor = new SkillExecutor(null, ImServiceFactory::makeSkillContext());
$responseBuilder = new ResponseBuilder();
$connections = array();

$wsListen = safeGetConfigValue('im_ws_listen', '');
if (empty($wsListen)) {
    $wsListen = 'websocket://0.0.0.0:2346';
}

$worker = new Worker($wsListen);
$worker->name = 'finance-ai-ws';
$worker->count = 1;

$worker->onWorkerStart = function () use ($qwenClient) {
    if (class_exists('\\think\\Db')) {
        \think\Db::clear();
    }
    imLog('finance-ai-ws started');
    if (!$qwenClient->isReady()) {
        imLog('warning: qwen_api_key is empty, AI replies will fail until configured');
        return;
    }
    imLog('current qwen model: ' . $qwenClient->getCurrentModel());
};

$worker->onConnect = function (TcpConnection $connection) use (&$connections, $repository) {
    $connection->imContext = array(
        'user_id' => 0,
        'family_id' => 0,
        'conversation_id' => 0,
        'token_id' => 0,
        'authenticated' => false,
    );

    $query = isset($_GET) && is_array($_GET) ? $_GET : array();
    if (!empty($query['ws_token'])) {
        $auth = authenticateConnection($connection, $query['ws_token'], $repository);
        if ($auth['status'] != 200) {
            sendEvent($connection, 'error', array('message' => $auth['mess']));
            $connection->close();
            return;
        }
    }

    $connections[$connection->id] = $connection;
};

$worker->onMessage = function (TcpConnection $connection, $payload) use ($repository, $summaryService, $qwenClient, $queryParser, $skillExecutor, $responseBuilder) {
    $message = json_decode($payload, true);
    if (!is_array($message)) {
        sendEvent($connection, 'error', array('message' => 'invalid message payload'));
        return;
    }

    $event = isset($message['event']) ? trim($message['event']) : '';
    $data = isset($message['data']) && is_array($message['data']) ? $message['data'] : array();

    if ($event === 'ping') {
        sendEvent($connection, 'pong', array('time' => time()));
        return;
    }

    if ($event === 'auth') {
        $auth = authenticateConnection($connection, isset($data['ws_token']) ? $data['ws_token'] : '', $repository);
        sendEvent($connection, $auth['status'] == 200 ? 'authed' : 'error', array(
            'message' => $auth['mess'],
            'conversation_id' => intval($connection->imContext['conversation_id']),
        ));
        if ($auth['status'] != 200) {
            $connection->close();
        }
        return;
    }

    if (empty($connection->imContext['authenticated'])) {
        sendEvent($connection, 'error', array('message' => 'connection is not authenticated'));
        return;
    }

    if ($event === 'send_message') {
        $requestStartTime = microtime(true);
        $firstChunkTime = 0;
        $content = trim(isset($data['content']) ? $data['content'] : '');
        $conversationId = intval(isset($data['conversation_id']) ? $data['conversation_id'] : 0);
        if ($content === '') {
            sendEvent($connection, 'error', array('message' => 'content is required'));
            return;
        }

        $userId = intval($connection->imContext['user_id']);
        $familyId = intval($connection->imContext['family_id']);
        if ($conversationId <= 0) {
            $conversationId = intval($connection->imContext['conversation_id']);
        }

        $conversation = null;
        if ($conversationId > 0) {
            $conversation = $repository->getConversation($conversationId, $userId);
        }

        if (!$conversation) {
            $conversation = $repository->createConversation($userId, $familyId, buildConversationTitle($content));
            $conversationId = intval($conversation['id']);
            $connection->imContext['conversation_id'] = $conversationId;
            sendEvent($connection, 'conversation_created', array(
                'conversation' => $conversation,
            ));
        } elseif (empty($conversation['title']) || $conversation['title'] === '新会话') {
            $repository->updateConversationTitle($conversationId, buildConversationTitle($content));
        }

        $userMessage = $repository->saveUserMessage($conversationId, $userId, $familyId, $content);
        $assistantMessage = $repository->createAssistantMessage($conversationId, $userId, $familyId);

        sendEvent($connection, 'message_accepted', array(
            'conversation_id' => $conversationId,
            'user_message' => $userMessage,
            'assistant_message' => $assistantMessage,
        ));

        try {
            $summaryStartTime = microtime(true);
            $skillCode = 'legacy_summary';
            $skillPayload = array();
            $parsedQuery = null;

            try {
                $parsedQuery = $queryParser->parse($content);
                $parsedQuery->filters['family_id'] = $familyId;
                $parsedQuery->filters['user_id'] = $userId;
                $parsedQuery->filters['conversation_id'] = $conversationId;

                $skillResult = $skillExecutor->execute($parsedQuery);
                $skillPayload = $responseBuilder->buildSkillPayload($parsedQuery, $skillResult);
                $skillCode = $skillResult->skillCode ? $skillResult->skillCode : 'monthly_overview';
                $promptMessages = buildPromptMessages($repository, $conversationId, $latestQuestion = $content, $skillPayload);
                imLog('use qwen model: ' . $qwenClient->getCurrentModel() . ' conversation_id=' . $conversationId . ' skill=' . $skillCode . ' month=' . (isset($parsedQuery->timeRange->month) ? $parsedQuery->timeRange->month : ''));
            } catch (\Exception $skillException) {
                imLog('skill pipeline fallback conversation_id=' . $conversationId . ' message=' . $skillException->getMessage());
                $summaryMonth = resolveSummaryMonth($content);
                $summary = $summaryService->buildMonthSummary($familyId, $summaryMonth);
                $promptMessages = buildPromptMessages($repository, $conversationId, $latestQuestion = $content, array(), $summary);
                $skillPayload = array(
                    'fallback' => true,
                    'summary' => $summary,
                );
                $skillCode = 'legacy_summary';
                imLog('use qwen model: ' . $qwenClient->getCurrentModel() . ' conversation_id=' . $conversationId . ' summary_month=' . $summary['month']);
            }

            $summaryElapsedMs = intval(round((microtime(true) - $summaryStartTime) * 1000));

            $result = $qwenClient->streamChat(
                $promptMessages,
                function ($chunk, $fullContent, $meta = array()) use ($connection, $repository, $assistantMessage, $conversationId, $requestStartTime, &$firstChunkTime) {
                    if ($firstChunkTime === 0) {
                        $firstChunkTime = microtime(true);
                        $firstChunkElapsedMs = intval(round(($firstChunkTime - $requestStartTime) * 1000));
                        imLog('conversation_id=' . $conversationId . ' first_chunk in ' . $firstChunkElapsedMs . 'ms');
                    }
                    if (isset($meta['type']) && $meta['type'] === 'reasoning') {
                        sendEvent($connection, 'reasoning_chunk', array(
                            'conversation_id' => $conversationId,
                            'message_id' => intval($assistantMessage['id']),
                            'delta' => $chunk,
                            'reasoning_content' => isset($meta['full_reasoning']) ? $meta['full_reasoning'] : '',
                        ));
                        return;
                    }
                    $repository->appendAssistantChunk($assistantMessage['id'], $chunk);
                    sendEvent($connection, 'message_chunk', array(
                        'conversation_id' => $conversationId,
                        'message_id' => intval($assistantMessage['id']),
                        'delta' => $chunk,
                        'content' => $fullContent,
                    ));
                },
                function ($fullContent, $usage) use ($repository, $assistantMessage) {
                    $repository->finishAssistantMessage($assistantMessage['id'], 'done', '', $usage);
                }
            );

            $repository->touchConversation($conversationId);
            $elapsedMs = intval(round((microtime(true) - $requestStartTime) * 1000));
            $firstChunkElapsedMs = $firstChunkTime > 0 ? intval(round(($firstChunkTime - $requestStartTime) * 1000)) : 0;
            imLog('conversation_id=' . $conversationId . ' summary=' . $summaryElapsedMs . 'ms first_chunk=' . $firstChunkElapsedMs . 'ms total=' . $elapsedMs . 'ms');
            sendEvent($connection, 'message_done', array(
                'conversation_id' => $conversationId,
                'message_id' => intval($assistantMessage['id']),
                'content' => $result['content'],
                'reasoning_content' => isset($result['reasoning']) ? $result['reasoning'] : '',
                'token_usage' => intval($result['usage']),
                'elapsed_ms' => $elapsedMs,
                'summary_ms' => $summaryElapsedMs,
                'first_chunk_ms' => $firstChunkElapsedMs,
                'skill_code' => $skillCode,
                'skill_payload' => $skillPayload,
            ));
        } catch (\Exception $e) {
            $repository->finishAssistantMessage($assistantMessage['id'], 'failed', $e->getMessage(), 0);
            $elapsedMs = intval(round((microtime(true) - $requestStartTime) * 1000));
            $firstChunkElapsedMs = $firstChunkTime > 0 ? intval(round(($firstChunkTime - $requestStartTime) * 1000)) : 0;
            imLog('conversation_id=' . $conversationId . ' failed summary=' . (isset($summaryElapsedMs) ? $summaryElapsedMs : 0) . 'ms first_chunk=' . $firstChunkElapsedMs . 'ms total=' . $elapsedMs . 'ms message=' . $e->getMessage());
            sendEvent($connection, 'message_error', array(
                'conversation_id' => $conversationId,
                'message_id' => intval($assistantMessage['id']),
                'message' => $e->getMessage(),
                'elapsed_ms' => $elapsedMs,
                'summary_ms' => isset($summaryElapsedMs) ? $summaryElapsedMs : 0,
                'first_chunk_ms' => $firstChunkElapsedMs,
            ));
        }

        return;
    }

    sendEvent($connection, 'error', array('message' => 'unsupported event'));
};

$worker->onClose = function (TcpConnection $connection) use (&$connections) {
    unset($connections[$connection->id]);
};

Worker::runAll();

function authenticateConnection(TcpConnection $connection, $wsToken, ChatRepository $repository)
{
    $wsToken = trim($wsToken);
    if ($wsToken === '') {
        return array('status' => 400, 'mess' => 'ws_token is required');
    }

    $verify = $repository->verifyWsToken($wsToken);
    if ($verify['status'] != 200) {
        return $verify;
    }

    $tokenInfo = $verify['data'];
    $repository->markTokenUsed($tokenInfo['id']);
    $connection->imContext = array(
        'user_id' => intval($tokenInfo['user_id']),
        'family_id' => intval($tokenInfo['family_id']),
        'conversation_id' => intval($tokenInfo['conversation_id']),
        'token_id' => intval($tokenInfo['id']),
        'authenticated' => true,
    );

    return array('status' => 200, 'mess' => 'auth ok', 'data' => $tokenInfo);
}

function safeGetConfigValue($name, $default = '')
{
    if (!function_exists('get_config_value')) {
        return $default;
    }

    try {
        $value = get_config_value($name);
        return ($value === '' || $value === null) ? $default : $value;
    } catch (\Exception $e) {
        imLog('safeGetConfigValue fallback name=' . $name . ' message=' . $e->getMessage());
    } catch (\Throwable $e) {
        imLog('safeGetConfigValue fallback name=' . $name . ' message=' . $e->getMessage());
    }

    return $default;
}

function sendEvent(TcpConnection $connection, $event, $data)
{
    $connection->send(json_encode(array(
        'event' => $event,
        'data' => $data,
        'time' => time(),
    ), JSON_UNESCAPED_UNICODE));
}

function buildConversationTitle($content)
{
    $content = trim($content);
    if ($content === '') {
        return 'New Chat';
    }

    $title = mb_substr($content, 0, 18, 'utf-8');
    return $title ? $title : 'New Chat';
}

function buildPromptMessages(ChatRepository $repository, $conversationId, $latestQuestion, $skillPayload = array(), $summary = array())
{
    $systemPrompt = getImSystemPrompt();
    $history = $repository->getConversationContext($conversationId, 12);
    $contextText = buildPromptContextText($skillPayload, $summary);

    $messages = array(
        array(
            'role' => 'system',
            'content' => $systemPrompt . "\n\n" . $contextText,
        ),
    );

    foreach ($history as $item) {
        $messages[] = array(
            'role' => $item['role'],
            'content' => $item['content'],
        );
    }

    if (empty($history) || end($history)['content'] !== $latestQuestion) {
        $messages[] = array(
            'role' => 'user',
            'content' => $latestQuestion,
        );
    }

    return $messages;
}

function buildPromptContextText($skillPayload, $summary)
{
    if (!empty($skillPayload) && !empty($skillPayload['ai_context'])) {
        return buildAiContextText($skillPayload['ai_context']);
    }

    if (!empty($summary)) {
        return "Bookkeeping summary:\n" . buildSummaryText($summary);
    }

    return "Bookkeeping summary:\nnone";
}

function buildAiContextText($aiContext)
{
    $lines = array();
    $lines[] = 'Structured analysis context:';
    $lines[] = 'Skill: ' . (isset($aiContext['skill_code']) ? $aiContext['skill_code'] : '');
    $lines[] = 'Skill title: ' . (isset($aiContext['skill_title']) ? $aiContext['skill_title'] : '');

    if (!empty($aiContext['time_range']) && is_array($aiContext['time_range'])) {
        $lines[] = 'Time range: ' . json_encode($aiContext['time_range'], JSON_UNESCAPED_UNICODE);
    }
    if (!empty($aiContext['compare_range']) && is_array($aiContext['compare_range'])) {
        $lines[] = 'Compare range: ' . json_encode($aiContext['compare_range'], JSON_UNESCAPED_UNICODE);
    }
    if (!empty($aiContext['tools']) && is_array($aiContext['tools'])) {
        $lines[] = 'Available tools: ' . json_encode($aiContext['tools'], JSON_UNESCAPED_UNICODE);
    }
    if (!empty($aiContext['summary']) && is_array($aiContext['summary'])) {
        $lines[] = 'Summary fields: ' . json_encode($aiContext['summary'], JSON_UNESCAPED_UNICODE);
    }
    if (!empty($aiContext['data']) && is_array($aiContext['data'])) {
        $lines[] = 'Structured data: ' . json_encode($aiContext['data'], JSON_UNESCAPED_UNICODE);
    }

    $lines[] = 'Use only the structured data above. Do not invent missing facts. If data is missing, say it clearly.';
    $lines[] = 'Prefer a concise answer in Chinese with conclusion, reasons, and suggestions when appropriate.';

    return implode("\n", $lines);
}

function resolveSummaryMonth($content)
{
    $content = trim((string)$content);
    $now = new DateTime();

    if (preg_match('/(20\d{2})[-年\/\.](\d{1,2})月?/', $content, $matches)) {
        return $matches[1] . '-' . str_pad($matches[2], 2, '0', STR_PAD_LEFT);
    }

    if (preg_match('/去年\s*(\d{1,2})月/', $content, $matches)) {
        return strval(intval($now->format('Y')) - 1) . '-' . str_pad($matches[1], 2, '0', STR_PAD_LEFT);
    }

    if (preg_match('/(\d{1,2})月/', $content, $matches)) {
        return $now->format('Y') . '-' . str_pad($matches[1], 2, '0', STR_PAD_LEFT);
    }

    $cnMonthMap = array(
        '一' => 1, '二' => 2, '三' => 3, '四' => 4, '五' => 5, '六' => 6,
        '七' => 7, '八' => 8, '九' => 9, '十' => 10, '十一' => 11, '十二' => 12,
    );
    foreach ($cnMonthMap as $text => $monthNum) {
        if (mb_strpos($content, $text . '月') !== false) {
            return $now->format('Y') . '-' . str_pad($monthNum, 2, '0', STR_PAD_LEFT);
        }
    }

    if (mb_strpos($content, '上个月') !== false || mb_strpos($content, '上月') !== false) {
        return $now->modify('first day of last month')->format('Y-m');
    }

    if (mb_strpos($content, '这个月') !== false || mb_strpos($content, '本月') !== false || mb_strpos($content, '当月') !== false) {
        return date('Y-m');
    }

    return date('Y-m');
}

function getImSystemPrompt()
{
    $defaultPrompt = "You are a family finance analysis assistant. Only use the provided bookkeeping summary. Do not invent any missing data. Answer in Chinese. Keep the answer concise, practical, and structured as conclusion, reasons, and suggestions when possible.";
    if (!function_exists('get_config_value')) {
        return $defaultPrompt;
    }

    $configPrompt = trim((string)get_config_value('qwen_system_prompt'));
    return $configPrompt !== '' ? $configPrompt : $defaultPrompt;
}

function buildSummaryText($summary)
{
    $lines = array();
    $lines[] = 'Month: ' . $summary['month'];
    $lines[] = 'Range: ' . $summary['start_date'] . ' to ' . $summary['end_date'];
    $lines[] = 'Expense total: ' . number_format(floatval($summary['expense_total']), 2, '.', '');
    $lines[] = 'Income total: ' . number_format(floatval($summary['income_total']), 2, '.', '');
    $lines[] = 'Balance total: ' . number_format(floatval($summary['balance_total']), 2, '.', '');
    $lines[] = 'Record count: ' . intval($summary['record_count']);
    $lines[] = 'Top expense tags: ' . formatSummaryList($summary['top_expense_tags']);
    $lines[] = 'Top income tags: ' . formatSummaryList($summary['top_income_tags']);
    $lines[] = 'Member expense rank: ' . formatSummaryList($summary['member_expense_rank']);
    $lines[] = 'Member income rank: ' . formatSummaryList($summary['member_income_rank']);
    $lines[] = 'Top expense days: ' . formatDaySummary($summary['top_expense_days']);
    $lines[] = 'Recent large expenses: ' . formatLargeExpenseList($summary['recent_large_expenses']);

    return implode("\n", $lines);
}

function formatSummaryList($items)
{
    if (empty($items)) {
        return 'none';
    }

    $parts = array();
    foreach ($items as $item) {
        $parts[] = $item['name'] . ' ' . number_format(floatval($item['amount']), 2, '.', '');
    }

    return implode('; ', $parts);
}

function formatDaySummary($items)
{
    if (empty($items)) {
        return 'none';
    }

    $parts = array();
    foreach ($items as $item) {
        $parts[] = $item['book_date'] . ' expense ' . number_format(floatval($item['expense_total']), 2, '.', '') . ' income ' . number_format(floatval($item['income_total']), 2, '.', '');
    }

    return implode('; ', $parts);
}

function formatLargeExpenseList($items)
{
    if (empty($items)) {
        return 'none';
    }

    $parts = array();
    foreach ($items as $item) {
        $parts[] = $item['book_date'] . ' ' . ($item['user_name'] ? $item['user_name'] : 'member') . ' ' . ($item['tag_name'] ? $item['tag_name'] : 'untagged') . ' ' . number_format(floatval($item['amount']), 2, '.', '');
    }

    return implode('; ', $parts);
}

function imLog($message)
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    $logFile = dirname(__DIR__) . '/runtime/log/im.log';
    @file_put_contents($logFile, $line, FILE_APPEND);
    echo $line;
}
