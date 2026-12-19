<?php
declare(strict_types=1);

namespace Tests;

use App\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    private Validator $validator;
    /** @var array<string,mixed> */
    private array $payload;

    protected function setUp(): void
    {
        $this->validator = Validator::fromFile(dirname(__DIR__) . '/config/feature_schema.json');
        $this->payload = json_decode((string) file_get_contents(__DIR__ . '/payload.json'), true);
    }

    public function testSchemaHas25Fields(): void
    {
        $this->assertCount(25, $this->validator->schema());
    }

    public function testValidPayloadPasses(): void
    {
        [$clean, $problems] = $this->validator->validate($this->payload);
        $this->assertSame([], $problems);
        $this->assertCount(25, $clean);
        $this->assertIsFloat($clean['income']);
    }

    public function testMissingAndExtraFieldsAreReported(): void
    {
        $data = $this->payload;
        unset($data['income']);
        $data['hacker'] = 1;
        [, $problems] = $this->validator->validate($data);
        $this->assertContains('income: required', $problems);
        $this->assertContains('hacker: unknown field', $problems);
    }

    public function testBadOptionAndBadNumberAreRejected(): void
    {
        $data = $this->payload;
        $data['Region'] = 'Mars';
        $data['income'] = 'abc';
        $data['Credit_Score'] = 5000;
        [$clean, $problems] = $this->validator->validate($data);
        $this->assertSame([], $clean);
        $this->assertCount(3, $problems);
    }
}
