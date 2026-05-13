<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Headers required for JSON `/api/*` routes (see EnsureMasterHeader).
     *
     * @return array<string, string>
     */
    protected function masterApiHeaders(): array
    {
        return [
            'Master' => (string) config('services.master.token'),
        ];
    }
}
