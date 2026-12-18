<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp5892ff83wfw;

use Shopware\Core\Framework\Api\Acl\AclWriteValidator;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityWriteResult;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\WriteCommandQueue;
use Shopware\Core\Framework\DataAbstractionLayer\Write\EntityWriteGatewayInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteCommandExtractor;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteContext;
use Shopware\Core\Framework\DataAbstractionLayer\Write\WriteParameterBag;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\Language\LanguageLoaderInterface;

/**
 * @internal
 *
 * See PREFLIGHT.md for the two extractions and the trust boundary between them.
 */
#[Package('framework')]
class CloneOverwritePreflight
{
    private ?\Closure $pendingValidation = null;

    public function __construct(
        private readonly WriteCommandExtractor $extractor,
        private readonly EntityWriteGatewayInterface $gateway,
        private readonly LanguageLoaderInterface $languageLoader,
        private readonly AclWriteValidator $aclValidator
    ) {
    }

    /**
     * @param array<array-key, mixed> $overwrites
     * @param callable(): array<string, list<EntityWriteResult>> $clone
     *
     * @return array<string, list<EntityWriteResult>>
     */
    public function duringClone(EntityDefinition $definition, string $newId, array $overwrites, Context $caller, callable $clone): array
    {
        $previous = $this->pendingValidation;
        $expectedId = \array_key_exists('id', $overwrites) ? $overwrites['id'] : $newId;
        $this->pendingValidation = function (EntityDefinition $writeDefinition, array $rows) use ($definition, $expectedId, $overwrites, $caller): void {
            if ($writeDefinition->getEntityName() !== $definition->getEntityName() || \count($rows) !== 1 || ($rows[0]['id'] ?? null) !== $expectedId) {
                return;
            }

            // Consume before validation/writing so later subscriber writes cannot inherit this preflight.
            $this->pendingValidation = null;
            if ($overwrites !== [] && $caller->getScope() !== Context::SYSTEM_SCOPE) {
                $this->validate($definition, $rows[0], $overwrites, $caller);
            }
        };

        try {
            return $clone();
        } finally {
            $this->pendingValidation = $previous;
        }
    }

    /**
     * @param array<array<string, mixed>> $rows
     */
    public function beforeInsert(EntityDefinition $definition, array $rows): void
    {
        if ($this->pendingValidation !== null) {
            ($this->pendingValidation)($definition, $rows);
        }
    }

    /**
     * @param array<string, mixed> $mergedClone
     * @param array<array-key, mixed> $overwrites
     */
    private function validate(EntityDefinition $definition, array $mergedClone, array $overwrites, Context $caller): void
    {
        // Preserve the existing plugin exception for fixed promotion usage-counter resets.
        if ($definition->getEntityName() === 'promotion') {
            foreach (['orderCount' => 0, 'ordersPerCustomerCount' => null] as $property => $resetValue) {
                if (\array_key_exists($property, $overwrites) && $overwrites[$property] === $resetValue) {
                    unset($overwrites[$property]);
                }
            }
        }

        $context = WriteContext::createFromContext(clone $caller);
        $context->setLanguages($this->languageLoader->loadLanguages());
        $queue = new WriteCommandQueue();
        $parameters = new WriteParameterBag($definition, $context, '/0', $queue);

        // Normalize caller input first so generated nested IDs agree in both dry-run extractions.
        $overwrites = $this->extractor->normalizeSingle($definition, array_replace(['id' => $mergedClone['id']], $overwrites), $parameters);
        $context->getExceptions()->tryToThrow();
        $candidate = array_replace_recursive($mergedClone, $overwrites);

        // A: queue the complete candidate in system scope; copied protected fields are legitimate.
        $context->scope(Context::SYSTEM_SCOPE, function () use ($definition, $candidate, $parameters, $context): void {
            $context->resetPaths();
            $candidate = $this->extractor->normalizeSingle($definition, $candidate, $parameters);
            $this->gateway->prefetchExistences($parameters);
            $this->extractor->extract($candidate, $parameters);
        });
        $context->getExceptions()->tryToThrow();
        $candidateCommands = $queue->getCommands();
        $commandsByPath = [];
        foreach ($candidateCommands as $entity => $commands) {
            foreach ($commands as $command) {
                $commandsByPath[$entity][$command->getPath()][] = $command;
            }
        }

        // B: extract only caller input in caller scope; this enforces field write protection.
        // A's queued inserts provide required copied fields, so partial input is treated as an update.
        $context->resetPaths();
        $this->extractor->extract($overwrites, $parameters);
        $context->getExceptions()->tryToThrow();

        $aclCommands = [];
        foreach ($queue->getCommands() as $entity => $commands) {
            foreach (\array_slice($commands, \count($candidateCommands[$entity] ?? [])) as $command) {
                // Use A's actual operation at each caller path: root clone=create, existing tax=update.
                foreach ($commandsByPath[$entity][$command->getPath()] ?? [$command] as $candidateCommand) {
                    $aclCommands[spl_object_id($candidateCommand)] = $candidateCommand;
                }
            }
        }

        $this->aclValidator->preValidate(new PreWriteValidationEvent($context, array_values($aclCommands)));
        // Neither queue is executed. The original writer performs the sole real write after this returns.
    }
}
