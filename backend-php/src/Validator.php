<?php
declare(strict_types=1);

namespace App;

/** Validates a loan application against config/feature_schema.json (25 fields). */
final class Validator
{
    /** @param list<array<string,mixed>> $schema */
    public function __construct(private readonly array $schema)
    {
    }

    public static function fromFile(string $path): self
    {
        $schema = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        return new self($schema);
    }

    /** @return list<array<string,mixed>> */
    public function schema(): array
    {
        return $this->schema;
    }

    /**
     * @param array<string,mixed> $data
     * @return array{0: array<string,mixed>, 1: list<string>} cleaned payload and a list of problems
     */
    public function validate(array $data): array
    {
        $names = array_map(static fn (array $f): string => (string) $f['name'], $this->schema);
        $problems = [];
        foreach (array_diff($names, array_keys($data)) as $missing) {
            $problems[] = "$missing: required";
        }
        foreach (array_diff(array_keys($data), $names) as $extra) {
            $problems[] = "$extra: unknown field";
        }
        if ($problems !== []) {
            return [[], $problems];
        }
        $clean = [];
        foreach ($this->schema as $field) {
            $name = (string) $field['name'];
            $value = $data[$name];
            if ($field['kind'] === 'number') {
                if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
                    $problems[] = "$name: must be a number";
                    continue;
                }
                $num = (float) $value;
                if (!is_finite($num)
                    || (isset($field['min']) && $num < (float) $field['min'])
                    || (isset($field['max']) && $num > (float) $field['max'])) {
                    $problems[] = "$name: out of range ({$field['min']} to {$field['max']})";
                    continue;
                }
                $clean[$name] = $num;
            } else {
                $allowed = array_map(static fn (array $o): string => (string) $o['value'], $field['options']);
                if (!is_string($value) || !in_array($value, $allowed, true)) {
                    $problems[] = "$name: not an allowed option";
                    continue;
                }
                $clean[$name] = $value;
            }
        }
        return [$problems === [] ? $clean : [], $problems];
    }
}
