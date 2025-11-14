<?php

namespace App\Clients;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use App\Services\Graylog\Log;

abstract class BaseHttpClient
{
    protected Client $client;
    protected string $baseUrl;
    protected array $defaultHeaders;
    protected int $timeout;
    protected int $retryAttempts;
    protected int $retryDelay;

    public function __construct()
    {
        $this->timeout = config('services.http.timeout', 30);
        $this->retryAttempts = config('services.http.retry_attempts', 3);
        $this->retryDelay = config('services.http.retry_delay', 1000);
        $this->defaultHeaders = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Trace-ID' => app('trace_id'),
            'User-Agent' => 'Dashboard-Service/1.0',
        ];

        $this->client = new Client([
            'timeout' => $this->timeout,
            'headers' => $this->defaultHeaders,
            'http_errors' => false,
        ]);
    }

    /**
     * Send a request to the service
     * @param string $method The HTTP method to use
     * @param string $endpoint The endpoint to request
     * @param array $data The data to pass to the request (json, query, headers, etc.)
     * @param array $headers The headers to pass to the request
     * @return array The response from the service
     */
    protected function request(string $method, string $endpoint, array $data = [], array $headers = []): array
    {
        $url = $this->baseUrl . $endpoint;
        $attempt = 0;
        $options = [];
        $options['headers'] = $headers;

        if(in_array($this->baseUrl, config('services')) || $this->baseUrl == "http://127.0.0.1:8001" ||  $this->baseUrl == "http://127.0.0.1:8002") {
            $options['headers']['sibling-server-api-key'] = config('services.sibling-server-api-key');
        }

        if($method == 'GET') {
            $options['query'] = $data;
        } else {
            $options['json'] = $data;
        }

        while ($attempt < $this->retryAttempts) {
            try {
                $response = $this->client->request($method, $url, $options);
                $rawBody = $response->getBody()->getContents();
                $data = json_decode($rawBody, true);

                if ($response->getStatusCode() < 400) {
                    $this->logRequest($method, $url, $options, $response->getStatusCode());
                    return $this->formatResponse($response, $data, $rawBody);
                }

                
                $message = $this->normalizeErrorMessage($data, $rawBody);
                throw new \Exception($message, $response->getStatusCode());
            } catch (\Exception $e) {
                $attempt++;
                
                $this->logError($method, $url, $e, $attempt);
                
                if ($attempt >= $this->retryAttempts) {
                    throw $this->createServiceException($e, $method, $url);
                }
                
                // Exponential backoff
                $delay = $this->retryDelay * (2 ** ($attempt - 1));
                usleep($delay * 1000);
            }
        }

        throw new \Exception('Max retry attempts reached');
    }

    protected function formatResponse($response, $data, $rawBody): array
    {
        return [
            'status' => $response->getStatusCode(),
            'headers' => $response->getHeaders(),
            'data' => $data,
            'raw' => $rawBody,
        ];
    }

    protected function logRequest(string $method, string $url, array $options, int $statusCode): void
    {
        Log::info("HTTP Request: {$method} {$url} - {$statusCode}", [
            'method' => $method,
            'url' => $url,
            'options' => $options,
            'status_code' => $statusCode,
            'service' => class_basename($this),
        ]);
    }

    protected function logError(string $method, string $url, \Exception $exception, int $attempt): void
    {
        Log::warning("HTTP Request Failed: {$method} {$url} - {$exception->getMessage()}", [
            'message' => $exception->getMessage(),
            'service' => class_basename($this),
            'attempt' => $attempt,
        ]);
    }

    protected function createServiceException(\Exception $exception, string $method, string $url): \Exception
    {
        $message = "Service request failed: {$method} {$url} - {$exception->getMessage()}";
        Log::error($message, [
            'error' => $exception->getMessage(),
            'url' => $url,
            'method' => $method,
            'service' => class_basename($this),
        ]);
        return new \Exception($exception->getMessage(), $exception->getCode(), $exception);
    }

    protected function addAuthToken(string $token): array
    {
        return ['Authorization' => "Bearer {$token}"];
    }

    protected function normalizeErrorMessage(mixed $decodedBody, string $rawBody): string
    {
        // If we have a decoded JSON body, try to extract meaningful error text
        if (is_array($decodedBody) && array_key_exists('message', $decodedBody)) {
            return is_array($decodedBody['message'])
                ? implode(' | ', $this->formatValidationErrors($decodedBody['message']))
                : $decodedBody['message'];
        }

        // Fallbacks: raw body if not empty, otherwise a generic message
        return $rawBody !== '' ? $rawBody : 'Client Exception';
    }

    protected function formatValidationErrors(array $errors): array
    {
        $parts = [];
        foreach ($errors as $field => $messages) {
            if (is_scalar($messages)) {
                $parts[] = (string) $messages;
            } else {
                $parts = array_merge($parts, $this->formatValidationErrors($messages));
            }
        }
        return $parts;
    }
} 