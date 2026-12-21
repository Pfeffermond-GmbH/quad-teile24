<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Installation;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Adapter\Filesystem\PrefixFilesystem;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\ContainerInterface;

class DocumentUninstaller
{
    public function __construct(
        private readonly Connection $db,
        private readonly PrefixFilesystem $documentBundlePrivateFileSystem,
    ) {}

    public static function createForContainer(ContainerInterface $container): self
    {
        $documentBundlePrivateFileSystem = new PrefixFilesystem(
            $container->get('shopware.filesystem.private'),
            'plugins/pickware_document_bundle',
        );

        return new self($container->get(Connection::class), $documentBundlePrivateFileSystem);
    }

    /**
     * @param string[] $documentIds
     */
    public function removeDocuments(array $documentIds): void
    {
        if (count($documentIds) === 0) {
            return;
        }

        $fileNames = $this->db->fetchAllAssociative(
            'SELECT
                `path_in_private_file_system` AS fileName
            FROM `pickware_document`
            WHERE `id` IN (:documentIds)',
            ['documentIds' => Uuid::fromHexToBytesList($documentIds)],
            ['documentIds' => ArrayParameterType::BINARY],
        );
        $fileNames = array_column($fileNames, 'fileName');

        array_map(function(string $fileName): void {
            if ($this->documentBundlePrivateFileSystem->has($fileName)) {
                $this->documentBundlePrivateFileSystem->delete($fileName);
            }
        }, $fileNames);

        $this->db->executeStatement(
            'DELETE FROM pickware_document WHERE id IN (:documentIds)',
            ['documentIds' => Uuid::fromHexToBytesList($documentIds)],
            ['documentIds' => ArrayParameterType::BINARY],
        );
    }

    private function removeDocumentsForDocumentType(string $documentTypeTechnicalName): void
    {
        $documentIds = $this->db->fetchFirstColumn(
            'SELECT `id`
            FROM `pickware_document`
            LEFT JOIN `pickware_document_type`
                ON `pickware_document`.`document_type_technical_name` = `pickware_document_type`.`technical_name`
            WHERE `pickware_document_type`.`technical_name` = :documentTypeTechnicalName',
            ['documentTypeTechnicalName' => $documentTypeTechnicalName],
        );

        $this->removeDocuments(Uuid::fromBytesToHexList($documentIds));
    }

    public function removeDocumentType(string $documentTypeTechnicalName): void
    {
        $this->removeDocumentsForDocumentType($documentTypeTechnicalName);

        $this->db->executeStatement(
            'DELETE FROM `pickware_document_type` WHERE `technical_name` = :technicalName',
            ['technicalName' => $documentTypeTechnicalName],
        );
    }
}
