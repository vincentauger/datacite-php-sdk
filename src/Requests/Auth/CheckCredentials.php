<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Requests\Auth;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasFormBody;

/**
 * Check a Repository's credentials
 *
 * DataCite has no endpoint just for checking credentials, and ordinary reads
 * treat wrong Basic credentials as anonymous. POST /token with
 * grant_type=password answers 200 (with a short-lived token) when the
 * Repository ID and password are correct, and 400 when they aren't.
 * It stores nothing.
 *
 * The credentials are sent as form parameters, not Basic auth, so this works
 * on the public API. The response body holds a token: don't log or keep it.
 */
final class CheckCredentials extends Request implements HasBody
{
    use HasFormBody;

    #[\Override]
    protected Method $method = Method::POST;

    /**
     * @throws \InvalidArgumentException when the Repository ID or password is empty
     */
    public function __construct(
        private readonly string $repositoryId,
        #[\SensitiveParameter] private readonly string $password,
    ) {
        if (trim($this->repositoryId) === '') {
            throw new \InvalidArgumentException('Repository ID must not be empty.');
        }

        if ($this->password === '') {
            throw new \InvalidArgumentException('Password must not be empty.');
        }
    }

    public function resolveEndpoint(): string
    {
        return '/token';
    }

    /**
     * Override the connector's JSON:API Content-Type, which would otherwise win
     *
     * @return array<string, string>
     */
    #[\Override]
    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/x-www-form-urlencoded',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return [
            'grant_type' => 'password',
            'username' => $this->repositoryId,
            'password' => $this->password,
        ];
    }
}
