<?php
declare(strict_types=1);

namespace App\Ml;

interface MlClient
{
    /** @throws MlUnavailable */
    public function health(): array;

    /** @throws MlUnavailable */
    public function modelInfo(): array;

    /**
     * @param array<string,mixed> $payload the 25 validated loan-application fields
     * @throws MlUnavailable
     */
    public function predict(array $payload): array;
}
