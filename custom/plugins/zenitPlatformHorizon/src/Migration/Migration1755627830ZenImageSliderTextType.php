<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/*
 * With v5.3 the zen-image-slider sliderItems structure has been changed from string to array
 * */

class Migration1755627830ZenImageSliderTextType extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1755627830;
    }

    public function update(Connection $connection): void
    {
        // update cms_slots
        // get all 'zen-image-slider' rows
        $rows = $connection->fetchAllAssociative(
            'SELECT st.cms_slot_id   AS id,
                    st.cms_slot_version_id AS version_id,
                    st.language_id,
                    st.config
               FROM cms_slot_translation st
               INNER JOIN cms_slot s
                       ON s.id = st.cms_slot_id
                      AND s.version_id = st.cms_slot_version_id
              WHERE s.type = :type',
            ['type' => 'zen-image-slider']
        );

        foreach ($rows as $row) {
            $newJson = $this->migrateStringToArray($row['config'] ?? null);

            // uodate data if it has changed
            if ($newJson !== null) {
                $connection->update('cms_slot_translation', ['config' => $newJson], [
                    'cms_slot_id' => $row['id'],
                    'cms_slot_version_id' => $row['version_id'],
                    'language_id' => $row['language_id'],
                ]);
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
            if (!is_array($slotConfig)) { continue; }
            $changed = false;

            foreach (array_keys($slotConfig) as $slotId) {
                if (!isset($slotConfig[$slotId]) || !is_array($slotConfig[$slotId])) { continue; }

                if (isset($slotConfig[$slotId]['sliderItems']['value']) && is_array($slotConfig[$slotId]['sliderItems']['value'])) {
                    foreach ($slotConfig[$slotId]['sliderItems']['value'] as $i => $item) {
                        if (isset($item['text']) && is_string($item['text'])) {
                            $slotConfig[$slotId]['sliderItems']['value'][$i]['text'] = ['value' => $item['text'], 'source' => 'static'];
                            $changed = true;
                        } elseif (!array_key_exists('text', $item) || $item['text'] === null) {
                            $slotConfig[$slotId]['sliderItems']['value'][$i]['text'] = ['value' => '', 'source' => 'static'];
                            $changed = true;
                        }
                    }
                }

                if (isset($slotConfig[$slotId]['config']) && is_array($slotConfig[$slotId]['config'])) {
                    if (isset($slotConfig[$slotId]['config']['sliderItems']['value']) && is_array($slotConfig[$slotId]['config']['sliderItems']['value'])) {
                        foreach ($slotConfig[$slotId]['config']['sliderItems']['value'] as $i => $item) {
                            if (isset($item['text']) && is_string($item['text'])) {
                                $slotConfig[$slotId]['config']['sliderItems']['value'][$i]['text'] = ['value' => $item['text'], 'source' => 'static'];
                                $changed = true;
                            } elseif (!array_key_exists('text', $item) || $item['text'] === null) {
                                $slotConfig[$slotId]['config']['sliderItems']['value'][$i]['text'] = ['value' => '', 'source' => 'static'];
                                $changed = true;
                            }
                        }
                    }
                }
            }

            if ($changed) {
                $connection->update(
                    'category_translation',
                    ['slot_config' => json_encode($slotConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
                    ['category_id' => $row['id'], 'language_id' => $row['language_id']]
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
            if (!is_array($slotConfig)) { continue; }
            $changed = false;

            foreach (array_keys($slotConfig) as $slotId) {
                if (!isset($slotConfig[$slotId]) || !is_array($slotConfig[$slotId])) { continue; }

                if (isset($slotConfig[$slotId]['sliderItems']['value']) && is_array($slotConfig[$slotId]['sliderItems']['value'])) {
                    foreach ($slotConfig[$slotId]['sliderItems']['value'] as $i => $item) {
                        if (isset($item['text']) && is_string($item['text'])) {
                            $slotConfig[$slotId]['sliderItems']['value'][$i]['text'] = ['value' => $item['text'], 'source' => 'static'];
                            $changed = true;
                        } elseif (!array_key_exists('text', $item) || $item['text'] === null) {
                            $slotConfig[$slotId]['sliderItems']['value'][$i]['text'] = ['value' => '', 'source' => 'static'];
                            $changed = true;
                        }
                    }
                }

                if (isset($slotConfig[$slotId]['config']) && is_array($slotConfig[$slotId]['config'])) {
                    if (isset($slotConfig[$slotId]['config']['sliderItems']['value']) && is_array($slotConfig[$slotId]['config']['sliderItems']['value'])) {
                        foreach ($slotConfig[$slotId]['config']['sliderItems']['value'] as $i => $item) {
                            if (isset($item['text']) && is_string($item['text'])) {
                                $slotConfig[$slotId]['config']['sliderItems']['value'][$i]['text'] = ['value' => $item['text'], 'source' => 'static'];
                                $changed = true;
                            } elseif (!array_key_exists('text', $item) || $item['text'] === null) {
                                $slotConfig[$slotId]['config']['sliderItems']['value'][$i]['text'] = ['value' => '', 'source' => 'static'];
                                $changed = true;
                            }
                        }
                    }
                }
            }

            if ($changed) {
                $connection->update(
                    'product_translation',
                    ['slot_config' => json_encode($slotConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
                    ['product_id' => $row['id'], 'language_id' => $row['language_id']]
                );
            }
        }
    }

    // this is needed for cms_slots because of the data structure
    private function migrateStringToArray(?string $slotConfig): ?string
    {
        if (!$slotConfig) { return null; }
        $slotConfig = json_decode($slotConfig, true);

        if (!is_array($slotConfig)
            || !isset($slotConfig['sliderItems']['value'])
            || !is_array($slotConfig['sliderItems']['value'])) {
            return null;
        }

        $updatedSlotConfig = false;

        foreach ($slotConfig['sliderItems']['value'] as $i => $item) {
            // text is a string (old)
            if (isset($item['text']) && is_string($item['text'])) {
                $slotConfig['sliderItems']['value'][$i]['text'] = [
                    'value'  => $item['text'],
                    'source' => 'static',
                ];

                $updatedSlotConfig = true;
                continue;
            }

            // text missing or null (set to default)
            if (!array_key_exists('text', $item) || $item['text'] === null) {
                $slotConfig['sliderItems']['value'][$i]['text'] = [
                    'value'  => '',
                    'source' => 'static',
                ];

                $updatedSlotConfig = true;
            }
        }

        return $updatedSlotConfig ? json_encode($slotConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    }
}