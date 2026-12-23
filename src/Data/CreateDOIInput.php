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
use VincentAuger\DataCiteSdk\Enums\DOIEvent;

/**
 * Input DTO for creating a DOI.
 *
 * Only a prefix (DataCite generates the suffix) or a full DOI is required. Without an event a
 * draft is created, and DataCite does not require or validate the other properties for a draft.
 * Publishing (event "publish" or "register") needs the mandatory properties, which DataCite
 * validates. Properties left null are not sent.
 *
 * @see https://support.datacite.org/docs/api-create-dois#create-an-identifier-in-draft-state
 */
final readonly class CreateDOIInput
{
    /**
     * @param  array<Creator>|null  $creators
     * @param  array<Title>|null  $titles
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
     *
     * @throws \InvalidArgumentException If neither a prefix nor a DOI is given
     */
    public function __construct(
        public ?string $prefix = null,
        public ?array $creators = null,
        public ?array $titles = null,
        public ?int $publicationYear = null,
        public PublisherData|string|null $publisher = null,
        public ?ResourceType $types = null,
        public ?string $url = null,
        public ?DOIEvent $event = null, // when not set, a draft DOI is created
        public ?string $doi = null,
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
    ) {
        if (($this->prefix === null || trim($this->prefix) === '') && ($this->doi === null || trim($this->doi) === '')) {
            throw new \InvalidArgumentException('CreateDOIInput needs a prefix or a DOI');
        }
    }

    /**
     * Convert to array for API submission, excluding null values.
     *
     * @return array<string, mixed>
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

        if ($this->doi !== null) {
            $data['doi'] = $this->doi;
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

        return $data;
    }
}
