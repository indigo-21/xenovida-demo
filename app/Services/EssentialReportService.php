<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client for the Xenovida Essential+ Report API (documentation/api/essential-report.md).
 *
 * Mirrors the other API services: configuration comes from config/essential-report.php (which reads
 * XV_API_URL / XV_API_KEY), the key never leaves the server, and every response is normalised into
 * { ok, status, data, message, errors } with extra keys retry_after / kind for the caller.
 * Requests are never retried automatically: each successful request is billed.
 */
class EssentialReportService
{
    private string $baseUrl;

    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('essential-report.url'), '/');
        $this->apiKey = (string) config('essential-report.key');
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && $this->apiKey !== '';
    }

    private function endpoint(): string
    {
        return $this->baseUrl.'/'.ltrim((string) config('essential-report.endpoint'), '/');
    }

    private function client(): PendingRequest
    {
        return Http::withToken($this->apiKey)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('essential-report.timeout'))
            ->connectTimeout((int) config('essential-report.connect_timeout'));
    }

    /**
     * Submit an assessment and receive the report link.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: int, data: array|null, message: string, errors: array, retry_after: int|null, kind: string}
     */
    public function submit(array $payload): array
    {
        try {
            $response = $this->client()->post($this->endpoint(), $payload);
        } catch (ConnectionException $e) {
            Log::error('Essential+ Report API connection failed', ['error' => $e->getMessage()]);

            return $this->failure(0, 'connection', 'Could not reach the Essential+ Report API (connection failed or timed out). No report was generated; it is safe to try again.');
        }

        return $this->normalise($response->status(), $response->json(), $response->body(), $response->header('Retry-After'));
    }

    /**
     * Fetch the generated PDF from the signed link. The key is deliberately not sent: the link carries its
     * own signature, and it is only fetched when it points at the configured API host.
     *
     * @return array{ok: bool, body: string|null, message: string}
     */
    public function download(string $url): array
    {
        $expected = parse_url($this->baseUrl, PHP_URL_HOST);
        $actual = parse_url($url, PHP_URL_HOST);

        if (! $expected || ! $actual || strcasecmp($expected, $actual) !== 0) {
            Log::warning('Essential+ Report link not downloaded: host does not match the configured API host', ['expected' => $expected, 'actual' => $actual]);

            return ['ok' => false, 'body' => null, 'message' => "The report link points at \"{$actual}\", not the configured API host, so it was not downloaded."];
        }

        try {
            $response = Http::timeout((int) config('essential-report.timeout'))
                ->connectTimeout((int) config('essential-report.connect_timeout'))
                ->get($url);
        } catch (ConnectionException $e) {
            Log::error('Essential+ Report PDF download failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'body' => null, 'message' => 'The PDF could not be downloaded (connection failed or timed out).'];
        }

        if (! $response->successful()) {
            Log::warning('Essential+ Report PDF download rejected', ['status' => $response->status()]);

            return ['ok' => false, 'body' => null, 'message' => "The PDF download returned HTTP {$response->status()}".($response->status() === 403 ? ' (the signed link is invalid or expired).' : '.')];
        }

        if (! str_starts_with($response->body(), '%PDF')) {
            return ['ok' => false, 'body' => null, 'message' => 'The downloaded file is not a PDF.'];
        }

        return ['ok' => true, 'body' => $response->body(), 'message' => 'ok'];
    }

    /**
     * @param  array<string, mixed>|null  $json
     * @return array{ok: bool, status: int, data: array|null, message: string, errors: array, retry_after: int|null, kind: string}
     */
    private function normalise(int $status, ?array $json, string $rawBody, ?string $retryAfter): array
    {
        if ($status >= 200 && $status < 300) {
            if (! is_array($json) || empty($json['report_url']) || ! is_string($json['report_url'])) {
                Log::error('Essential+ Report API returned an unexpected success response', ['status' => $status, 'body_length' => strlen($rawBody)]);

                return $this->failure($status, 'invalid_response', 'The Essential+ Report API returned a response without a report link. The report may have been generated and billed; contact the provider with the request time.', $json);
            }

            return [
                'ok' => true, 'status' => $status, 'data' => $json, 'errors' => [], 'retry_after' => null, 'kind' => 'success',
                'message' => 'Essential+ Report generated.',
            ];
        }

        $apiMessage = is_array($json) ? ($json['message'] ?? null) : null;

        [$kind, $message] = match (true) {
            $status === 401 => ['authentication', 'Authentication failed: the API key is missing, invalid or expired. Check XV_API_KEY.'],
            $status === 403 => ['authorisation', 'The API key does not have the Essential+ Report access scope (essential_report). Ask the provider\'s administrator to enable it.'],
            $status === 422 => ['validation', $apiMessage ?: 'The provider rejected the assessment data.'],
            $status === 429 => ['rate_limit', 'Rate limit exceeded (60 requests per minute). Wait'.($retryAfter ? " {$retryAfter} seconds" : ' a minute').' and try again.'],
            $status >= 500 => ['server', $apiMessage ?: 'The provider could not generate the report. No charge has been made.'],
            default => ['unexpected', $apiMessage ?: "The Essential+ Report API returned an unexpected response (HTTP {$status})."],
        };

        if ($status >= 500 || $kind === 'unexpected') {
            Log::error('Essential+ Report API error', ['status' => $status, 'message' => $apiMessage]);
        } else {
            Log::warning('Essential+ Report API rejected the request', ['status' => $status, 'kind' => $kind]);
        }

        return [
            'ok' => false, 'status' => $status, 'data' => is_array($json) ? $json : null, 'message' => $message,
            'errors' => is_array($json) && is_array($json['errors'] ?? null) ? $json['errors'] : [],
            'retry_after' => is_numeric($retryAfter) ? (int) $retryAfter : null, 'kind' => $kind,
        ];
    }

    /** @return array{ok: bool, status: int, data: array|null, message: string, errors: array, retry_after: int|null, kind: string} */
    private function failure(int $status, string $kind, string $message, ?array $data = null): array
    {
        return ['ok' => false, 'status' => $status, 'data' => $data, 'message' => $message, 'errors' => [], 'retry_after' => null, 'kind' => $kind];
    }
}
