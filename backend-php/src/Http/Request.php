<?php
declare(strict_types=1);

namespace App\Http;

/** Immutable HTTP request value object (built from PHP globals or directly in tests). */
final class Request
{
    /**
     * @param array<string,string> $headers lower-cased header names
     * @param array<string,string> $query
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $headers = [],
        public readonly array $query = [],
        public readonly string $rawBody = '',
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $headers = [];
        foreach (getallheaders() ?: [] as $name => $value) {
            $headers[strtolower((string) $name)] = (string) $value;
        }
        /** @var array<string,string> $query */
        $query = $_GET;
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . trim($path, '/'),
            $headers,
            $query,
            (string) file_get_contents('php://input'),
        );
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('authorization');
        if ($auth !== null && preg_match('/^Bearer\s+(\S+)$/i', $auth, $m) === 1) {
            return $m[1];
        }
        return null;
    }

    /** Decoded JSON body; null when the body is empty, invalid, or not a JSON object. */
    public function json(): ?array
    {
        if ($this->rawBody === '') {
            return null;
        }
        $data = json_decode($this->rawBody, true);
        return is_array($data) ? $data : null;
    }
}
