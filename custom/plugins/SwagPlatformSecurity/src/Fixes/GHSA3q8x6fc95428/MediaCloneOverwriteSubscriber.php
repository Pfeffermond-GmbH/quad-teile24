<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA3q8x6fc95428;

use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\HttpException;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

/**
 * The clone is written in system scope, which skips the media write validation.
 * Media storage fields in the request overwrites, also nested ones, must therefore follow the same rules as a direct write.
 *
 * @internal
 */
#[Package('discovery')]
class MediaCloneOverwriteSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly DefinitionInstanceRegistry $registry)
    {
    }

    public static function getSubscribedEvents(): array
    {
        // Before the write protection check of GHSA-p589-2ff8-3wfw (priority 0), as core validates these overwrites before the clone is written
        return ['api.clone.controller' => ['onCloneController', 10]];
    }

    public function onCloneController(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        $entity = $request->attributes->get('entity');
        if (!\is_string($entity)) {
            return;
        }

        $entityName = str_replace('-', '_', $entity);
        if (!$this->registry->has($entityName)) {
            return;
        }

        $this->validateOverwrites($this->registry->getByEntityName($entityName), $request->request->all('overwrites'));
    }

    /**
     * @param array<array-key, mixed> $overwrites
     */
    private function validateOverwrites(EntityDefinition $definition, array $overwrites, string $path = ''): void
    {
        foreach ($overwrites as $propertyName => $value) {
            $propertyPath = $path . $propertyName;

            // The writer merges extensions into the root payload, so their fields need the same checks
            if ($propertyName === 'extensions' && \is_array($value)) {
                $this->validateOverwrites($definition, $value, $path);

                continue;
            }

            $field = $definition->getFields()->get((string) $propertyName);

            if ($field instanceof AssociationField && \is_array($value)) {
                $this->validateNestedOverwrites($field, $value, $propertyPath . '.');

                continue;
            }

            if ($field === null) {
                continue;
            }

            try {
                // A nested overwrite with the id of an existing media is written as an update, so null would reset its stored path
                MediaPathWriteValidator::validateStorageValue($definition->getEntityName(), $field->getPropertyName(), $value, allowNullPath: false);
            } catch (HttpException) {
                throw MediaPathWriteException::invalidCloneOverwrite($propertyPath);
            }
        }
    }

    /**
     * @param array<array-key, mixed> $value
     */
    private function validateNestedOverwrites(AssociationField $field, array $value, string $path): void
    {
        $referenceDefinition = $field instanceof ManyToManyAssociationField
            ? $field->getToManyReferenceDefinition()
            : $field->getReferenceDefinition();

        if ($field instanceof ManyToOneAssociationField || $field instanceof OneToOneAssociationField) {
            $this->validateOverwrites($referenceDefinition, $value, $path);

            return;
        }

        foreach ($value as $key => $item) {
            if (\is_array($item)) {
                $this->validateOverwrites($referenceDefinition, $item, $path . $key . '.');
            }
        }
    }
}
