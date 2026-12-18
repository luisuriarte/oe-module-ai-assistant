<?php

/**
 * MockAdapter — Offline mock AI provider for testing and development without external calls.
 *
 * Returns deterministic SOAP JSON when prompted for a SOAP draft, or a brief
 * clinical mock reply for chat and admin test prompts.
 *
 * Compatibility: OpenEMR 8.2.0+ (PHP 8.2 compatible).
 *
 * @package   OpenEMR
 * @subpackage AiAssistant
 * @link      https://www.open-emr.org
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\AiAssistant\Provider\Adapter;

use OpenEMR\Modules\AiAssistant\Provider\AiProviderInterface;
use OpenEMR\Modules\AiAssistant\Provider\ProviderResponse;

class MockAdapter implements AiProviderInterface
{
    public const DEFAULT_MODEL = 'mock-clinical-v1';

    private string $model;

    public function __construct(string $model = self::DEFAULT_MODEL)
    {
        $trimmed     = trim($model);
        $this->model = $trimmed !== '' ? $trimmed : self::DEFAULT_MODEL;
    }

    public function getProviderName(): string
    {
        return 'mock';
    }

    public function generate(array $messages, array $options = []): ProviderResponse
    {
        $joinedInput = '';
        $isSoapDraft = false;

        foreach ($messages as $msg) {
            $content      = (string) ($msg['content'] ?? '');
            $joinedInput .= $content . "\n";

            if (
                str_contains($content, '"subjective"')
                && str_contains($content, '"objective"')
                && str_contains($content, '"assessment"')
                && str_contains($content, '"plan"')
            ) {
                $isSoapDraft = true;
            }
        }

        if ($isSoapDraft) {
            $text = json_encode([
                'subjective' => '[MOCK] Patient symptoms summarized from consultation transcript.',
                'objective'  => '[MOCK] Vital signs and physical exam findings per encounter context.',
                'assessment' => '[MOCK] Clinical assessment pending clinician review.',
                'plan'       => '[MOCK] Follow-up and management plan pending clinician review.',
            ], JSON_UNESCAPED_UNICODE);
        } else {
            $text = '[MOCK] Simulated response from mock provider (no external AI call was made).';
        }

        $tokensIn  = max(1, (int) ceil(strlen($joinedInput) / 4));
        $tokensOut = max(1, (int) ceil(strlen($text) / 4));

        return new ProviderResponse(
            text: $text,
            tokensIn: $tokensIn,
            tokensOut: $tokensOut,
            model: $this->model,
            raw: [
                'mock'          => true,
                'finish_reason' => 'stop',
                'prompt_tokens' => $tokensIn,
                'output_tokens' => $tokensOut,
                'total_tokens'  => $tokensIn + $tokensOut,
            ]
        );
    }

    public function testConnection(): array
    {
        return [
            'ok'          => true,
            'latency_ms'  => 1,
            'status_code' => 200,
            'error'       => '',
            'models'      => [$this->model],
        ];
    }
}
