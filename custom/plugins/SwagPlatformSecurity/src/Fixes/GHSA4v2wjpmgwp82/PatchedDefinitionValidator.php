<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionValidator;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
// @phpstan-ignore class.extendsFinalByPhpDoc (Preserve core's attribute definition exemption for our subclass.)
#[Package('framework')]
class PatchedDefinitionValidator extends DefinitionValidator
{
    public function __construct(DefinitionInstanceRegistry $registry, Connection $connection)
    {
        parent::__construct(new ValidationDefinitionRegistry($registry), $connection);
    }
}
