<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\MailTemplate;

use Pickware\DalBundle\EntityManager;
use Pickware\ShopwareMailBundle\MailTemplate\Exception\ShopwareMailBundleException;
use Pickware\ShopwareMailBundle\MailTemplate\Model\MailTemplate;
use Pickware\ShopwareMailBundle\MailTemplate\Model\MailTemplateDefinition;
use Shopware\Core\Content\MailTemplate\Aggregate\MailTemplateTranslation\MailTemplateTranslationDefinition as ShopwareMailTemplateTranslationDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class MailTemplateRestorer
{
    public function __construct(private readonly EntityManager $entityManager) {}

    public function restoreById(string $shopwareMailTemplateId, Context $context): void
    {
        $this->entityManager->runInTransactionWithRetry(function() use ($shopwareMailTemplateId, $context): void {
            $criteria = (new Criteria())
                ->addFilter(new EqualsFilter('mailTemplateId', $shopwareMailTemplateId))
                ->addAssociation('translations')
                ->setLimit(1);

            /** @var MailTemplate|null $backup */
            $backup = $this->entityManager->findOneBy(MailTemplateDefinition::class, $criteria, $context);
            if ($backup === null) {
                throw ShopwareMailBundleException::backupNotFoundForMailTemplateId($shopwareMailTemplateId);
            }

            $translationPayloads = [];
            foreach ($backup->getTranslations() as $backupTranslation) {
                $translationPayloads[] = [
                    'mailTemplateId' => $shopwareMailTemplateId,
                    'languageId' => $backupTranslation->getLanguageId(),
                    'contentHtml' => $backupTranslation->getContentHtml(),
                    'contentPlain' => $backupTranslation->getContentPlain(),
                ];
            }

            if ($translationPayloads === []) {
                return;
            }

            $this->entityManager->upsert(
                ShopwareMailTemplateTranslationDefinition::class,
                $translationPayloads,
                $context,
            );
        });
    }
}
