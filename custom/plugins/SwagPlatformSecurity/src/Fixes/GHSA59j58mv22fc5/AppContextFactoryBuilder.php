<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Script\Execution\Hook;
use Shopware\Core\Framework\Script\Execution\Script;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * What the core app context creator does, without handing out one shared mutable source per app.
 *
 * @internal
 */
#[Package('framework')]
final class AppContextFactoryBuilder
{
    /**
     * @var array<string, list<string>>
     */
    private array $appPrivileges = [];

    public function __construct(private readonly Connection $connection)
    {
    }

    public function build(Hook $hook, Script $script): AppContextFactory
    {
        $scriptAppInformation = $script->getScriptAppInformation();
        if (!$scriptAppInformation) {
            return AppContextFactory::forHookContext($hook->getContext());
        }

        $appId = $scriptAppInformation->getAppId();

        return AppContextFactory::forApp(
            $hook->getContext(),
            $scriptAppInformation->getIntegrationId(),
            $this->appPrivileges[$appId] ??= $this->fetchPrivileges($appId)
        );
    }

    /**
     * @return list<string>
     */
    private function fetchPrivileges(string $appId): array
    {
        $privileges = $this->connection->fetchOne('
            SELECT `acl_role`.`privileges` AS `privileges`
            FROM `acl_role`
            INNER JOIN `app` ON `app`.`acl_role_id` = `acl_role`.`id`
            WHERE `app`.`id` = :appId
        ', ['appId' => Uuid::fromHexToBytes($appId)]);

        if (!$privileges) {
            return [];
        }

        return json_decode((string) $privileges, true, 512, \JSON_THROW_ON_ERROR);
    }
}
