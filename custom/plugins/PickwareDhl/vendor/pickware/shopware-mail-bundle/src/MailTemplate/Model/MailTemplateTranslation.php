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

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Shopware\Core\Framework\DataAbstractionLayer\TranslationEntity;

class MailTemplateTranslation extends TranslationEntity
{
    protected string $pickwareShopwareMailTemplateMailTemplateId;
    protected ?MailTemplate $pickwareShopwareMailTemplateMailTemplate = null;
    protected ?string $contentHtml = null;
    protected ?string $contentPlain = null;

    public function getPickwareShopwareMailTemplateMailTemplateId(): string
    {
        return $this->pickwareShopwareMailTemplateMailTemplateId;
    }

    public function setPickwareShopwareMailTemplateMailTemplateId(string $pickwareShopwareMailTemplateMailTemplateId): void
    {
        $this->pickwareShopwareMailTemplateMailTemplateId = $pickwareShopwareMailTemplateMailTemplateId;
    }

    public function getPickwareShopwareMailTemplateMailTemplate(): MailTemplate
    {
        if (!$this->pickwareShopwareMailTemplateMailTemplate) {
            throw new AssociationNotLoadedException('pickwareShopwareMailTemplateMailTemplate', $this);
        }

        return $this->pickwareShopwareMailTemplateMailTemplate;
    }

    public function setPickwareShopwareMailTemplateMailTemplate(?MailTemplate $pickwareShopwareMailTemplateMailTemplate): void
    {
        $this->pickwareShopwareMailTemplateMailTemplate = $pickwareShopwareMailTemplateMailTemplate;
    }

    public function getContentHtml(): ?string
    {
        return $this->contentHtml;
    }

    public function setContentHtml(?string $contentHtml): void
    {
        $this->contentHtml = $contentHtml;
    }

    public function getContentPlain(): ?string
    {
        return $this->contentPlain;
    }

    public function setContentPlain(?string $contentPlain): void
    {
        $this->contentPlain = $contentPlain;
    }
}
