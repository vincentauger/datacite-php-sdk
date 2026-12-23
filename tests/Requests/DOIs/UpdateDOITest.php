<?php

declare(strict_types=1);

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use VincentAuger\DataCiteSdk\Data\Affiliations\PublisherData;
use VincentAuger\DataCiteSdk\Data\DOIData;
use VincentAuger\DataCiteSdk\Data\Metadata\Title;
use VincentAuger\DataCiteSdk\Data\UpdateDOIInput;
use VincentAuger\DataCiteSdk\DataCite;
use VincentAuger\DataCiteSdk\Enums\ApiVersion;
use VincentAuger\DataCiteSdk\Enums\ClearableField;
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

it('sends cleared fields as null and leaves unset fields out of the request', function (): void {
    $doiInput = new UpdateDOIInput(
        titles: [new Title('Kept title')],
        clear: [ClearableField::LANGUAGE, ClearableField::PUBLISHER],
    );

    $attributes = (new UpdateDOI('10.82785/s88d-4c47', $doiInput))->body()->all()['data']['attributes'];

    expect($attributes)->toBe([
        'titles' => [['title' => 'Kept title']],
        'language' => null,
        'publisher' => ['name' => null],
    ]);
});

it('can clear single values of a draft doi via the member API endpoint', function (): void {

    $mockClient = new MockClient([
        UpdateDOI::class => MockResponse::fixture('member/updatedoi_clear'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $doiInput = new UpdateDOIInput(clear: [
        ClearableField::LANGUAGE,
        ClearableField::VERSION,
        ClearableField::URL,
        ClearableField::PUBLICATION_YEAR,
        ClearableField::PUBLISHER,
    ]);

    $response = $client->send(new UpdateDOI('10.82785/s88d-4c47', $doiInput));

    expect($response->status())->toBe(200);

    /** @var DOIData $dto */
    $dto = $response->dto();

    expect($dto->state)->toBe('draft')
        ->and($dto->language)->toBeNull()
        ->and($dto->version)->toBeNull()
        ->and($dto->url)->toBeNull()
        ->and($dto->publicationYear)->toBeNull()
        ->and($dto->publisher)->toBeNull();
});
