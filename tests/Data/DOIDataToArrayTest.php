<?php

declare(strict_types=1);

use VincentAuger\DataCiteSdk\Data\Affiliations\Affiliation;
use VincentAuger\DataCiteSdk\Data\DOIData;
use VincentAuger\DataCiteSdk\Data\Identifiers\NameIdentifier;
use VincentAuger\DataCiteSdk\Data\Metadata\Creator;
use VincentAuger\DataCiteSdk\Data\Metadata\Title;
use VincentAuger\DataCiteSdk\Enums\NameType;
use VincentAuger\DataCiteSdk\Enums\TitleType;

test('it can serialize a simple DOI to array', function (): void {
    $fixtureJson = file_get_contents(__DIR__.'/../Fixtures/Saloon/getdoi.json');
    $fixtureData = json_decode($fixtureJson, true);
    $responseData = json_decode((string) $fixtureData['data'], true);

    $doiData = DOIData::fromArray($responseData['data']);

    $serialized = $doiData->toArray();

    expect($serialized)->toBeArray()
        ->and($serialized)->toHaveKey('data')
        ->and($serialized['data'])->toHaveKey('type')
        ->and($serialized['data']['type'])->toBe('dois')
        ->and($serialized['data'])->toHaveKey('attributes')
        ->and($serialized['data']['attributes'])->toHaveKey('doi')
        ->and($serialized['data']['attributes'])->toHaveKey('creators')
        ->and($serialized['data']['attributes'])->toHaveKey('titles')
        ->and($serialized['data']['attributes'])->toHaveKey('publisher')
        ->and($serialized['data']['attributes'])->toHaveKey('publicationYear');
});

test('DOIData toArray leaves out what a bare draft does not have', function (): void {
    $fixtureJson = file_get_contents(__DIR__.'/../Fixtures/Saloon/member/getdoi/bare_draft.json');
    $fixtureData = json_decode($fixtureJson, true);
    $responseData = json_decode((string) $fixtureData['data'], true);

    $attributes = DOIData::fromArray($responseData['data'])->toArray()['data']['attributes'];

    expect($attributes['doi'])->toBe('10.82785/sdk-issue10-e9b2bc')
        ->and($attributes)->not->toHaveKeys(['url', 'types', 'publicationYear', 'publisher', 'titles']);
});

test('DOIData reads a draft response with url, types, publicationYear, publisher and titles missing', function (string $assertions): void {
    $fixtureJson = file_get_contents(__DIR__.'/../Fixtures/Saloon/member/getdoi/bare_draft.json');
    $fixtureData = json_decode($fixtureJson, true);
    $responseData = json_decode((string) $fixtureData['data'], true);

    unset(
        $responseData['data']['attributes']['url'],
        $responseData['data']['attributes']['types'],
        $responseData['data']['attributes']['publicationYear'],
        $responseData['data']['attributes']['publisher'],
        $responseData['data']['attributes']['titles'],
    );

    $doi = withAssertions($assertions, fn (): DOIData => DOIData::fromArray($responseData['data']));

    expect($doi->url)->toBeNull()
        ->and($doi->types)->toBeNull()
        ->and($doi->publicationYear)->toBeNull()
        ->and($doi->publisher)->toBeNull()
        ->and($doi->titles)->toBe([]);
})->with([
    'assertions on' => '1',
    'assertions off' => '0',
]);

test('Creator can be serialized to array', function (): void {
    $affiliation = new Affiliation(
        name: 'Example University',
        schemeUri: 'https://ror.org',
        affiliationIdentifier: 'https://ror.org/03yrm5c26',
        affiliationIdentifierScheme: 'ROR'
    );

    $nameIdentifier = new NameIdentifier(
        schemeUri: 'https://orcid.org',
        nameIdentifier: 'https://orcid.org/0000-0002-1825-0097',
        nameIdentifierScheme: 'ORCID'
    );

    $creator = new Creator(
        name: 'John Doe',
        nameType: NameType::PERSONAL,
        givenName: 'John',
        familyName: 'Doe',
        affiliation: [$affiliation],
        nameIdentifiers: [$nameIdentifier],
    );

    $array = $creator->toArray();

    expect($array)->toBe([
        'name' => 'John Doe',
        'nameType' => 'Personal',
        'givenName' => 'John',
        'familyName' => 'Doe',
        'affiliation' => [
            [
                'name' => 'Example University',
                'schemeUri' => 'https://ror.org',
                'affiliationIdentifier' => 'https://ror.org/03yrm5c26',
                'affiliationIdentifierScheme' => 'ROR',
            ],
        ],
        'nameIdentifiers' => [
            [
                'nameIdentifier' => 'https://orcid.org/0000-0002-1825-0097',
                'nameIdentifierScheme' => 'ORCID',
                'schemeUri' => 'https://orcid.org',
            ],
        ],
    ]);
});

test('Title can be serialized to array', function (): void {
    $title = new Title(
        title: 'Test Title',
        lang: 'en',
        titleType: TitleType::SUBTITLE
    );

    $array = $title->toArray();

    expect($array)->toBe([
        'title' => 'Test Title',
        'lang' => 'en',
        'titleType' => 'Subtitle',
    ]);
});

test('DOIData reads and serializes several content URLs', function (): void {
    $fixtureJson = file_get_contents(__DIR__.'/../Fixtures/Saloon/getdoi.json');
    $fixtureData = json_decode($fixtureJson, true);
    $responseData = json_decode((string) $fixtureData['data'], true);

    $responseData['data']['attributes']['contentUrl'] = [
        'https://example.com/data.csv',
        'https://example.com/data.json',
    ];

    $doiData = DOIData::fromArray($responseData['data']);

    expect($doiData->contentUrl)->toBe([
        'https://example.com/data.csv',
        'https://example.com/data.json',
    ]);

    expect($doiData->toArray()['data']['attributes']['contentUrl'])->toBe([
        'https://example.com/data.csv',
        'https://example.com/data.json',
    ]);
});

test('DOIData accepts a null content URL and omits it when serializing', function (): void {
    $fixtureJson = file_get_contents(__DIR__.'/../Fixtures/Saloon/getdoi.json');
    $fixtureData = json_decode($fixtureJson, true);
    $responseData = json_decode((string) $fixtureData['data'], true);

    $responseData['data']['attributes']['contentUrl'] = null;

    $doiData = DOIData::fromArray($responseData['data']);

    expect($doiData->contentUrl)->toBeNull()
        ->and($doiData->toArray()['data']['attributes'])->not->toHaveKey('contentUrl');
});

test('DOIData accepts a missing content URL', function (): void {
    $fixtureJson = file_get_contents(__DIR__.'/../Fixtures/Saloon/getdoi.json');
    $fixtureData = json_decode($fixtureJson, true);
    $responseData = json_decode((string) $fixtureData['data'], true);

    unset($responseData['data']['attributes']['contentUrl']);

    expect(DOIData::fromArray($responseData['data'])->contentUrl)->toBeNull();
});

test('DOIData rejects a content URL list with non-string entries', function (): void {
    $fixtureJson = file_get_contents(__DIR__.'/../Fixtures/Saloon/getdoi.json');
    $fixtureData = json_decode($fixtureJson, true);
    $responseData = json_decode((string) $fixtureData['data'], true);

    $responseData['data']['attributes']['contentUrl'] = ['https://example.com/data.csv', 42];

    expect(fn (): DOIData => DOIData::fromArray($responseData['data']))->toThrow(AssertionError::class);
});

test('DOIData toArray omits empty arrays', function (): void {
    $fixtureJson = file_get_contents(__DIR__.'/../Fixtures/Saloon/getdoi.json');
    $fixtureData = json_decode($fixtureJson, true);
    $responseData = json_decode((string) $fixtureData['data'], true);

    $doiData = DOIData::fromArray($responseData['data']);

    $serialized = $doiData->toArray();

    if (count($doiData->subjects) === 0) {
        expect($serialized['data']['attributes'])->not->toHaveKey('subjects');
    }
});
