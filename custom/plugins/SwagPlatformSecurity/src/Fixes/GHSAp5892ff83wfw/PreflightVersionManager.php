<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp5892ff83wfw;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\VersionManager;
use Shopware\Core\Framework\DataAbstractionLayer\Write\CloneBehavior;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteContext;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('framework')]
class PreflightVersionManager extends VersionManager
{
    private CloneOverwritePreflight $cloneOverwritePreflight;

    public function setCloneOverwritePreflight(CloneOverwritePreflight $preflight): void
    {
        $this->cloneOverwritePreflight = $preflight;
    }

    public function clone(EntityDefinition $definition, string $id, string $newId, string $versionId, WriteContext $context, CloneBehavior $behavior): array
    {
        return $this->cloneOverwritePreflight->duringClone(
            $definition,
            $newId,
            $behavior->getOverwrites(),
            $context->getContext()->createWithVersionId($versionId),
            fn (): array => parent::clone($definition, $id, $newId, $versionId, $context, $behavior)
        );
    }
}
