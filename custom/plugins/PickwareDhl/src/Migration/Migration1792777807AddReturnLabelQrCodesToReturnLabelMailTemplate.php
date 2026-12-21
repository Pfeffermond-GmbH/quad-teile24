<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Migration;

use Doctrine\DBAL\Connection;
use Pickware\PickwareDhl\ReturnLabel\ReturnLabelMailTemplate;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1792777807AddReturnLabelQrCodesToReturnLabelMailTemplate extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1792777807;
    }

    public function update(Connection $connection): void
    {
        // Inserts the QR code block where newly installed templates have it, unless the merchant removed that place.
        $connection->executeStatement(
            <<<'SQL'
                UPDATE `mail_template_translation`
                INNER JOIN `mail_template`
                    ON `mail_template`.`id` = `mail_template_translation`.`mail_template_id`
                INNER JOIN `mail_template_type`
                    ON `mail_template_type`.`id` = `mail_template`.`mail_template_type_id`
                INNER JOIN `language`
                    ON `language`.`id` = `mail_template_translation`.`language_id`
                INNER JOIN `locale`
                    ON `locale`.`id` = `language`.`locale_id`
                SET `mail_template_translation`.`content_html` = CONCAT(
                    SUBSTRING(
                        `mail_template_translation`.`content_html`,
                        1,
                        LOCATE(:anchor, `mail_template_translation`.`content_html`) + CHAR_LENGTH(:anchor) - 1
                    ),
                    CASE `locale`.`code`
                        WHEN 'de-DE' THEN :deBlock
                        WHEN 'en-GB' THEN :enBlock
                    END,
                    SUBSTRING(
                        `mail_template_translation`.`content_html`,
                        LOCATE(:anchor, `mail_template_translation`.`content_html`) + CHAR_LENGTH(:anchor)
                    )
                )
                WHERE `mail_template_type`.`technical_name` = :mailTemplateTypeTechnicalName
                AND `locale`.`code` IN ('de-DE', 'en-GB')
                AND LOCATE(:anchor, `mail_template_translation`.`content_html`) > 0
                AND LOCATE('returnLabelQrCodes', `mail_template_translation`.`content_html`) = 0
                SQL,
            [
                'mailTemplateTypeTechnicalName' => ReturnLabelMailTemplate::TECHNICAL_NAME,
                'anchor' => "endif %}\n",
                'deBlock' => <<<'HTML'
                        {% if returnLabelQrCodes|length > 0 %}
                            <br>
                            Sie haben keinen Drucker? Zeigen Sie bei der Abgabe des Pakets stattdessen den QR-Code vor. Kann er nicht
                            gescannt werden, nennen Sie die Retouren-ID.<br>
                            {% for qrCode in returnLabelQrCodes %}
                                <br>
                                <img src="cid:{{ qrCode.fileName }}" alt="QR-Code" width="200"><br>
                                {% if qrCode.returnId %}
                                    Retouren-ID: {{ qrCode.returnId }}<br>
                                {% endif %}
                            {% endfor %}
                            <br>
                        {% endif %}
                    HTML . "\n",
                'enBlock' => <<<'HTML'
                        {% if returnLabelQrCodes|length > 0 %}
                            <br>
                            No printer? Show the QR code instead when handing over the parcel. If it cannot be scanned, give the return
                            ID.<br>
                            {% for qrCode in returnLabelQrCodes %}
                                <br>
                                <img src="cid:{{ qrCode.fileName }}" alt="QR code" width="200"><br>
                                {% if qrCode.returnId %}
                                    Return ID: {{ qrCode.returnId }}<br>
                                {% endif %}
                            {% endfor %}
                            <br>
                        {% endif %}
                    HTML . "\n",
            ],
        );
        $connection->executeStatement(
            <<<'SQL'
                UPDATE `mail_template_translation`
                INNER JOIN `mail_template`
                    ON `mail_template`.`id` = `mail_template_translation`.`mail_template_id`
                INNER JOIN `mail_template_type`
                    ON `mail_template_type`.`id` = `mail_template`.`mail_template_type_id`
                INNER JOIN `language`
                    ON `language`.`id` = `mail_template_translation`.`language_id`
                INNER JOIN `locale`
                    ON `locale`.`id` = `language`.`locale_id`
                SET `mail_template_translation`.`content_plain` = CONCAT(
                    SUBSTRING(
                        `mail_template_translation`.`content_plain`,
                        1,
                        LOCATE(:anchor, `mail_template_translation`.`content_plain`) + CHAR_LENGTH(:anchor) - 1
                    ),
                    CASE `locale`.`code`
                        WHEN 'de-DE' THEN :deBlock
                        WHEN 'en-GB' THEN :enBlock
                    END,
                    SUBSTRING(
                        `mail_template_translation`.`content_plain`,
                        LOCATE(:anchor, `mail_template_translation`.`content_plain`) + CHAR_LENGTH(:anchor)
                    )
                )
                WHERE `mail_template_type`.`technical_name` = :mailTemplateTypeTechnicalName
                AND `locale`.`code` IN ('de-DE', 'en-GB')
                AND LOCATE(:anchor, `mail_template_translation`.`content_plain`) > 0
                AND LOCATE('returnLabelQrCodes', `mail_template_translation`.`content_plain`) = 0
                SQL,
            [
                'mailTemplateTypeTechnicalName' => ReturnLabelMailTemplate::TECHNICAL_NAME,
                'anchor' => "endif %}\n",
                'deBlock' => <<<'TXT'
                    {% if returnLabelQrCodes|length > 0 %}

                    Sie haben keinen Drucker? Zeigen Sie bei der Abgabe des Pakets stattdessen den QR-Code vor. Kann er nicht gescannt werden, nennen Sie die Retouren-ID.
                    {% for qrCode in returnLabelQrCodes %}
                    {% if qrCode.returnId %}
                    Retouren-ID: {{ qrCode.returnId }}
                    {% endif %}
                    {% endfor %}

                    {% endif %}
                    TXT . "\n",
                'enBlock' => <<<'TXT'
                    {% if returnLabelQrCodes|length > 0 %}

                    No printer? Show the QR code instead when handing over the parcel. If it cannot be scanned, give the return ID.
                    {% for qrCode in returnLabelQrCodes %}
                    {% if qrCode.returnId %}
                    Return ID: {{ qrCode.returnId }}
                    {% endif %}
                    {% endfor %}

                    {% endif %}
                    TXT . "\n",
            ],
        );
    }

    public function updateDestructive(Connection $connection): void {}
}
