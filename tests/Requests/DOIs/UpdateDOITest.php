<?php

declare(strict_types=1);

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use VincentAuger\DataCiteSdk\Data\DOIData;
use VincentAuger\DataCiteSdk\Data\UpdateDOIInput;
use VincentAuger\DataCiteSdk\DataCite;
use VincentAuger\DataCiteSdk\Enums\ApiVersion;
use VincentAuger\DataCiteSdk\Requests\DOIs\UpdateDOI;

it('throws exception when using public API for member-only endpoint', function (): void {
    $publicClient = new DataCite(
        apiVersion: ApiVersion::PUBLIC
    );

    $doiInput = new UpdateDOIInput(
        url: 'https://example.com'
    );

    $request = new UpdateDOI('10.82785/pct3-b846', $doiInput);

    expect(fn (): Response => $publicClient->send($request))
        ->toThrow(
            RuntimeException::class,
            'requires member API authentication'
        );
});

it('can update a doi via the member API endpoint', function (): void {

    $mockClient = new MockClient([
        UpdateDOI::class => MockResponse::fixture('member/updatedoi'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $doiInput = new UpdateDOIInput(url: 'https://www.test2.com');

    $request = new UpdateDOI('10.82785/pct3-b846', $doiInput);
    $response = $client->send($request);

    /** @var DOIData $dto */
    $dto = $response->dto();

    expect($response->status())->toBe(200);
    expect($dto->url)->toBe('https://www.test2.com');

});

it('can read a bare draft returned by an update', function (string $assertions): void {

    $mockClient = new MockClient([
        UpdateDOI::class => MockResponse::fixture('member/updatedoi/bare_draft'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $response = $client->send(new UpdateDOI('10.82785/sdk-issue10-e9b2bc', new UpdateDOIInput(language: 'en')));

    expect($response->status())->toBe(200);

    /** @var DOIData $dto */
    $dto = withAssertions($assertions, fn (): mixed => $response->dto());

    expect($dto)->toBeInstanceOf(DOIData::class)
        ->and($dto->doi)->toBe('10.82785/sdk-issue10-e9b2bc')
        ->and($dto->language)->toBe('en')
        ->and($dto->url)->toBeNull()
        ->and($dto->types)->toBeNull()
        ->and($dto->publicationYear)->toBeNull()
        ->and($dto->publisher)->toBeNull()
        ->and($dto->titles)->toBe([]);

})->with([
    'assertions on' => '1',
    'assertions off' => '0',
]);

it('sends content URLs as a list when updating a doi', function (): void {
    $mockClient = new MockClient([
        UpdateDOI::class => MockResponse::fixture('member/updatedoi'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $doiInput = new UpdateDOIInput(contentUrl: [
        'https://example.com/data.csv',
        'https://example.com/data.json',
    ]);

    $response = $client->send(new UpdateDOI('10.82785/pct3-b846', $doiInput));

    expect($response->getPendingRequest()->body()->all()['data']['attributes']['contentUrl'])->toBe([
        'https://example.com/data.csv',
        'https://example.com/data.json',
    ]);
});
