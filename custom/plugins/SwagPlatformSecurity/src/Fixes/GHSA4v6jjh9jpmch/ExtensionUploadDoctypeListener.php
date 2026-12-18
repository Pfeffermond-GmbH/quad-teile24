<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v6jjh9jpmch;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Routing\KernelListenerPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Core reads XML files of an uploaded extension before and after extracting it, for example the manifest
 * for the upload metadata and the app configuration later on. So every XML file in the archive is checked
 * before the upload controller runs, and the upload is refused if one of them declares a document type.
 *
 * @internal
 */
#[Package('framework')]
class ExtensionUploadDoctypeListener implements EventSubscriberInterface
{
    /**
     * Each XML file is read into memory for the check, so its uncompressed size is limited.
     * Extension XML files, like the manifest or the configuration, are far smaller.
     */
    public const MAX_XML_FILE_SIZE = 5 * 1024 * 1024;
    private const UPLOAD_ROUTE = 'api.extension.upload';

    public function __construct(private readonly XmlDoctypeGuard $doctypeGuard)
    {
    }

    public static function getSubscribedEvents(): array
    {
        // After the ACL check, so only users who may upload extensions get their archive inspected
        return [KernelEvents::CONTROLLER => ['onController', KernelListenerPriorities::KERNEL_CONTROLLER_EVENT_SCOPE_VALIDATE_POST]];
    }

    public function onController(ControllerEvent $event): void
    {
        $request = $event->getRequest();

        if ($request->attributes->get('_route') !== self::UPLOAD_ROUTE) {
            return;
        }

        $file = $request->files->get('file');

        if (!$file instanceof UploadedFile || !$file->isValid()) {
            return;
        }

        $files = $this->findDocumentTypes($file->getPathname());

        if ($files !== []) {
            throw new BadRequestHttpException(\sprintf(
                'Document types are not allowed. Remove the document type declaration from: %s',
                implode(', ', $files)
            ));
        }
    }

    /**
     * @throws BadRequestHttpException when an XML file in the archive is too large to be checked
     *
     * @return list<string> names of the XML files in the archive that declare a document type
     */
    private function findDocumentTypes(string $zipFile): array
    {
        $archive = new \ZipArchive();

        // An archive that cannot be opened is refused by core with its own error
        if ($archive->open($zipFile) !== true) {
            return [];
        }

        $files = [];

        try {
            for ($i = 0; $i < $archive->numFiles; ++$i) {
                $name = (string) $archive->getNameIndex($i);

                if (!str_ends_with(strtolower($name), '.xml')) {
                    continue;
                }

                // A small archive can expand to a huge file, so the size is checked before it is read
                $stat = $archive->statIndex($i);

                if ($stat === false || $stat['size'] > self::MAX_XML_FILE_SIZE) {
                    throw new BadRequestHttpException(\sprintf(
                        'XML files in an extension may not be larger than %d bytes: %s',
                        self::MAX_XML_FILE_SIZE,
                        $name
                    ));
                }

                $content = $archive->getFromIndex($i);

                if (\is_string($content) && $this->doctypeGuard->hasDocumentType($content)) {
                    $files[] = $name;
                }
            }
        } finally {
            $archive->close();
        }

        return $files;
    }
}
