<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1779862109ZenAnimationToCustomField extends MigrationStep
{
    private const ANIMATION_CLASSES = [
        'fade-in',
        'fade-in-top',
        'fade-in-bottom',
        'fade-in-fwd',
        'slide-in-top',
        'slide-in-right',
        'slide-in-bottom',
        'slide-in-left',
        'slide-in-blurred-top',
        'slide-in-bck-center',
        'slide-in-blurred-bottom',
        'puff-in-center',
        'flip-in-hor-top',
        'flip-in-hor-bottom',
        'swing-in-bottom-fwd',
        'bounce-in-bottom',
        'scale-in-center',
        'image-scale-in',
    ];

    public function getCreationTimestamp(): int
    {
        return 1779862109;
    }

    public function update(Connection $connection): void
    {
        $this->migrateTable($connection, 'cms_section', 'zen_cms_section_config');
        $this->migrateTable($connection, 'cms_block', 'zen_cms_block_config');
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    private function migrateTable(Connection $connection, string $table, string $configKey): void
    {
        $rows = $connection->fetchAllAssociative(
            "SELECT id, css_class, custom_fields FROM {$table} WHERE css_class LIKE '%zen-animate%'"
        );

        foreach ($rows as $row) {
            $animationType = $this->extractAnimationClass($row['css_class']);

            if ($animationType === null) {
                continue;
            }

            $cleanedCssClass = $this->removeCssClasses(
                $row['css_class'],
                array_merge(self::ANIMATION_CLASSES, ['zen-animate'])
            );

            $customFields = $this->decodeCustomFields($row['custom_fields']);

            // Deep merge: preserve existing keys, only set animation if not already configured
            if (empty($customFields[$configKey]['animation']['type'])) {
                $customFields[$configKey] = array_merge(
                    $customFields[$configKey] ?? [],
                    [
                        'animation' => [
                            'type'     => $animationType,
                            'duration' => 1000,
                            'delay'    => 250,
                            'offset'   => 0,
                            'once'     => true,
                        ],
                    ]
                );
            }

            $connection->update(
                $table,
                [
                    'css_class'     => $cleanedCssClass,
                    'custom_fields' => json_encode($customFields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ],
                ['id' => $row['id']]
            );
        }
    }

    private function extractAnimationClass(string $cssClass): ?string
    {
        $classes = preg_split('/\s+/', trim($cssClass));

        foreach ($classes as $class) {
            if (in_array($class, self::ANIMATION_CLASSES, true)) {
                return $class;
            }
        }

        return null;
    }

    private function removeCssClasses(string $cssClass, array $toRemove): string
    {
        $classes = preg_split('/\s+/', trim($cssClass));
        $filtered = array_filter($classes, fn($c) => $c !== '' && !in_array($c, $toRemove, true));

        return trim(implode(' ', $filtered));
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
            // Corrupted custom_fields – treat as empty to avoid data loss
            return [];
        }
    }
}