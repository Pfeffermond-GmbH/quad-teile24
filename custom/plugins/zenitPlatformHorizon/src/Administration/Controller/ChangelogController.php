<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Administration\Controller;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use zenit\PlatformHorizon\Service\Changelog\ChangelogReader;

#[Route(defaults: ['_routeScope' => ['api']])]
#[Package('administration')]
class ChangelogController
{
    public function __construct(
        private readonly ChangelogReader $reader,
    ) {}

    #[Route(path: '/api/zen/theme/horizon/changelog', name: 'api.zen.theme.horizon.changelog', methods: ['GET'], defaults: [PlatformRequest::ATTRIBUTE_ACL => ['theme.editor']])]
    public function changelog(Request $request): JsonResponse
    {
        return new JsonResponse(['versions' => $this->reader->read((string) $request->query->get('locale'))]);
    }
}
