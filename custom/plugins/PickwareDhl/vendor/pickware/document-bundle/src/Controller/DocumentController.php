<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Controller;

use League\Flysystem\FilesystemOperator;
use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Document\DocumentContentsService;
use Pickware\DocumentBundle\Document\DocumentUploadError;
use Pickware\DocumentBundle\Document\Model\DocumentCollection;
use Pickware\DocumentBundle\Document\Model\DocumentDefinition;
use Pickware\DocumentBundle\Document\Model\DocumentEntity;
use Pickware\DocumentUtils\Pdf\PdfMerger;
use Pickware\DocumentUtils\Pdf\PdfMergerException;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\ResponseFactory;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Pickware\ValidationBundle\Annotation\JsonParameterAsArrayOfStrings;
use Pickware\ValidationBundle\Annotation\UnvalidatedRequestAccess;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Validation\Constraint\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Json as JsonConstraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Optional;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Sequentially;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class DocumentController
{
    // The current deep link codes have 50 characters, legacy ones 32.
    private const DEEP_LINK_CODE_PATTERN = '/^(?:[A-Za-z0-9]{32}|[A-Za-z0-9]{50})$/D';
    private const DOCUMENT_TYPE_TECHNICAL_NAME_PATTERN = '/^[a-z0-9_-]{1,255}\\z/';
    private const DOCUMENT_PAYLOAD_REASON = 'The payload holds the fields of the document entity. Besides the keys '
        . 'this action reads and validates itself (id, documentTypeTechnicalName and orientation), it may contain '
        . 'associations that other bundles add to the document, such as the goods receipts it belongs to, which this '
        . 'bundle cannot know. The DAL writes these keys and validates them, and it checks the ACL privileges of the '
        . 'user for every association, exactly as for the Admin API route POST /api/pickware-document. The file name, '
        . 'MIME type, path and size of the document always come from the uploaded file, never from the payload. '
        . 'save-file-as-document.test.js in wms-bundle proves both.';
    private const MAX_DOCUMENT_PAYLOAD_LENGTH = 65536;
    private const MAX_UPLOAD_BYTES = 20 * 1024 * 1024;
    private const UPLOADABLE_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'text/plain',
    ];

    public function __construct(
        #[Autowire(service: 'pickware_document_bundle.filesystem.private')]
        private readonly FilesystemOperator $privateFileSystem,
        private readonly EntityManager $entityManager,
        private readonly DocumentContentsService $documentContentsService,
        private readonly ValidatorInterface $validator,
    ) {}

    /**
     * @deprecated next-major v5.0.0 The route pickware-document/{documentId}/contents is deprecated and will be removed. Use _action/pickware-document/{documentId}/contents instead.
     *
     * This controller actions has no authentication ("auth_required"=false) so that the documents can be downloaded
     * immediately. As in "click button in UI -> start pdf download".
     */
    #[Route(
        path: '/api/_action/pickware-document/{documentId}/contents',
        name: 'api.action.pickware-document.contents',
        requirements: ['documentId' => '[a-fA-F0-9]{32}'],
        defaults: ['auth_required' => false],
        methods: ['GET'],
    )]
    #[Route(
        path: '/api/pickware-document/{documentId}/contents',
        name: 'api.pickware-document.contents',
        requirements: ['documentId' => '[a-fA-F0-9]{32}'],
        defaults: ['auth_required' => false],
        methods: ['GET'],
    )]
    public function documentContents(
        string $documentId,
        Context $context,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => self::DEEP_LINK_CODE_PATTERN])]
        ?string $deepLinkCode = null,
        #[MapQueryParameter] bool $download = false,
    ): Response {
        if ($deepLinkCode === null) {
            return ResponseFactory::createParameterMissingResponse('deepLinkCode');
        }
        /** @var DocumentEntity $document */
        $document = $this->entityManager->findOneBy(DocumentDefinition::class, [
            'id' => $documentId,
            'deepLinkCode' => $deepLinkCode,
        ], $context);
        if (!$document) {
            return ResponseFactory::createNotFoundResponse();
        }

        $stream = $this->privateFileSystem->readStream($document->getPathInPrivateFileSystem());

        $headers = [
            'Content-Length' => $document->getFileSizeInBytes(),
        ];
        if ($document->getMimeType()) {
            $headers['Content-Type'] = $document->getMimeType();
        }
        if ($document->getFileName()) {
            $headers['Content-Disposition'] = HeaderUtils::makeDisposition(
                $download ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
                $document->getFileName(),
                // only printable ascii
                preg_replace('/[\\x00-\\x1F\\x7F-\\xFF]/', '_', $document->getFileName()),
            );
        }

        return new StreamedResponse(
            function() use ($stream): void {
                fpassthru($stream);
            },
            Response::HTTP_OK,
            $headers,
        );
    }

    /**
     * @deprecated next-major v5.0.0 The GET method for merge-documents is deprecated and will be removed. Use POST with
     * deepLinkCodes in the request body instead.
     *
     * This controller actions has no authentication ("auth_required"=false) so that the documents can be downloaded
     * immediately. As in "click button in UI -> start pdf download".
     *
     * Note: This endpoint is not oauth protected (is public without authentication). Therefore, we do not add a filter
     * or sorting parameter to not leak any internal information about the data models. If we _would_ allow
     * filter/sorting any unauthorized user could try-and-error map the data model via associations and gain information
     * about the system internals. We do not want that.
     *
     * @param array<mixed> $deepLinkCodes
     */
    #[Route(
        path: '/api/_action/pickware-document/merge-documents',
        name: 'api.action.pickware-document.merge-documents.legacy',
        defaults: ['auth_required' => false],
        methods: ['GET'],
    )]
    #[Route(
        path: '/api/_action/pickware-merge-documents',
        defaults: ['auth_required' => false],
        name: 'api.action.pickware-merge-documents',
        methods: ['GET'],
    )]
    public function mergeDocumentsLegacy(
        Context $context,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => self::DEEP_LINK_CODE_PATTERN])]
        array $deepLinkCodes = [],
    ): Response {
        // The filter of the query parameter also accepts nested arrays of valid codes.
        if ($deepLinkCodes === [] || array_filter($deepLinkCodes, is_array(...)) !== []) {
            return ResponseFactory::createParameterMissingResponse('deepLinkCodes');
        }

        return $this->createMergedDocumentsResponse($deepLinkCodes, $context);
    }

    /**
     * This controller actions has no authentication ("auth_required"=false) so that the documents can be downloaded
     * immediately. As in "click button in UI -> start pdf download".
     *
     * Note: This endpoint is not oauth protected (is public without authentication). Therefore, we do not add a filter
     * or sorting parameter to not leak any internal information about the data models. If we _would_ allow
     * filter/sorting any unauthorized user could try-and-error map the data model via associations and gain information
     * about the system internals. We do not want that.
     *
     * @param string[] $deepLinkCodes
     */
    #[Route(
        path: '/api/_action/pickware-document/merge-documents',
        name: 'api.action.pickware-document.merge-documents',
        defaults: ['auth_required' => false],
        methods: ['POST'],
    )]
    public function mergeDocuments(#[JsonParameterAsArrayOfStrings] array $deepLinkCodes, Context $context): Response
    {
        return $this->createMergedDocumentsResponse($deepLinkCodes, $context);
    }

    /**
     * @param string[] $deepLinkCodes
     */
    private function createMergedDocumentsResponse(array $deepLinkCodes, Context $context): Response
    {
        /** @var DocumentCollection $documents */
        $documents = $this->entityManager->findBy(DocumentDefinition::class, [
            'deepLinkCode' => $deepLinkCodes,
        ], $context);

        if ($documents->count() === 0) {
            return new Response('', Response::HTTP_NO_CONTENT);
        }

        // The documents are fetched without sorting. They are in random order now. Sort them manually by the order of
        // the deeplink codes from the request argument (by the index of the array parameter).
        $documents->sort(
            fn(DocumentEntity $document1, DocumentEntity $document2) =>
                array_search($document1->getDeepLinkCode(), $deepLinkCodes) - array_search($document2->getDeepLinkCode(), $deepLinkCodes),
        );

        foreach ($documents as $document) {
            if ($document->getMimeType() !== 'application/pdf') {
                return (new JsonApiError([
                    'status' => Response::HTTP_BAD_REQUEST,
                    'title' => 'Document is not a pdf.',
                    'detail' => sprintf(
                        'Document with id=%s is not in supported format application/pdf.',
                        $document->getId(),
                    ),
                ]))->toJsonApiErrorResponse();
            }
        }

        // In case of only one document skip merging to save execution time
        if ($documents->count() === 1) {
            $responseContent = $this->privateFileSystem->read($documents->first()->getPathInPrivateFileSystem());
        } else {
            $pdfMerger = new PdfMerger();
            foreach ($documents as $document) {
                $pdfMerger->add($this->privateFileSystem->readStream($document->getPathInPrivateFileSystem()));
            }
            try {
                $responseContent = $pdfMerger->merge();
            } catch (PdfMergerException $exception) {
                $unreadableDocument = array_values($documents->getElements())[$exception->pdfIndex];

                return (new JsonApiError([
                    'status' => Response::HTTP_BAD_REQUEST,
                    'title' => 'Document is not a readable pdf.',
                    'detail' => sprintf(
                        'Document with id=%s could not be merged because it is not a readable PDF: %s',
                        $unreadableDocument->getId(),
                        $exception->getPrevious()?->getMessage(),
                    ),
                    'meta' => ['fileName' => $unreadableDocument->getFileName()],
                ]))->toJsonApiErrorResponse();
            }
        }

        return new Response($responseContent, Response::HTTP_OK, ['Content-Type' => 'application/pdf']);
    }

    #[UnvalidatedRequestAccess(
        reason: 'A multipart file upload: the file size is checked against MAX_UPLOAD_BYTES and the MIME type detected '
            . 'from the file content against UPLOADABLE_MIME_TYPES, and the document is stored with the detected MIME '
            . 'type instead of the one the client declares.',
    )]
    #[Route(path: '/api/_action/pickware-document/save-file-as-document', methods: 'POST')]
    public function saveFileAsDocument(
        #[JsonParameter(
            validations: [
                new NotBlank(),
                new JsonConstraint(),
                new Length(max: self::MAX_DOCUMENT_PAYLOAD_LENGTH),
            ],
            unconstrainedBecause: self::DOCUMENT_PAYLOAD_REASON,
        )]
        string $document,
        Request $request,
        Context $context,
    ): Response {
        $documentPayload = Json::decodeToArray($document);
        if (!is_array($documentPayload)) {
            return ResponseFactory::createParameterInvalidValueResponse('document', null);
        }
        $violations = $this->validator->validate($documentPayload, new Collection(
            fields: [
                'id' => [
                    new NotBlank(),
                    new Uuid(),
                ],
                'documentTypeTechnicalName' => new Sequentially([
                    new NotBlank(),
                    new Type('string'),
                    new Regex(self::DOCUMENT_TYPE_TECHNICAL_NAME_PATTERN),
                ]),
                'orientation' => new Optional(new Choice(DocumentEntity::ORIENTATIONS)),
            ],
            allowExtraFields: true,
        ));
        if (count($violations) > 0) {
            return ResponseFactory::createParameterInvalidValueResponse(
                'document',
                new ValidationFailedException($documentPayload, $violations),
            );
        }

        $file = $request->files->get('file');
        if (!($file instanceof UploadedFile)) {
            return DocumentUploadError::noFileProvided()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }
        if (!$file->isValid()) {
            return ResponseFactory::createFileUploadErrorResponse($file, 'file');
        }
        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            return DocumentUploadError::fileTooLarge($file->getSize(), self::MAX_UPLOAD_BYTES)
                ->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }
        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, self::UPLOADABLE_MIME_TYPES, true)) {
            return DocumentUploadError::unsupportedMimeType($mimeType ?? '', self::UPLOADABLE_MIME_TYPES)
                ->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        // The existence of the document by the provided ID is used as an idempotency check.
        $existingDocument = $this->entityManager->findByPrimaryKey(
            DocumentDefinition::class,
            $documentPayload['id'],
            $context,
        );
        if (!$existingDocument) {
            $fileStream = fopen($file->getPathname(), 'rb');
            try {
                $this->documentContentsService->saveStreamAsDocument(
                    $fileStream,
                    $context,
                    [
                        ...$documentPayload,
                        'fileName' => $file->getClientOriginalName(),
                        'mimeType' => $mimeType,
                    ],
                );
            } finally {
                if (is_resource($fileStream)) {
                    fclose($fileStream);
                }
            }
        }

        return new JsonResponse(status: 201);
    }
}
