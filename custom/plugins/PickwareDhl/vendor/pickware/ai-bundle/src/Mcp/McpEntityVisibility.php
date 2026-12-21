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

use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model\PickwareOAuthAuthorizationCodeDefinition;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenDefinition;
use ReflectionClass;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerRecovery\CustomerRecoveryDefinition;
use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Content\ImportExport\Aggregate\ImportExportFile\ImportExportFileDefinition;
use Shopware\Core\Framework\App\AppDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\Webhook\EventLog\WebhookEventLogDefinition;
use Shopware\Core\Framework\Webhook\WebhookDefinition;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Shopware\Core\System\SystemConfig\SystemConfigDefinition;
use Shopware\Core\System\User\Aggregate\UserAccessKey\UserAccessKeyDefinition;
use Shopware\Core\System\User\Aggregate\UserRecovery\UserRecoveryDefinition;
use Shopware\Core\System\User\UserDefinition;

// Hides secrets from the MCP entity tools on definitions that cannot carry McpHidden themselves.
class McpEntityVisibility
{
    private const HIDDEN_ENTITY_NAMES = [
        // Plugin configurations store credentials and bank details as plain configuration values.
        SystemConfigDefinition::ENTITY_NAME,
        AppDefinition::ENTITY_NAME,
        ImportExportFileDefinition::ENTITY_NAME,
        CustomerRecoveryDefinition::ENTITY_NAME,
        UserRecoveryDefinition::ENTITY_NAME,
        WebhookDefinition::ENTITY_NAME,
        WebhookEventLogDefinition::ENTITY_NAME,
        IntegrationDefinition::ENTITY_NAME,
        UserAccessKeyDefinition::ENTITY_NAME,
    ];

    // The OAuth bundle cannot flag its own fields, because the AI bundle depends on it.
    private const HIDDEN_FIELD_NAMES_BY_ENTITY_NAME = [
        CustomerDefinition::ENTITY_NAME => [
            'password',
            'legacyPassword',
        ],
        UserDefinition::ENTITY_NAME => [
            'password',
            'storeToken',
        ],
        PickwareOAuthClientDefinition::ENTITY_NAME => ['clientSecretHash'],
        PickwareOAuthAuthorizationCodeDefinition::ENTITY_NAME => [
            'codeHash',
            'codeChallenge',
        ],
        PickwareOAuthRefreshTokenDefinition::ENTITY_NAME => [
            'tokenHash',
            'accessTokenJti',
        ],
        // Webhook URLs of services like Zapier embed a secret. Named by string so that the AI bundle stays free to
        // depend on the webhook bundle later.
        'pickware_webhook_subscription' => ['destinationConfig'],
    ];

    /**
     * @param EntityDefinition<Entity> $definition
     */
    public static function isEntityHidden(EntityDefinition $definition): bool
    {
        return in_array($definition->getEntityName(), self::HIDDEN_ENTITY_NAMES, true)
            || (new ReflectionClass($definition))->getAttributes(McpHidden::class) !== [];
    }

    /**
     * @param EntityDefinition<Entity> $definition the definition that owns the field
     */
    public static function isFieldHidden(EntityDefinition $definition, Field $field): bool
    {
        if ($field->is(McpHidden::class)) {
            return true;
        }

        if (in_array($field->getPropertyName(), self::HIDDEN_FIELD_NAMES_BY_ENTITY_NAME[$definition->getEntityName()] ?? [], true)) {
            return true;
        }

        return $field instanceof AssociationField && self::isEntityHidden(self::getTargetDefinition($field));
    }

    /**
     * @return EntityDefinition<Entity>
     */
    public static function getTargetDefinition(AssociationField $field): EntityDefinition
    {
        if ($field instanceof ManyToManyAssociationField) {
            return $field->getToManyReferenceDefinition();
        }

        return $field->getReferenceDefinition();
    }
}
