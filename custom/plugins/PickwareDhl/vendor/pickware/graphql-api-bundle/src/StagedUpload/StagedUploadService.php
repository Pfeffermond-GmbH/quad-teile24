<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\StagedUpload;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use finfo;
use League\Flysystem\FilesystemOperator;
use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlApiBundle\StagedUpload\Model\PickwareGraphqlStagedUploadDefinition;
use Pickware\GraphqlApiBundle\StagedUpload\Model\PickwareGraphqlStagedUploadEntity;
use Pickware\GraphqlBundle\Error\EntityNotFoundException;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Execution\GraphQLExecutionContext;
use Pickware\GraphqlBundle\StagedUpload\StagedFile;
use Pickware\GraphqlBundle\StagedUpload\StagedFileProvider;
use Psr\Clock\ClockInterface;
use RuntimeException;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class StagedUploadService implements StagedFileProvider
{
    public const MAX_FILE_SIZE_IN_BYTES = 20 * 1024 * 1024;
    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];
    public const FILESYSTEM_DIRECTORY = 'staged-uploads';
    private const LIFETIME = 'PT24H';
    private const MAX_FILE_NAME_LENGTH = 255;
    private const MIME_TYPE_DETECTION_BYTES = 4096;

    public function __construct(
        private readonly EntityManager $entityManager,
        #[Autowire(service: 'pickware_graphql_api_bundle.filesystem.private')]
        private readonly FilesystemOperator $filesystem,
        private readonly ClockInterface $clock,
    ) {}

    public function createStagedUpload(
        string $integrationId,
        string $fileName,
        string $mimeType,
        int $fileSizeInBytes,
        Context $context,
    ): string {
        if (
            trim($fileName) === ''
            || mb_strlen($fileName) > self::MAX_FILE_NAME_LENGTH
            || preg_match('#[/\\\\[:cntrl:]]#', $fileName) === 1
        ) {
            throw StagedUploadException::invalidFileName($fileName);
        }
        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw StagedUploadException::unsupportedMimeType($mimeType, self::ALLOWED_MIME_TYPES);
        }
        if ($fileSizeInBytes < 1 || $fileSizeInBytes > self::MAX_FILE_SIZE_IN_BYTES) {
            throw StagedUploadException::invalidFileSize($fileSizeInBytes, self::MAX_FILE_SIZE_IN_BYTES);
        }

        $stagedUploadId = Uuid::randomHex();
        $this->entityManager->create(
            PickwareGraphqlStagedUploadDefinition::class,
            [
                [
                    'id' => $stagedUploadId,
                    'integrationId' => $integrationId,
                    'fileName' => $fileName,
                    'mimeType' => $mimeType,
                    'fileSizeInBytes' => $fileSizeInBytes,
                    'expiresAt' => $this->clock->now()->add(new DateInterval(self::LIFETIME)),
                ],
            ],
            $context,
        );

        return $stagedUploadId;
    }

    /**
     * @param resource $content
     */
    public function upload(string $stagedUploadId, string $integrationId, $content, Context $context): void
    {
        $stagedUpload = $this->getUnexpiredStagedUpload($stagedUploadId, $integrationId, $context);
        if ($stagedUpload->getUploadedAt() !== null) {
            throw StagedUploadException::alreadyUploaded($stagedUploadId);
        }

        $buffer = fopen('php://temp', 'w+b');
        if ($buffer === false) {
            throw new RuntimeException('Could not open a temporary stream to buffer the upload.');
        }
        try {
            // One byte more than declared, so a larger file is told apart from one of the declared size.
            $copiedBytes = stream_copy_to_stream($content, $buffer, $stagedUpload->getFileSizeInBytes() + 1);
            if ($copiedBytes !== $stagedUpload->getFileSizeInBytes()) {
                throw StagedUploadException::fileSizeMismatch($stagedUpload->getFileSizeInBytes());
            }
            rewind($buffer);
            $detectedMimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer(
                (string) fread($buffer, self::MIME_TYPE_DETECTION_BYTES),
            );
            if ($detectedMimeType !== $stagedUpload->getMimeType()) {
                throw StagedUploadException::contentDoesNotMatchMimeType(
                    $stagedUpload->getMimeType(),
                    (string) $detectedMimeType,
                );
            }
            rewind($buffer);
            $this->filesystem->writeStream($this->getPathInFilesystem($stagedUploadId), $buffer);
        } finally {
            fclose($buffer);
        }

        $context->scope(Context::SYSTEM_SCOPE, function(Context $systemContext) use ($stagedUploadId): void {
            $this->entityManager->update(
                PickwareGraphqlStagedUploadDefinition::class,
                [
                    [
                        'id' => $stagedUploadId,
                        'uploadedAt' => $this->clock->now(),
                    ],
                ],
                $systemContext,
            );
        });
    }

    public function getStagedFile(string $stagedUploadId, GraphQLExecutionContext $executionContext): StagedFile
    {
        try {
            $stagedUpload = $this->getUnexpiredStagedUpload(
                $stagedUploadId,
                $executionContext->integrationId,
                $executionContext->shopwareContext,
            );
        } catch (StagedUploadException $exception) {
            throw new EntityNotFoundException($exception->getMessage(), previous: $exception);
        }
        if ($stagedUpload->getUploadedAt() === null) {
            throw new GraphQLValidationException(StagedUploadException::notUploadedYet($stagedUploadId)->getMessage());
        }

        return new StagedFile(
            fileName: $stagedUpload->getFileName(),
            mimeType: $stagedUpload->getMimeType(),
            fileSizeInBytes: $stagedUpload->getFileSizeInBytes(),
            openStream: fn() => $this->filesystem->readStream($this->getPathInFilesystem($stagedUploadId)),
        );
    }

    public function deleteExpiredStagedUploads(Context $context): void
    {
        $now = DateTimeImmutable::createFromInterface($this->clock->now())->setTimezone(new DateTimeZone('UTC'));
        do {
            /** @var list<string> $expiredStagedUploadIds */
            $expiredStagedUploadIds = $this->entityManager->findIdsBy(
                PickwareGraphqlStagedUploadDefinition::class,
                (new Criteria())
                    ->addFilter(new RangeFilter('expiresAt', [RangeFilter::LTE => $now->format(Defaults::STORAGE_DATE_TIME_FORMAT)]))
                    ->setLimit(50),
                $context,
            );
            foreach ($expiredStagedUploadIds as $expiredStagedUploadId) {
                $this->filesystem->delete($this->getPathInFilesystem($expiredStagedUploadId));
            }
            if ($expiredStagedUploadIds !== []) {
                $this->entityManager->delete(PickwareGraphqlStagedUploadDefinition::class, $expiredStagedUploadIds, $context);
            }
        } while ($expiredStagedUploadIds !== []);
    }

    private function getUnexpiredStagedUpload(
        string $stagedUploadId,
        string $integrationId,
        Context $context,
    ): PickwareGraphqlStagedUploadEntity {
        if (!Uuid::isValid($stagedUploadId)) {
            throw StagedUploadException::notFound($stagedUploadId);
        }
        /** @var ?PickwareGraphqlStagedUploadEntity $stagedUpload */
        $stagedUpload = $this->entityManager->findOneBy(
            PickwareGraphqlStagedUploadDefinition::class,
            (new Criteria([$stagedUploadId]))->addFilter(new EqualsFilter('integrationId', $integrationId)),
            $context,
        );
        if ($stagedUpload === null || $stagedUpload->getExpiresAt() <= $this->clock->now()) {
            throw StagedUploadException::notFound($stagedUploadId);
        }

        return $stagedUpload;
    }

    private function getPathInFilesystem(string $stagedUploadId): string
    {
        return sprintf('%s/%s', self::FILESYSTEM_DIRECTORY, $stagedUploadId);
    }
}
