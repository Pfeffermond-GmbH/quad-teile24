<?php

namespace Welo\ExportDocumentZip\Services;

use Shopware\Core\Checkout\Document\Renderer\RenderedDocument;
use Shopware\Core\Checkout\Document\Service\DocumentGenerator;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use ZipArchive;
use SplFileInfo;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Shopware\Core\Framework\Context;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Checkout\Document\DocumentEntity;
use Shopware\Core\Framework\Api\Context\SystemSource;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Checkout\Document\Exception\InvalidDocumentException;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class GeneratePDFService
{
    private Context $context;

    private const DATE_TIME_FORMAT = 'Y-m-d-H-i-s';

    public function __construct(
        private readonly EntityRepository $documentRepository,
        private readonly DocumentGenerator $documentGenerator
    ){
        $this->context = Context::createDefaultContext();
    }

    public function getDocumentEntity(OrderEntity $order, string $technicalName, Context $context): ?DocumentEntity
    {
        $criteria = new Criteria();
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));
        $criteria->addAssociation('documentMediaFile');
        $criteria->addAssociation('documentType');
        $criteria->addFilter(new EqualsFilter('orderId', $order->getId()));
        $criteria->addFilter(new EqualsFilter('document.documentType.technicalName', $technicalName));
        $criteria->setLimit(1);

        /** @var DocumentEntity|null $documentEntity */
        $documentEntity = $this->documentRepository->search($criteria, $context)->first();

        if ($documentEntity === null) {
            throw new InvalidDocumentException($technicalName);
        }

        return $documentEntity;
    }

    public function generate(array $orderIds, array $documentTypeIds): ?array
    {
        $documents = $this->getAllDocument($orderIds, $documentTypeIds);
        if (empty($documents)) {
            return null;
        }

        $timestamp = (new \DateTime())->format(self::DATE_TIME_FORMAT);
        $basePath = '../files/welodocuments/';
        $docsPath = $basePath . 'docs/';
        $zipFile = $basePath . "documents_{$timestamp}.zip";

        $this->storeFileLocally($docsPath, $documents);
        $this->zip($zipFile, $docsPath);

        $result = ["documents_{$timestamp}.zip", file_get_contents($zipFile)];

        unlink($zipFile);
        $this->deleteFolder($docsPath);

        return $result;
    }

    private function zip($zipPath, $folderToZip)
    {
        $archiver = new ZipArchive();

        touch($zipPath);

        $path = realpath($folderToZip);

        if ($archiver->open($zipPath, ZipArchive::CREATE)) {

            /** @var SplFileInfo[] $files */
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $name => $file) {
                if (!$file->isDir()) {
                    $filePath = $file->getRealPath();
                    $relativePath = substr($filePath, strlen($path) + 1);
                    $archiver->addFile($filePath, $relativePath);
                }
            }

            $archiver->close();
            return $zipPath;
        }

        return null;
    }

    private function getOrderDocuments($orderId): ?EntityCollection
    {
        $context = new Context(new SystemSource());

        $criteria = new Criteria();
        $criteria->addAssociation('documentMediaFile');
        $criteria->addAssociation('documentType');
        $criteria->addFilter(new EqualsFilter('orderId', $orderId));
        $criteria->addAssociation('referencedDocumentId');
        $criteria->addSorting(new FieldSorting('createdAt', 'DESC'));

        /** @var DocumentEntity $document */
        return $this->documentRepository->search($criteria, $context)->getEntities();
    }

    private function getAllDocument(array $orderIds, array $documentTypeIds): array
    {
        $documents = [];

        foreach ($orderIds as $orderId) {
            /** @var DocumentEntity $document */
            foreach ($this->getOrderDocuments($orderId) as $document) {
                if (in_array($document->getDocumentType()?->getId(), $documentTypeIds, true)) {
                    $documents[] = $this->documentGenerator->readDocument($document->getId(), $this->context);
                }
            }
        }

        return $documents;
    }

    private function storeFileLocally(string $path, array $documents): void
    {
        if (!is_dir($path)) {
            if (!mkdir($path, 0770, true) && !is_dir($path)) {
                throw new \RuntimeException(sprintf('Directory "%s" was not created', $path));
            }
        }

        /** @var RenderedDocument $document */
        foreach ($documents as $document) {
            if ($document !== null) {
                file_put_contents($path . $document->getName(), $document->getContent());
            }
        }
    }

    private function deleteFolder(string $path): void
    {
        if (is_dir($path)) {
            foreach (scandir($path) ?: [] as $file) {
                if ($file !== '.' && $file !== '..') {
                    $this->deleteFolder($path . DIRECTORY_SEPARATOR . $file);
                }
            }
            rmdir($path);
        } elseif (is_file($path)) {
            unlink($path);
        }
    }
}
