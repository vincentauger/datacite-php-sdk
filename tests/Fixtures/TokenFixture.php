<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Saloon\Http\Faking\Fixture;

/**
 * Fixture for POST /token that redacts the token before it is saved
 */
final class TokenFixture extends Fixture
{
    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function defineSensitiveHeaders(): array
    {
        return [
            'Authorization' => 'REDACTED',
            'Set-Cookie' => 'REDACTED',
        ];
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function defineSensitiveJsonParameters(): array
    {
        return [
            'access_token' => 'REDACTED',
            'token' => 'REDACTED',
        ];
    }

    /**
     * Catch any JWT that appears elsewhere in the body
     *
     * @return array<string, string>
     */
    #[\Override]
    protected function defineSensitiveRegexPatterns(): array
    {
        return [
            '/eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]*/' => 'REDACTED',
        ];
    }
}
