<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Data\GeoLocation;

final readonly class GeoLocation
{
    /**
     * DataCite's JSON holds at most one polygon per geoLocation: use one
     * GeoLocation per polygon to send several
     */
    public function __construct(
        public ?string $geoLocationPlace = null,
        public ?GeoLocationPoint $geoLocationPoint = null,
        public ?GeoLocationBox $geoLocationBox = null,
        public ?GeoLocationPolygon $geoLocationPolygon = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $geoLocationPointData = null;
        if (isset($data['geoLocationPoint']) && is_array($data['geoLocationPoint'])) {
            /** @var array<string, mixed> $pointArray */
            $pointArray = $data['geoLocationPoint'];
            $geoLocationPointData = GeoLocationPoint::fromArray($pointArray);
        }

        $geoLocationBoxData = null;
        if (isset($data['geoLocationBox']) && is_array($data['geoLocationBox'])) {
            /** @var array<string, mixed> $boxArray */
            $boxArray = $data['geoLocationBox'];
            $geoLocationBoxData = GeoLocationBox::fromArray($boxArray);
        }

        $geoLocationPolygonData = null;
        if (isset($data['geoLocationPolygon']) && is_array($data['geoLocationPolygon']) && $data['geoLocationPolygon'] !== []) {
            $geoLocationPolygonData = GeoLocationPolygon::fromArray($data['geoLocationPolygon']);
        }

        return new self(
            geoLocationPlace: isset($data['geoLocationPlace']) && is_string($data['geoLocationPlace']) ? $data['geoLocationPlace'] : null,
            geoLocationPoint: $geoLocationPointData,
            geoLocationBox: $geoLocationBoxData,
            geoLocationPolygon: $geoLocationPolygonData,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $array = [];

        if ($this->geoLocationPlace !== null) {
            $array['geoLocationPlace'] = $this->geoLocationPlace;
        }

        if ($this->geoLocationPoint instanceof GeoLocationPoint) {
            $array['geoLocationPoint'] = $this->geoLocationPoint->toArray();
        }

        if ($this->geoLocationBox instanceof GeoLocationBox) {
            $array['geoLocationBox'] = $this->geoLocationBox->toArray();
        }

        if ($this->geoLocationPolygon instanceof GeoLocationPolygon) {
            $array['geoLocationPolygon'] = $this->geoLocationPolygon->toArray();
        }

        return $array;
    }
}
