<?php

use think\Db;

class ChatRepository
{
    public function verifyWsToken($wsToken)
    {
        $tokenInfo = Db::name('ai_chat_ws_token')->where('ws_token', $wsToken)->find();
        if (!$tokenInfo) {
            return array('status' => 400, 'mess' => '连接凭证不存在');
        }
        if (intval($tokenInfo['expire_at']) < time()) {
            return array('status' => 400, 'mess' => '连接凭证已过期');
        }

        return array('status' => 200, 'mess' => 'ok', 'data' => $tokenInfo);
    }

    public function markTokenUsed($tokenId)
    {
        Db::name('ai_chat_ws_token')->where('id', $tokenId)->update(array(
            'used_at' => time(),
        ));
    }

    public function getConversation($conversationId, $userId)
    {
        return Db::name('ai_chat_conversation')->where(array(
            'id' => $conversationId,
            'user_id' => $userId,
            'deleted_at' => 0,
        ))->find();
    }

    public function createConversation($userId, $familyId, $title)
    {
        $now = time();
        $conversationId = Db::name('ai_chat_conversation')->insertGetId(array(
            'user_id' => $userId,
            'family_id' => $familyId,
            'title' => $title ? $title : '新会话',
            'status' => 1,
            'last_message_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => 0,
        ));

        return Db::name('ai_chat_conversation')->where('id', $conversationId)->find();
    }

    public function touchConversation($conversationId)
    {
        Db::name('ai_chat_conversation')->where('id', $conversationId)->update(array(
            'last_message_at' => time(),
            'updated_at' => time(),
        ));
    }

    public function updateConversationTitle($conversationId, $title)
    {
        if (empty($title)) {
            return;
        }

        Db::name('ai_chat_conversation')->where('id', $conversationId)->update(array(
            'title' => $title,
            'updated_at' => time(),
        ));
    }

    public function saveUserMessage($conversationId, $userId, $familyId, $content)
    {
        $now = time();
        $messageId = Db::name('ai_chat_message')->insertGetId(array(
            'conversation_id' => $conversationId,
            'user_id' => $userId,
            'family_id' => $familyId,
            'role' => 'user',
            'message_type' => 'text',
            'content' => $content,
            'status' => 'done',
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $this->touchConversation($conversationId);

        return Db::name('ai_chat_message')->where('id', $messageId)->find();
    }

    public function createAssistantMessage($conversationId, $userId, $familyId)
    {
        $now = time();
        $messageId = Db::name('ai_chat_message')->insertGetId(array(
            'conversation_id' => $conversationId,
            'user_id' => $userId,
            'family_id' => $familyId,
            'role' => 'assistant',
            'message_type' => 'text',
            'content' => '',
            'status' => 'streaming',
            'created_at' => $now,
            'updated_at' => $now,
        ));

        return Db::name('ai_chat_message')->where('id', $messageId)->find();
    }

    public function appendAssistantChunk($messageId, $chunk)
    {
        $message = Db::name('ai_chat_message')->where('id', $messageId)->find();
        if (!$message) {
            return;
        }

        Db::name('ai_chat_message')->where('id', $messageId)->update(array(
            'content' => strval($message['content']) . $chunk,
            'updated_at' => time(),
        ));
    }

    public function finishAssistantMessage($messageId, $status, $errorMessage = '', $tokenUsage = 0)
    {
        Db::name('ai_chat_message')->where('id', $messageId)->update(array(
            'status' => $status,
            'error_message' => $errorMessage,
            'token_usage' => intval($tokenUsage),
            'updated_at' => time(),
        ));
    }

    public function getConversationContext($conversationId, $limit = 12)
    {
        $messages = Db::name('ai_chat_message')
            ->where('conversation_id', $conversationId)
            ->where('status', '<>', 'failed')
            ->order('id desc')
            ->limit($limit)
            ->select();

        $messages = array_reverse($messages);
        $result = array();
        foreach ($messages as $message) {
            if (empty($message['content'])) {
                continue;
            }
            $result[] = array(
                'role' => $message['role'] == 'assistant' ? 'assistant' : 'user',
                'content' => $message['content'],
            );
        }

        return $result;
    }
}
