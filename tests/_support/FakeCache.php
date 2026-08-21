<?php

namespace Tests\Support;

/**
 * Minimal in-memory cache stub for LoginGuardService unit tests.
 */
class FakeCache
{
    /** @var array<string, array{value:mixed,expires:int}> */
    protected array $store = [];

    public function get(string $key): mixed
    {
        if (! isset($this->store[$key])) {
            return null;
        }

        if ($this->store[$key]['expires'] > 0 && $this->store[$key]['expires'] < time()) {
            unset($this->store[$key]);

            return null;
        }

        return $this->store[$key]['value'];
    }

    public function save(string $key, mixed $value, int $ttl = 60): bool
    {
        $this->store[$key] = [
            'value'   => $value,
            'expires' => $ttl > 0 ? time() + $ttl : 0,
        ];

        return true;
    }

    public function delete(string $key): bool
    {
        unset($this->store[$key]);

        return true;
    }
}
