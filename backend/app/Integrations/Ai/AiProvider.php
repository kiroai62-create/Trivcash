<?php

namespace App\Integrations\Ai;

interface AiProvider
{
    public function key(): string;

    /**
     * @param  list<array{role:string, content:string}>  $messages
     */
    public function complete(array $messages): string;
}
