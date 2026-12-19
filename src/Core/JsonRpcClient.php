<?php

namespace Marve\Ela\Core;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

class JsonRpcClient
{
    private string $url;
    private int $id = 1;
    private bool $useCurl;

    public function __construct(string $url, bool $useCurl = false)
    {
        $urlParts = parse_url($url);
        if (
            !is_array($urlParts)
            || !isset($urlParts['scheme'], $urlParts['host'])
            || !in_array(strtolower($urlParts['scheme']), ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException('The JSON-RPC URL must be an HTTP or HTTPS URL with a host.');
        }

        $this->url = $url;
        $this->useCurl = $useCurl;
    }

    public function call(string $method, array $params = [])
    {
        if ($method === '') {
            throw new InvalidArgumentException('The JSON-RPC method must not be empty.');
        }

        $id = $this->id++;
        $payload = json_encode([
            'jsonrpc' => '2.0',
            'method'  => $method,
            'params'  => $params,
            'id'      => $id,
        ], JSON_THROW_ON_ERROR);

        $response = $this->useCurl ? $this->callWithCurl($payload) : $this->callWithStream($payload);

        try {
            $result = json_decode($response, false, 512, JSON_THROW_ON_ERROR);
            $associativeResult = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The JSON-RPC endpoint returned invalid JSON.', 0, $exception);
        }

        if (!$result instanceof \stdClass || ($result->jsonrpc ?? null) !== '2.0') {
            throw new RuntimeException('The JSON-RPC endpoint returned an invalid response envelope.');
        }

        if (!property_exists($result, 'id') || $result->id !== $id) {
            throw new RuntimeException('The JSON-RPC response ID does not match the request.');
        }

        $hasResult = property_exists($result, 'result');
        $hasError = property_exists($result, 'error');
        if ($hasResult === $hasError) {
            throw new RuntimeException('The JSON-RPC response must contain either result or error.');
        }

        if ($hasError) {
            $error = $result->error;
            if (
                !$error instanceof \stdClass
                || !isset($error->code, $error->message)
                || !is_int($error->code)
                || !is_string($error->message)
            ) {
                throw new RuntimeException('The JSON-RPC endpoint returned an invalid error object.');
            }

            $message = "JSON-RPC error {$error->code}: {$error->message}";
            if (property_exists($error, 'data')) {
                $message .= ' (data: ' . json_encode($error->data, JSON_THROW_ON_ERROR) . ')';
            }

            throw new RuntimeException($message, $error->code);
        }

        return $associativeResult['result'];
    }

    private function callWithStream(string $payload): string
    {
        $options = [
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\n" .
                             "Accept: application/json\r\n" .
                             "Content-Length: " . strlen($payload) . "\r\n",
                'content' => $payload,
                'timeout' => 10,
                'ignore_errors' => true,
                'follow_location' => 0,
            ]
        ];

        $context = stream_context_create($options);
        $warning = null;
        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            $warning = $message;
            return true;
        });
        try {
            $response = file_get_contents($this->url, false, $context);
            $responseHeaders = $http_response_header ?? [];
        } finally {
            restore_error_handler();
        }

        if ($warning !== null) {
            throw new RuntimeException('Stream request failed: ' . $warning);
        }
        if ($response === false) {
            throw new RuntimeException('Stream request failed.');
        }

        $statusCode = $this->streamStatusCode($responseHeaders);
        if ($statusCode === null) {
            throw new RuntimeException('Could not determine the HTTP status of the stream response.');
        }
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException("The JSON-RPC endpoint returned HTTP status {$statusCode}.");
        }

        return $response;
    }

    private function callWithCurl(string $payload): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The cURL extension is not available.');
        }

        $ch = curl_init($this->url);
        if ($ch === false) {
            throw new RuntimeException('Could not initialize the cURL request.');
        }

        try {
            $configured = curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 10,
            ]);
            if (!$configured) {
                throw new RuntimeException('Could not configure the cURL request.');
            }

            $response = curl_exec($ch);
            if ($response === false) {
                throw new RuntimeException('cURL request failed: ' . curl_error($ch));
            }

            $statusCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if ($statusCode < 200 || $statusCode >= 300) {
                throw new RuntimeException("The JSON-RPC endpoint returned HTTP status {$statusCode}.");
            }

            return $response;
        } finally {
            curl_close($ch);
        }
    }

    private function streamStatusCode(array $headers): ?int
    {
        $statusCode = null;
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})(?:\s|$)/i', $header, $matches)) {
                $statusCode = (int) $matches[1];
            }
        }

        return $statusCode;
    }
}
