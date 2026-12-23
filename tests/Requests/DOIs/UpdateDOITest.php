<?php

declare(strict_types=1);

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use VincentAuger\DataCiteSdk\Data\Affiliations\PublisherData;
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
    expect($response->getPsrRequest()->getUri()->getQuery())->toBe('');

});

it('sends the affiliation and publisher query parameters on update', function (): void {

    $mockClient = new MockClient([
        UpdateDOI::class => MockResponse::fixture('member/updatedoi_affiliation_publisher'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $request = new UpdateDOI('10.82785/by44-x191', new UpdateDOIInput(url: 'https://example.com/updated'))
        ->withAffiliation()
        ->withPublisher();

    $response = $client->send($request);

    parse_str($response->getPsrRequest()->getUri()->getQuery(), $query);

    expect($query)->toBe(['affiliation' => 'true', 'publisher' => 'true']);
});

it('keeps affiliation and publisher identifiers from an update response', function (): void {

    $mockClient = new MockClient([
        UpdateDOI::class => MockResponse::fixture('member/updatedoi_affiliation_publisher'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $response = $client->updateDOI(
        '10.82785/by44-x191',
        new UpdateDOIInput(url: 'https://example.com/updated'),
        affiliation: true,
        publisher: true,
    );

    parse_str($response->getPsrRequest()->getUri()->getQuery(), $query);

    expect($response->status())->toBe(200)
        ->and($query)->toBe(['affiliation' => 'true', 'publisher' => 'true']);

    /** @var DOIData $doi */
    $doi = $response->dto();

    expect($doi->url)->toBe('https://example.com/updated')
        ->and($doi->publisher)->toBeInstanceOf(PublisherData::class)
        ->and($doi->publisher->publisherIdentifier)->toBe('https://ror.org/02qa1x782')
        ->and($doi->publisher->publisherIdentifierScheme)->toBe('ROR')
        ->and($doi->creators[0]->affiliation)->toHaveCount(1)
        ->and($doi->creators[0]->affiliation[0]->affiliationIdentifier)->toBe('https://ror.org/02qa1x782')
        ->and($doi->creators[0]->affiliation[0]->affiliationIdentifierScheme)->toBe('ROR');
});
