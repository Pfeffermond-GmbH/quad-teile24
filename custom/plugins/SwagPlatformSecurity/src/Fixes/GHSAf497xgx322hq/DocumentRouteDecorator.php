<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAf497xgx322hq;

use Shopware\Core\Checkout\Customer\Exception\CustomerAuthThrottledException;
use Shopware\Core\Checkout\Document\DocumentCollection;
use Shopware\Core\Checkout\Document\SalesChannel\AbstractDocumentRoute;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[Package('after-sales')]
class DocumentRouteDecorator extends AbstractDocumentRoute
{
    /**
     * @param EntityRepository<DocumentCollection> $documentRepository
     */
    public function __construct(
        private readonly AbstractDocumentRoute $inner,
        private readonly EntityRepository $documentRepository,
        private readonly RateLimiter $rateLimiter,
    ) {
    }

    public function getDecorated(): AbstractDocumentRoute
    {
        return $this->inner;
    }

    public function download(
        string $documentId,
        Request $request,
        SalesChannelContext $context,
        string $deepLinkCode = '',
        ?string $fileType = null
    ): Response {
        $requiresRateLimiting = $this->requiresRateLimiting($documentId, $context);
        $cacheKey = strtolower($documentId) . '-' . $request->getClientIp();

        if ($requiresRateLimiting) {
            try {
                $this->rateLimiter->ensureAccepted(RateLimiter::GUEST_LOGIN, $cacheKey);
            } catch (RateLimitExceededException $exception) {
                throw new CustomerAuthThrottledException($exception->getWaitTime(), $exception);
            }
        }

        $response = $fileType === null
            ? $this->inner->download($documentId, $request, $context, $deepLinkCode)
            : $this->inner->download($documentId, $request, $context, $deepLinkCode, $fileType);

        if ($requiresRateLimiting) {
            $this->rateLimiter->reset(RateLimiter::GUEST_LOGIN, $cacheKey);
        }

        return $response;
    }

    private function requiresRateLimiting(string $documentId, SalesChannelContext $context): bool
    {
        $criteria = (new Criteria([$documentId]))
            ->addAssociation('order.orderCustomer');

        $document = $this->documentRepository
            ->search($criteria, $context->getContext())
            ->getEntities()
            ->first();

        $orderCustomer = $document?->getOrder()?->getOrderCustomer();
        if ($orderCustomer === null) {
            return false;
        }

        return $orderCustomer->getCustomerId() !== $context->getCustomer()?->getId();
    }
}
