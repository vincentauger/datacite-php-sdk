<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk;

use Saloon\Contracts\Authenticator;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Auth\BasicAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\Response;
use VincentAuger\DataCiteSdk\Enums\ApiVersion;

/**
 * DataCite API Connector
 *
 * Supports both public (no auth) and member (basic auth) API access.
 * Public API is used by default.
 *
 * $mailto can be provided to identify the client in requests.
 */
final class DataCite extends Connector
{
    public function __construct(
        public readonly string $baseUrl = 'https://api.datacite.org',
        public readonly ApiVersion $apiVersion = ApiVersion::PUBLIC,
        private readonly ?string $username = null,
        private readonly ?string $password = null,
        private readonly ?string $mailto = null,
    ) {
        if ($this->apiVersion === ApiVersion::MEMBER && ($this->username === null || $this->password === null)) {
            throw new \InvalidArgumentException('Username and password are required for member API access');
        }
    }

    public function resolveBaseUrl(): string
    {
        return $this->baseUrl;
    }

    protected function defaultAuth(): ?Authenticator
    {
        return match ($this->apiVersion) {
            ApiVersion::MEMBER => new BasicAuthenticator(
                $this->username ?? throw new \LogicException('Username is required for member API'),
                $this->password ?? throw new \LogicException('Password is required for member API')
            ),
            ApiVersion::PUBLIC => null,
        };
    }

    /**
     * When making frequent requests to DataCite APIs using a script or integration,
     * include a User-Agent header with 1) an identification of your script or
     * integration and 2) contact information in a mailto:
     */
    protected function defaultHeaders(): array
    {

        $userAgent = 'VincentAuger/DataCite-PHP-SDK PHP/'.PHP_VERSION;
        if ($this->mailto !== null) {
            $userAgent .= ' (mailto:'.$this->mailto.')';
        }

        return [
            'Accept' => 'application/vnd.api+json',
            'Content-Type' => 'application/vnd.api+json',
            'User-Agent' => $userAgent,
        ];
    }

    // =========================================================================
    // Convenience Methods for Quick Operations
    // =========================================================================

    /**
     * Check if the DataCite API is alive
     */
    public function heartbeat(): bool
    {
        $response = $this->send(new Requests\GetHeartbeat);

        return $response->status() === 200;
    }

    /**
     * Get a DOI by ID
     *
     * @param  string  $doi  The DOI identifier (e.g., '10.5438/0012')
     * @param  bool  $affiliation  Return affiliation identifiers, not only names
     * @param  bool  $publisher  Return publisher identifiers, not only the name
     */
    public function getDOI(string $doi, bool $affiliation = false, bool $publisher = false): Response
    {
        $request = new Requests\DOIs\GetDOI($doi);

        if ($affiliation) {
            $request->withAffiliation();
        }

        if ($publisher) {
            $request->withPublisher();
        }

        return $this->send($request);
    }

    /**
     * Get activities/changes for a DOI
     *
     * @param  string  $doi  The DOI identifier
     */
    public function getDOIActivities(string $doi): Response
    {
        return $this->send(new Requests\DOIs\GetDOIActivities($doi));
    }

    /**
     * Create a new DOI (requires member authentication)
     *
     * @param  Data\CreateDOIInput  $input  The DOI metadata
     * @param  bool  $affiliation  Return affiliation identifiers, not only names
     * @param  bool  $publisher  Return publisher identifiers, not only the name
     */
    public function createDOI(Data\CreateDOIInput $input, bool $affiliation = false, bool $publisher = false): Response
    {
        $request = new Requests\DOIs\CreateDOI($input);

        if ($affiliation) {
            $request->withAffiliation();
        }

        if ($publisher) {
            $request->withPublisher();
        }

        return $this->send($request);
    }

    /**
     * Update an existing DOI (requires member authentication)
     *
     * An update replaces whole lists such as creators. If you build the input
     * from a DOI you fetched, fetch it with $affiliation and $publisher set,
     * or the affiliation and publisher identifiers will be erased.
     *
     * @param  string  $doi  The DOI identifier
     * @param  Data\UpdateDOIInput  $input  The updated DOI metadata
     * @param  bool  $affiliation  Return affiliation identifiers, not only names
     * @param  bool  $publisher  Return publisher identifiers, not only the name
     */
    public function updateDOI(string $doi, Data\UpdateDOIInput $input, bool $affiliation = false, bool $publisher = false): Response
    {
        $request = new Requests\DOIs\UpdateDOI($doi, $input);

        if ($affiliation) {
            $request->withAffiliation();
        }

        if ($publisher) {
            $request->withPublisher();
        }

        return $this->send($request);
    }

    /**
     * Delete a DOI (requires member authentication)
     *
     * Note: Only DOIs in 'draft' state can be deleted.
     *
     * @param  string  $doi  The DOI identifier
     */
    public function deleteDOI(string $doi): Response
    {
        return $this->send(new Requests\DOIs\DeleteDOI($doi));
    }

    /**
     * Get an event by ID
     *
     * @param  string  $eventId  The event identifier
     */
    public function getEvent(string $eventId): Response
    {
        return $this->send(new Requests\Events\GetEvent($eventId));
    }

    /**
     * Get a Repository by ID
     *
     * @param  string  $id  The Repository ID (e.g., 'datacite.datacite'; case-insensitive)
     */
    public function getRepository(string $id): Response
    {
        return $this->send(new Requests\Repositories\GetRepository($id));
    }

    /**
     * Check that a Repository ID and password are accepted by DataCite
     *
     * Works on the public API: the credentials go in the request body. The
     * token DataCite returns is thrown away.
     *
     * @param  string  $repositoryId  The Repository ID (e.g., 'datacite.datacite')
     * @param  string  $password  The Repository password
     * @return bool true when the credentials are correct, false when DataCite rejects them
     *
     * @throws \InvalidArgumentException when the Repository ID or password is empty
     * @throws RequestException on any other error response (e.g. 5xx)
     * @throws FatalRequestException when DataCite can't be reached
     * @throws \UnexpectedValueException on any other unexpected status
     */
    public function checkCredentials(string $repositoryId, #[\SensitiveParameter] string $password): bool
    {
        $response = $this->send(new Requests\Auth\CheckCredentials($repositoryId, $password));

        if ($response->status() === 200) {
            return true;
        }

        if ($response->status() === 400) {
            return false;
        }

        $response->throw();

        throw new \UnexpectedValueException('Unexpected status '.$response->status().' from POST /token.');
    }
}
