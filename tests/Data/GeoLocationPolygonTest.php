<?php

declare(strict_types=1);

use VincentAuger\DataCiteSdk\Data\GeoLocation\GeoLocation;
use VincentAuger\DataCiteSdk\Data\GeoLocation\GeoLocationPoint;
use VincentAuger\DataCiteSdk\Data\GeoLocation\GeoLocationPolygon;

/**
 * A geoLocation as GET /dois/{id} returns it on the DataCite test API
 *
 * @return array<string, mixed>
 */
function dataCitePolygonGeoLocation(): array
{
    return [
        'geoLocationPlace' => 'Gulf of Maine',
        'geoLocationPolygon' => [
            ['polygonPoint' => ['pointLatitude' => 41.0, 'pointLongitude' => -71.0]],
            ['polygonPoint' => ['pointLatitude' => 42.0, 'pointLongitude' => -69.0]],
            ['polygonPoint' => ['pointLatitude' => 41.0, 'pointLongitude' => -68.0]],
            ['polygonPoint' => ['pointLatitude' => 41.0, 'pointLongitude' => -71.0]],
            ['inPolygonPoint' => ['pointLatitude' => 41.5, 'pointLongitude' => -69.5]],
        ],
    ];
}

it('reads every point of a polygon and its inPolygonPoint', function (): void {
    $geoLocation = GeoLocation::fromArray(dataCitePolygonGeoLocation());

    $polygon = $geoLocation->geoLocationPolygon;

    expect($polygon)->toBeInstanceOf(GeoLocationPolygon::class)
        ->and($polygon->polygonPoint)->toHaveCount(4)
        ->and($polygon->polygonPoint[1]->pointLatitude)->toBe(42.0)
        ->and($polygon->polygonPoint[1]->pointLongitude)->toBe(-69.0)
        ->and($polygon->inPolygonPoint)->toBeInstanceOf(GeoLocationPoint::class)
        ->and($polygon->inPolygonPoint->pointLatitude)->toBe(41.5)
        ->and($polygon->inPolygonPoint->pointLongitude)->toBe(-69.5);
});

it('round-trips a polygon read from DataCite unchanged', function (): void {
    $data = dataCitePolygonGeoLocation();

    expect(GeoLocation::fromArray($data)->toArray())->toBe($data);
});

it('writes one point per polygon entry', function (): void {
    $polygon = new GeoLocationPolygon(
        polygonPoint: [
            new GeoLocationPoint(pointLatitude: 41.0, pointLongitude: -71.0),
            new GeoLocationPoint(pointLatitude: 42.0, pointLongitude: -69.0),
        ],
        inPolygonPoint: new GeoLocationPoint(pointLatitude: 41.5, pointLongitude: -69.5),
    );

    expect($polygon->toArray())->toBe([
        ['polygonPoint' => ['pointLatitude' => 41.0, 'pointLongitude' => -71.0]],
        ['polygonPoint' => ['pointLatitude' => 42.0, 'pointLongitude' => -69.0]],
        ['inPolygonPoint' => ['pointLatitude' => 41.5, 'pointLongitude' => -69.5]],
    ]);
});

it('reads a polygon entry that only holds an inPolygonPoint', function (): void {
    $polygon = GeoLocationPolygon::fromArray([
        ['inPolygonPoint' => ['pointLatitude' => 41.5, 'pointLongitude' => -69.5]],
    ]);

    expect($polygon->polygonPoint)->toBe([])
        ->and($polygon->inPolygonPoint?->pointLatitude)->toBe(41.5);
});

it('treats an empty geoLocationPolygon as no polygon', function (): void {
    $geoLocation = GeoLocation::fromArray(['geoLocationPlace' => 'Nowhere', 'geoLocationPolygon' => []]);

    expect($geoLocation->geoLocationPolygon)->toBeNull()
        ->and($geoLocation->toArray())->toBe(['geoLocationPlace' => 'Nowhere']);
});
