<?php

declare(strict_types=1);

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use VincentAuger\DataCiteSdk\Data\Affiliations\Affiliation;
use VincentAuger\DataCiteSdk\Data\Affiliations\PublisherData;
use VincentAuger\DataCiteSdk\Data\CreateDOIInput;
use VincentAuger\DataCiteSdk\Data\DOIData;
use VincentAuger\DataCiteSdk\Data\Identifiers\NameIdentifier;
use VincentAuger\DataCiteSdk\Data\Metadata\Creator;
use VincentAuger\DataCiteSdk\Data\Metadata\ResourceType;
use VincentAuger\DataCiteSdk\Data\Metadata\Title;
use VincentAuger\DataCiteSdk\DataCite;
use VincentAuger\DataCiteSdk\Enums\ApiVersion;
use VincentAuger\DataCiteSdk\Enums\NameType;
use VincentAuger\DataCiteSdk\Enums\ResourceTypeGeneral;
use VincentAuger\DataCiteSdk\Requests\DOIs\CreateDOI;

it('throws exception when using public API for member-only endpoint', function (): void {
    $publicClient = new DataCite(
        apiVersion: ApiVersion::PUBLIC
    );

    $creator = new Creator(name: 'Test Creator');
    $title = new Title(title: 'Test Title');

    $doiInput = new CreateDOIInput(
        prefix: '10.5438',
        creators: [$creator],
        titles: [$title],
        publicationYear: 2025,
        publisher: 'Test Publisher',
        types: new ResourceType(resourceTypeGeneral: ResourceTypeGeneral::TEXT),
        url: 'https://example.com'
    );

    $request = new CreateDOI($doiInput);

    expect(fn (): Response => $publicClient->send($request))
        ->toThrow(
            RuntimeException::class,
            'requires member API authentication'
        );
});

it('can create a doi via the member API endpoint', function (): void {

    $mockClient = new MockClient([
        CreateDOI::class => MockResponse::fixture('member/createdoi'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $creator = new Creator(
        name: 'Vincent Auger',
        nameType: NameType::PERSONAL,
        givenName: 'Vincent',
        familyName: 'Auger',
        nameIdentifiers: [new NameIdentifier(
            schemeUri: 'https://orcid.org/',
            nameIdentifier: 'https://orcid.org/0000-0002-0595-6576',
            nameIdentifierScheme: 'ORCID'
        )],
    );

    $title = new Title(
        title: 'An example title',
        lang: 'en'
    );

    $doiInput = new CreateDOIInput(
        prefix: '10.82785',
        creators: [$creator],
        titles: [$title],
        publicationYear: 2025,
        publisher: 'test publisher',
        types: new ResourceType(
            resourceTypeGeneral: ResourceTypeGeneral::TEXT,
            resourceType: 'test data'
        ),
        url: 'https://example.com',
    );

    $request = new CreateDOI($doiInput);
    $response = $client->send($request);

    expect($response->status())->toBe(201);

    $doi = $response->dto();

    // Drafts have not been registered yet, so DataCite returns "registered": null
    expect($doi)->toBeInstanceOf(DOIData::class)
        ->and($doi->state)->toBe('draft')
        ->and($doi->registered)->toBeNull();

    expect($response->getPsrRequest()->getUri()->getQuery())->toBe('');

});

function affiliationPublisherInput(): CreateDOIInput
{
    return new CreateDOIInput(
        prefix: '10.82785',
        creators: [new Creator(
            name: 'Doe, Jane',
            nameType: NameType::PERSONAL,
            givenName: 'Jane',
            familyName: 'Doe',
            affiliation: [new Affiliation(
                name: 'Fisheries and Oceans Canada',
                schemeUri: 'https://ror.org',
                affiliationIdentifier: 'https://ror.org/02qa1x782',
                affiliationIdentifierScheme: 'ROR',
            )],
        )],
        titles: [new Title(title: 'datacite-php-sdk test: affiliation and publisher on create', lang: 'en')],
        publicationYear: 2025,
        publisher: new PublisherData(
            name: 'Fisheries and Oceans Canada',
            lang: 'en',
            schemeUri: 'https://ror.org/',
            publisherIdentifier: 'https://ror.org/02qa1x782',
            publisherIdentifierScheme: 'ROR',
        ),
        types: new ResourceType(resourceTypeGeneral: ResourceTypeGeneral::DATASET),
        url: 'https://example.com',
    );
}

it('sends the affiliation and publisher query parameters on create', function (): void {

    $mockClient = new MockClient([
        CreateDOI::class => MockResponse::fixture('member/createdoi_affiliation_publisher'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $request = new CreateDOI(affiliationPublisherInput())
        ->withAffiliation()
        ->withPublisher();

    $response = $client->send($request);

    parse_str($response->getPsrRequest()->getUri()->getQuery(), $query);

    expect($query)->toBe(['affiliation' => 'true', 'publisher' => 'true']);
});

it('keeps affiliation and publisher identifiers from a create response', function (): void {

    $mockClient = new MockClient([
        CreateDOI::class => MockResponse::fixture('member/createdoi_affiliation_publisher'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $response = $client->createDOI(affiliationPublisherInput(), affiliation: true, publisher: true);

    parse_str($response->getPsrRequest()->getUri()->getQuery(), $query);

    expect($response->status())->toBe(201)
        ->and($query)->toBe(['affiliation' => 'true', 'publisher' => 'true']);

    /** @var DOIData $doi */
    $doi = $response->dto();

    expect($doi->state)->toBe('draft')
        ->and($doi->publisher)->toBeInstanceOf(PublisherData::class)
        ->and($doi->publisher->name)->toBe('Fisheries and Oceans Canada')
        ->and($doi->publisher->publisherIdentifier)->toBe('https://ror.org/02qa1x782')
        ->and($doi->publisher->publisherIdentifierScheme)->toBe('ROR')
        ->and($doi->creators[0]->affiliation)->toHaveCount(1)
        ->and($doi->creators[0]->affiliation[0]->name)->toBe('Fisheries and Oceans Canada')
        ->and($doi->creators[0]->affiliation[0]->affiliationIdentifier)->toBe('https://ror.org/02qa1x782')
        ->and($doi->creators[0]->affiliation[0]->affiliationIdentifierScheme)->toBe('ROR');
});

it('sends only the prefix for a draft created with only a prefix', function (): void {
    $input = new CreateDOIInput(prefix: '10.82785');

    expect($input->toArray())->toBe(['prefix' => '10.82785']);
});

it('sends only the doi for a draft created with only a doi', function (): void {
    $input = new CreateDOIInput(doi: '10.82785/sdk-issue10-e9b2bc');

    expect($input->toArray())->toBe(['doi' => '10.82785/sdk-issue10-e9b2bc']);
});

it('refuses a create input with neither a prefix nor a doi', function (?string $prefix, ?string $doi): void {
    expect(fn (): CreateDOIInput => new CreateDOIInput(prefix: $prefix, url: 'https://example.com', doi: $doi))
        ->toThrow(InvalidArgumentException::class, 'prefix or a DOI');
})->with([
    'neither' => [null, null],
    'empty prefix' => ['', null],
    'blank prefix and doi' => ['  ', ' '],
]);

it('creates and reads a bare draft', function (string $fixture, CreateDOIInput $input, string $expectedDoi, string $assertions): void {

    $mockClient = new MockClient([
        CreateDOI::class => MockResponse::fixture($fixture),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $response = $client->send(new CreateDOI($input));

    expect($mockClient->getLastPendingRequest()?->body()?->all())->toBe([
        'data' => ['type' => 'dois', 'attributes' => $input->toArray()],
    ]);
    expect($response->status())->toBe(201);

    /** @var DOIData $doi */
    $doi = withAssertions($assertions, fn (): mixed => $response->dto());

    expect($doi)->toBeInstanceOf(DOIData::class)
        ->and($doi->doi)->toBe($expectedDoi)
        ->and($doi->state)->toBe('draft')
        ->and($doi->url)->toBeNull()
        ->and($doi->types)->toBeNull()
        ->and($doi->publicationYear)->toBeNull()
        ->and($doi->publisher)->toBeNull()
        ->and($doi->titles)->toBe([])
        ->and($doi->creators)->toBe([]);

})->with([
    'only a prefix' => ['member/createdoi/prefix_only', fn (): CreateDOIInput => new CreateDOIInput(prefix: '10.82785'), '10.82785/3s08-6j68'],
    'only a doi' => ['member/createdoi/doi_only', fn (): CreateDOIInput => new CreateDOIInput(doi: '10.82785/sdk-issue10-e9b2bc'), '10.82785/sdk-issue10-e9b2bc'],
])->with([
    'assertions on' => '1',
    'assertions off' => '0',
]);

it('sends content URLs as a list when creating a doi', function (): void {
    $mockClient = new MockClient([
        CreateDOI::class => MockResponse::fixture('member/createdoi'),
    ]);

    $client = $this->getMemberApiClient();
    $client->withMockClient($mockClient);

    $doiInput = new CreateDOIInput(
        prefix: '10.82785',
        creators: [new Creator(name: 'Test Creator')],
        titles: [new Title(title: 'Test Title')],
        publicationYear: 2025,
        publisher: 'test publisher',
        types: new ResourceType(resourceTypeGeneral: ResourceTypeGeneral::DATASET),
        url: 'https://example.com',
        contentUrl: [
            'https://example.com/data.csv',
            'https://example.com/data.json',
        ],
    );

    $response = $client->send(new CreateDOI($doiInput));

    expect($response->getPendingRequest()->body()->all()['data']['attributes']['contentUrl'])->toBe([
        'https://example.com/data.csv',
        'https://example.com/data.json',
    ]);
});

it('omits content URLs when creating a doi without them', function (): void {
    $doiInput = new CreateDOIInput(
        prefix: '10.82785',
        creators: [new Creator(name: 'Test Creator')],
        titles: [new Title(title: 'Test Title')],
        publicationYear: 2025,
        publisher: 'test publisher',
        types: new ResourceType(resourceTypeGeneral: ResourceTypeGeneral::DATASET),
        url: 'https://example.com',
    );

    expect($doiInput->toArray())->not->toHaveKey('contentUrl');
});
