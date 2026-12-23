# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [Unreleased]

Planned as 2.0.0: it contains breaking changes.

### Added

- Create a draft DOI with only a `prefix` or only a `doi`; the other properties are optional (#10)
- `UpdateDOIInput` takes `clear: list<ClearableField>` to remove `language`, `version`, `url`, `publicationYear` or `publisher` from a DOI (#11)
- `CreateDOI` and `UpdateDOI` support `withAffiliation()` and `withPublisher()`; `getDOI()`, `createDOI()` and `updateDOI()` take `affiliation` and `publisher` flags (#12)

### Changed (breaking)

- `DOIData::$url`, `$types`, `$publicationYear` and `$publisher` are nullable, and `$titles` can be empty, so a bare draft can be read (#10)
- `CreateDOIInput` needs a `prefix` or a `doi` and throws an `InvalidArgumentException` without either; all other parameters are optional (#10)
- `contentUrl` is `list<string>|null` instead of `?string` in `DOIData`, `CreateDOIInput` and `UpdateDOIInput`, and `DOIData::toArray()` includes it (#13)
- `GeoLocation::$geoLocationPolygon` is a single `?GeoLocationPolygon` instead of a list; DataCite's JSON holds one polygon per geolocation (#14)

### Fixed

- Geolocation polygons are read and written in DataCite's shape (one point per entry, `inPolygonPoint` supported); DataCite rejected the previous shape (#14)
- A null `publicationYear` or `publisher` in a response is no longer turned into `0` or `''` (#10)

## [1.0.0] - 2025-11-05

### Added

- Initial release of DataCite PHP SDK
- Full DOI management (create, read, update, delete, list)
- DOI activity log retrieval
- DataCite Events API support (get, list)
- Advanced QueryBuilder with fluent interface for complex searches
- Support for filtering, sorting, and pagination
- Public API access (no authentication required)
- Member API access with HTTP Basic authentication
- Comprehensive DTOs for all API responses
- PHP 8.4+ support with modern syntax (readonly classes, enums, typed properties)
- Built on Saloon HTTP client for robust API integration
- Convenience methods for common operations
- Full test coverage with Pest PHP
- PHPStan level max static analysis
- Laravel Pint code formatting
- Rector automated refactoring support
- GitHub Actions CI/CD workflow
- Comprehensive documentation and examples
