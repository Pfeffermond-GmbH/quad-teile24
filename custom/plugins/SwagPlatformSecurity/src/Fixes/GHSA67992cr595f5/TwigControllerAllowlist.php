<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA67992cr595f5;

use Shopware\Core\Framework\Log\Package;
use Symfony\Component\HttpKernel\Controller\ControllerReference;

/**
 * Controllers a template may render, and the request attributes a template must not choose.
 *
 * @internal
 */
#[Package('framework')]
class TwigControllerAllowlist
{
    /**
     * Set on a fragment sub-request after the allowlist accepted the action.
     * Route scope validation skips that request, because the template cannot choose the action or its route attributes.
     * Same value as core's `PlatformRequest::ATTRIBUTE_TWIG_ALLOWED_CONTROLLER`.
     */
    public const ATTRIBUTE_TWIG_ALLOWED_CONTROLLER = 'sw-twig-allowed-controller';

    /**
     * Request attributes that grant route identity, access, or the request context.
     * A template must not be able to set them on a sub-request.
     * An ordinary argument named "context" is not one of these attributes.
     *
     * Literal values instead of the `PlatformRequest` and `SalesChannelRequest` constants, because several of them
     * do not exist on every supported Shopware version. Removing an attribute that a version never sets is harmless.
     *
     * @var list<string>
     */
    public const PRIVILEGED_ATTRIBUTES = [
        '_controller',
        '_route',
        '_check_controller_is_allowed',
        'auth_required',
        '_routeScope',
        '_acl',
        '_captcha',
        '_entity',
        'sw-criteria',
        '_loginRequired',
        '_loginRequiredAllowGuest',
        '_contextTokenRequired',
        'allow_maintenance',
        '_allowOrderRestoration',
        '_openapi',
        self::ATTRIBUTE_TWIG_ALLOWED_CONTROLLER,
        'sw-sales-channel-id',
        'sw-imitating-user-id',
        'sw-context',
        'sw-effective-context',
        'sw-sales-channel-context',
        'sw-effective-sales-channel-context',
        'sw-effective-cart',
        'oauth_access_token_id',
        'oauth_client_id',
        'oauth_user_id',
        'oauth_scopes',
        'oauth_pre_authenticated',
        '_is_sales_channel',
        'sw-maintenance',
        'sw-maintenance-ip-allowlist',
        'sw-maintenance-ip-whitelist',
        'sw-domain-id',
        'sw-snippet-set-id',
        'sw-currency-id',
        'sw-storefront-url',
        'theme-id',
        'theme-name',
        'theme-base-name',
        '_templateScopes',
    ];

    /**
     * @var array<string, true>
     */
    private readonly array $allowedControllers;

    /**
     * @param list<string> $allowedControllers
     */
    public function __construct(array $allowedControllers)
    {
        $normalized = [];
        foreach ($allowedControllers as $controller) {
            $normalized[$this->normalize($controller)] = true;
        }

        $this->allowedControllers = $normalized;
    }

    public function allows(string $controller): bool
    {
        return isset($this->allowedControllers[$this->normalize($controller)]);
    }

    public function normalize(string $controller): string
    {
        return ltrim($controller, '\\');
    }

    /**
     * Builds a new reference for an allowed action, without privileged attributes.
     *
     * Every reference a template hands to a render function passes through here again,
     * because a template can re-initialize an existing reference.
     *
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $query
     */
    public function reference(string $controller, array $attributes = [], array $query = []): ControllerReference
    {
        $controller = $this->normalize($controller);

        if (!$this->allows($controller)) {
            throw TwigControllerException::controllerNotAllowed($controller);
        }

        foreach (self::PRIVILEGED_ATTRIBUTES as $attribute) {
            unset($attributes[$attribute]);
        }

        $attributes['_check_controller_is_allowed'] = true;

        return new ControllerReference($controller, $attributes, $query);
    }
}
