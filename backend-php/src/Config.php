<?php
declare(strict_types=1);

namespace App;

/** Runtime configuration. Everything comes from environment variables (see .env.example). */
final class Config
{
    public function __construct(
        public readonly string $dbPath,
        public readonly string $mlUrl,
        public readonly string $corsOrigin,
        public readonly int $tokenTtlHours,
        public readonly float $mlTimeout,
        public readonly string $schemaPath,
    ) {
    }

    public static function fromEnv(): self
    {
        $get = static fn (string $k, string $d): string => ($v = getenv($k)) === false || $v === '' ? $d : $v;
        return new self(
            $get('DB_PATH', dirname(__DIR__) . '/data/app.sqlite'),
            rtrim($get('ML_SERVICE_URL', 'http://ml-service:5000'), '/'),
            $get('CORS_ORIGIN', '*'),
            (int) $get('TOKEN_TTL_HOURS', '24'),
            (float) $get('ML_TIMEOUT_SECONDS', '10'),
            dirname(__DIR__) . '/config/feature_schema.json',
        );
    }
}
