<?php declare(strict_types=1);

namespace Swag\Security\Api;

use Shopware\Core\Framework\Log\Package;
use Swag\Security\Components\SecurityUpdate\SecurityUpdateStatusProvider;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * @internal
 */
#[Route(defaults: ['_routeScope' => ['api']])]
#[Package('framework')]
readonly class SecurityUpdateController
{
    public function __construct(
        private SecurityUpdateStatusProvider $statusProvider,
    ) {
    }

    #[Route(path: '/api/_action/swag-security/update-status', methods: [Request::METHOD_GET])]
    public function getUpdateStatus(): JsonResponse
    {
        $status = $this->statusProvider->getStatus();

        return new JsonResponse([
            'level' => $status->level,
            'latestPluginVersion' => $status->latestPluginVersion,
            'latestCoreSecurityRelease' => $status->latestCoreSecurityRelease,
            'vulnerabilities' => $status->vulnerabilities,
        ]);
    }
}
