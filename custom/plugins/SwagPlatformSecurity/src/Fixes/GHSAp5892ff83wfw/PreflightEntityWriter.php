<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp5892ff83wfw;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Write\EntityWriter;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteContext;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('framework')]
class PreflightEntityWriter extends EntityWriter
{
    private CloneOverwritePreflight $cloneOverwritePreflight;

    public function setCloneOverwritePreflight(CloneOverwritePreflight $preflight): void
    {
        $this->cloneOverwritePreflight = $preflight;
    }

    public function insert(EntityDefinition $definition, array $rawData, WriteContext $writeContext): array
    {
        $this->cloneOverwritePreflight->beforeInsert($definition, $rawData);

        return parent::insert($definition, $rawData, $writeContext);
    }
}
