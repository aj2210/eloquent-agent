<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Anthropic credentials
    |--------------------------------------------------------------------------
    */

    'api_key' => env('ANTHROPIC_API_KEY'),

    'model' => env('ELOQUENT_AGENT_MODEL', 'claude-opus-5'),

    'max_tokens' => (int) env('ELOQUENT_AGENT_MAX_TOKENS', 8000),

    /*
    | Reasoning effort: null (API default), low, medium, high, xhigh, max.
    | Lower effort means fewer tool round-trips and cheaper answers. "medium"
    | is a good starting point for straightforward reporting questions.
    */
    'effort' => env('ELOQUENT_AGENT_EFFORT'),

    /*
    |--------------------------------------------------------------------------
    | Agent loop
    |--------------------------------------------------------------------------
    |
    | The maximum number of tool round-trips before the agent is forced to
    | answer with what it has. This is a hard cost ceiling — each step is
    | one API call.
    |
    */

    'max_steps' => (int) env('ELOQUENT_AGENT_MAX_STEPS', 8),

    /*
    | Rows returned when the agent does not specify a limit.
    */
    'default_limit' => 20,

    /*
    | Log channel for the audit trail. Every tool call the agent makes is
    | logged with its arguments. Set to null to use the default channel.
    */
    'log_channel' => env('ELOQUENT_AGENT_LOG_CHANNEL'),

    /*
    |--------------------------------------------------------------------------
    | Exposed models
    |--------------------------------------------------------------------------
    |
    | Nothing is readable by the agent unless it is listed here. For each
    | model:
    |
    |   description  Plain English. The agent uses this to pick the right
    |                model, so it is worth writing properly.
    |   columns      Explicit allowlist, or ['*'] for every column on the
    |                table except those in `hidden` and the model's own
    |                $hidden property.
    |   hidden       Columns the agent may never read, filter or group by.
    |                Use this for PII, credentials and payment data.
    |   max_limit    Ceiling on rows returned per query.
    |   alias        Optional. Defaults to the class basename.
    |
    | Example:
    |
    |   App\Models\Order::class => [
    |       'description' => 'Customer orders, one row per checkout.',
    |       'columns'     => ['id', 'status', 'total', 'currency', 'created_at'],
    |       'hidden'      => ['card_last4', 'billing_address'],
    |       'max_limit'   => 100,
    |   ],
    |
    */

    'models' => [
        //
    ],

];
