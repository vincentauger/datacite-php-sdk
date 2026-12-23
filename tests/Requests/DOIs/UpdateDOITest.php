<?php

declare(strict_types=1);

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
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

    // Read the raw attributes: DOIData can't hold a draft missing url, publicationYear or publisher yet (#10)
    /** @var array<string, mixed> $attributes */
    $attributes = $response->json('data.attributes');

    expect($response->status())->toBe(200);
    expect($attributes['state'])->toBe('draft');
    expect($attributes['language'])->toBeNull();
    expect($attributes['version'])->toBeNull();
    expect($attributes['url'])->toBeNull();
    expect($attributes['publicationYear'])->toBeNull();
    expect($attributes['publisher'])->toBeNull();

});
