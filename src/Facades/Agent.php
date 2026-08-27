<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Facades;

use AnujJain\EloquentAgent\Agent as AgentService;
use AnujJain\EloquentAgent\AgentResponse;
use Illuminate\Support\Facades\Facade;

/**
 * @method static AgentResponse ask(string $question)
 *
 * @see AgentService
 */
class Agent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AgentService::class;
    }
}
