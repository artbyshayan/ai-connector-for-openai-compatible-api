<?php

declare(strict_types=1);

namespace NojanStudio\OpenAiCompatibleAiConnector\Models;

use NojanStudio\OpenAiCompatibleAiConnector\Connector\OpenAiCompatibleConnector;
use WordPress\AiClient\Common\Exception\InvalidArgumentException;
use WordPress\AiClient\Common\Exception\RuntimeException;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\DTO\MessagePart;
use WordPress\AiClient\Messages\Enums\MessagePartChannelEnum;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleTextGenerationModel;
use WordPress\AiClient\Results\DTO\Candidate;
use WordPress\AiClient\Results\DTO\GenerativeAiResult;
use WordPress\AiClient\Results\DTO\TokenUsage;
use WordPress\AiClient\Results\Enums\FinishReasonEnum;
use WordPress\AiClient\Tools\DTO\FunctionCall;

/**
 * Text generation model using the standard Chat Completions API (`/chat/completions`).
 *
 * Chat Completions is the endpoint supported by virtually all OpenAI-compatible APIs,
 * unlike the OpenAI-only Responses API.
 */
class OpenAiCompatibleTextGenerationModel extends AbstractOpenAiCompatibleTextGenerationModel
{
    /**
     * {@inheritDoc}
     */
    protected function createRequest(
        HttpMethodEnum $method,
        string $path,
        array $headers = [],
        $data = null
    ): Request {
        return new Request(
            $method,
            OpenAiCompatibleConnector::url($path),
            $headers,
            $data,
            $this->getRequestOptions()
        );
    }

    /**
     * {@inheritDoc}
     *
     * Sends plain string content whenever the message is text-only, since some
     * OpenAI-compatible servers do not accept the content-parts array format.
     */
    protected function prepareMessagesParam(array $messages, ?string $systemInstruction = null): array
    {
        $messagesParam = [];

        if ($systemInstruction) {
            $messagesParam[] = [
                'role' => 'system',
                'content' => $systemInstruction,
            ];
        }

        foreach ($messages as $message) {
            $parts = $message->getParts();

            $functionResponseParts = [];
            foreach ($parts as $part) {
                if ($part->getType()->isFunctionResponse()) {
                    $functionResponseParts[] = $part;
                }
            }

            if ($functionResponseParts) {
                foreach ($functionResponseParts as $part) {
                    $functionResponse = $part->getFunctionResponse();
                    if ($functionResponse === null) {
                        throw new RuntimeException(
                            'The function response typed message part must contain a function response.'
                        );
                    }
                    $messagesParam[] = [
                        'role' => 'tool',
                        'tool_call_id' => $functionResponse->getId(),
                        'content' => (string) json_encode($functionResponse->getResponse()),
                    ];
                }
                continue;
            }

            $contentParts = [];
            $textParts = [];
            $toolCalls = [];
            $hasNonTextContent = false;

            foreach ($parts as $part) {
                $type = $part->getType();

                if ($type->isText()) {
                    if ($part->getChannel()->isThought()) {
                        continue;
                    }
                    $text = $part->getText();
                    if ($text !== null) {
                        $textParts[] = $text;
                        $contentParts[] = [
                            'type' => 'text',
                            'text' => $text,
                        ];
                    }
                    continue;
                }

                if ($type->isFile()) {
                    $file = $part->getFile();
                    if ($file === null) {
                        throw new RuntimeException(
                            'The file typed message part must contain a file.'
                        );
                    }

                    if ($file->isImage()) {
                        $hasNonTextContent = true;
                        if ($file->isRemote()) {
                            $url = $file->getUrl();
                        } else {
                            $url = $file->getDataUri();
                        }
                        if ($url === null || $url === '') {
                            throw new InvalidArgumentException(
                                'The image file does not contain a URL or base64 data.'
                            );
                        }
                        $contentParts[] = [
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => $url,
                            ],
                        ];
                        continue;
                    }

                    if ($file->isRemote()) {
                        throw new InvalidArgumentException(
                            sprintf(
                                'Unsupported MIME type "%s" for remote file message part.',
                                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                                $file->getMimeType()
                            )
                        );
                    }

                    if ($file->isAudio()) {
                        $base64Data = $file->getBase64Data();
                        if ($base64Data === null) {
                            throw new InvalidArgumentException(
                                'The audio file does not contain base64 data.'
                            );
                        }
                        $hasNonTextContent = true;
                        $contentParts[] = [
                            'type' => 'input_audio',
                            'input_audio' => [
                                'data' => $base64Data,
                                'format' => $file->getMimeTypeObject()->toExtension(),
                            ],
                        ];
                        continue;
                    }

                    throw new InvalidArgumentException(
                        sprintf(
                            'Unsupported MIME type "%s" for inline file message part.',
                            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                            $file->getMimeType()
                        )
                    );
                }

                if ($type->isFunctionCall()) {
                    $functionCall = $part->getFunctionCall();
                    if ($functionCall === null) {
                        throw new RuntimeException(
                            'The function call typed message part must contain a function call.'
                        );
                    }
                    $args = $functionCall->getArgs();
                    if ($args === null || (is_array($args) && count($args) === 0)) {
                        $args = new \stdClass();
                    }
                    $toolCalls[] = [
                        'id' => $functionCall->getId(),
                        'type' => 'function',
                        'function' => [
                            'name' => $functionCall->getName(),
                            'arguments' => (string) json_encode($args),
                        ],
                    ];
                    continue;
                }

                throw new InvalidArgumentException(
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    sprintf('Unsupported message part type "%s".', (string) $type)
                );
            }

            $role = $message->getRole()->isModel() ? 'assistant' : 'user';

            if ($hasNonTextContent) {
                $content = $contentParts;
            } elseif (count($textParts) > 0) {
                $content = implode("\n", $textParts);
            } elseif ($toolCalls) {
                $content = null;
            } else {
                $content = '';
            }

            $messageData = [
                'role' => $role,
                'content' => $content,
            ];

            if ($toolCalls) {
                $messageData['tool_calls'] = $toolCalls;
            }

            $messagesParam[] = $messageData;
        }

        return $messagesParam;
    }

    /**
     * {@inheritDoc}
     */
    protected function prepareResponseFormatParam(?array $outputSchema): array
    {
        if (is_array($outputSchema)) {
            return [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => 'response_schema',
                    'schema' => $outputSchema,
                    'strict' => false,
                ],
            ];
        }

        return [
            'type' => 'json_object',
        ];
    }

    /**
     * {@inheritDoc}
     */
    protected function parseResponseToGenerativeAiResult(Response $response): GenerativeAiResult
    {
        /** @var array<string, mixed>|null $responseData */
        $responseData = $response->getData();
        if (!is_array($responseData)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw ResponseException::fromMissingData($this->providerMetadata()->getName(), 'choices');
        }
        if (!isset($responseData['choices']) || !$responseData['choices']) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw ResponseException::fromMissingData($this->providerMetadata()->getName(), 'choices');
        }
        if (!is_array($responseData['choices'])) {
            throw ResponseException::fromInvalidData(
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                $this->providerMetadata()->getName(),
                'choices',
                'The value must be an array.'
            );
        }

        $candidates = [];
        foreach ($responseData['choices'] as $index => $choiceData) {
            if (!is_array($choiceData) || array_is_list($choiceData)) {
                throw ResponseException::fromInvalidData(
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    $this->providerMetadata()->getName(),
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    "choices[{$index}]",
                    'The value must be an associative array.'
                );
            }

            $candidates[] = $this->parseResponseChoiceToCandidate($choiceData, (int) $index);
        }

        $id = isset($responseData['id']) && is_string($responseData['id']) ? $responseData['id'] : '';

        $tokenUsage = new TokenUsage(0, 0, 0);
        if (isset($responseData['usage']) && is_array($responseData['usage'])) {
            $usage = $responseData['usage'];

            $promptTokens = isset($usage['prompt_tokens']) && is_int($usage['prompt_tokens'])
                ? $usage['prompt_tokens']
                : (isset($usage['input_tokens']) && is_int($usage['input_tokens']) ? $usage['input_tokens'] : 0);
            $completionTokens = isset($usage['completion_tokens']) && is_int($usage['completion_tokens'])
                ? $usage['completion_tokens']
                : (isset($usage['output_tokens']) && is_int($usage['output_tokens']) ? $usage['output_tokens'] : 0);
            $totalTokens = isset($usage['total_tokens']) && is_int($usage['total_tokens'])
                ? $usage['total_tokens']
                : $promptTokens + $completionTokens;

            $thoughtTokens = null;
            if (
                isset($usage['completion_tokens_details']) &&
                is_array($usage['completion_tokens_details']) &&
                isset($usage['completion_tokens_details']['reasoning_tokens']) &&
                is_int($usage['completion_tokens_details']['reasoning_tokens'])
            ) {
                $thoughtTokens = $usage['completion_tokens_details']['reasoning_tokens'];
            } elseif (
                isset($usage['output_tokens_details']) &&
                is_array($usage['output_tokens_details']) &&
                isset($usage['output_tokens_details']['reasoning_tokens']) &&
                is_int($usage['output_tokens_details']['reasoning_tokens'])
            ) {
                $thoughtTokens = $usage['output_tokens_details']['reasoning_tokens'];
            }

            $tokenUsage = new TokenUsage($promptTokens, $completionTokens, $totalTokens, $thoughtTokens);
        }

        $additionalData = $responseData;
        unset($additionalData['id'], $additionalData['choices'], $additionalData['usage']);

        return new GenerativeAiResult(
            $id,
            $candidates,
            $tokenUsage,
            $this->providerMetadata(),
            $this->metadata(),
            $additionalData
        );
    }

    /**
     * {@inheritDoc}
     *
     * Tolerant finish reason handling, since OpenAI-compatible servers may return
     * non-standard or missing finish reasons.
     */
    protected function parseResponseChoiceToCandidate(array $choiceData, int $index): Candidate
    {
        if (
            !isset($choiceData['message']) ||
            !is_array($choiceData['message']) ||
            array_is_list($choiceData['message'])
        ) {
            throw ResponseException::fromMissingData(
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                $this->providerMetadata()->getName(),
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                "choices[{$index}].message"
            );
        }

        $message = $this->parseResponseChoiceMessage($choiceData['message'], $index);

        $finishReasonValue = isset($choiceData['finish_reason']) && is_string($choiceData['finish_reason'])
            ? strtolower(trim($choiceData['finish_reason']))
            : '';

        switch ($finishReasonValue) {
            case 'length':
                $finishReason = FinishReasonEnum::length();
                break;
            case 'content_filter':
                $finishReason = FinishReasonEnum::contentFilter();
                break;
            case 'tool_calls':
            case 'function_call':
                $finishReason = FinishReasonEnum::toolCalls();
                break;
            case 'error':
                $finishReason = FinishReasonEnum::error();
                break;
            case 'stop':
            case 'end_turn':
            case 'eos':
                $finishReason = FinishReasonEnum::stop();
                break;
            default:
                $finishReason = FinishReasonEnum::stop();
                break;
        }

        return new Candidate($message, $finishReason);
    }

    /**
     * {@inheritDoc}
     *
     * Tolerates string content, content-part arrays, reasoning fields, tool calls,
     * and the legacy function_call field.
     */
    protected function parseResponseChoiceMessageParts(array $messageData, int $index): array
    {
        $parts = [];

        $reasoning = null;
        if (isset($messageData['reasoning_content']) && is_string($messageData['reasoning_content'])) {
            $reasoning = $messageData['reasoning_content'];
        } elseif (isset($messageData['reasoning']) && is_string($messageData['reasoning'])) {
            $reasoning = $messageData['reasoning'];
        }
        if ($reasoning !== null && $reasoning !== '') {
            $parts[] = new MessagePart($reasoning, MessagePartChannelEnum::thought());
        }

        $content = $messageData['content'] ?? null;
        if (is_string($content)) {
            if ($content !== '' || empty($messageData['tool_calls'])) {
                $parts[] = new MessagePart($content);
            }
        } elseif (is_array($content)) {
            foreach ($content as $contentPart) {
                $text = null;
                if (is_string($contentPart)) {
                    $text = $contentPart;
                } elseif (is_array($contentPart)) {
                    if (isset($contentPart['text']) && is_string($contentPart['text'])) {
                        $text = $contentPart['text'];
                    } elseif (isset($contentPart['content']) && is_string($contentPart['content'])) {
                        $text = $contentPart['content'];
                    }
                }
                if ($text !== null && $text !== '') {
                    $parts[] = new MessagePart($text);
                }
            }
        }

        if (isset($messageData['tool_calls']) && is_array($messageData['tool_calls'])) {
            foreach ($messageData['tool_calls'] as $toolCallData) {
                if (!is_array($toolCallData)) {
                    continue;
                }
                $toolCallPart = $this->parseResponseChoiceMessageToolCallPart($toolCallData);
                if ($toolCallPart !== null) {
                    $parts[] = $toolCallPart;
                }
            }
        }

        // Legacy function_call format used by some older servers.
        if (empty($parts) && isset($messageData['function_call']) && is_array($messageData['function_call'])) {
            $functionCallData = $messageData['function_call'];
            $name = isset($functionCallData['name']) && is_string($functionCallData['name'])
                ? $functionCallData['name']
                : null;

            $arguments = $functionCallData['arguments'] ?? null;
            if (is_string($arguments)) {
                $decoded = json_decode($arguments, true);
                $arguments = is_array($decoded) ? $decoded : null;
            }

            if ($name !== null) {
                $parts[] = new MessagePart(
                    new FunctionCall(null, $name, is_array($arguments) ? $arguments : null)
                );
            }
        }

        if (empty($parts)) {
            $parts[] = new MessagePart('');
        }

        return $parts;
    }
}
