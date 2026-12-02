<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Data\Relationships;

final readonly class RelationshipData
{
    /**
     * @param  RelationshipItem[]  $references
     * @param  RelationshipItem[]  $citations
     * @param  RelationshipItem[]  $parts
     * @param  RelationshipItem[]  $partOf
     * @param  RelationshipItem[]  $versions
     * @param  RelationshipItem[]  $versionOf
     */
    public function __construct(
        public RelationshipClient $client,
        public ?RelationshipProvider $provider = null,
        public ?RelationshipMedia $media = null,
        public array $references = [],
        public array $citations = [],
        public array $parts = [],
        public array $partOf = [],
        public array $versions = [],
        public array $versionOf = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        assert(is_array($data['client']));
        assert(is_array($data['client']['data']));

        // Only client is always returned: list responses omit some or all of the others
        $provider = $data['provider'] ?? [];
        $media = $data['media'] ?? [];
        $references = $data['references'] ?? [];
        $citations = $data['citations'] ?? [];
        $parts = $data['parts'] ?? [];
        $partOf = $data['partOf'] ?? [];
        $versions = $data['versions'] ?? [];
        $versionOf = $data['versionOf'] ?? [];

        assert(is_array($provider));
        assert(is_array($media));
        assert(is_array($references));
        assert(is_array($citations));
        assert(is_array($parts));
        assert(is_array($partOf));
        assert(is_array($versions));
        assert(is_array($versionOf));

        /** @var array<string, mixed> $clientData */
        $clientData = $data['client']['data'];
        /** @var array<string, mixed>|null $providerData */
        $providerData = $provider['data'] ?? null;
        /** @var array<string, mixed>|null $mediaData */
        $mediaData = $media['data'] ?? null;
        /** @var array<array<string, mixed>> $referencesData */
        $referencesData = $references['data'] ?? [];
        /** @var array<array<string, mixed>> $citationsData */
        $citationsData = $citations['data'] ?? [];
        /** @var array<array<string, mixed>> $partsData */
        $partsData = $parts['data'] ?? [];
        /** @var array<array<string, mixed>> $partOfData */
        $partOfData = $partOf['data'] ?? [];
        /** @var array<array<string, mixed>> $versionsData */
        $versionsData = $versions['data'] ?? [];
        /** @var array<array<string, mixed>> $versionOfData */
        $versionOfData = $versionOf['data'] ?? [];

        return new self(
            client: RelationshipClient::fromArray($clientData),
            provider: $providerData ? RelationshipProvider::fromArray($providerData) : null,
            media: $mediaData ? RelationshipMedia::fromArray($mediaData) : null,
            references: array_map(
                RelationshipItem::fromArray(...),
                $referencesData
            ),
            citations: array_map(
                RelationshipItem::fromArray(...),
                $citationsData
            ),
            parts: array_map(
                RelationshipItem::fromArray(...),
                $partsData
            ),
            partOf: array_map(
                RelationshipItem::fromArray(...),
                $partOfData
            ),
            versions: array_map(
                RelationshipItem::fromArray(...),
                $versionsData
            ),
            versionOf: array_map(
                RelationshipItem::fromArray(...),
                $versionOfData
            ),
        );
    }
}
