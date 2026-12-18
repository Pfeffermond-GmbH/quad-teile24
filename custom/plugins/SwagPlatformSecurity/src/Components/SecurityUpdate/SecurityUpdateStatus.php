<?php declare(strict_types=1);

namespace Swag\Security\Components\SecurityUpdate;

use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 *
 * @codeCoverageIgnore
 */
#[Package('framework')]
final readonly class SecurityUpdateStatus
{
    public const LEVEL_NONE = 'none';
    public const LEVEL_WARNING = 'warning';
    public const LEVEL_CRITICAL = 'critical';

    /**
     * @param self::LEVEL_* $level
     */
    public function __construct(
        public string $level,
        public ?string $latestPluginVersion = null,
        public ?string $latestCoreSecurityRelease = null,
        public ?VulnerabilitySummary $vulnerabilities = null,
    ) {
    }
}
