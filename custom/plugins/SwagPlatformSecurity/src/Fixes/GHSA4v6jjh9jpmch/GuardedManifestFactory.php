<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v6jjh9jpmch;

use Shopware\Core\Framework\App\Manifest\Manifest;
use Shopware\Core\Framework\App\Manifest\ManifestFactory;
use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('framework')]
class GuardedManifestFactory extends ManifestFactory
{
    private ?XmlDoctypeGuard $doctypeGuard = null;

    public function setDoctypeGuard(XmlDoctypeGuard $doctypeGuard): void
    {
        $this->doctypeGuard = $doctypeGuard;
    }

    public function createFromXmlFile(string $file): Manifest
    {
        $this->doctypeGuard?->assertNoDocumentType($file);

        return parent::createFromXmlFile($file);
    }
}
