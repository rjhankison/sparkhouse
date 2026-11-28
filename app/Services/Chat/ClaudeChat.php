<?php

namespace App\Services\Chat;

use Anthropic\Client;

/** Thin wrapper over the Anthropic SDK so the rest of the app (and tests) can swap it out. */
class ClaudeChat
{
    public static function configured(): bool
    {
        return filled(config('sparkhouse.chat.api_key')) || filled(config('sparkhouse.chat.auth_token'));
    }

    /**
     * @param  array<int, array{type:string, text:string, cacheControl?:array}>  $system
     * @param  array<int, array{role:string, content:mixed}>  $messages
     * @return array{text:string, input_tokens:?int, output_tokens:?int, refused:bool}
     */
    public function reply(array $system, array $messages): array
    {
        $key = config('sparkhouse.chat.api_key');
        $client = filled($key) ? new Client(apiKey: $key) : new Client(authToken: config('sparkhouse.chat.auth_token'));
        $message = $client->beta->messages->create(
            model: config('sparkhouse.chat.model'),
            maxTokens: 4000,
            system: $system,
            messages: $messages,
            outputConfig: ['effort' => config('sparkhouse.chat.effort')],
            // If the model declines on policy grounds, let the API retry on its default fallback.
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
        );

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }
        $refused = (string) ($message->stopReason?->value ?? $message->stopReason) === 'refusal';

        return [
            'text' => $refused && $text === '' ? "I can't help with that one." : trim($text),
            'input_tokens' => $message->usage->inputTokens ?? null,
            'output_tokens' => $message->usage->outputTokens ?? null,
            'refused' => $refused,
        ];
    }
}
