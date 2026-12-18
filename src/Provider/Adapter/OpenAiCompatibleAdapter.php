<?php

/**
 * OpenAiCompatibleAdapter — Adapter for local/self-hosted or custom OpenAI-compatible endpoints (e.g. Ollama).
 *
 * Defaults:
 *   - Base URL: http://127.0.0.1:11434/v1
 *   - Model: qwen2.5:0.5b
 *   - API key: optional (stored encrypted when provided)
 *   - Timeout: 60 seconds
 *   - Allow remote endpoints: off (only local/private/Docker hosts allowed unless enabled)
 *
 * Compatibility: OpenEMR 8.2.0+ (PHP 8.2 compatible).
 *
 * @package   OpenEMR
 * @subpackage AiAssistant
 * @link      https://www.open-emr.org
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\AiAssistant\Provider\Adapter;

use InvalidArgumentException;

class OpenAiCompatibleAdapter extends OpenAiAdapter
{
    public const DEFAULT_BASE_URL    = 'http://127.0.0.1:11434/v1';
    public const DEFAULT_MODEL       = 'qwen2.5:0.5b';
    public const DEFAULT_TIMEOUT_SEC = 60;

    private const BLOCKED_METADATA_HOSTS = [
        '169.254.169.254',
        'metadata.google.internal',
        '0.0.0.0',
    ];

    private const LOCAL_SUFFIXES = [
        '.local',
        '.internal',
        '.localhost',
        '.lan',
        '.home',
        '.docker',
    ];

    public function __construct(
        string $apiKey = '',
        string $model = self::DEFAULT_MODEL,
        float $temperature = 0.2,
        int $maxTokens = 2048,
        string $baseUrl = self::DEFAULT_BASE_URL,
        int $timeoutSec = self::DEFAULT_TIMEOUT_SEC,
        bool $allowRemote = false
    ) {
        parent::__construct(
            apiKey: $apiKey,
            model: $model ?: self::DEFAULT_MODEL,
            temperature: $temperature,
            maxTokens: $maxTokens,
            baseUrl: $baseUrl ?: self::DEFAULT_BASE_URL,
            timeoutSec: $timeoutSec > 0 ? $timeoutSec : self::DEFAULT_TIMEOUT_SEC,
            allowPrivate: $allowRemote
        );
    }

    public function getProviderName(): string
    {
        return 'openai_compatible';
    }

    /**
     * Validates the base URL for an OpenAI-compatible endpoint.
     *
     * When $allowRemote is false (default), only local, private-network, or Docker
     * internal service hostnames (e.g. "ollama") are permitted; remote internet
     * endpoints are blocked. Cloud metadata addresses are always blocked.
     *
     * @param string $url
     * @param bool   $allowRemote Whether remote (non-local) endpoints are allowed
     * @return string Normalized URL without trailing slash
     * @throws InvalidArgumentException
     */
    public static function validateBaseUrl(string $url, bool $allowRemote = false): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Provider base URL cannot be empty.');
        }

        $parts = parse_url($trimmed);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Invalid provider URL format.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Provider base URL must use HTTP or HTTPS.');
        }

        if (!empty($parts['user']) || !empty($parts['pass'])) {
            throw new InvalidArgumentException('Embedded credentials in provider URL are strictly forbidden.');
        }

        $host      = (string) $parts['host'];
        $cleanHost = strtolower(trim($host, '[]'));

        if (in_array($cleanHost, self::BLOCKED_METADATA_HOSTS, true)) {
            throw new InvalidArgumentException("Connecting to reserved host '{$host}' is blocked for security.");
        }

        $isLocal = self::isLocalOrDockerHost($host);

        if (!$allowRemote && !$isLocal) {
            throw new InvalidArgumentException(
                "Remote endpoint '{$host}' is blocked while 'Allow remote endpoints' is off."
            );
        }

        if (!$isLocal && $scheme !== 'https') {
            throw new InvalidArgumentException('Remote provider base URL must use HTTPS.');
        }

        $port = !empty($parts['port']) ? ':' . $parts['port'] : '';
        $path = !empty($parts['path']) ? rtrim($parts['path'], '/') : '';

        return $scheme . '://' . $host . $port . $path;
    }

    /**
     * Returns true for loopback, RFC1918/ULA/link-local IPs, single-label Docker
     * service names (e.g. "ollama"), and local/internal suffixes.
     */
    public static function isLocalOrDockerHost(string $host): bool
    {
        $cleanHost = strtolower(trim($host, '[]'));

        if ($cleanHost === '' || in_array($cleanHost, self::BLOCKED_METADATA_HOSTS, true)) {
            return false;
        }

        // Single-label hostname (e.g. "ollama", "vllm") -> Docker/internal service name
        if (!str_contains($cleanHost, '.') && !filter_var($cleanHost, FILTER_VALIDATE_IP)) {
            return true;
        }

        foreach (self::LOCAL_SUFFIXES as $suffix) {
            if (str_ends_with($cleanHost, $suffix)) {
                return true;
            }
        }

        return self::isPrivateOrReservedHost($host);
    }
}
