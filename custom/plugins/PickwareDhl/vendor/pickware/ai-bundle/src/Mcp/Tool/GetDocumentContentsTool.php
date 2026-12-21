<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\Content\EmbeddedResource;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\Document\DocumentContents;
use Pickware\AiBundle\Mcp\Document\DocumentContentsException;
use Pickware\AiBundle\Mcp\Document\DocumentContentsLoader;
use Pickware\AiBundle\Mcp\Document\ShopwareDocumentContentsProvider;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\PhpStandardLibrary\Json\Json;

#[McpTool(
    name: 'get_document_contents',
    title: 'Get document contents',
    description: 'Loads the file of a document by its type and ID, so its contents can be read. The file is returned as an embedded resource, usually a PDF or an image.',
    annotations: new ToolAnnotations(
        title: 'Get document contents',
        readOnlyHint: true,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
class GetDocumentContentsTool implements AclPrivilegeRequiringMcpTool, DynamicInputSchemaMcpTool
{
    public function __construct(
        private readonly DocumentContentsLoader $documentContentsLoader,
        private readonly ShopwareContextResolver $contextResolver,
    ) {}

    public function __invoke(
        #[Schema(description: 'The ID of the document whose file should be loaded.', minLength: 1)]
        string $documentId,
        #[Schema(description: 'The type of the document.')]
        string $documentType = ShopwareDocumentContentsProvider::DOCUMENT_TYPE,
    ): CallToolResult {
        try {
            $documentContents = $this->documentContentsLoader->loadDocumentContents(
                $documentType,
                $documentId,
                $this->contextResolver->getContext(),
            );
        } catch (DocumentContentsException $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        }

        // Without structured content, an MCP client hands the embedded file itself to its model instead of a JSON rendering.
        return CallToolResult::success([
            new TextContent(Json::stringify([
                'fileName' => $documentContents->getFileName(),
                'mimeType' => $documentContents->getMimeType(),
                'sizeInBytes' => $documentContents->getSizeInBytes(),
            ])),
            $this->createEmbeddedResource(sprintf('shopware://document/%s/%s', $documentType, $documentId), $documentContents),
        ]);
    }

    private function createEmbeddedResource(string $uri, DocumentContents $documentContents): EmbeddedResource
    {
        if ($documentContents->isText()) {
            return EmbeddedResource::fromText($uri, $documentContents->getContents(), $documentContents->getMimeType());
        }

        return EmbeddedResource::fromBlob($uri, base64_encode($documentContents->getContents()), $documentContents->getMimeType());
    }

    public function resolveInputSchema(array $inputSchema): array
    {
        $documentTypeDescriptions = $this->documentContentsLoader->getDocumentTypeDescriptions();
        $inputSchema['properties']['documentType']['enum'] = array_keys($documentTypeDescriptions);
        $inputSchema['properties']['documentType']['description'] = sprintf(
            'The type of the document: %s.',
            implode('; ', array_map(
                fn(string $documentType, string $description): string => sprintf('`%s` for %s', $documentType, $description),
                array_keys($documentTypeDescriptions),
                $documentTypeDescriptions,
            )),
        );

        return $inputSchema;
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return $this->documentContentsLoader->getRequiredAclPrivileges();
    }
}
