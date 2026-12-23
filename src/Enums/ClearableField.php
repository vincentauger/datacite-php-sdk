<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Enums;

/**
 * A single-value DOI attribute that an update can remove.
 *
 * DataCite keeps any attribute an update leaves out, so clearing has to be
 * asked for explicitly. Only attributes confirmed to clear on the DataCite
 * test API are listed. Lists need no entry here: send an empty array instead.
 *
 * DataCite still validates the result, so clearing a mandatory attribute
 * (e.g. url or publisher) is only accepted while the DOI is a draft.
 */
enum ClearableField: string
{
    case LANGUAGE = 'language';
    case VERSION = 'version';
    case URL = 'url';
    case PUBLICATION_YEAR = 'publicationYear';
    case PUBLISHER = 'publisher';

    /**
     * The value DataCite needs to remove the attribute.
     *
     * A bare null is ignored for publisher: DataCite only removes it when its name is null.
     *
     * @return array{name: null}|null
     */
    public function clearedValue(): ?array
    {
        return match ($this) {
            self::PUBLISHER => ['name' => null],
            default => null,
        };
    }
}
