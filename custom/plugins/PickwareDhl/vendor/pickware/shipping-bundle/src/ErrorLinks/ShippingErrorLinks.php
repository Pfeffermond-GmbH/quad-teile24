<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ErrorLinks;

use Pickware\HttpUtils\JsonApi\JsonApiErrorLinks;
use Pickware\HttpUtils\JsonApi\JsonApiLinkObject;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class ShippingErrorLinks
{
    /**
     * @return array{de: JsonApiErrorLinks, en: JsonApiErrorLinks}
     */
    public static function create(
        ?AdministrationPage $administrationPage = null,
        ?HelpcenterArticle $helpcenterArticle = null,
    ): array {
        return [
            'de' => new JsonApiErrorLinks(
                about: $administrationPage === null ? null : new JsonApiLinkObject(
                    href: $administrationPage->getPath(),
                    title: $administrationPage->getLinkTitle()->getGerman(),
                ),
                type: $helpcenterArticle === null ? null : new JsonApiLinkObject(
                    href: $helpcenterArticle->getGermanUrl(),
                    title: 'Mehr dazu im Helpcenter',
                    hreflang: 'de-DE',
                ),
            ),
            'en' => new JsonApiErrorLinks(
                about: $administrationPage === null ? null : new JsonApiLinkObject(
                    href: $administrationPage->getPath(),
                    title: $administrationPage->getLinkTitle()->getEnglish(),
                ),
                type: $helpcenterArticle === null ? null : new JsonApiLinkObject(
                    href: $helpcenterArticle->getEnglishUrl(),
                    title: 'Learn more in the help center',
                    hreflang: 'en-GB',
                ),
            ),
        ];
    }
}
