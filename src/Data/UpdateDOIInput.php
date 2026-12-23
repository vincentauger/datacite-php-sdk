<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Data;

use VincentAuger\DataCiteSdk\Data\Affiliations\PublisherData;
use VincentAuger\DataCiteSdk\Data\GeoLocation\GeoLocation;
use VincentAuger\DataCiteSdk\Data\Identifiers\AlternateIdentifier;
use VincentAuger\DataCiteSdk\Data\Identifiers\RelatedIdentifier;
use VincentAuger\DataCiteSdk\Data\Identifiers\RelatedItem;
use VincentAuger\DataCiteSdk\Data\Metadata\Contributor;
use VincentAuger\DataCiteSdk\Data\Metadata\Creator;
use VincentAuger\DataCiteSdk\Data\Metadata\Date;
use VincentAuger\DataCiteSdk\Data\Metadata\Description;
use VincentAuger\DataCiteSdk\Data\Metadata\FundingReference;
use VincentAuger\DataCiteSdk\Data\Metadata\ResourceType;
use VincentAuger\DataCiteSdk\Data\Metadata\RightsList;
use VincentAuger\DataCiteSdk\Data\Metadata\Subject;
use VincentAuger\DataCiteSdk\Data\Metadata\Title;
use VincentAuger\DataCiteSdk\Enums\ClearableField;
use VincentAuger\DataCiteSdk\Enums\DOIEvent;

/**
 * Input DTO for creating  DOI metadata.
 * All fields are optional to support both full creates and partial updates.
 * DataCite API will validate mandatory fields based on operation type.
 *
 * DataCite keeps any attribute an update leaves out, so a null argument
 * leaves the attribute unchanged. To remove a single value, list it in $clear:
 *
 *     new UpdateDOIInput(clear: [ClearableField::LANGUAGE, ClearableField::VERSION]);
 *
 * To empty a list (titles, subjects, ...), pass an empty array instead.
 */
final readonly class UpdateDOIInput
{
    /**
     * @param  array<Creator>  $creators
     * @param  array<Title>  $titles
     * @param  array<AlternateIdentifier>|null  $alternateIdentifiers
     * @param  array<Subject>|null  $subjects
     * @param  array<Contributor>|null  $contributors
     * @param  array<Date>|null  $dates
     * @param  array<RelatedIdentifier>|null  $relatedIdentifiers
     * @param  array<RelatedItem>|null  $relatedItems
     * @param  array<string>|null  $sizes
     * @param  array<string>|null  $formats
     * @param  array<RightsList>|null  $rightsList
     * @param  array<Description>|null  $descriptions
     * @param  array<GeoLocation>|null  $geoLocations
     * @param  array<FundingReference>|null  $fundingReferences
     * @param  list<string>|null  $contentUrl
     * @param  list<ClearableField>  $clear  Attributes to remove from the DOI. A null argument means "leave unchanged", not "remove"
     */
    public function __construct(
        public ?string $prefix = null,
        public ?array $creators = null,
        public ?array $titles = null,
        public ?int $publicationYear = null,
        public PublisherData|string|null $publisher = null,
        public ?ResourceType $types = null,
        public ?string $url = null,
        public ?DOIEvent $event = null,
        public ?array $alternateIdentifiers = null,
        public ?array $subjects = null,
        public ?array $contributors = null,
        public ?array $dates = null,
        public ?string $language = null,
        public ?array $relatedIdentifiers = null,
        public ?array $relatedItems = null,
        public ?array $sizes = null,
        public ?array $formats = null,
        public ?string $version = null,
        public ?array $rightsList = null,
        public ?array $descriptions = null,
        public ?array $geoLocations = null,
        public ?array $fundingReferences = null,
        public ?array $contentUrl = null,
        public array $clear = [],
    ) {
        foreach ($this->clear as $field) {
            $value = match ($field) {
                ClearableField::LANGUAGE => $this->language,
                ClearableField::VERSION => $this->version,
                ClearableField::URL => $this->url,
                ClearableField::PUBLICATION_YEAR => $this->publicationYear,
                ClearableField::PUBLISHER => $this->publisher,
            };

            if ($value !== null) {
                throw new \InvalidArgumentException(
                    sprintf('Cannot both set and clear "%s" in UpdateDOIInput', $field->value)
                );
            }
        }
    }

    /**
     * Convert to array for API submission, excluding null values.
     * Fields listed in $clear are sent with the value DataCite needs to remove them.
     *
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException If no fields are set or cleared
     */
    public function toArray(): array
    {
        $data = [];

        if ($this->event instanceof DOIEvent) {
            $data['event'] = $this->event->value;
        }

        if ($this->prefix !== null) {
            $data['prefix'] = $this->prefix;
        }

        if ($this->alternateIdentifiers !== null) {
            $data['alternateIdentifiers'] = array_map(fn (AlternateIdentifier $item): array => $item->toArray(), $this->alternateIdentifiers);
        }

        if ($this->creators !== null) {
            $data['creators'] = array_map(fn (Creator $item): array => $item->toArray(), $this->creators);
        }

        if ($this->titles !== null) {
            $data['titles'] = array_map(fn (Title $item): array => $item->toArray(), $this->titles);
        }

        if ($this->publisher !== null) {
            $data['publisher'] = is_string($this->publisher) ? $this->publisher : $this->publisher->toArray();
        }

        if ($this->publicationYear !== null) {
            $data['publicationYear'] = $this->publicationYear;
        }

        if ($this->subjects !== null) {
            $data['subjects'] = array_map(fn (Subject $item): array => $item->toArray(), $this->subjects);
        }

        if ($this->contributors !== null) {
            $data['contributors'] = array_map(fn (Contributor $item): array => $item->toArray(), $this->contributors);
        }

        if ($this->dates !== null) {
            $data['dates'] = array_map(fn (Date $item): array => $item->toArray(), $this->dates);
        }

        if ($this->language !== null) {
            $data['language'] = $this->language;
        }

        if ($this->types instanceof ResourceType) {
            $data['types'] = $this->types->toArray();
        }

        if ($this->relatedIdentifiers !== null) {
            $data['relatedIdentifiers'] = array_map(fn (RelatedIdentifier $item): array => $item->toArray(), $this->relatedIdentifiers);
        }

        if ($this->relatedItems !== null) {
            $data['relatedItems'] = array_map(fn (RelatedItem $item): array => $item->toArray(), $this->relatedItems);
        }

        if ($this->sizes !== null) {
            $data['sizes'] = $this->sizes;
        }

        if ($this->formats !== null) {
            $data['formats'] = $this->formats;
        }

        if ($this->version !== null) {
            $data['version'] = $this->version;
        }

        if ($this->rightsList !== null) {
            $data['rightsList'] = array_map(fn (RightsList $item): array => $item->toArray(), $this->rightsList);
        }

        if ($this->descriptions !== null) {
            $data['descriptions'] = array_map(fn (Description $item): array => $item->toArray(), $this->descriptions);
        }

        if ($this->geoLocations !== null) {
            $data['geoLocations'] = array_map(fn (GeoLocation $item): array => $item->toArray(), $this->geoLocations);
        }

        if ($this->fundingReferences !== null) {
            $data['fundingReferences'] = array_map(fn (FundingReference $item): array => $item->toArray(), $this->fundingReferences);
        }

        if ($this->url !== null) {
            $data['url'] = $this->url;
        }

        if ($this->contentUrl !== null) {
            $data['contentUrl'] = $this->contentUrl;
        }

        foreach ($this->clear as $field) {
            $data[$field->value] = $field->clearedValue();
        }

        if ($data === []) {
            throw new \InvalidArgumentException('At least one field must be set or cleared for UpdateDOIInput');
        }

        return $data;
    }
}
