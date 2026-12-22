<?php

declare(strict_types=1);

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use VincentAuger\DataCiteSdk\Data\RepositoryData;
use VincentAuger\DataCiteSdk\Enums\ClientType;
use VincentAuger\DataCiteSdk\Requests\Repositories\GetRepository;

it('can get a repository via the public API', function (): void {

    $mockClient = new MockClient([
        GetRepository::class => MockResponse::fixture('getrepository/datacite'),
    ]);

    $client = $this->getPublicApiClient();
    $client->withMockClient($mockClient);

    $response = $client->getRepository('DATACITE.DATACITE');

    expect($response->status())->toBe(200);

    $repository = $response->dto();

    expect($repository)->toBeInstanceOf(RepositoryData::class)
        ->and($repository->id)->toBe('datacite.datacite')
        ->and($repository->symbol)->toBe('DATACITE.DATACITE')
        ->and($repository->name)->toBe('DataCite Repository')
        ->and($repository->alternateName)->toBeNull()
        ->and($repository->isActive)->toBeTrue()
        ->and($repository->clientType)->toBe(ClientType::PERIODICAL)
        ->and($repository->domains)->toBe('*')
        ->and($repository->url)->toBeNull()
        ->and($repository->re3data)->toBeNull()
        ->and($repository->created->format('Y-m-d\TH:i:s.v\Z'))->toBe('2011-12-07T13:43:39.000Z')
        ->and($repository->updated->format('Y-m-d\TH:i:s.v\Z'))->toBe('2021-09-29T12:32:23.000Z')
        ->and($repository->prefixIds)->toBe(['10.5438', '10.70002', '10.70001', '10.80480'])
        ->and($repository->providerId)->toBe('datacite')
        ->and($repository->doiCount)->toBe(222)
        ->and($repository->prefixCount)->toBe(4)
        ->and($repository->toArray()['clientType'])->toBe('periodical');
});

it('returns 404 for an unknown repository', function (): void {

    $mockClient = new MockClient([
        GetRepository::class => MockResponse::fixture('getrepository/not_found'),
    ]);

    $client = $this->getPublicApiClient();
    $client->withMockClient($mockClient);

    $response = $client->send(new GetRepository('nope.nope'));

    expect($response->status())->toBe(404)
        ->and(fn () => $response->dtoOrFail())->toThrow(LogicException::class);
});

it('rejects an empty repository ID', function (string $id): void {
    expect(fn (): GetRepository => new GetRepository($id))->toThrow(InvalidArgumentException::class);
})->with(['', '   ']);

it('url-encodes the repository ID', function (): void {
    expect(new GetRepository('x?query=foo')->resolveEndpoint())->toBe('/repositories/x%3Fquery%3Dfoo')
        ->and(new GetRepository('datacite.datacite')->resolveEndpoint())->toBe('/repositories/datacite.datacite');
});

it('throws a clear error when clientType is null', function (): void {
    expect(fn (): RepositoryData => RepositoryData::fromArray([
        'data' => [
            'id' => 'example.repo',
            'attributes' => [
                'symbol' => 'EXAMPLE.REPO',
                'name' => 'Example',
                'isActive' => true,
                'clientType' => null,
                'created' => '2020-01-01T00:00:00.000Z',
                'updated' => '2020-01-02T00:00:00.000Z',
            ],
        ],
    ]))->toThrow(UnexpectedValueException::class);
});

it('tolerates missing optional fields', function (): void {

    $repository = RepositoryData::fromArray([
        'data' => [
            'id' => 'example.repo',
            'type' => 'repositories',
            'attributes' => [
                'symbol' => 'EXAMPLE.REPO',
                'name' => 'Example',
                'isActive' => false,
                'clientType' => 'repository',
                'created' => '2020-01-01T00:00:00.000Z',
                'updated' => '2020-01-02T00:00:00.000Z',
            ],
        ],
    ]);

    expect($repository->alternateName)->toBeNull()
        ->and($repository->domains)->toBe('')
        ->and($repository->url)->toBeNull()
        ->and($repository->re3data)->toBeNull()
        ->and($repository->prefixIds)->toBe([])
        ->and($repository->providerId)->toBeNull()
        ->and($repository->doiCount)->toBeNull()
        ->and($repository->prefixCount)->toBeNull();
});
