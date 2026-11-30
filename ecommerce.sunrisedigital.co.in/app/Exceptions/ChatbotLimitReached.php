<?php

namespace App\Exceptions;

use RuntimeException;

class ChatbotLimitReached extends RuntimeException
{
    /**
     * @param  string  $reply  The message shown to the visitor instead of an answer.
     */
    public function __construct(public readonly string $reply)
    {
        parent::__construct('The chatbot daily limit has been reached.');
    }
}
