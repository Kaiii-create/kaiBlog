<?php

class ConversationContextService
{
    protected $repository;

    public function __construct(ChatRepository $repository = null)
    {
        $this->repository = $repository ? $repository : new ChatRepository();
    }

    public function getRecentContext($conversationId, $limit)
    {
        return $this->repository->getConversationContext($conversationId, $limit);
    }
}
