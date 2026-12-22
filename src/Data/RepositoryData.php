<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Data;

use DateTimeImmutable;
use VincentAuger\DataCiteSdk\Enums\ClientType;

/**
 * Repository data response.
 *
 * Represents a single Repository (client) from the DataCite Repositories API.
 */
final readonly class RepositoryData
{
    private const string DATE_FORMAT = 'Y-m-d\TH:i:s.v\Z';

    /**
     * @param  list<string>  $prefixIds
     */
    public function __construct(
        public string $id,
        public string $symbol,
        public string $name,
        public ?string $alternateName,
        public bool $isActive,
        public ClientType $clientType,
        public string $domains,
        public ?string $url,
        public ?string $re3data,
        public DateTimeImmutable $created,
        public DateTimeImmutable $updated,
        public array $prefixIds,
        public ?string $providerId,
        public ?int $doiCount,
        public ?int $prefixCount,
    ) {}

    /**
     * Build from a full JSON:API document (with top-level `data` and `meta`).
     *
     * @param  array<string, mixed>  $document
     */
    public static function fromArray(array $document): self
    {
        assert(is_array($document['data']));

        /** @var array<string, mixed> $data */
        $data = $document['data'];
        $meta = $document['meta'] ?? [];

        assert(is_string($data['id']));
        assert(is_array($data['attributes']));
        assert(is_array($meta));

        /** @var array<string, mixed> $attributes */
        $attributes = $data['attributes'];
        $relationships = $data['relationships'] ?? [];
        assert(is_array($relationships));

        $alternateName = $attributes['alternateName'] ?? null;
        $domains = $attributes['domains'] ?? '';
        $url = $attributes['url'] ?? null;
        $re3data = $attributes['re3data'] ?? null;
        $doiCount = $meta['doiCount'] ?? null;
        $prefixCount = $meta['prefixCount'] ?? null;

        assert(is_string($attributes['symbol']));
        assert(is_string($attributes['name']));
        assert(is_string($alternateName) || $alternateName === null);
        assert(is_bool($attributes['isActive']));
        $clientType = $attributes['clientType'] ?? null;
        if (! is_string($clientType)) {
            throw new \UnexpectedValueException('Repository response is missing a string clientType.');
        }
        assert(is_string($domains));
        assert(is_string($url) || $url === null);
        assert(is_string($re3data) || $re3data === null);
        assert(is_string($attributes['created']));
        assert(is_string($attributes['updated']));
        assert(is_numeric($doiCount) || $doiCount === null);
        assert(is_numeric($prefixCount) || $prefixCount === null);

        $prefixes = $relationships['prefixes'] ?? [];
        $provider = $relationships['provider'] ?? [];
        assert(is_array($prefixes));
        assert(is_array($provider));

        /** @var array<array<string, mixed>> $prefixesData */
        $prefixesData = $prefixes['data'] ?? [];
        $prefixIds = array_values(array_map(
            static function (array $prefix): string {
                assert(is_string($prefix['id']));

                return $prefix['id'];
            },
            $prefixesData,
        ));

        $providerData = $provider['data'] ?? null;
        assert(is_array($providerData) || $providerData === null);
        $providerId = $providerData['id'] ?? null;
        assert(is_string($providerId) || $providerId === null);

        return new self(
            id: $data['id'],
            symbol: $attributes['symbol'],
            name: $attributes['name'],
            alternateName: $alternateName,
            isActive: $attributes['isActive'],
            clientType: ClientType::from($clientType),
            domains: $domains,
            url: $url,
            re3data: $re3data,
            created: new DateTimeImmutable($attributes['created']),
            updated: new DateTimeImmutable($attributes['updated']),
            prefixIds: $prefixIds,
            providerId: $providerId,
            doiCount: $doiCount === null ? null : (int) $doiCount,
            prefixCount: $prefixCount === null ? null : (int) $prefixCount,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'symbol' => $this->symbol,
            'name' => $this->name,
            'alternateName' => $this->alternateName,
            'isActive' => $this->isActive,
            'clientType' => $this->clientType->value,
            'domains' => $this->domains,
            'url' => $this->url,
            're3data' => $this->re3data,
            'created' => $this->created->format(self::DATE_FORMAT),
            'updated' => $this->updated->format(self::DATE_FORMAT),
            'prefixIds' => $this->prefixIds,
            'providerId' => $this->providerId,
            'doiCount' => $this->doiCount,
            'prefixCount' => $this->prefixCount,
        ];
    }
}
