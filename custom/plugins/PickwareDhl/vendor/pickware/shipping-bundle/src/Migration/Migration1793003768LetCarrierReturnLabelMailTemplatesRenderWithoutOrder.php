<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1793003768LetCarrierReturnLabelMailTemplatesRenderWithoutOrder extends MigrationStep
{
    private const ORDER_GREETING = '{{ order.orderCustomer.salutation.letterName }} {{ order.orderCustomer.firstName }} {{ order.orderCustomer.lastName }},';

    public function getCreationTimestamp(): int
    {
        return 1793003768;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
                UPDATE `mail_template_translation`
                INNER JOIN `mail_template`
                    ON `mail_template`.`id` = `mail_template_translation`.`mail_template_id`
                INNER JOIN `mail_template_type`
                    ON `mail_template_type`.`id` = `mail_template`.`mail_template_type_id`
                INNER JOIN `pickware_shipping_carrier`
                    ON `pickware_shipping_carrier`.`return_label_mail_template_type_technical_name` = `mail_template_type`.`technical_name`
                SET `mail_template_translation`.`subject` = CASE `mail_template_translation`.`subject`
                    WHEN :germanOrderSubject THEN :germanSubject
                    WHEN :englishOrderSubject THEN :englishSubject
                END
                WHERE `mail_template_translation`.`subject` IN (:germanOrderSubject, :englishOrderSubject)
                SQL,
            [
                'germanOrderSubject' => 'Rücksendung der Bestellung {{ order.orderNumber }}',
                'germanSubject' => '{% if order %}Rücksendung der Bestellung {{ order.orderNumber }}{% else %}Ihr Rücksendeetikett von {{ shopName }}{% endif %}',
                'englishOrderSubject' => 'Return of order {{ order.orderNumber }}',
                'englishSubject' => '{% if order %}Return of order {{ order.orderNumber }}{% else %}Your return label from {{ shopName }}{% endif %}',
            ],
        );
        foreach (['content_html', 'content_plain'] as $column) {
            $connection->executeStatement(
                str_replace(
                    '#column#',
                    $column,
                    <<<'SQL'
                        UPDATE `mail_template_translation`
                        INNER JOIN `mail_template`
                            ON `mail_template`.`id` = `mail_template_translation`.`mail_template_id`
                        INNER JOIN `mail_template_type`
                            ON `mail_template_type`.`id` = `mail_template`.`mail_template_type_id`
                        INNER JOIN `pickware_shipping_carrier`
                            ON `pickware_shipping_carrier`.`return_label_mail_template_type_technical_name` = `mail_template_type`.`technical_name`
                        INNER JOIN `language`
                            ON `language`.`id` = `mail_template_translation`.`language_id`
                        INNER JOIN `locale`
                            ON `locale`.`id` = `language`.`locale_id`
                        SET `mail_template_translation`.`#column#` = REGEXP_REPLACE(
                            REGEXP_REPLACE(
                                REGEXP_REPLACE(
                                    REPLACE(
                                        `mail_template_translation`.`#column#`,
                                        :orderGreeting,
                                        CASE `locale`.`code` WHEN 'de-DE' THEN :germanGreeting ELSE :englishGreeting END
                                    ),
                                    :germanOrderNumberPattern,
                                    :germanOrderNumber
                                ),
                                :englishOrderNumberPattern,
                                :englishOrderNumber
                            ),
                            :englishBareOrderNumberPattern,
                            :englishBareOrderNumber
                        )
                        WHERE `locale`.`code` IN ('de-DE', 'en-GB')
                        AND `mail_template_translation`.`#column#` IS NOT NULL
                        AND LOCATE('customerAddress', `mail_template_translation`.`#column#`) = 0
                        SQL,
                ),
                [
                    'orderGreeting' => self::ORDER_GREETING,
                    'germanGreeting' => self::createGreeting('Guten Tag'),
                    'englishGreeting' => self::createGreeting('Hello'),
                    'germanOrderNumberPattern' => '\\s+mit der Nummer\\s+\\{\\{ order\\.orderNumber \\}\\}',
                    'germanOrderNumber' => '{% if order %} mit der Nummer {{ order.orderNumber }}{% endif %}',
                    'englishOrderNumberPattern' => '\\s+with the number\\s+\\{\\{ order\\.orderNumber \\}\\}',
                    'englishOrderNumber' => '{% if order %} with the number {{ order.orderNumber }}{% endif %}',
                    'englishBareOrderNumberPattern' => 'your order\\s+\\{\\{ order\\.orderNumber \\}\\}',
                    'englishBareOrderNumber' => 'your order{% if order %} {{ order.orderNumber }}{% endif %}',
                ],
            );
        }
    }

    public function updateDestructive(Connection $connection): void {}

    private static function createGreeting(string $salutation): string
    {
        return sprintf(
            '{%% if order %%}%s{%% else %%}%s {{ customerAddress.firstName }} {{ customerAddress.lastName }}{%% endif %%},',
            mb_substr(self::ORDER_GREETING, 0, -1),
            $salutation,
        );
    }
}
