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

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * A single guidance entry parsed from a markdown file structured like a SKILL.md file: a YAML
 * front matter block delimited by `---` lines that defines `name`, `description`, and optional
 * `metadata.relevant-tools`, followed by the markdown body that becomes the detailed instructions.
 */
#[Exclude]
class MarkdownGuidance
{
    private function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly string $instructions,
        /** @var list<string> */
        public readonly array $relevantTools,
    ) {}

    public static function fromFile(string $filePath): self
    {
        if (!is_file($filePath)) {
            throw new RuntimeException(sprintf('Cannot read guidance file "%s".', $filePath));
        }

        $contents = file_get_contents($filePath);
        if ($contents === false) {
            throw new RuntimeException(sprintf('Cannot read guidance file "%s".', $filePath));
        }

        return self::fromString($contents);
    }

    public static function fromString(string $contents): self
    {
        if (!preg_match('/^---\\R(.*?)\\R---\\R?(.*)$/s', $contents, $matches)) {
            throw new RuntimeException('Guidance markdown must start with a "---" front matter block.');
        }

        $frontMatter = self::parseFrontMatter($matches[1]);
        $instructions = trim($matches[2]);

        $name = $frontMatter['name'] ?? null;
        if (!is_scalar($name) || trim((string) $name) === '') {
            throw new RuntimeException('Guidance front matter must define a non-empty "name".');
        }
        $name = trim((string) $name);

        $description = $frontMatter['description'] ?? null;
        if (!is_scalar($description) || trim((string) $description) === '') {
            throw new RuntimeException('Guidance front matter must define a non-empty "description".');
        }
        $description = trim((string) $description);

        $relevantTools = $frontMatter['metadata']['relevant-tools'] ?? '';
        if (!is_string($relevantTools)) {
            throw new RuntimeException('Guidance front matter "metadata.relevant-tools" must be a space-separated string.');
        }
        if (trim($relevantTools) === '') {
            $relevantTools = [];
        } else {
            $relevantTools = array_values(array_unique(preg_split('/[[:space:]]+/', trim($relevantTools)) ?: []));
        }

        if ($instructions === '') {
            throw new RuntimeException('Guidance markdown must contain a non-empty body after the front matter.');
        }

        return new self($name, $description, $instructions, $relevantTools);
    }

    /**
     * @return array<string, mixed>
     */
    private static function parseFrontMatter(string $frontMatter): array
    {
        try {
            $data = Yaml::parse($frontMatter);
        } catch (ParseException $e) {
            throw new RuntimeException(sprintf('Invalid guidance front matter: %s', $e->getMessage()), 0, $e);
        }

        if (!is_array($data) || array_is_list($data)) {
            throw new RuntimeException('Guidance front matter must be a YAML mapping with "name" and "description" keys.');
        }

        return $data;
    }
}
