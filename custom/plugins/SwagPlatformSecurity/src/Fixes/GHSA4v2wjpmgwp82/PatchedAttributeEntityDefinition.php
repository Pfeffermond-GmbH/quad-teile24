<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA4v2wjpmgwp82;

use Shopware\Core\Framework\DataAbstractionLayer\AttributeEntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\Log\Package;

/**
 * Gives the translated fields the `ApiAware` flag of their attribute, so they are exposed like the translation field
 */
#[Package('framework')]
class PatchedAttributeEntityDefinition extends AttributeEntityDefinition
{
    /**
     * @param array<string, mixed> $patchedMeta
     */
    public function __construct(private readonly array $patchedMeta = [])
    {
        parent::__construct($patchedMeta);
    }

    protected function defineFields(): FieldCollection
    {
        $fields = parent::defineFields();

        /** @var array<string, array<string, mixed>> $apiAwareFlags */
        $apiAwareFlags = [];
        foreach ($this->patchedMeta['fields'] ?? [] as $field) {
            if (isset($field['class']) && $field['translated'] && isset($field['flags'][ApiAware::class])) {
                $apiAwareFlags[$field['name']] = $field['flags'][ApiAware::class];
            }
        }

        foreach ($fields as $field) {
            $flag = $apiAwareFlags[$field->getPropertyName()] ?? null;

            if ($field instanceof TranslatedField && $flag !== null) {
                $field->addFlags(new ApiAware(...$flag['args'] ?? []));
            }
        }

        return $fields;
    }
}
