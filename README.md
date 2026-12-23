# DataCite PHP SDK (Unofficial)

A modern PHP SDK for the [DataCite REST API](https://support.datacite.org/docs/api), built for maintainability and clarity using [Saloon](https://docs.saloon.dev) for HTTP integration.

[![Tests](https://github.com/vincentauger/datacite-php-sdk/actions/workflows/tests.yml/badge.svg)](https://github.com/vincentauger/datacite-php-sdk/actions/workflows/tests.yml)
[![DOI](https://zenodo.org/badge/1022220862.svg)](https://doi.org/10.5281/zenodo.17536592)

## Features

- ✅ **Modern PHP 8.5+** - Typed properties, readonly classes, enums, and constructor property promotion
- ✅ **Full DOI Management** - Create, read, update, delete, and search DOI records
- ✅ **DataCite Events** - Query and retrieve usage events for DOIs
- ✅ **Advanced Query Builder** - Fluent interface for complex searches with boolean logic
- ✅ **Typed DTOs** - Fully typed data transfer objects for all API responses
- ✅ **Built on Saloon** - Powerful HTTP client with mocking and testing support
- ✅ **Framework Agnostic** - Works with any PHP framework or standalone
- ✅ **Comprehensive Tests** - Full test coverage with Pest PHP

---

## Installation

```bash
composer require vincentauger/datacite-php-sdk
```

**Requirements:**

- PHP 8.5+
- Composer

---

## Quick Start

### Initialize the Client

#### Public API (Read-Only)

```php
use VincentAuger\DataCiteSdk\DataCite;

// No credentials needed for public read-only access
$datacite = new DataCite();
```

#### Member API (Full Access)

```php
use VincentAuger\DataCiteSdk\DataCite;

// Credentials required for create/update/delete operations
$datacite = new DataCite(
    username: 'your-repository-id',
    password: 'your-repository-password',
    mailto: 'your-email@example.com'  // Optional but recommended
);
```

---

## Usage Examples

### Get a Single DOI

**Quick way (convenience method):**

```php
// Simple one-liner for basic operations
$response = $datacite->getDOI('10.5438/4k3m-nyvg');
$doi = $response->dto();

echo $doi->data->attributes->titles[0]->title;
echo $doi->data->attributes->creators[0]->name;
echo $doi->data->attributes->publicationYear;
```

**Advanced way (using request objects):**

```php
use VincentAuger\DataCiteSdk\Requests\DOIs\GetDOI;

// Use request objects when you need more control
$request = new GetDOI('10.5438/4k3m-nyvg');
$response = $datacite->send($request);
$doi = $response->dto();
```

**Affiliation and publisher identifiers:**

DataCite returns affiliations and the publisher as plain names unless you ask for more. `getDOI()`,
`createDOI()` and `updateDOI()` take `affiliation` and `publisher` flags; the `GetDOI`, `CreateDOI` and
`UpdateDOI` requests have `withAffiliation()` and `withPublisher()`.

```php
$response = $datacite->getDOI('10.5438/4k3m-nyvg', affiliation: true, publisher: true);

// Or use request object
$request = (new GetDOI('10.5438/4k3m-nyvg'))
    ->withAffiliation()
    ->withPublisher();
```

An update replaces whole lists such as creators. If you build an update from a DOI you fetched, fetch it with
both flags, or the affiliation and publisher identifiers will be erased.

### List DOIs

```php
use VincentAuger\DataCiteSdk\Requests\DOIs\ListDOIs;
use VincentAuger\DataCiteSdk\Enums\SortOption;

$request = (new ListDOIs)
    ->withPageSize(25)
    ->withSortDesc(SortOption::CREATED);

$response = $datacite->send($request);
$results = $response->dto();

foreach ($results->data as $doi) {
    echo "{$doi->id}: {$doi->attributes->titles[0]->title}\n";
}

echo "Total: {$results->meta->total}\n";
```

### Search DOIs with Query Builder

```php
use VincentAuger\DataCiteSdk\Query\QueryBuilder;
use VincentAuger\DataCiteSdk\Enums\QueryField;
use VincentAuger\DataCiteSdk\Requests\DOIs\ListDOIs;

$query = (new QueryBuilder)
    ->whereEquals(QueryField::PUBLICATION_YEAR, '2023')
    ->whereContains(QueryField::TITLES_TITLE, 'climate')
    ->whereExists(QueryField::FUNDING_REFERENCES_FUNDER_NAME);

$request = (new ListDOIs)->withQuery($query);
$response = $datacite->send($request);
$results = $response->dto();
```

### Create a DOI

```php
use VincentAuger\DataCiteSdk\Data\Affiliations\PublisherData;
use VincentAuger\DataCiteSdk\Data\CreateDOIInput;
use VincentAuger\DataCiteSdk\Data\Metadata\Creator;
use VincentAuger\DataCiteSdk\Data\Metadata\Title;
use VincentAuger\DataCiteSdk\Data\Metadata\ResourceType;
use VincentAuger\DataCiteSdk\Enums\ResourceTypeGeneral;
use VincentAuger\DataCiteSdk\Enums\DOIEvent;

$input = new CreateDOIInput(
    doi: '10.5438/example-doi',
    url: 'https://example.com/dataset',
    titles: [new Title('My Dataset Title')],
    creators: [new Creator(name: 'Smith, John')],
    publisher: new PublisherData(name: 'Example Publisher'),
    publicationYear: 2025,
    types: new ResourceType(
        resourceTypeGeneral: ResourceTypeGeneral::DATASET,
        resourceType: 'Dataset'
    ),
    event: DOIEvent::PUBLISH  // Optional: publish, register, or hide
);

// Quick way (convenience method)
$response = $datacite->createDOI($input);
$doi = $response->dto();

// Get affiliation and publisher identifiers back in the response
$response = $datacite->createDOI($input, affiliation: true, publisher: true);

// Or use request object for more control
$request = (new CreateDOI($input))
    ->withAffiliation()
    ->withPublisher();
$response = $datacite->send($request);
```

A draft needs only a prefix (DataCite generates the suffix) or a full DOI. The other properties can be added later with an update.

```php
$draft = $datacite->createDOI(new CreateDOIInput(prefix: '10.5438'))->dto();

$draft->doi;             // e.g. "10.5438/3s08-6j68"
$draft->url;             // null
$draft->titles;          // []
$draft->publisher;       // null
$draft->publicationYear; // null
$draft->types;           // null
```

### Update a DOI

```php
use VincentAuger\DataCiteSdk\Data\UpdateDOIInput;

$input = new UpdateDOIInput(
    titles: [new Title('Updated Title')],
    // ... other updated fields
);

// Quick way (convenience method)
$response = $datacite->updateDOI('10.5438/example-doi', $input);

// Get affiliation and publisher identifiers back in the response
$response = $datacite->updateDOI('10.5438/example-doi', $input, affiliation: true, publisher: true);

// Or use request object
$request = (new UpdateDOI('10.5438/example-doi', $input))
    ->withAffiliation()
    ->withPublisher();
$response = $datacite->send($request);
```

DataCite keeps any field an update leaves out, so a `null` argument means "leave unchanged". To remove a single value, list it in `clear`:

```php
use VincentAuger\DataCiteSdk\Enums\ClearableField;

$input = new UpdateDOIInput(
    clear: [ClearableField::LANGUAGE, ClearableField::VERSION],
);
```

`language`, `version`, `url`, `publicationYear` and `publisher` can be cleared. DataCite still validates the result, so mandatory fields (`url`, `publicationYear`, `publisher`) can only be cleared on a draft. To empty a list such as `subjects`, pass `[]`.

### Delete a DOI

```php
// Only works for draft DOIs
$response = $datacite->deleteDOI('10.5438/draft-doi');

// Or use request object
$request = new DeleteDOI('10.5438/draft-doi');
$response = $datacite->send($request);
```

### Get DOI Activities

```php
// Quick way (convenience method)
$response = $datacite->getDOIActivities('10.5438/4k3m-nyvg');
$activities = $response->dto();

foreach ($activities->data as $activity) {
    echo "{$activity->attributes->action} at {$activity->attributes->createdAt}\n";
}

// Or use request object
use VincentAuger\DataCiteSdk\Requests\DOIs\GetDOIActivities;

$request = new GetDOIActivities('10.5438/4k3m-nyvg');
$response = $datacite->send($request);
```

### List Events

```php
use VincentAuger\DataCiteSdk\Requests\Events\ListEvents;
use VincentAuger\DataCiteSdk\Enums\EventSortOption;
use VincentAuger\DataCiteSdk\Enums\EventSource;

$request = (new ListEvents)
    ->withDoiId('10.5438/4k3m-nyvg')
    ->withSource(EventSource::CROSSREF)
    ->withYearMonth(2023, 6)
    ->withSortDesc(EventSortOption::TOTAL)
    ->withPageSize(25);

$response = $datacite->send($request);
$events = $response->dto();

foreach ($events->data as $event) {
    echo "{$event->id}: {$event->attributes->total} occurrences\n";
}
```

### Get a Single Event

```php
// Quick way (convenience method)
$response = $datacite->getEvent('event-id-here');
$event = $response->dto();

// Or use request object
use VincentAuger\DataCiteSdk\Requests\Events\GetEvent;

$request = new GetEvent('event-id-here');
$response = $datacite->send($request);
```

### Get a Single Repository

```php
// Quick way (convenience method). The ID is case-insensitive.
$response = $datacite->getRepository('datacite.datacite');

if ($response->status() === 404) {
    // Repository does not exist
}

/** @var \VincentAuger\DataCiteSdk\Data\RepositoryData $repository */
$repository = $response->dtoOrFail();

echo $repository->name;              // 'DataCite'
echo $repository->clientType->value; // 'repository'
print_r($repository->prefixIds);     // ['10.14454', '10.25492']

// Or use request object
use VincentAuger\DataCiteSdk\Requests\Repositories\GetRepository;

$request = new GetRepository('DATACITE.DATACITE');
$response = $datacite->send($request);
```

### Check a Repository's Credentials

DataCite doesn't reject wrong credentials on ordinary reads: it treats them as anonymous. To check a
Repository ID and password before you store them, use `checkCredentials()`. It calls `POST /token`, works
with the public client and never returns the token.

```php
try {
    if (! $datacite->checkCredentials('datacite.example', $password)) {
        // Wrong Repository ID or password (DataCite answered 400)
    }
} catch (\Saloon\Exceptions\Request\RequestException|\Saloon\Exceptions\Request\FatalRequestException $e) {
    // DataCite is unreachable or answered with an error (e.g. 5xx)
}
```

An empty Repository ID or password throws an `InvalidArgumentException` before any request is sent.

---

## Convenience Methods

The SDK provides convenient shorthand methods for common operations:

```php
// System
$datacite->heartbeat(): bool

// DOIs
$datacite->getDOI(string $doi, bool $affiliation = false, bool $publisher = false): Response
$datacite->getDOIActivities(string $doi): Response
$datacite->createDOI(CreateDOIInput $input, bool $affiliation = false, bool $publisher = false): Response
$datacite->updateDOI(string $doi, UpdateDOIInput $input, bool $affiliation = false, bool $publisher = false): Response
$datacite->deleteDOI(string $doi): Response

// Events
$datacite->getEvent(string $eventId): Response

// Repositories
$datacite->getRepository(string $id): Response
$datacite->checkCredentials(string $repositoryId, string $password): bool
```

**When to use convenience methods:**

- ✅ Quick, simple operations
- ✅ Getting started with the SDK
- ✅ Straightforward single-resource retrieval

**When to use request objects:**

- ✅ Complex queries with filters
- ✅ Pagination and sorting
- ✅ Using the QueryBuilder
- ✅ Need to customize request behavior

---

## Advanced Features

### Query Builder

Build complex search queries with a fluent interface. See [docs/QueryBuilder.md](docs/QueryBuilder.md) for full documentation.

```php
use VincentAuger\DataCiteSdk\Query\QueryBuilder;
use VincentAuger\DataCiteSdk\Enums\QueryField;

$query = (new QueryBuilder)
    ->whereEquals(QueryField::PUBLICATION_YEAR, '2023')
    ->whereOr(function (QueryBuilder $builder) {
        $builder
            ->whereContains(QueryField::TITLES_TITLE, 'climate')
            ->whereContains(QueryField::TITLES_TITLE, 'weather');
    })
    ->whereExists(QueryField::CREATORS_NAME_IDENTIFIER);
```

**Available Methods:**

- `whereEquals()`, `whereNotEquals()` - Exact matching
- `whereContains()` - Case-insensitive contains search
- `whereStartsWith()`, `whereEndsWith()` - Wildcard prefix/suffix
- `whereExists()`, `whereNotExists()` - Field presence checks
- `whereIn()`, `whereNotIn()` - Multiple value matching
- `whereAnd()`, `whereOr()` - Boolean logic grouping
- `whereExact()` - Quoted exact match for phrases

### Sorting and Filtering

Apply sorting, filtering, and pagination to list requests. See [docs/sorting-and-filtering.md](docs/sorting-and-filtering.md) for examples.

```php
use VincentAuger\DataCiteSdk\Enums\SortOption;

$request = (new ListDOIs)
    ->withProviderId('cern')
    ->withClientId('cern.zenodo')
    ->withCreated('2023-01-01,2023-12-31')  // Date range
    ->withHasPerson(true)
    ->withHasFundingReference(true)
    ->withSortDesc(SortOption::CREATED)
    ->withPageSize(50)
    ->withPage(2)
    ->withAffiliation()  // Include additional data
    ->withPublisher();
```

**DOI Sort Options:**

- `RELEVANCE` - Search relevance (default)
- `NAME` - DOI name
- `CREATED` - Creation date
- `UPDATED` - Last updated
- `PUBLISHED` - Publication date
- `REGISTERED` - Registration date

**Event Sort Options:**

- `RELEVANCE` - Search relevance
- `OBJ_ID` - Object ID
- `TOTAL` - Total occurrences
- `CREATED` - Creation date
- `UPDATED` - Last updated

---

## Working with DTOs and Type Hints

All API responses return fully typed Data Transfer Objects (DTOs) for type safety and IDE autocomplete. However, due to how Saloon creates DTOs, you may lose type information when calling `->dto()`.

### Getting Proper Type Hints

**Option 1: Use PHPDoc annotation (Recommended)**

```php
use VincentAuger\DataCiteSdk\Data\DOIData;

/** @var DOIData $doi */
$doi = $response->dto();

// Now you get full IDE autocomplete and type checking
$title = $doi->data->attributes->titles[0]->title;
```

**Option 2: Use `createDtoFromResponse()` directly**

```php
$request = new GetDOI('10.5438/4k3m-nyvg');
$response = $datacite->send($request);

// This method returns the correct type automatically
$doi = $request->createDtoFromResponse($response);
```

### Available DTOs

| Request Type | DTO Class | Description |
|-------------|-----------|-------------|
| `GetDOI` | `DOIData` | Single DOI response |
| `ListDOIs` | `ListDOIData` | Paginated DOI list |
| `CreateDOI` | `DOIData` | Created DOI response |
| `UpdateDOI` | `DOIData` | Updated DOI response |
| `GetDOIActivities` | `DOIActivitiesData` | DOI activity log |
| `GetEvent` | `EventData` | Single event response |
| `ListEvents` | `ListEventData` | Paginated event list |
| `GetRepository` | `RepositoryData` | Single Repository response |

**Example with proper typing:**

```php
use VincentAuger\DataCiteSdk\Data\DOIData;
use VincentAuger\DataCiteSdk\Data\ListDOIData;

// Single DOI
/** @var DOIData $doi */
$doi = $datacite->getDOI('10.5438/0012')->dto();

// List of DOIs
/** @var ListDOIData $results */
$results = $datacite->send(new ListDOIs)->dto();

foreach ($results->data as $doiItem) {
    // Full autocomplete available
    echo $doiItem->attributes->titles[0]->title;
}
```

---

## Configuration

### Client Options

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `baseUrl` | `string` | `https://api.datacite.org` | DataCite API base URL |
| `username` | `string\|null` | `null` | Repository ID (required for member API) |
| `password` | `string\|null` | `null` | Repository password (required for member API) |
| `mailto` | `string\|null` | `null` | Email for User-Agent header (optional) |

### Authentication

The SDK supports two access levels:

1. **Public API** (default) - Read-only access to DOI metadata and events (no credentials needed)
2. **Member API** - Full access including create/update/delete (requires credentials)

```php
// Public API - read-only
$datacite = new DataCite();

// Member API - full access
$datacite = new DataCite(
    apiVersion: ApiVersion::MEMBER,
    username: 'your-repository-id',
    password: 'your-repository-password'
);
```

Endpoints that modify data (POST, PUT, DELETE) use the `RequiresMemberAuth` trait and will throw a `RuntimeException` if you attempt these operations without proper authentication.

---

## API Coverage

### System

- ✅ `GET /heartbeat` - Check API status

### DOIs

- ✅ `GET /dois` - List DOIs with advanced filtering
- ✅ `GET /dois/{id}` - Get a single DOI
- ✅ `POST /dois` - Create a new DOI (member only)
- ✅ `PUT /dois/{id}` - Update a DOI (member only)
- ✅ `DELETE /dois/{id}` - Delete a draft DOI (member only)
- ✅ `GET /dois/{id}/activities` - Get DOI activity log

### Events

- ✅ `GET /events` - List events with filtering
- ✅ `GET /events/{id}` - Get a single event

### Repositories

- ✅ `GET /repositories/{id}` - Get a single Repository
- ✅ `POST /token` - Check a Repository's credentials (`checkCredentials()`; the token is discarded)

---

## Contributing

Contributions are welcome! Please see [CONTRIBUTING.md](CONTRIBUTING.md) for:

- Development environment setup
- Coding standards and guidelines
- Testing requirements
- Pull request process

---

## Documentation

- **[QueryBuilder.md](docs/QueryBuilder.md)** - Complete query builder reference with examples
- **[sorting-and-filtering.md](docs/sorting-and-filtering.md)** - Sorting, filtering, and pagination examples

---

## License

MIT License — see [LICENSE.md](LICENSE.md) for details.

---

## Disclaimer

This SDK is **unofficial** and not affiliated with [DataCite](https://datacite.org/).

- Use at your own risk
- Respect DataCite API rate limits and terms of service
- Ensure proper authentication and security for member API credentials
- Always test in a non-production environment first

For official DataCite documentation, visit [support.datacite.org/docs](https://support.datacite.org/docs/api).
