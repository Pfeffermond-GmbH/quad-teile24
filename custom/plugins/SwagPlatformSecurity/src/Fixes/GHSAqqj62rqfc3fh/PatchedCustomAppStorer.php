<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAqqj62rqfc3fh;

use Shopware\Core\Content\Flow\Dispatching\Aware\CustomAppAware;
use Shopware\Core\Content\Flow\Dispatching\Aware\MessageAware;
use Shopware\Core\Content\Flow\Dispatching\Aware\ScalarValuesAware;
use Shopware\Core\Content\Flow\Dispatching\Storer\CustomAppStorer;
use Shopware\Core\Framework\Event\FlowEventAware;
use Shopware\Core\Framework\Log\Package;

#[Package('after-sales')]
class PatchedCustomAppStorer extends CustomAppStorer
{
    private const RESERVED_KEYS = [
        MessageAware::MESSAGE,
    ];

    /**
     * @param array<string, mixed> $stored
     *
     * @return array<string, mixed>
     */
    public function store(FlowEventAware $event, array $stored): array
    {
        if (!($event instanceof CustomAppAware) || isset($stored[CustomAppAware::CUSTOM_DATA])) {
            return $stored;
        }

        $customAppData = $event->getCustomAppData();
        if ($customAppData === null || $customAppData === []) {
            return $stored;
        }

        foreach ($customAppData as $key => $data) {
            $stored[ScalarValuesAware::STORE_VALUES][$key] = $data;

            if (\in_array($key, self::RESERVED_KEYS, true)) {
                continue;
            }

            $stored[$key] = $data;
        }

        return $stored;
    }
}
