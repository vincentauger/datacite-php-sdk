<?php

declare(strict_types=1);

use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Tests\Fixtures\TokenFixture;
use VincentAuger\DataCiteSdk\Requests\Auth\CheckCredentials;

it('returns true for valid credentials', function (): void {

    $mockClient = new MockClient([
        CheckCredentials::class => new TokenFixture('auth/checkcredentials/valid'),
    ]);

    $client = $this->getPublicApiClient();
    $client->withMockClient($mockClient);

    $username = $_ENV['DATACITE_USERNAME'] ?? 'username';
    $password = $_ENV['DATACITE_PASSWORD'] ?? 'password';

    expect($client->checkCredentials($username, $password))->toBeTrue();
});

it('returns false for a wrong password', function (): void {

    $mockClient = new MockClient([
        CheckCredentials::class => new TokenFixture('auth/checkcredentials/wrong_password'),
    ]);

    $client = $this->getPublicApiClient();
    $client->withMockClient($mockClient);

    $username = $_ENV['DATACITE_USERNAME'] ?? 'username';

    expect($client->checkCredentials($username, 'definitely-not-the-password'))->toBeFalse();
});

it('throws on a server error', function (int $status): void {

    $mockClient = new MockClient([
        CheckCredentials::class => MockResponse::make(['errors' => [['status' => (string) $status]]], $status),
    ]);

    $client = $this->getPublicApiClient();
    $client->withMockClient($mockClient);

    expect(fn (): bool => $client->checkCredentials('example.repo', 'secret'))->toThrow(RequestException::class);
})->with([500, 502, 503]);

it('throws on an unexpected non-error status', function (): void {

    $mockClient = new MockClient([
        CheckCredentials::class => MockResponse::make('', 204),
    ]);

    $client = $this->getPublicApiClient();
    $client->withMockClient($mockClient);

    expect(fn (): bool => $client->checkCredentials('example.repo', 'secret'))->toThrow(UnexpectedValueException::class);
});

it('sends the credentials as a password grant form body', function (): void {

    $mockClient = new MockClient([
        CheckCredentials::class => MockResponse::make(['access_token' => 'x'], 200),
    ]);

    $client = $this->getPublicApiClient();
    $client->withMockClient($mockClient);

    $client->checkCredentials('example.repo', 'secret');

    $pending = $mockClient->getLastPendingRequest();

    expect($pending)->toBeInstanceOf(PendingRequest::class)
        ->and($pending->getMethod()->value)->toBe('POST')
        ->and($pending->getUrl())->toBe('https://api.test.datacite.org/token')
        ->and($pending->headers()->get('Content-Type'))->toBe('application/x-www-form-urlencoded')
        ->and($pending->headers()->get('Authorization'))->toBeNull()
        ->and((string) $pending->body())->toBe('grant_type=password&username=example.repo&password=secret');
});

it('rejects an empty repository ID or password', function (string $id, string $password): void {
    expect(fn (): CheckCredentials => new CheckCredentials($id, $password))->toThrow(InvalidArgumentException::class);
})->with([
    'empty ID' => ['', 'secret'],
    'blank ID' => ['   ', 'secret'],
    'empty password' => ['example.repo', ''],
]);

it('does not send a request when the input is empty', function (): void {

    $mockClient = new MockClient([
        CheckCredentials::class => MockResponse::make([], 200),
    ]);

    $client = $this->getPublicApiClient();
    $client->withMockClient($mockClient);

    expect(fn (): bool => $client->checkCredentials('', 'secret'))->toThrow(InvalidArgumentException::class);

    $mockClient->assertNothingSent();
});
