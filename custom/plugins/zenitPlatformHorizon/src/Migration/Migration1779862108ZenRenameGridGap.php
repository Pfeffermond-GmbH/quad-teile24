<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1779862108ZenRenameGridGap extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1779862108;
    }

    public function update(Connection $connection): void
    {
        $rows = $connection->fetchAllAssociative(
            "SELECT id, custom_fields
             FROM cms_block
             WHERE JSON_EXTRACT(custom_fields, '$.zenit_grid_gap') IS NOT NULL"
        );

        foreach ($rows as $row) {
            $customFields = $this->decodeCustomFields($row['custom_fields']);

            if (!array_key_exists('zenit_grid_gap', $customFields)) {
                continue;
            }

            $gridGap = $customFields['zenit_grid_gap'];

            if (!isset($customFields['zen_cms_block_config']) || !is_array($customFields['zen_cms_block_config'])) {
                $customFields['zen_cms_block_config'] = [];
            }

            if (!isset($customFields['zen_cms_block_config']['grid']) || !is_array($customFields['zen_cms_block_config']['grid'])) {
                $customFields['zen_cms_block_config']['grid'] = [];
            }

            // Never overwrite if already manually configured.
            if (!array_key_exists('gap', $customFields['zen_cms_block_config']['grid'])) {
                $customFields['zen_cms_block_config']['grid']['gap'] = $gridGap;
            }

            unset($customFields['zenit_grid_gap']);

            $connection->update(
                'cms_block',
                [
                    'custom_fields' => json_encode($customFields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ],
                ['id' => $row['id']]
            );
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    private function decodeCustomFields(?string $json): array
    {
        if (empty($json)) {
            return [];
        }

        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (\JsonException) {
            return [];
        }
    }
}