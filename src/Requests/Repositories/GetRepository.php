<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Requests\Repositories;

use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Request\CreatesDtoFromResponse;
use VincentAuger\DataCiteSdk\Data\RepositoryData;

/**
 * Get a Repository by ID
 *
 * Works on the public API. DataCite accepts the ID in either case
 * (e.g. 'DATACITE.DATACITE' or 'datacite.datacite').
 */
final class GetRepository extends Request
{
    use CreatesDtoFromResponse;

    protected Method $method = Method::GET;

    public function __construct(private readonly string $id) {}

    public function resolveEndpoint(): string
    {
        return '/repositories/'.$this->id;
    }

    public function createDtoFromResponse(Response $response): RepositoryData
    {
        /** @var array<string, mixed> $document */
        $document = $response->json();

        return RepositoryData::fromArray($document);
    }
}
