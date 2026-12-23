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
