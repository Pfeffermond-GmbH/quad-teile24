<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/*
 * With v4.9 the features cms element has received a new config to align the text. This was previously handled with the same config the icon uses.
 * */

class Migration1752396772SetFeaturesTextAlignment extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1752396772;
    }

    public function update(Connection $connection): void
    {
        $slotIds = $connection->fetchFirstColumn("
            SELECT id 
            FROM cms_slot 
            WHERE type = 'zen-features'
        ");

        if (empty($slotIds)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($slotIds), '?'));

        // update cms_slots
        $translations = $connection->fetchAllAssociative("
            SELECT cms_slot_id, language_id, config
            FROM cms_slot_translation
            WHERE cms_slot_id IN ($placeholders)
        ", $slotIds);

        foreach ($translations as $translation) {
            $config = json_decode($translation['config'], true);

            if (!is_array($config)) {
                continue;
            }

            if (!isset($config['textAlignment']) && isset($config['alignment']['value'])) {
                $config['textAlignment'] = [
                    'value' => $config['alignment']['value'],
                    'source' => 'static'
                ];

                $connection->update(
                    'cms_slot_translation',
                    ['config' => json_encode($config)],
                    [
                        'cms_slot_id' => $translation['cms_slot_id'],
                        'language_id' => $translation['language_id']
                    ]
                );
            }
        }

        // update category_translation slot_config
        $rows = $connection->fetchAllAssociative("
            SELECT category_id AS id, language_id, slot_config
            FROM category_translation
            WHERE slot_config IS NOT NULL
        ");

        foreach ($rows as $row) {
            $slotConfig = json_decode((string)$row['slot_config'], true);
            if (!is_array($slotConfig)) {
                continue;
            }

            $changed = false;
            foreach (array_keys($slotConfig) as $slotId) {
                if (!isset($slotConfig[$slotId]) || !is_array($slotConfig[$slotId])) {
                    continue;
                }

                if (!isset($slotConfig[$slotId]['textAlignment']) && isset($slotConfig[$slotId]['alignment']['value'])) {
                    $slotConfig[$slotId]['textAlignment'] = [
                        'value' => $slotConfig[$slotId]['alignment']['value'],
                        'source' => 'static'
                    ];
                    $changed = true;
                }

                if (isset($slotConfig[$slotId]['config']) && is_array($slotConfig[$slotId]['config'])) {
                    if (!isset($slotConfig[$slotId]['config']['textAlignment']) && isset($slotConfig[$slotId]['config']['alignment']['value'])) {
                        $slotConfig[$slotId]['config']['textAlignment'] = [
                            'value' => $slotConfig[$slotId]['config']['alignment']['value'],
                            'source' => 'static'
                        ];
                        $changed = true;
                    }
                }
            }

            if ($changed) {
                $connection->update(
                    'category_translation',
                    ['slot_config' => json_encode($slotConfig)],
                    [
                        'category_id' => $row['id'],
                        'language_id' => $row['language_id']
                    ]
                );
            }
        }

        // update product_translation slot_config
        $rows = $connection->fetchAllAssociative("
            SELECT product_id AS id, language_id, slot_config
            FROM product_translation
            WHERE slot_config IS NOT NULL
        ");

        foreach ($rows as $row) {
            $slotConfig = json_decode((string)$row['slot_config'], true);
            if (!is_array($slotConfig)) {
                continue;
            }

            $changed = false;
            foreach (array_keys($slotConfig) as $slotId) {
                if (!isset($slotConfig[$slotId]) || !is_array($slotConfig[$slotId])) {
                    continue;
                }

                if (!isset($slotConfig[$slotId]['textAlignment']) && isset($slotConfig[$slotId]['alignment']['value'])) {
                    $slotConfig[$slotId]['textAlignment'] = [
                        'value' => $slotConfig[$slotId]['alignment']['value'],
                        'source' => 'static'
                    ];
                    $changed = true;
                }

                if (isset($slotConfig[$slotId]['config']) && is_array($slotConfig[$slotId]['config'])) {
                    if (!isset($slotConfig[$slotId]['config']['textAlignment']) && isset($slotConfig[$slotId]['config']['alignment']['value'])) {
                        $slotConfig[$slotId]['config']['textAlignment'] = [
                            'value' => $slotConfig[$slotId]['config']['alignment']['value'],
                            'source' => 'static'
                        ];
                        $changed = true;
                    }
                }
            }

            if ($changed) {
                $connection->update(
                    'product_translation',
                    ['slot_config' => json_encode($slotConfig)],
                    [
                        'product_id' => $row['id'],
                        'language_id' => $row['language_id']
                    ]
                );
            }
        }
    }
}