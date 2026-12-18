<?php declare(strict_types=1);

use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Shopware\Commercial\Subscription\Api\Route\Subscription\SubscriptionActivateRoute;
use Shopware\Commercial\Subscription\Api\Route\Subscription\SubscriptionCancelRoute;
use Shopware\Commercial\Subscription\Api\Route\Subscription\SubscriptionPauseRoute;
use Shopware\Core\Checkout\Customer\SalesChannel\ChangeEmailRoute;
use Shopware\Core\Checkout\Customer\SalesChannel\LoginRoute;
use Shopware\Core\Checkout\Document\SalesChannel\DocumentRoute;
use Shopware\Core\Checkout\Order\Api\OrderActionController;
use Shopware\Core\Checkout\Order\SalesChannel\CancelOrderRoute;
use Shopware\Core\Checkout\Order\SalesChannel\OrderRoute;
use Shopware\Core\Checkout\Payment\SalesChannel\HandlePaymentMethodRoute;
use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Framework\Api\Acl\AclCriteriaValidator;
use Shopware\Core\Framework\App\Lifecycle\Registration\AppRegistrationService;
use Shopware\Core\Framework\App\Manifest\ManifestFactory;
use Shopware\Core\Framework\App\ShopId\ShopIdProvider;
use Shopware\Core\Framework\App\Source\SourceResolver;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionValidator;
use Shopware\Core\Framework\DataAbstractionLayer\Read\EntityReaderInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Search\ApiCriteriaValidator;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntityAggregatorInterface;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearcherInterface;
use Shopware\Core\Framework\Plugin\KernelPluginLoader\KernelPluginLoader;
use Shopware\Core\Framework\Plugin\PluginExtractor;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Shopware\Core\Framework\Routing\ApiRequestContextResolver;
use Shopware\Core\Framework\Store\Services\StoreClient;
use Shopware\Core\Framework\Util\HtmlSanitizer;
use Shopware\Core\Framework\Webhook\BusinessEventEncoder;
use Shopware\Core\Framework\Webhook\Hookable\HookableEventFactory;
use Shopware\Core\System\SalesChannel\Api\StructEncoder;
use Shopware\Core\System\SalesChannel\Entity\DefinitionRegistryChain;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Swag\Security\Api\ConfigController;
use Swag\Security\Api\SecurityController;
use Swag\Security\Api\SecurityUpdateController;
use Swag\Security\Components\SecurityUpdate\SecurityReleaseFeedLoader;
use Swag\Security\Components\SecurityUpdate\SecurityUpdateStatusCalculator;
use Swag\Security\Components\SecurityUpdate\SecurityUpdateStatusProvider;
use Swag\Security\Components\State;
use Swag\Security\Fixes\GHSA23g6m65m5qcg\PresignedMediaUploadAclFix;
use Swag\Security\Fixes\GHSA23g6m65m5qcg\PresignedMediaUploadAclListener;
use Swag\Security\Fixes\GHSA27c9vp3w6ww8\ImportExportConfigSubscriber;
use Swag\Security\Fixes\GHSA27c9vp3w6ww8\SensitiveDataExportFix;
use Swag\Security\Fixes\GHSA28fxg7qc7c24\ExtensionApiAuthTokenFix;
use Swag\Security\Fixes\GHSA297q7w28fxwf\PaypalResourceIdXssFix;
use Swag\Security\Fixes\GHSA2qxrvvj45934\AggregationIdentifierValidationDecorator;
use Swag\Security\Fixes\GHSA2qxrvvj45934\AggregationIdentifierValidationFix;
use Swag\Security\Fixes\GHSA2w46vq8h98vh\ChangeEmailRouteFix;
use Swag\Security\Fixes\GHSA2w46vq8h98vh\FixChangeEmailRoute;
use Swag\Security\Fixes\GHSA3cppfv95mpr5\DocumentConfigSubscriber;
use Swag\Security\Fixes\GHSA3cppfv95mpr5\SsrfDocumentGenerationFix;
use Swag\Security\Fixes\GHSA3q8x6fc95428\ExternalMediaLinkSubscriber;
use Swag\Security\Fixes\GHSA3q8x6fc95428\MediaCloneOverwriteSubscriber;
use Swag\Security\Fixes\GHSA3q8x6fc95428\MediaPathWriteProtectionFix;
use Swag\Security\Fixes\GHSA3q8x6fc95428\MediaPathWriteValidator;
use Swag\Security\Fixes\GHSA425g2mfx6q9w\PaypalPUIInstructionsAccessFix;
use Swag\Security\Fixes\GHSA4v2wjpmgwp82\AclCriteriaValidatorDecorator;
use Swag\Security\Fixes\GHSA4v2wjpmgwp82\ApiAwareVisibilityFix;
use Swag\Security\Fixes\GHSA4v2wjpmgwp82\ApiCriteriaValidatorDecorator;
use Swag\Security\Fixes\GHSA4v2wjpmgwp82\StructEncoderDecorator;
use Swag\Security\Fixes\GHSA4v6jjh9jpmch\ExtensionUploadDoctypeListener;
use Swag\Security\Fixes\GHSA4v6jjh9jpmch\XmlDoctypeGuard;
use Swag\Security\Fixes\GHSA4v6jjh9jpmch\XmlExternalEntityFix;
use Swag\Security\Fixes\GHSA4wpv5fvvC3xp\AclRolePayloadFix;
use Swag\Security\Fixes\GHSA4wpv5fvvC3xp\UpsertAclRolesListener;
use Swag\Security\Fixes\GHSA4x3x869wxx3m\SsoAuthOpenRedirectFix;
use Swag\Security\Fixes\GHSA4x3x869wxx3m\SsoAuthRefererListener;
use Swag\Security\Fixes\GHSA59j58mv22fc5\TemplateContextChangeFix;
use Swag\Security\Fixes\GHSA5vvw6g7hmrmq\PaypalWebhookSignatureFix;
use Swag\Security\Fixes\GHSA674c537696rv\NestedProductReviewCriteriaFix;
use Swag\Security\Fixes\GHSA674c537696rv\NestedProductReviewCriteriaListener;
use Swag\Security\Fixes\GHSA67992cr595f5\TwigControllerAllowlistFix;
use Swag\Security\Fixes\GHSA68828p725f2w\McpAuthenticationContextFix;
use Swag\Security\Fixes\GHSA6qhw38wm7g7h\AppScriptTwigCallbackFix;
use Swag\Security\Fixes\GHSA6w82v552wjw2\StorefrontLoginFix;
use Swag\Security\Fixes\GHSA6wh5mw9h5c3w\DetectPathTraversalInZipFiles;
use Swag\Security\Fixes\GHSA6wh5mw9h5c3w\FixedExtensionExtractor;
use Swag\Security\Fixes\GHSA7cw67h3hv8pf\TwigSecurityExtensionFix;
use Swag\Security\Fixes\GHSA7fcfwrcggcgf\AdminIntegrationWriteValidator;
use Swag\Security\Fixes\GHSA7fcfwrcggcgf\AdminPrivilegedWriteFix;
use Swag\Security\Fixes\GHSA7fcfwrcggcgf\AdminUserWriteValidator;
use Swag\Security\Fixes\GHSA7vvpj5735584\OrderRouteDecorator;
use Swag\Security\Fixes\GHSA7vvpj5735584\OrderRouteFix;
use Swag\Security\Fixes\GHSA7w527jvmm9vw\OAuthRepositoriesFix;
use Swag\Security\Fixes\GHSA8j9c4v95332r\PaypalOrderIdExpressReuseFix;
use Swag\Security\Fixes\GHSA8v9pg828v98f\UserRecoveryFix;
use Swag\Security\Fixes\GHSA8ww6g4h3jmqr\AppAssetDirectoryFix;
use Swag\Security\Fixes\GHSA8xfcpww73rm5\AvatarMediaAdminEscalationFix;
use Swag\Security\Fixes\GHSA8xfcpww73rm5\ProfileAvatarMediaListener;
use Swag\Security\Fixes\GHSA9h6wp6crfqx4\PaypalOnboardingMerchantIdFix;
use Swag\Security\Fixes\GHSA9v5m39wh5chq\HandlePaymentMethodRouteDecorator;
use Swag\Security\Fixes\GHSA9v5m39wh5chq\HandlePaymentMethodRouteFix;
use Swag\Security\Fixes\GHSA9v82vcjxm76j\EncodeActiveRouteParams;
use Swag\Security\Fixes\GHSAc4p7rwrgpf6p\AppRegistrationFix;
use Swag\Security\Fixes\GHSAc4p7rwrgpf6p\AppSecretRotationController;
use Swag\Security\Fixes\GHSAc4p7rwrgpf6p\AppSecretRotationService;
use Swag\Security\Fixes\GHSAc4p7rwrgpf6p\HandshakeFactory;
use Swag\Security\Fixes\GHSAf497xgx322hq\DocumentRouteDecorator;
use Swag\Security\Fixes\GHSAf497xgx322hq\DocumentRouteFix;
use Swag\Security\Fixes\GHSAf5mjjh7fgpx5\SalesChannelProxyPermissionsFix;
use Swag\Security\Fixes\GHSAf5mjjh7fgpx5\SalesChannelProxyPermissionsListener;
use Swag\Security\Fixes\GHSAf8q63g5wjjr6\OrderActionControllerACLDecorator;
use Swag\Security\Fixes\GHSAf8q63g5wjjr6\OrderActionControllerACLPermissionsFix;
use Swag\Security\Fixes\GHSAfgjq45xvrj8r\MediaUrlRebindingFix;
use Swag\Security\Fixes\GHSAfgjq45xvrj8r\PinningMediaHttpClient;
use Swag\Security\Fixes\GHSAfgjq45xvrj8r\TrustedUrlResolver;
use Swag\Security\Fixes\GHSAfmvh847r3hmq\AggregationFieldPathValidationDecorator;
use Swag\Security\Fixes\GHSAfmvh847r3hmq\AggregationFieldPathValidationFix;
use Swag\Security\Fixes\GHSAfmvh847r3hmq\EntityReaderFieldPathValidationDecorator;
use Swag\Security\Fixes\GHSAfmvh847r3hmq\EntitySearcherFieldPathValidationDecorator;
use Swag\Security\Fixes\GHSAg8r6cxw8f75w\DelegatedUserRouteGuard;
use Swag\Security\Fixes\GHSAg8r6cxw8f75w\IntegrationUserDelegationFix;
use Swag\Security\Fixes\GHSAg8r6cxw8f75w\IntegrationUserDelegationResolver;
use Swag\Security\Fixes\GHSAgq965pfxf4vc\MediaUploadServiceFix;
use Swag\Security\Fixes\GHSAgqc5xv7mgcjq\LoginRouteDecorator;
use Swag\Security\Fixes\GHSAgqc5xv7mgcjq\LoginRouteFix;
use Swag\Security\Fixes\GHSAgv8p48fr4fxg\IntegrationAdminWriteProtectedFix;
use Swag\Security\Fixes\GHSAh2x3h9qrcf82\CheckSubscriptionCustomerCSRF;
use Swag\Security\Fixes\GHSAh2x3h9qrcf82\DecoratedSubscriptionActivateRoute;
use Swag\Security\Fixes\GHSAh2x3h9qrcf82\DecoratedSubscriptionCancelRoute;
use Swag\Security\Fixes\GHSAh2x3h9qrcf82\DecoratedSubscriptionPauseRoute;
use Swag\Security\Fixes\GHSAhqxvfg5xfwvr\StoreApiUriDomainFilter;
use Swag\Security\Fixes\GHSAhqxvfg5xfwvr\StoreApiUriFix;
use Swag\Security\Fixes\GHSAm8952hj38cg9\EntityAggregatorDecorator;
use Swag\Security\Fixes\GHSAm8952hj38cg9\MediaAggregations;
use Swag\Security\Fixes\GHSAm8952hj38cg9\MediaVisibilityRestrictionSubscriber;
use Swag\Security\Fixes\GHSAmch6932v3cm8\NewsletterDoiBypassFix;
use Swag\Security\Fixes\GHSAmwvm68w432gq\PaypalOrderIdReuseFix;
use Swag\Security\Fixes\GHSAp2rr2xvwf4qh\TwigObjectMethodFix;
use Swag\Security\Fixes\GHSAp37cpm9p7vm5\AggregationNameValidationDecorator;
use Swag\Security\Fixes\GHSAp37cpm9p7vm5\AggregationNameValidationFix;
use Swag\Security\Fixes\GHSAp5892ff83wfw\CloneProtectionSubscriber;
use Swag\Security\Fixes\GHSAp5892ff83wfw\CloneWriteProtectedFieldFix;
use Swag\Security\Fixes\GHSAp67w3mq7rw2g\MediaFileExtensionValidationFix;
use Swag\Security\Fixes\GHSAp67w3mq7rw2g\MediaFileExtensionWriteValidator;
use Swag\Security\Fixes\GHSAphg98v2jg4c4\ActiveContentTypeValidator;
use Swag\Security\Fixes\GHSAphg98v2jg4c4\DocumentCspSubscriber;
use Swag\Security\Fixes\GHSAphg98v2jg4c4\FileSaverDecorator as HtmlFileSaverDecorator;
use Swag\Security\Fixes\GHSAphg98v2jg4c4\HtmlMediaFix;
use Swag\Security\Fixes\GHSAqqj62rqfc3fh\CustomAppReservedKeysFix;
use Swag\Security\Fixes\GHSAr2vghvjmfg38\CancelOrderRouteDecorator;
use Swag\Security\Fixes\GHSAr2vghvjmfg38\CancelOrderRouteFix;
use Swag\Security\Fixes\GHSAr432q883wgvf\SensitiveDataWebhookFactoryDecorator;
use Swag\Security\Fixes\GHSAr432q883wgvf\WebhookSensitiveDataFix;
use Swag\Security\Fixes\GHSAr73gj67fwc4x\UserRecoveryEntityProtectionFix;
use Swag\Security\Fixes\GHSArrc3p9vx5373\WebhookDnsRebindingFix;
use Swag\Security\Fixes\GHSArrc3p9vx5373\WebhookTargetValidator;
use Swag\Security\Fixes\GHSAv39m97p8gqg7\AclUserPrivilegeEscalationFix;
use Swag\Security\Fixes\GHSAv39m97p8gqg7\UpsertUserAdminFieldListener;
use Swag\Security\Fixes\GHSAv7mf35jvxq23\PayPalAgenticCommerceJwksFix;
use Swag\Security\Fixes\GHSAx6mgfrx26p8j\AppFileContainmentFix;
use Swag\Security\Fixes\GHSAxc75x7384x7w\AppAssetValidationFix;
use Swag\Security\Fixes\GHSAxj2c8fw5mr6m\UserRecoveryHostPoisoningFix;
use Swag\Security\Fixes\GHSAxj2c8fw5mr6m\UserRecoveryRequestContextListener;
use Swag\Security\Fixes\GHSAxrcfc96gq5hr\CustomEntityIdentifierValidationFix;
use Swag\Security\Fixes\GHSAxvhcgm7jmhmc\FileSaverDecorator;
use Swag\Security\Fixes\GHSAxvhcgm7jmhmc\SvgContentValidationFix;
use Swag\Security\Fixes\GHSAxvhcgm7jmhmc\SvgContentValidator;
use Swag\Security\Fixes\RecoveryAssociations\RecoveryAssociationDefinitionValidator;
use Swag\Security\Fixes\RecoveryAssociations\RecoveryAssociationFix;
use Swag\Security\Subscriber\AdminSecurityFixesProvider;
use Swag\Security\Subscriber\TwigStateProvider;
use Swag\Security\Twig\RouteExistsTwigExtension;
use Swag\Security\Twig\SecurityNamespaceHierarchyBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Filesystem\Filesystem;

use function Symfony\Component\DependencyInjection\Loader\Configurator\env;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->parameters()
        ->set('SwagPlatformSecurity.knownIssues', [
            EncodeActiveRouteParams::class,
            NestedProductReviewCriteriaFix::class,
            CancelOrderRouteFix::class,
            CheckSubscriptionCustomerCSRF::class,
            DetectPathTraversalInZipFiles::class,
            MediaAggregations::class,
            SensitiveDataExportFix::class,
            SsrfDocumentGenerationFix::class,
            ChangeEmailRouteFix::class,
            StorefrontLoginFix::class,
            TwigSecurityExtensionFix::class,
            OrderRouteFix::class,
            DocumentRouteFix::class,
            HandlePaymentMethodRouteFix::class,
            LoginRouteFix::class,
            AppRegistrationFix::class,
            OAuthRepositoriesFix::class,
            UserRecoveryFix::class,
            IntegrationAdminWriteProtectedFix::class,
            AclUserPrivilegeEscalationFix::class,
            AclRolePayloadFix::class,
            SsoAuthOpenRedirectFix::class,
            SvgContentValidationFix::class,
            SalesChannelProxyPermissionsFix::class,
            OrderActionControllerACLPermissionsFix::class,
            MediaUploadServiceFix::class,
            AggregationNameValidationFix::class,
            MediaFileExtensionValidationFix::class,
            MediaUrlRebindingFix::class,
            PaypalOrderIdReuseFix::class,
            AppScriptTwigCallbackFix::class,
            UserRecoveryHostPoisoningFix::class,
            CustomEntityIdentifierValidationFix::class,
            WebhookDnsRebindingFix::class,
            CloneWriteProtectedFieldFix::class,
            NewsletterDoiBypassFix::class,
            AggregationIdentifierValidationFix::class,
            TemplateContextChangeFix::class,
            TwigObjectMethodFix::class,
            WebhookSensitiveDataFix::class,
            AvatarMediaAdminEscalationFix::class,
            HtmlMediaFix::class,
            AdminPrivilegedWriteFix::class,
            MediaPathWriteProtectionFix::class,
            PresignedMediaUploadAclFix::class,
            XmlExternalEntityFix::class,
            AggregationFieldPathValidationFix::class,
            RecoveryAssociationFix::class,
            ApiAwareVisibilityFix::class,
            IntegrationUserDelegationFix::class,
            ExtensionApiAuthTokenFix::class,
            AppFileContainmentFix::class,
            TwigControllerAllowlistFix::class,
            UserRecoveryEntityProtectionFix::class,
            CustomAppReservedKeysFix::class,
            PaypalWebhookSignatureFix::class,
            PayPalAgenticCommerceJwksFix::class,
            PaypalOnboardingMerchantIdFix::class,
            PaypalResourceIdXssFix::class,
            PaypalPUIInstructionsAccessFix::class,
            PaypalOrderIdExpressReuseFix::class,
            AppAssetDirectoryFix::class,
            AppAssetValidationFix::class,
            StoreApiUriFix::class,
            McpAuthenticationContextFix::class,
        ]);

    $services = $containerConfigurator->services();

    $services->set(UserRecoveryEntityProtectionFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(RecoveryAssociationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(RecoveryAssociationDefinitionValidator::class)
        ->decorate(DefinitionValidator::class)
        ->args([service('.inner'), service(DefinitionInstanceRegistry::class)])
        ->tag('swag.security.fix', ['ticket' => RecoveryAssociationFix::class]);

    $services->set(State::class)
        ->args([
            param('SwagPlatformSecurity.availableFixes'),
            param('SwagPlatformSecurity.activeFixes'),
        ]);

    $services->set(RouteExistsTwigExtension::class)
        ->args([service('router')])
        ->tag('twig.extension');

    $services->set(SecurityNamespaceHierarchyBuilder::class)
        ->args([
            service('kernel'),
            service(KernelPluginLoader::class),
            service(State::class),
        ])
        ->tag('shopware.twig.hierarchy_builder', ['priority' => 200]);

    $services->set(SecurityController::class)
        ->public()
        ->args([
            service(State::class),
            param('kernel.cache_dir'),
        ]);

    $services->set(ConfigController::class)
        ->public()
        ->args([
            service(Connection::class),
            service('user.repository'),
        ]);

    $services->set(SecurityReleaseFeedLoader::class)
        ->args([
            service('http_client'),
            service('cache.object'),
            service('logger'),
        ]);

    $services->set(SecurityUpdateStatusCalculator::class);

    $services->set(SecurityUpdateStatusProvider::class)
        ->args([
            service(SecurityReleaseFeedLoader::class),
            service(SecurityUpdateStatusCalculator::class),
            param('kernel.plugin_infos'),
            service(State::class),
            param('SwagPlatformSecurity.knownIssues'),
            param('kernel.shopware_version'),
        ]);

    $services->set(SecurityUpdateController::class)
        ->public()
        ->args([
            service(SecurityUpdateStatusProvider::class),
        ]);

    $services->set(AdminSecurityFixesProvider::class)
        ->public()
        ->args([service(State::class)])
        ->tag('kernel.event_subscriber');

    $services->set(TwigStateProvider::class)
        ->public()
        ->args([service(State::class)])
        ->tag('kernel.event_listener');

    $services->set(MediaVisibilityRestrictionSubscriber::class)
        ->tag('kernel.event_subscriber');

    $services->set(EntityAggregatorDecorator::class)
        ->decorate(EntityAggregatorInterface::class, null, 2000)
        ->args([
            service(EntityAggregatorDecorator::class . '.inner'),
            service('event_dispatcher'),
        ]);

    $services->set(AggregationNameValidationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(AggregationNameValidationDecorator::class)
        ->decorate(EntityAggregatorInterface::class, null, 3000)
        ->args([service('.inner')])
        ->tag('swag.security.fix', ['ticket' => AggregationNameValidationFix::class]);

    $services->set(NewsletterDoiBypassFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(AggregationIdentifierValidationFix::class)
        ->public()
        ->tag('swag.security.fix');

    // Highest decoration priority, so this wraps the DBAL aggregator directly: every aggregation
    // that reaches SQL is validated, including calls the Elasticsearch decorator forwards to it.
    $services->set(AggregationIdentifierValidationDecorator::class)
        ->decorate(EntityAggregatorInterface::class, null, 3500)
        ->args([service('.inner')])
        ->tag('swag.security.fix', ['ticket' => AggregationIdentifierValidationFix::class]);

    $services->set(AggregationFieldPathValidationFix::class)
        ->public()
        ->tag('swag.security.fix');

    // Highest decoration priority, so this wraps the DBAL aggregator directly and validates every
    // aggregation field that reaches SQL, before the field accessor is resolved into a join.
    $services->set(AggregationFieldPathValidationDecorator::class)
        ->decorate(EntityAggregatorInterface::class, null, 4000)
        ->args([service('.inner')])
        ->tag('swag.security.fix', ['ticket' => AggregationFieldPathValidationFix::class]);

    // The same guard wraps the search and read layers at the same priority, so a field path is validated
    // before it is resolved into a join on every DBAL query that builds SQL from a criteria.
    $services->set(EntitySearcherFieldPathValidationDecorator::class)
        ->decorate(EntitySearcherInterface::class, null, 4000)
        ->args([service('.inner')])
        ->tag('swag.security.fix', ['ticket' => AggregationFieldPathValidationFix::class]);

    // EntityReaderInterface is a public service, so its decorator must be public too.
    $services->set(EntityReaderFieldPathValidationDecorator::class)
        ->decorate(EntityReaderInterface::class, null, 4000)
        ->public()
        ->args([service('.inner')])
        ->tag('swag.security.fix', ['ticket' => AggregationFieldPathValidationFix::class]);

    $services->set(TemplateContextChangeFix::class)
        ->tag('swag.security.fix');

    $services->set(TwigControllerAllowlistFix::class)
        ->tag('swag.security.fix');

    $services->set(TwigObjectMethodFix::class)
        ->tag('swag.security.fix');

    $services->set(EncodeActiveRouteParams::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(CancelOrderRouteFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(CancelOrderRouteDecorator::class)
        ->decorate(CancelOrderRoute::class)
        ->public()
        ->args([
            service('.inner'),
            service(SystemConfigService::class),
        ])
        ->tag('swag.security.fix', ['ticket' => CancelOrderRouteFix::class]);

    $services->set(DetectPathTraversalInZipFiles::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(MediaAggregations::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(PluginExtractor::class, FixedExtensionExtractor::class)
        ->args([
            [
                'plugin' => param('kernel.plugin_dir'),
                'app' => param('kernel.app_dir'),
            ],
            service(Filesystem::class),
        ]);

    $services->set(CheckSubscriptionCustomerCSRF::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(DecoratedSubscriptionActivateRoute::class)
        ->decorate(SubscriptionActivateRoute::class, null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
        ->public()
        ->args([
            service('.inner'),
            service('subscription.repository'),
        ])
        ->tag('swag.security.fix', ['ticket' => CheckSubscriptionCustomerCSRF::class]);

    $services->set(DecoratedSubscriptionCancelRoute::class)
        ->decorate(SubscriptionCancelRoute::class, null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
        ->public()
        ->args([
            service('.inner'),
            service('subscription.repository'),
        ])
        ->tag('swag.security.fix', ['ticket' => CheckSubscriptionCustomerCSRF::class]);

    $services->set(DecoratedSubscriptionPauseRoute::class)
        ->decorate(SubscriptionPauseRoute::class, null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
        ->public()
        ->args([
            service('.inner'),
            service('subscription.repository'),
        ])
        ->tag('swag.security.fix', ['ticket' => CheckSubscriptionCustomerCSRF::class]);

    $services->set(SensitiveDataExportFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(ImportExportConfigSubscriber::class)
        ->args([service(DefinitionInstanceRegistry::class)])
        ->tag('kernel.event_subscriber');

    $services->set(SsrfDocumentGenerationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(DocumentConfigSubscriber::class)
        ->args([service(HtmlSanitizer::class)])
        ->tag('kernel.event_subscriber');

    $services->set(FixChangeEmailRoute::class)
        ->decorate(ChangeEmailRoute::class)
        ->public()
        ->args([
            service('.inner'),
            service('customer_recovery.repository'),
        ])
        ->tag('swag.security.fix', ['ticket' => ChangeEmailRouteFix::class]);

    $services->set(StorefrontLoginFix::class)
        ->public()
        ->tag('swag.security.fix', ['ticket' => StorefrontLoginFix::class]);

    $services->set(LoginRouteFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(LoginRouteDecorator::class)
        ->decorate(LoginRoute::class, null, 999999)
        ->public()
        ->args([service('.inner')])
        ->tag('swag.security.fix', ['ticket' => LoginRouteFix::class]);

    $services->set(TwigSecurityExtensionFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(OrderRouteFix::class)
        ->public()
        ->tag('swag.security.fix');

    // needs to be before pot. commercial decorators, which override the route definition, therefore use high decoration priority
    $services->set(OrderRouteDecorator::class)
        ->decorate(OrderRoute::class, null, 999999)
        ->public()
        ->args([service('.inner')])
        ->tag('swag.security.fix', ['ticket' => OrderRouteFix::class]);

    $services->set(DocumentRouteFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(DocumentRouteDecorator::class)
        ->decorate(DocumentRoute::class, null, 999999)
        ->public()
        ->args([
            service('.inner'),
            service('document.repository'),
            service(RateLimiter::class),
        ])
        ->tag('swag.security.fix', ['ticket' => DocumentRouteFix::class]);

    $services->set(HandlePaymentMethodRouteFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(HandlePaymentMethodRouteDecorator::class)
        ->decorate(HandlePaymentMethodRoute::class, null, 999999)
        ->public()
        ->args([
            service('.inner'),
            service('order.repository'),
        ])
        ->tag('swag.security.fix', ['ticket' => HandlePaymentMethodRouteFix::class]);

    $services->set(AppRegistrationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(HandshakeFactory::class)
        ->args([
            env('APP_URL'),
            service(ShopIdProvider::class),
            service(StoreClient::class),
            param('kernel.shopware_version'),
            service(ClockInterface::class),
        ])
        ->tag('swag.security.fix', ['ticket' => AppRegistrationFix::class]);

    $services->set(AppSecretRotationService::class)
        ->public()
        ->args([
            service(AppRegistrationService::class),
            service('app.repository'),
            service('integration.repository'),
            service(SourceResolver::class),
            service('messenger.default_bus'),
            service('logger'),
            service(ManifestFactory::class),
            service(ClockInterface::class),
        ])
        ->tag('swag.security.fix', ['ticket' => AppRegistrationFix::class]);

    $services->set(AppSecretRotationController::class)
        ->public()
        ->args([
            service('app.repository'),
            service(AppSecretRotationService::class),
        ])
        ->tag('swag.security.fix', ['ticket' => AppRegistrationFix::class]);

    $services->set(OAuthRepositoriesFix::class)
        ->public()
        ->tag('swag.security.fix', ['ticket' => OAuthRepositoriesFix::class]);

    $services->set(MediaUrlRebindingFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(WebhookDnsRebindingFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(WebhookTargetValidator::class)
        ->args([
            service(SystemConfigService::class),
            param('shopware.app_system.allowed_private_ip_addresses'),
        ])
        ->tag('swag.security.fix', ['ticket' => WebhookDnsRebindingFix::class]);

    $services->set(TrustedUrlResolver::class)
        ->args([
            null,
            param('shopware.media.enable_url_validation'),
        ])
        ->tag('swag.security.fix', ['ticket' => MediaUrlRebindingFix::class]);

    $services->set(PinningMediaHttpClient::class . '.fetch', PinningMediaHttpClient::class)
        ->args([
            service('http_client'),
            service(TrustedUrlResolver::class),
            param('shopware.media.enable_url_validation'),
        ])
        ->tag('swag.security.fix', ['ticket' => MediaUrlRebindingFix::class]);

    $services->set(UserRecoveryFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(IntegrationAdminWriteProtectedFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(AclUserPrivilegeEscalationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(UpsertUserAdminFieldListener::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => AclUserPrivilegeEscalationFix::class]);

    $services->set(AclRolePayloadFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(UpsertAclRolesListener::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => AclRolePayloadFix::class]);

    $services->set(SsoAuthOpenRedirectFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(SsoAuthRefererListener::class)
        ->args([service('router')])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => SsoAuthOpenRedirectFix::class]);

    $services->set(NestedProductReviewCriteriaFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(NestedProductReviewCriteriaListener::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => NestedProductReviewCriteriaFix::class]);

    $services->set(UserRecoveryHostPoisoningFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(UserRecoveryRequestContextListener::class)
        ->args([service('router')])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => UserRecoveryHostPoisoningFix::class]);

    $services->set(SvgContentValidationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(SvgContentValidator::class)
        ->tag('swag.security.fix', ['ticket' => SvgContentValidationFix::class]);

    $services->set(FileSaverDecorator::class)
        ->decorate(FileSaver::class)
        ->public()
        ->args([
            service('.inner'),
            service(SvgContentValidator::class),
        ])
        ->tag('swag.security.fix', ['ticket' => SvgContentValidationFix::class]);

    $services->set(HtmlMediaFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(ActiveContentTypeValidator::class)
        ->tag('swag.security.fix', ['ticket' => HtmlMediaFix::class]);

    $services->set(HtmlFileSaverDecorator::class)
        ->decorate(FileSaver::class)
        ->public()
        ->args([service('.inner'), service(ActiveContentTypeValidator::class)])
        ->tag('swag.security.fix', ['ticket' => HtmlMediaFix::class]);

    $services->set(DocumentCspSubscriber::class)
        ->args([param('shopware.security.private_media_csp')])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => HtmlMediaFix::class]);

    $services->set(MediaFileExtensionValidationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(MediaFileExtensionWriteValidator::class)
        ->args([
            service('event_dispatcher'),
            service(Connection::class),
            param('shopware.filesystem.allowed_extensions'),
            param('shopware.filesystem.private_allowed_extensions'),
        ])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => MediaFileExtensionValidationFix::class]);

    $services->set(OrderActionControllerACLPermissionsFix::class)
        ->public()
        ->tag('swag.security.fix', ['ticket' => OrderActionControllerACLPermissionsFix::class]);

    $services->set(SalesChannelProxyPermissionsFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(SalesChannelProxyPermissionsListener::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => SalesChannelProxyPermissionsFix::class]);

    $services->set(OrderActionControllerACLDecorator::class)
        ->decorate(OrderActionController::class, null, 999999)
        ->public()
        ->args([service('.inner')])
        ->call('setContainer', [service('service_container')]);

    $services->set(CustomEntityIdentifierValidationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(CloneWriteProtectedFieldFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(CloneProtectionSubscriber::class)
        ->args([service(DefinitionInstanceRegistry::class)])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => CloneWriteProtectedFieldFix::class]);

    $services->set(WebhookSensitiveDataFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(SensitiveDataWebhookFactoryDecorator::class)
        ->decorate(HookableEventFactory::class)
        ->args([
            service('.inner'),
            service(BusinessEventEncoder::class),
        ])
        ->tag('swag.security.fix', ['ticket' => WebhookSensitiveDataFix::class]);

    $services->set(AvatarMediaAdminEscalationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(ProfileAvatarMediaListener::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => AvatarMediaAdminEscalationFix::class]);

    $services->set(AdminPrivilegedWriteFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(AdminUserWriteValidator::class)
        ->args([service(Connection::class)])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => AdminPrivilegedWriteFix::class]);

    $services->set(AdminIntegrationWriteValidator::class)
        ->args([service(Connection::class)])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => AdminPrivilegedWriteFix::class]);

    $services->set(MediaPathWriteProtectionFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(MediaPathWriteValidator::class)
        ->args([
            service(Connection::class),
            service('request_stack'),
        ])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => MediaPathWriteProtectionFix::class]);

    $services->set(MediaCloneOverwriteSubscriber::class)
        ->args([service(DefinitionInstanceRegistry::class)])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => MediaPathWriteProtectionFix::class]);

    $services->set(ExternalMediaLinkSubscriber::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => MediaPathWriteProtectionFix::class]);

    $services->set(PresignedMediaUploadAclFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(PresignedMediaUploadAclListener::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => PresignedMediaUploadAclFix::class]);

    $services->set(ApiAwareVisibilityFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(AclCriteriaValidatorDecorator::class)
        ->decorate(AclCriteriaValidator::class)
        ->public()
        ->args([
            service('.inner'),
            service(DefinitionInstanceRegistry::class),
        ])
        ->tag('swag.security.fix', ['ticket' => ApiAwareVisibilityFix::class]);

    $services->set(ApiCriteriaValidatorDecorator::class)
        ->decorate(ApiCriteriaValidator::class)
        ->args([
            service('.inner'),
            service(DefinitionInstanceRegistry::class),
        ])
        ->tag('swag.security.fix', ['ticket' => ApiAwareVisibilityFix::class]);

    $services->set(StructEncoderDecorator::class)
        ->decorate(StructEncoder::class)
        ->args([
            service('.inner'),
            service(DefinitionRegistryChain::class),
            service('serializer'),
            service(Connection::class),
        ])
        ->tag('kernel.reset', ['method' => 'reset'])
        ->tag('swag.security.fix', ['ticket' => ApiAwareVisibilityFix::class]);

    $services->set(IntegrationUserDelegationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(IntegrationUserDelegationResolver::class)
        ->decorate(ApiRequestContextResolver::class, null, 999999)
        ->public()
        ->args([
            service('.inner'),
            service(Connection::class),
        ])
        ->tag('swag.security.fix', ['ticket' => IntegrationUserDelegationFix::class]);

    $services->set(DelegatedUserRouteGuard::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => IntegrationUserDelegationFix::class]);

    $services->set(ExtensionApiAuthTokenFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(AppFileContainmentFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(AppAssetDirectoryFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(AppAssetValidationFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(XmlExternalEntityFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(XmlDoctypeGuard::class)
        ->tag('swag.security.fix', ['ticket' => XmlExternalEntityFix::class]);

    $services->set(ExtensionUploadDoctypeListener::class)
        ->args([service(XmlDoctypeGuard::class)])
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => XmlExternalEntityFix::class]);

    $services->set(CustomAppReservedKeysFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(StoreApiUriFix::class)
        ->public()
        ->tag('swag.security.fix');

    $services->set(StoreApiUriDomainFilter::class)
        ->tag('kernel.event_subscriber')
        ->tag('swag.security.fix', ['ticket' => StoreApiUriFix::class]);

    $services->set(McpAuthenticationContextFix::class)
        ->public()
        ->tag('swag.security.fix');
};
