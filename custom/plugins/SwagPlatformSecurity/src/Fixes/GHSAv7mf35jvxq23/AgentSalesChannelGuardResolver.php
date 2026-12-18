<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAv7mf35jvxq23;

use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\RegisteredClaims;
use Lcobucci\JWT\UnencryptedToken;
use Shopware\Core\Content\ProductExport\ProductExportCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Routing\RequestContextResolverInterface;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\PlatformRequest;
use Swag\PayPal\AgenticCommerce\Exception\AgentException;
use Symfony\Component\HttpFoundation\Request;

/**
 * Rejects PayPal agent requests for unknown sales channels, before the decorated resolver validates the JWT signature,
 * which may fetch PayPal's JWKS. Only registered if SwagPayPal is installed.
 */
class AgentSalesChannelGuardResolver implements RequestContextResolverInterface
{
    // see SwagPayPal's AgentRouteScope::ID and SwagPayPal::SALES_CHANNEL_TYPE_AGENTIC_COMMERCE
    private const AGENT_ROUTE_SCOPE = 'paypal-agent';
    private const SALES_CHANNEL_TYPE_AGENTIC_COMMERCE = 'e3f8c9b2f1a44d4db0f793542e31d2c9';

    /**
     * @param EntityRepository<ProductExportCollection> $productExportRepository
     */
    public function __construct(
        private readonly RequestContextResolverInterface $decorated,
        private readonly EntityRepository $productExportRepository,
    ) {
    }

    public function resolve(Request $request): void
    {
        if ($this->isAgentRequest($request)) {
            $this->assertSalesChannelExists($request);
        }

        $this->decorated->resolve($request);
    }

    private function isAgentRequest(Request $request): bool
    {
        $scopes = $request->attributes->get(PlatformRequest::ATTRIBUTE_ROUTE_SCOPE, []);

        return !$request->attributes->has(PlatformRequest::ATTRIBUTE_CONTEXT_OBJECT)
            && \is_array($scopes)
            && \in_array(self::AGENT_ROUTE_SCOPE, $scopes, true);
    }

    private function assertSalesChannelExists(Request $request): void
    {
        $salesChannelId = $this->extractSubject($request);

        // missing or malformed tokens are rejected by the decorated resolver before it requests the JWKS
        if ($salesChannelId === null) {
            return;
        }

        // same filters as SwagPayPal's AgentRequestContextResolver
        $criteria = new Criteria();
        $criteria->setLimit(1);
        $criteria->addFilter(
            new EqualsFilter('storefrontSalesChannel.active', true),
            new EqualsFilter('salesChannel.active', true),
            new EqualsFilter('salesChannel.typeId', self::SALES_CHANNEL_TYPE_AGENTIC_COMMERCE),
            new EqualsFilter('salesChannelId', $salesChannelId),
        );

        if ($this->productExportRepository->searchIds($criteria, Context::createDefaultContext())->firstId() === null) {
            throw AgentException::unauthorized('Sales channel not found');
        }
    }

    private function extractSubject(Request $request): ?string
    {
        $token = \trim((string) $request->headers->get('Authorization'));

        if (\preg_match('/^Bearer\s+(.+)$/i', $token, $matches) === 1) {
            $token = \trim($matches[1]);
        }

        if ($token === '') {
            return null;
        }

        // parsed without the JWTDecoder, as it declares all claims as arrays
        try {
            $jwt = (new Parser(new JoseEncoder()))->parse($token);
        } catch (\Exception) {
            return null;
        }

        if (!$jwt instanceof UnencryptedToken) {
            return null;
        }

        $subject = $jwt->claims()->get(RegisteredClaims::SUBJECT);

        return \is_string($subject) && Uuid::isValid($subject) ? $subject : null;
    }
}
