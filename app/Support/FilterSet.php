<?php

declare(strict_types=1);

namespace App\Support;

use CodeIgniter\HTTP\IncomingRequest;

class FilterSet
{
    private IncomingRequest $request;
    private string $prefix;

    /** @var array<string, array{allowed?: list<string>, default?: string, validate?: string}> */
    private array $schema;

    /**
     * @param array<string, array{allowed?: list<string>, default?: string, validate?: string}> $schema
     */
    public function __construct(IncomingRequest $request, array $schema = [], string $prefix = '')
    {
        $this->request = $request;
        $this->schema = $schema;
        $this->prefix = $prefix;
    }

    /**
     * Parse all fields defined in schema and return a flat array.
     *
     * @return array<string, mixed>
     */
    public function parse(): array
    {
        $result = [];

        foreach ($this->schema as $field => $config) {
            $result[$field] = $this->resolve($field, $config);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function withDefaults(array $overrides): array
    {
        return array_merge($this->parse(), $overrides);
    }

    private function resolve(string $field, array $config): mixed
    {
        $raw = $this->request->getGet($this->prefix . $field);

        if ($raw === null) {
            return $config['default'] ?? '';
        }

        $value = (string) $raw;

        if (isset($config['allowed'])) {
            return in_array($value, $config['allowed'], true) ? $value : ($config['default'] ?? '');
        }

        if (($config['validate'] ?? '') === 'date') {
            return QueryHelper::validDate($value);
        }

        if (($config['validate'] ?? '') === 'page') {
            return max(1, (int) $value);
        }

        if (($config['validate'] ?? '') === 'int') {
            return max(0, (int) $value);
        }

        return trim($value);
    }
}
