<?php
declare(strict_types=1);

namespace Tests;

use App\Ml\MlClient;
use App\Ml\MlUnavailable;

/** Deterministic stand-in for the Flask model service (used by unit tests). */
final class FakeMlClient implements MlClient
{
    public bool $down = false;

    public function health(): array
    {
        return $this->down ? throw new MlUnavailable('down') : ['status' => 'ok'];
    }

    public function modelInfo(): array
    {
        return $this->down ? throw new MlUnavailable('down') : ['leakage_aware' => ['title' => 'fake']];
    }

    public function predict(array $payload): array
    {
        if ($this->down) {
            throw new MlUnavailable('down');
        }
        $p = $payload['Credit_Score'] < 600 ? 0.62 : 0.08;
        return [
            'prediction' => $p >= 0.17 ? 1 : 0,
            'label' => $p >= 0.17 ? 'Likely to default' : 'Will repay',
            'default_probability' => $p,
            'threshold' => 0.17,
            'risk_band' => $p >= 0.5 ? 'High' : 'Low',
            'explanation' => [],
            'ignored_inputs' => [],
            'model_version' => 'fake',
            'baseline' => ['default_probability' => $p, 'prediction' => 0, 'threshold' => 0.5, 'label' => 'x', 'title' => 'x'],
        ];
    }
}
