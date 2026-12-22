<?php

declare(strict_types=1);

namespace VincentAuger\DataCiteSdk\Enums;

/**
 * DataCite Repository (client) types.
 */
enum ClientType: string
{
    case REPOSITORY = 'repository';
    case PERIODICAL = 'periodical';
    case IGSN_CATALOG = 'igsnCatalog';
    case RAID_REGISTRY = 'raidRegistry';
}
