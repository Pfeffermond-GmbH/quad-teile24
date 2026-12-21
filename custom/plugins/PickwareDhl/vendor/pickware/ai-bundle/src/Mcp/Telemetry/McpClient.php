<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Telemetry;

use Pickware\OAuthBundle\Client\ClientRegistrationType;

enum McpClient: string
{
    case Claude = 'claude';
    case ClaudeCode = 'claude_code';
    case ChatGpt = 'chatgpt';
    case Codex = 'codex';
    case Cursor = 'cursor';
    case VisualStudioCode = 'vscode';
    case GeminiCli = 'gemini_cli';
    case Other = 'other';

    public static function fromOAuthClient(string $clientId, string $clientName, ClientRegistrationType $registrationType): self
    {
        return match ($registrationType) {
            ClientRegistrationType::ClientIdMetadataDocument => self::fromClientIdMetadataDocumentUrl($clientId),
            ClientRegistrationType::DynamicClientRegistration => self::fromDynamicallyRegisteredClientName($clientName),
            ClientRegistrationType::Operator => self::Other,
        };
    }

    /**
     * The shop fetches the document from this URL itself, so unlike a client name it cannot be chosen freely.
     */
    private static function fromClientIdMetadataDocumentUrl(string $clientIdMetadataDocumentUrl): self
    {
        return match (true) {
            // Documented by Anthropic: https://claude.com/docs/connectors/building/authentication#callback-urls
            $clientIdMetadataDocumentUrl === 'https://claude.ai/oauth/claude-code-client-metadata' => self::ClaudeCode,
            // The hosted Claude apps use a document Anthropic hosts: https://claude.com/docs/connectors/building/authentication#custom-connectors
            str_starts_with($clientIdMetadataDocumentUrl, 'https://claude.ai/') => self::Claude,
            // Set in Codex's source: https://github.com/openai/codex/blob/665b147afd5e2e6828daa3acf683222264a24437/codex-rs/rmcp-client/src/oauth_client_registration.rs#L119-L122
            preg_match('#^https://chatgpt\\.com/oauth/codex/([^/]+/)?client\\.json$#', $clientIdMetadataDocumentUrl) === 1 => self::Codex,
            // Documented by OpenAI: https://developers.openai.com/apps-sdk/build/auth
            preg_match('#^https://chatgpt\\.com/oauth/([^/]+/)?client\\.json$#', $clientIdMetadataDocumentUrl) === 1 => self::ChatGpt,
            // VS Code's `authClientIdMetadataUrl`: https://github.com/microsoft/vscode/blob/3c2765791fc611b8372133bc6b12d7d4a8d9ac83/src/vs/workbench/api/browser/mainThreadAuthentication.ts#L195
            $clientIdMetadataDocumentUrl === 'https://vscode.dev/oauth/client-metadata.json' => self::VisualStudioCode,
            default => self::Other,
        };
    }

    private static function fromDynamicallyRegisteredClientName(string $clientName): self
    {
        return match ($clientName) {
            // Observed in registrations: https://community.openai.com/t/missing-openid-scope-in-dynamically-registered-oauth-clients/1368690
            'ChatGPT' => self::ChatGpt,
            // Set in Codex's source: https://github.com/openai/codex/blob/665b147afd5e2e6828daa3acf683222264a24437/codex-rs/rmcp-client/src/oauth_client_registration.rs#L114
            'Codex' => self::Codex,
            // Observed in registrations: https://forum.cursor.com/t/cursor-mcp-dcr-still-omits-application-type-and-uses-a-non-rfc-8252-compliant-private-redirect-uri-3-14-27/167608
            'Cursor' => self::Cursor,
            // Set in Gemini CLI's source: https://github.com/google-gemini/gemini-cli/blob/4f343cabc7b59ab990d7411e920094108524abff/packages/core/src/mcp/oauth-provider.ts#L125
            'Gemini CLI MCP Client' => self::GeminiCli,
            default => self::Other,
        };
    }
}
