<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Data\GeoLocation;

/**
 * A polygon in a GeoLocation
 *
 * DataCite sends a polygon as a list of entries, each holding one point:
 * `[{"polygonPoint": {...}}, ..., {"inPolygonPoint": {...}}]`
 */
final readonly class GeoLocationPolygon
{
    /**
     * @param  GeoLocationPoint[]  $polygonPoint  The polygon's points, in order
     */
    public function __construct(
        public array $polygonPoint,
        public ?GeoLocationPoint $inPolygonPoint = null,
    ) {}

    /**
     * @param  array<mixed>  $entries  The `geoLocationPolygon` list
     */
    public static function fromArray(array $entries): self
    {
        $polygonPoints = [];
        $inPolygonPoint = null;

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            if (isset($entry['polygonPoint']) && is_array($entry['polygonPoint'])) {
                /** @var array<string, mixed> $pointArray */
                $pointArray = $entry['polygonPoint'];
                $polygonPoints[] = GeoLocationPoint::fromArray($pointArray);
            }

            if (isset($entry['inPolygonPoint']) && is_array($entry['inPolygonPoint'])) {
                /** @var array<string, mixed> $pointArray */
                $pointArray = $entry['inPolygonPoint'];
                $inPolygonPoint = GeoLocationPoint::fromArray($pointArray);
            }
        }

        return new self(
            polygonPoint: $polygonPoints,
            inPolygonPoint: $inPolygonPoint,
        );
    }

    /**
     * @return list<array<string, array<string, mixed>>>
     */
    public function toArray(): array
    {
        $entries = array_values(array_map(
            fn (GeoLocationPoint $point): array => ['polygonPoint' => $point->toArray()],
            $this->polygonPoint
        ));

        if ($this->inPolygonPoint instanceof GeoLocationPoint) {
            $entries[] = ['inPolygonPoint' => $this->inPolygonPoint->toArray()];
        }

        return $entries;
    }
}
