<?php

declare(strict_types=1);

namespace Ngramx\LinearState;

use GuzzleHttp\Client;
use Throwable;

/**
 * Thin HTTP client for the cortex-coder Linear state-machine API.
 *
 * Always fast-fail (~2s). Never throws to callers.
 */
final class StateClient
{
    private const CONNECT_TIMEOUT = 1.0;

    private const REQUEST_TIMEOUT = 2.0;

    public function __construct(
        private readonly StateConfig $config,
        private readonly ?Client $http = null,
    ) {
    }

    /**
     * @param array<string, mixed> $event
     *
     * @return array{ok: bool, status: int, body: array<string, mixed>|null, error: ?string}
     */
    public function postEvent(array $event): array
    {
        $token = $this->config->token();
        if ($token === null || $token === '') {
            return [
                'ok' => false,
                'status' => 0,
                'body' => null,
                'error' => 'NGRAMX_STATE_TOKEN unset',
            ];
        }

        try {
            $response = $this->client()->post($this->config->eventsUrl(), [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $event,
                'http_errors' => false,
            ]);
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'status' => 0,
                'body' => null,
                'error' => $e->getMessage(),
            ];
        }

        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $body = null;
        if ($raw !== '') {
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                $body = is_array($decoded) ? $decoded : null;
            } catch (Throwable) {
                $body = null;
            }
        }

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'body' => $body,
            'error' => $status >= 200 && $status < 300 ? null : ($raw !== '' ? $raw : "HTTP {$status}"),
        ];
    }

    /**
     * @return array{ok: bool, status: int, body: array<string, mixed>|null, error: ?string}
     */
    public function getHistory(string $issueKey, int $limit = 50): array
    {
        $token = $this->config->token();
        if ($token === null || $token === '') {
            return [
                'ok' => false,
                'status' => 0,
                'body' => null,
                'error' => 'NGRAMX_STATE_TOKEN unset',
            ];
        }

        $url = $this->config->historyUrl($issueKey) . '?limit=' . max(1, min(200, $limit));

        try {
            $response = $this->client()->get($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                ],
                'http_errors' => false,
            ]);
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'status' => 0,
                'body' => null,
                'error' => $e->getMessage(),
            ];
        }

        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $body = null;
        if ($raw !== '') {
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                $body = is_array($decoded) ? $decoded : null;
            } catch (Throwable) {
                $body = null;
            }
        }

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'body' => $body,
            'error' => $status >= 200 && $status < 300 ? null : ($raw !== '' ? $raw : "HTTP {$status}"),
        ];
    }

    private function client(): Client
    {
        return $this->http ?? new Client([
            'connect_timeout' => self::CONNECT_TIMEOUT,
            'timeout' => self::REQUEST_TIMEOUT,
            'http_errors' => false,
        ]);
    }
}
