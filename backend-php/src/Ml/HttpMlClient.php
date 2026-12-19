<?php
declare(strict_types=1);

namespace App\Ml;

/** Calls the internal Flask/XGBoost microservice over the Docker network. */
final class HttpMlClient implements MlClient
{
    public function __construct(private readonly string $baseUrl, private readonly float $timeout = 10.0)
    {
    }

    public function health(): array
    {
        return $this->request('GET', '/health');
    }

    public function modelInfo(): array
    {
        return $this->request('GET', '/model-info');
    }

    public function predict(array $payload): array
    {
        return $this->request('POST', '/predict', $payload);
    }

    /** @param array<string,mixed>|null $body */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $options = ['http' => [
            'method' => $method,
            'timeout' => $this->timeout,
            'ignore_errors' => true,
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
        ]];
        if ($body !== null) {
            $options['http']['content'] = json_encode($body, JSON_THROW_ON_ERROR);
        }
        $raw = @file_get_contents($this->baseUrl . $path, false, stream_context_create($options));
        if ($raw === false) {
            throw new MlUnavailable('ML service is unreachable');
        }
        $data = json_decode($raw, true);
        $status = 0;
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m) === 1) {
            $status = (int) $m[1];
        }
        if (!is_array($data) || $status >= 400) {
            throw new MlUnavailable('ML service returned an error (HTTP ' . $status . ')');
        }
        return $data;
    }
}
