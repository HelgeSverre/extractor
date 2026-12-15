<?php

declare(strict_types=1);

namespace HelgeSverre\Extractor;

use HelgeSverre\Extractor\Extraction\Extractor;
use HelgeSverre\Extractor\Text\ImageContent;
use HelgeSverre\Extractor\Text\TextContent;
use InvalidArgumentException;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Chat\CreateResponse as ChatResponse;

class Engine
{
    // GPT-6 family
    const GPT_6_3_ASTRA = 'gpt-6.3-astra';

    const GPT_6_2_ASTRA = 'gpt-6.2-astra';

    const GPT_6_2_SOL = 'gpt-6.2-sol';

    const GPT_6_1_SOL = 'gpt-6.1-sol';

    const GPT_6_1_TERRA = 'gpt-6.1-terra';

    const GPT_6_ASTRA = 'gpt-6-astra';

    const GPT_6_SOL = 'gpt-6-sol';

    const GPT_6_LUNA = 'gpt-6-luna';

    // GPT-5.6 family
    const GPT_5_6_SOL = 'gpt-5.6-sol';

    const GPT_5_6_TERRA = 'gpt-5.6-terra';

    const GPT_5_6_LUNA = 'gpt-5.6-luna';

    // GPT-5 family
    const GPT_5_4 = 'gpt-5.4';

    const GPT_5_4_PRO = 'gpt-5.4-pro';

    /** @deprecated gpt-5.3 is not an OpenAI API model ID. Use GPT_6_2_SOL. Will be removed in v0.7.0. */
    const GPT_5_3 = 'gpt-5.3';

    const GPT_5_2 = 'gpt-5.2';

    const GPT_5_2_PRO = 'gpt-5.2-pro';

    /** @deprecated OpenAI shuts down gpt-5.1 on 2027-04-01. Use GPT_6_2_SOL. */
    const GPT_5_1 = 'gpt-5.1';

    /** @deprecated OpenAI shut down gpt-5 on 2026-12-11. Use GPT_6_2_SOL. Will be removed in v0.7.0. */
    const GPT_5 = 'gpt-5';

    /** @deprecated OpenAI shut down gpt-5-pro on 2026-12-11. Use GPT_6_2_SOL. Will be removed in v0.7.0. */
    const GPT_5_PRO = 'gpt-5-pro';

    /** @deprecated OpenAI shut down gpt-5-mini on 2026-12-11. Use GPT_6_1_TERRA. Will be removed in v0.7.0. */
    const GPT_5_MINI = 'gpt-5-mini';

    /** @deprecated OpenAI shut down gpt-5-nano on 2026-12-11. Use GPT_6_LUNA. Will be removed in v0.7.0. */
    const GPT_5_NANO = 'gpt-5-nano';

    // GPT-4.1 family
    /** @deprecated OpenAI shuts down gpt-4.1 on 2027-01-14. Use GPT_6_LUNA. */
    const GPT_4_1 = 'gpt-4.1';

    /** @deprecated OpenAI shuts down gpt-4.1-mini on 2027-01-14. Use GPT_6_LUNA. */
    const GPT_4_1_MINI = 'gpt-4.1-mini';

    /** @deprecated OpenAI shut down gpt-4.1-nano on 2026-10-23. Use GPT_5_6_LUNA. Will be removed in v0.7.0. */
    const GPT_4_1_NANO = 'gpt-4.1-nano';

    // GPT-4o family
    /** @deprecated OpenAI shuts down gpt-4o on 2027-01-14. Use GPT_6_LUNA. */
    const GPT_4O = 'gpt-4o';

    /** @deprecated OpenAI shuts down gpt-4o-mini on 2027-01-14. Use GPT_6_LUNA. */
    const GPT_4O_MINI = 'gpt-4o-mini';

    /** @deprecated OpenAI shut down gpt-4-turbo on 2026-10-23. Use GPT_5_6_SOL. Will be removed in v0.7.0. */
    const GPT_4_TURBO = 'gpt-4-turbo';

    // O-series (reasoning models)
    /** @deprecated OpenAI shut down o4-mini on 2026-10-23. Use GPT_5_6_TERRA. Will be removed in v0.7.0. */
    const O4_MINI = 'o4-mini';

    /** @deprecated OpenAI shut down o3 on 2026-12-11. Use GPT_6_2_SOL. Will be removed in v0.7.0. */
    const O3 = 'o3';

    /** @deprecated OpenAI shut down o3-mini on 2026-10-23. Use GPT_5_6_SOL. Will be removed in v0.7.0. */
    const O3_MINI = 'o3-mini';

    /** @deprecated OpenAI shut down o3-pro on 2026-12-11. Use GPT_6_2_SOL. Will be removed in v0.7.0. */
    const O3_PRO = 'o3-pro';

    /** @deprecated OpenAI shut down o1 on 2026-10-23. Use GPT_5_6_SOL. Will be removed in v0.7.0. */
    const O1 = 'o1';

    /** @deprecated OpenAI shut down o1-pro on 2026-10-23. Use GPT_5_6_SOL. Will be removed in v0.7.0. */
    const O1_PRO = 'o1-pro';

    public function run(
        Extractor $extractor,
        TextContent|string $input,
        string $model,
        int $maxTokens,
        float $temperature,
    ): mixed {
        $preprocessed = $extractor->preprocess($input);

        $prompt = $extractor->prompt($preprocessed);

        $messages = $this->buildMessages($extractor, $input, $prompt);

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'response_format' => ['type' => 'json_object'],
        ];

        if ($this->isReasoningModel($model)) {
            $payload['max_completion_tokens'] = $maxTokens;
        } else {
            $payload['max_tokens'] = $maxTokens;
            $payload['temperature'] = $temperature;
        }

        $response = OpenAI::chat()->create($payload);

        $text = $this->extractResponseText($response);

        return $extractor->process($text);
    }

    /**
     * Models that require max_completion_tokens instead of max_tokens
     * and do not support temperature parameter.
     *
     * This includes O-series reasoning models and every GPT model from
     * GPT-5 on (GPT-5.x, GPT-6.x and later major versions).
     */
    protected function isReasoningModel(string $model): bool
    {
        return (bool) preg_match('/^(o\d|gpt-([5-9]|\d{2}))/', $model);
    }

    protected function buildMessages(Extractor $extractor, TextContent|string $input, string $prompt): array
    {
        $messages = [];

        $systemPrompt = $extractor->systemPrompt();
        if ($systemPrompt !== null && $systemPrompt !== '') {
            $messages[] = [
                'role' => 'system',
                'content' => $systemPrompt,
            ];
        }

        if ($input instanceof ImageContent) {
            $messages[] = [
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => $prompt,
                    ],
                    [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => match (true) {
                                $input->isUrl() => $input->content(),
                                $input->isBase64able() => $input->toBase64Url(),
                                default => throw new InvalidArgumentException(
                                    'Invalid input type for vision model. Expected ImageContent with URL or base64-encodable content, got: ImageContent('.$input->type().')'
                                )
                            },
                            'detail' => $input->detail(),
                        ],
                    ],
                ],
            ];
        } else {
            $messages[] = [
                'role' => 'user',
                'content' => $prompt,
            ];
        }

        return $messages;
    }

    public function extractResponseText(ChatResponse $response): string
    {
        return $response->choices[0]->message->content;
    }
}
