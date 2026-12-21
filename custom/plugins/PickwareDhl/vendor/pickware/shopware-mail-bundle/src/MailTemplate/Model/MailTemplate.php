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
use Shopware\Core\Content\MailTemplate\MailTemplateEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class MailTemplate extends Entity
{
    use EntityIdTrait;

    protected string $technicalName;
    protected ?string $mailTemplateId = null;
    protected ?MailTemplateEntity $mailTemplate = null;
    protected ?string $contentHtml = null;
    protected ?string $contentPlain = null;
    protected ?MailTemplateTranslationCollection $translations = null;

    public function getTechnicalName(): string
    {
        return $this->technicalName;
    }

    public function setTechnicalName(string $technicalName): void
    {
        $this->technicalName = $technicalName;
    }

    public function getMailTemplateId(): ?string
    {
        return $this->mailTemplateId;
    }

    public function setMailTemplateId(?string $mailTemplateId): void
    {
        if ($this->mailTemplate && $this->mailTemplate->getId() !== $mailTemplateId) {
            $this->mailTemplate = null;
        }

        $this->mailTemplateId = $mailTemplateId;
    }

    public function getMailTemplate(): MailTemplateEntity
    {
        if (!$this->mailTemplate) {
            throw new AssociationNotLoadedException('mailTemplate', $this);
        }

        return $this->mailTemplate;
    }

    public function setMailTemplate(?MailTemplateEntity $mailTemplate): void
    {
        $this->mailTemplateId = $mailTemplate?->getId();
        $this->mailTemplate = $mailTemplate;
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

    public function getTranslations(): MailTemplateTranslationCollection
    {
        if ($this->translations === null) {
            throw new AssociationNotLoadedException('translations', $this);
        }

        return $this->translations;
    }

    public function setTranslations(?MailTemplateTranslationCollection $translations): void
    {
        $this->translations = $translations;
    }
}
