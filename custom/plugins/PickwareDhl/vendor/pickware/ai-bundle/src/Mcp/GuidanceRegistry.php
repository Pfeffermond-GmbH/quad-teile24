<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;

class GuidanceRegistry
{
    /** @var array<string, McpGuidanceProviderInterface>|null */
    private ?array $providersByName = null;

    /**
     * @param iterable<McpGuidanceProviderInterface> $providers
     */
    public function __construct(
        private readonly McpGuidanceAvailabilityService $guidanceAvailabilityService,
        #[TaggedIterator(McpGuidanceProvider::TAG_NAME)]
        private readonly iterable $providers = [],
    ) {}

    /**
     * @return array<string, array{description: string}>
     */
    public function getCatalog(): array
    {
        $catalog = [];
        foreach ($this->getEnabledProvidersByName() as $name => $provider) {
            $catalog[$name] = [
                'description' => trim($provider->getDescription()),
            ];
        }

        return $catalog;
    }

    public function getInstructions(string $name): ?string
    {
        $provider = $this->getProvider($name);
        if ($provider === null) {
            return null;
        }

        return trim($provider->getInstructions());
    }

    /**
     * @return list<string>|null
     */
    public function getRelevantTools(string $name): ?array
    {
        $provider = $this->getProvider($name);
        if ($provider === null) {
            return null;
        }

        return $provider->getRelevantTools();
    }

    /**
     * @return array<string, list<string>> the names of the guidances that list a tool among their relevant tools, by tool name
     */
    public function getNamesByRelevantTool(): array
    {
        $namesByToolName = [];
        foreach ($this->getEnabledProvidersByName() as $name => $provider) {
            foreach ($provider->getRelevantTools() as $toolName) {
                $namesByToolName[$toolName][] = $name;
            }
        }

        return $namesByToolName;
    }

    public function getProvider(string $name): ?McpGuidanceProviderInterface
    {
        return $this->getEnabledProvidersByName()[$this->normalizeName($name)] ?? null;
    }

    /**
     * @return list<string>
     */
    public function getNames(): array
    {
        return array_keys($this->getEnabledProvidersByName());
    }

    /**
     * Availability is evaluated on every access rather than cached with the provider map, so guidance
     * follows a flag or a caller that changes during the lifetime of this service.
     *
     * @return array<string, McpGuidanceProviderInterface>
     */
    private function getEnabledProvidersByName(): array
    {
        return $this->guidanceAvailabilityService->filterAvailableGuidanceProviders($this->getProvidersByName());
    }

    /**
     * @return array<string, McpGuidanceProviderInterface>
     */
    private function getProvidersByName(): array
    {
        if ($this->providersByName !== null) {
            return $this->providersByName;
        }

        $providersByName = [];
        foreach ($this->providers as $provider) {
            $name = $this->normalizeName($provider->getName());
            if ($name === '') {
                throw new LogicException(sprintf('MCP guidance provider %s returned an empty name.', $provider::class));
            }
            if (isset($providersByName[$name])) {
                throw new LogicException(sprintf('Duplicate MCP guidance name "%s".', $name));
            }

            $providersByName[$name] = $provider;
        }

        ksort($providersByName);
        $this->providersByName = $providersByName;

        return $providersByName;
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(trim($name));
    }
}
