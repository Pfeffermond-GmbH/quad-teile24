<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Command;

use LogicException;
use Pickware\GraphqlBundle\DependencyInjection\EntityExposureCompilerPass;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Schema\Documentation\SchemaDocumentationException;
use Pickware\GraphqlBundle\Schema\Documentation\SchemaDocumentationFindingsAggregator;
use Pickware\GraphqlBundle\Schema\PickwareSchemaPrinter;
use Pickware\GraphqlBundle\Schema\SchemaProvider;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Dumps the unified GraphQL schema as SDL.
 *
 * Two modes:
 * - Default: prints the aggregate SDL to stdout, or writes it to the
 *   optional `output` path argument.
 * - `--check`: compares the aggregate SDL against the file at `output`
 *   and exits non-zero with a diff when they drift.
 */
#[AsCommand(
    name: 'pickware-graphql:dump-schema',
    description: 'Dumps or checks the unified Pickware GraphQL schema as SDL.',
)]
final class DumpSchemaCommand extends Command
{
    /**
     * @param array<class-string, class-string> $extensionTargetsWithoutExposure
     */
    public function __construct(
        private readonly SchemaProvider $schemaProvider,
        private readonly SchemaDocumentationFindingsAggregator $documentationFindings,
        #[Autowire(param: EntityExposureCompilerPass::EXTENSION_TARGETS_WITHOUT_EXPOSURE_PARAMETER)]
        private readonly array $extensionTargetsWithoutExposure,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'output',
            InputArgument::OPTIONAL,
            'Optional path to write the aggregate SDL file to. When omitted, prints to stdout. '
            . 'Required when --check is used.',
        );
        $this->addOption(
            'check',
            null,
            InputOption::VALUE_NONE,
            'Compare the generated SDL against the file at `output` and exit non-zero on drift.',
        );
        // Cannot use the option name `version` here: Symfony's Application reserves `--version`/`-V` for the application banner.
        $this->addOption(
            'api-version',
            null,
            InputOption::VALUE_REQUIRED,
            'GraphQL API version to dump (e.g. "2026-06-unstable", "2026-10", "unstable"). '
            . 'Defaults to the floating unstable channel, which is the unfiltered HEAD schema.',
            'unstable',
        );
        $this->addOption(
            'deployment',
            null,
            InputOption::VALUE_REQUIRED,
            'Deployment whose schema to dump: "cloud" or "on-premises".',
            GraphQlDeployment::Cloud->value,
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $rawVersion = (string) $input->getOption('api-version');
        $version = GraphQlApiVersion::assertValid($rawVersion);
        $rawDeployment = (string) $input->getOption('deployment');
        $deployment = GraphQlDeployment::tryFrom($rawDeployment);
        if ($deployment === null) {
            $output->writeln(sprintf(
                '<error>Unknown deployment \'%s\'. Use \'cloud\' or \'on-premises\'.</error>',
                $rawDeployment,
            ));

            return Command::INVALID;
        }
        // A shop with mixed plugin versions tolerates such an extension, but in the SDL its fields would silently be missing.
        if ($this->extensionTargetsWithoutExposure !== []) {
            throw new LogicException(sprintf(
                "No EntityExposure owns the target definition of these extensions, so the schema lacks their fields:\n\n%s\n\n"
                . 'Correct targetDefinition(), expose the entity, or install the plugin that exposes it.',
                implode("\n", array_map(
                    static fn(string $extension, string $targetDefinition): string => sprintf(
                        "  - '%s' targets '%s'",
                        $extension,
                        $targetDefinition,
                    ),
                    array_keys($this->extensionTargetsWithoutExposure),
                    $this->extensionTargetsWithoutExposure,
                )),
            ));
        }
        $schema = $this->schemaProvider->schemaForSdl($version, $deployment);
        // SDL is the strict contract gate: runtime stays permissive, but dump / --check must fail on documentation findings.
        if (!$this->documentationFindings->isEmpty()) {
            throw new SchemaDocumentationException($this->documentationFindings->snapshot());
        }
        $sdl = PickwareSchemaPrinter::doPrint($schema);
        $outputPath = $input->getArgument('output');
        $check = (bool) $input->getOption('check');

        if ($check) {
            return $this->runCheck($output, $sdl, is_string($outputPath) ? $outputPath : null, $rawVersion, $deployment);
        }

        if (is_string($outputPath) && $outputPath !== '') {
            $bytes = file_put_contents($outputPath, $sdl);
            if ($bytes === false) {
                $output->writeln(sprintf('<error>Failed to write SDL to %s.</error>', $outputPath));

                return Command::FAILURE;
            }
            $output->writeln(sprintf('<info>Wrote %d bytes of SDL to %s.</info>', $bytes, $outputPath));

            return Command::SUCCESS;
        }

        $output->write($sdl);

        return Command::SUCCESS;
    }

    private function runCheck(
        OutputInterface $output,
        string $generatedSdl,
        ?string $expectedPath,
        string $apiVersion,
        GraphQlDeployment $deployment,
    ): int {
        if ($expectedPath === null || $expectedPath === '') {
            $output->writeln('<error>--check requires the `output` argument pointing to the committed SDL snapshot.</error>');

            return Command::FAILURE;
        }

        if (!is_file($expectedPath)) {
            $output->writeln(sprintf(
                '<error>--check expected SDL snapshot at %s but no such file exists. Run the command without --check to create it.</error>',
                $expectedPath,
            ));

            return Command::FAILURE;
        }

        $expectedSdl = file_get_contents($expectedPath);
        if ($expectedSdl === false) {
            $output->writeln(sprintf('<error>Failed to read SDL snapshot at %s.</error>', $expectedPath));

            return Command::FAILURE;
        }

        if ($expectedSdl === $generatedSdl) {
            $output->writeln(sprintf('<info>SDL snapshot at %s is up to date.</info>', $expectedPath));

            return Command::SUCCESS;
        }

        $output->writeln(sprintf(
            '<error>SDL snapshot at %s is out of sync with the live schema.</error>',
            $expectedPath,
        ));
        $output->writeln('<comment>Diff (expected ↔ generated):</comment>');
        $output->write($this->renderDiff($expectedSdl, $generatedSdl));
        $output->writeln('');
        $output->writeln(sprintf(
            '<comment>Re-run `bin/console %s --api-version=%s --deployment=%s %s` to refresh the snapshot.</comment>',
            (string) $this->getName(),
            $apiVersion,
            $deployment->value,
            $expectedPath,
        ));

        return Command::FAILURE;
    }

    /**
     * Minimal line-level unified-style diff so the CI failure surfaces the
     * exact lines that drifted without pulling in a third-party diff
     * dependency. Output is intentionally compact: only `-`/`+`/` ` markers,
     * no surrounding hunk headers.
     */
    private function renderDiff(string $expected, string $generated): string
    {
        $expectedLines = explode("\n", $expected);
        $generatedLines = explode("\n", $generated);
        $max = max(count($expectedLines), count($generatedLines));
        $rendered = '';
        for ($i = 0; $i < $max; $i++) {
            $left = $expectedLines[$i] ?? null;
            $right = $generatedLines[$i] ?? null;
            if ($left === $right) {
                continue;
            }
            if ($left !== null) {
                $rendered .= sprintf("- %s\n", $left);
            }
            if ($right !== null) {
                $rendered .= sprintf("+ %s\n", $right);
            }
        }

        return $rendered === '' ? "(no per-line diff produced; files differ in trailing whitespace)\n" : $rendered;
    }
}
