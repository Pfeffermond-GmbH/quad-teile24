<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA5vvw6g7hmrmq;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SystemConfig\SystemConfigCollection;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\PayPalSDK\Struct\V1\Webhook\Event;
use Swag\PayPal\Setting\Settings;
use Swag\PayPal\Webhook\WebhookService;
use Swag\PayPal\Webhook\WebhookServiceInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

if (interface_exists(WebhookServiceInterface::class)) {
    /**
     * Webhooks are only executed by the webhook controller, after it validated the Shopware token of the request.
     * The signature is verified against the webhook IDs of the sales channels the token is configured for.
     */
    class PaypalWebhookServiceDecorator implements WebhookServiceInterface
    {
        /**
         * @param EntityRepository<SystemConfigCollection> $systemConfigRepository
         */
        public function __construct(
            private readonly WebhookServiceInterface $decorated,
            private readonly PaypalWebhookSignatureValidator $signatureValidator,
            private readonly RequestStack $requestStack,
            private readonly EntityRepository $systemConfigRepository,
            private readonly SystemConfigService $systemConfigService,
        ) {
        }

        public function getStatus(?string $salesChannelId): string
        {
            return $this->decorated->getStatus($salesChannelId);
        }

        public function registerWebhook(?string $salesChannelId): string
        {
            return $this->decorated->registerWebhook($salesChannelId);
        }

        public function deregisterWebhook(?string $salesChannelId): string
        {
            return $this->decorated->deregisterWebhook($salesChannelId);
        }

        public function executeWebhook(Event $webhook, Context $context): void
        {
            $request = $this->requestStack->getCurrentRequest();
            if ($request === null) {
                throw PaypalWebhookSignatureException::requestMissing();
            }

            $this->signatureValidator->validate($request, $this->getWebhookIds($request, $context));

            $this->decorated->executeWebhook($webhook, $context);
        }

        /**
         * @return list<string>
         */
        private function getWebhookIds(Request $request, Context $context): array
        {
            $token = $request->query->getAlnum(WebhookService::PAYPAL_WEBHOOK_TOKEN_NAME);
            if ($token === '') {
                return [];
            }

            $criteria = (new Criteria())->addFilter(
                new EqualsFilter('configurationKey', Settings::WEBHOOK_EXECUTE_TOKEN),
                new EqualsFilter('configurationValue', $token),
            );

            $webhookIds = [];
            foreach ($this->systemConfigRepository->search($criteria, $context)->getEntities() as $systemConfig) {
                $webhookIds[] = $this->systemConfigService->getString(Settings::WEBHOOK_ID, $systemConfig->getSalesChannelId());
            }

            return \array_values(\array_unique(\array_filter($webhookIds)));
        }
    }
}
