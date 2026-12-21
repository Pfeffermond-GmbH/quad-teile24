<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\MailTemplate\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Shopware\Core\Content\MailTemplate\MailTemplateDefinition as ShopwareMailTemplateDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslatedField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\TranslationsAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<MailTemplate>
 */
#[BusinessDomain(Domain::System)]
class MailTemplateDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_shopware_mail_template_mail_template';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getCollectionClass(): string
    {
        return MailTemplateCollection::class;
    }

    public function getEntityClass(): string
    {
        return MailTemplate::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new Required(), new PrimaryKey()),

            (new StringField('technical_name', 'technicalName'))->addFlags(new Required()),

            new FkField(
                'mail_template_id',
                'mailTemplateId',
                ShopwareMailTemplateDefinition::class,
                'id',
            ),
            new ManyToOneAssociationField(
                'mailTemplate',
                'mail_template_id',
                ShopwareMailTemplateDefinition::class,
                'id',
            ),

            new TranslatedField('contentHtml'),
            new TranslatedField('contentPlain'),

            (new TranslationsAssociationField(
                MailTemplateTranslationDefinition::class,
                'pickware_shopware_mail_template_mail_template_id',
            ))->addFlags(new Required()),
        ]);
    }
}
