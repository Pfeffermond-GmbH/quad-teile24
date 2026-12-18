<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp5892ff83wfw;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ResetOnClone;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\WriteProtected;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Validation\WriteConstraintViolationException;
use Shopware\Core\PlatformRequest;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

#[Package('framework')]
class CloneProtectionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly DefinitionInstanceRegistry $registry)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return ['api.clone.controller' => 'onCloneController'];
    }

    public function onCloneController(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $entity = $request->attributes->get('entity');
        if (\in_array($entity, ['user', 'integration'], true)) {
            throw new AccessDeniedHttpException(\sprintf('Clone access for entity "%s" is not allowed.', $entity));
        }

        if (!\is_string($entity)) {
            return;
        }

        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);
        if (!$context instanceof Context) {
            return;
        }

        $overwrites = $request->request->all('overwrites');
        $definition = $this->registry->getByEntityName(str_replace('-', '_', $entity));
        if ($entity === 'product' && \array_key_exists('childCount', $overwrites)) {
            unset($overwrites['childCount']);
        }

        if ($entity === 'promotion') {
            foreach (['orderCount' => 0, 'ordersPerCustomerCount' => null] as $propertyName => $resetValue) {
                if (\array_key_exists($propertyName, $overwrites) && $overwrites[$propertyName] === $resetValue && $definition->getFields()->get($propertyName)?->is(ResetOnClone::class)) {
                    unset($overwrites[$propertyName]);
                }
            }
        }

        $this->validateOverwriteWriteProtection($definition, $overwrites, $context);
        $request->request->set('overwrites', $overwrites);
    }

    /**
     * @param array<array-key, mixed> $overwrites
     */
    private function validateOverwriteWriteProtection(EntityDefinition $definition, array $overwrites, Context $context, string $path = ''): void
    {
        foreach ($overwrites as $propertyName => $value) {
            if (!\is_string($propertyName)) {
                continue;
            }

            $fieldPath = $path . '/' . $propertyName;

            if ($propertyName === 'extensions' && \is_array($value)) {
                $this->validateOverwriteWriteProtection($definition, $value, $context, $fieldPath);

                continue;
            }

            if ($path === '' && $definition->getEntityName() === 'promotion' && (($propertyName === 'orderCount' && $value === 0) || ($propertyName === 'ordersPerCustomerCount' && $value === null))) {
                continue;
            }

            $field = $definition->getFields()->get($propertyName);
            $writeProtection = $field?->getFlag(WriteProtected::class);
            if ($writeProtection === null || $writeProtection->isAllowed($context->getScope())) {
                if (!$field instanceof AssociationField || !\is_array($value)) {
                    continue;
                }

                $reference = $field instanceof ManyToManyAssociationField
                    ? $field->getToManyReferenceDefinition()
                    : $field->getReferenceDefinition();

                if ($field instanceof ManyToOneAssociationField || $field instanceof OneToOneAssociationField) {
                    $this->validateOverwriteWriteProtection($reference, $value, $context, $fieldPath);

                    continue;
                }

                foreach ($value as $index => $nested) {
                    if (\is_array($nested)) {
                        $this->validateOverwriteWriteProtection($reference, $nested, $context, $fieldPath . '/' . $index);
                    }
                }

                continue;
            }

            throw new WriteConstraintViolationException(new ConstraintViolationList([
                new ConstraintViolation('This field is write-protected.', 'This field is write-protected.', [], $value, '', $value),
            ]), $fieldPath);
        }
    }
}
