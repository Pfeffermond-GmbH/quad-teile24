<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v6jjh9jpmch;

use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('framework')]
class XmlDoctypeGuard
{
    /**
     * @throws \RuntimeException when the file declares a document type
     */
    public function assertNoDocumentType(string $file): void
    {
        $content = @file_get_contents($file);

        if (\is_string($content) && $this->hasDocumentType($content)) {
            throw new \RuntimeException(\sprintf(
                'Document types are not allowed. Remove the document type declaration from: %s',
                $file
            ));
        }
    }

    public function hasDocumentType(string $content): bool
    {
        if ($content === '') {
            return false;
        }

        // Without a validating parse, loaded externals or substituted entities, libxml fetches nothing.
        // Blocking the entity loader on top needs a way to restore the previous one, which PHP offers from 8.2 on.
        $blockLoader = \function_exists('libxml_get_external_entity_loader');
        $previousLoader = $blockLoader ? libxml_get_external_entity_loader() : null;

        if ($blockLoader) {
            libxml_set_external_entity_loader(static fn () => null);
        }

        $useInternalErrors = libxml_use_internal_errors(true);

        try {
            $dom = new \DOMDocument();
            $dom->validateOnParse = false;
            $dom->resolveExternals = false;
            $dom->substituteEntities = false;
            // The recover mode keeps the document type when the document is malformed after it,
            // because a validating parser loads the DTD before it reaches the error.
            // The property, because LIBXML_RECOVER only exists and is honoured from PHP 8.4 on
            $dom->recover = true;

            // Parsing instead of matching text finds a document type hidden by the encoding too
            @$dom->loadXML($content, \LIBXML_NONET | \LIBXML_COMPACT);

            return $dom->doctype !== null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($useInternalErrors);

            if ($blockLoader) {
                libxml_set_external_entity_loader($previousLoader);
            }
        }
    }
}
