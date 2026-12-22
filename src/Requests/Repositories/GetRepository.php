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

    #[\Override]
    protected Method $method = Method::GET;

    /**
     * @throws \InvalidArgumentException when the ID is empty
     */
    public function __construct(private readonly string $id)
    {
        if (trim($this->id) === '') {
            throw new \InvalidArgumentException('Repository ID must not be empty.');
        }
    }

    public function resolveEndpoint(): string
    {
        return '/repositories/'.rawurlencode($this->id);
    }

    public function createDtoFromResponse(Response $response): RepositoryData
    {
        /** @var array<string, mixed> $document */
        $document = $response->json();

        return RepositoryData::fromArray($document);
    }
}
