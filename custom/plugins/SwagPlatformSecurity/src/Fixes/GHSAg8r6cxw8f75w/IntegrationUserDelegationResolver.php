<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAg8r6cxw8f75w;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Routing\RequestContextResolverInterface;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 */
#[Package('framework')]
class IntegrationUserDelegationResolver implements RequestContextResolverInterface
{
    private const HEADER_APP_USER_ID = 'sw-app-user-id';

    public function __construct(
        private readonly RequestContextResolverInterface $inner,
        private readonly Connection $connection
    ) {
    }

    public function resolve(Request $request): void
    {
        $delegatedUserId = $this->delegatedUserId($request);

        if ($delegatedUserId === null) {
            $this->inner->resolve($request);

            return;
        }

        $request->headers->remove(self::HEADER_APP_USER_ID);

        $this->inner->resolve($request);

        $request->headers->set(self::HEADER_APP_USER_ID, $delegatedUserId);

        $this->narrowPermissions($request, $delegatedUserId);
    }

    private function delegatedUserId(Request $request): ?string
    {
        $userId = $request->headers->get(self::HEADER_APP_USER_ID, '');

        if (!\is_string($userId) || $userId === '' || !Uuid::isValid($userId)) {
            return null;
        }

        if ($request->attributes->get(PlatformRequest::ATTRIBUTE_OAUTH_USER_ID)) {
            return null;
        }

        $accessKey = $request->attributes->get(PlatformRequest::ATTRIBUTE_OAUTH_CLIENT_ID);

        if (!\is_string($accessKey) || $accessKey === '' || $this->resolvesToActiveApp($accessKey)) {
            return null;
        }

        return $userId;
    }

    private function narrowPermissions(Request $request, string $userId): void
    {
        $context = $request->attributes->get(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT);

        if (!$context instanceof Context) {
            return;
        }

        $source = $context->getSource();

        if (!$source instanceof AdminApiSource || $source->getIntegrationId() === null) {
            return;
        }

        $user = $this->userState($userId);

        if (!$user['active']) {
            $source->setIsAdmin(false);
            $source->setPermissions([]);

            return;
        }

        if ($source->isAdmin()) {
            $source->setIsAdmin($user['admin']);
            $source->setPermissions(array_values(array_unique([
                ...$user['permissions'],
                ...$this->defaultUserPrivileges(),
            ])));

            return;
        }

        if ($user['admin']) {
            return;
        }

        $source->setPermissions(array_values(array_intersect($source->getPermissions(), $user['permissions'])));
    }

    /**
     * @return array<string>
     */
    private function defaultUserPrivileges(): array
    {
        if (!(new \ReflectionClass(AdminApiSource::class))->hasConstant('DEFAULT_USER_PRIVILEGES')) {
            return [];
        }

        return AdminApiSource::DEFAULT_USER_PRIVILEGES;
    }

    private function resolvesToActiveApp(string $accessKey): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT `app`.`active`
             FROM `integration`
             LEFT JOIN `app` ON `app`.`integration_id` = `integration`.`id`
             WHERE `integration`.`access_key` = :accessKey',
            ['accessKey' => $accessKey]
        );
    }

    /**
     * @return array{active: bool, admin: bool, permissions: array<string>}
     */
    private function userState(string $userId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT `user`.`active`, `user`.`admin`, `role`.`privileges`
             FROM `user`
             LEFT JOIN `acl_user_role` AS `mapping` ON `mapping`.`user_id` = `user`.`id`
             LEFT JOIN `acl_role` AS `role` ON `role`.`id` = `mapping`.`acl_role_id`
             WHERE `user`.`id` = :userId',
            ['userId' => Uuid::fromHexToBytes($userId)]
        );

        if ($rows === []) {
            return ['active' => false, 'admin' => false, 'permissions' => []];
        }

        $permissions = [];
        foreach ($rows as $row) {
            if ($row['privileges'] === null) {
                continue;
            }

            $privileges = json_decode((string) $row['privileges'], true, 512, \JSON_THROW_ON_ERROR);

            if (\is_array($privileges)) {
                $permissions = array_merge($permissions, $privileges);
            }
        }

        return [
            'active' => (bool) $rows[0]['active'],
            'admin' => (bool) $rows[0]['admin'],
            'permissions' => array_values(array_unique(array_filter($permissions))),
        ];
    }
}
