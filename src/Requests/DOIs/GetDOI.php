<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Requests\DOIs;

use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Request\CreatesDtoFromResponse;
use VincentAuger\DataCiteSdk\Data\DOIData;
use VincentAuger\DataCiteSdk\Traits\Requests\HasAdditionalInformation;

final class GetDOI extends Request
{
    use CreatesDtoFromResponse;
    use HasAdditionalInformation;

    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(private string $doi) {}

    public function resolveEndpoint(): string
    {
        return '/dois/'.$this->doi;
    }

    public function createDtoFromResponse(Response $response): DOIData
    {
        /** @var array<string, mixed> $data */
        $data = $response->json('data');

        return DOIData::fromArray($data);
    }
}
