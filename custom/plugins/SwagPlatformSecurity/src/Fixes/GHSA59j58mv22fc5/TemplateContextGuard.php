<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Shopware\Core\Framework\Adapter\Twig\SwTwigFunction;
use Shopware\Core\Framework\Api\Context\ContextSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Struct\Struct;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;
use Twig\Source;
use Twig\Template;

/**
 * Runtime side of the fix: compiled templates call {@see getAttribute()} instead of the core attribute shortcut
 * (see {@see GuardCompiler}). A denied call throws before the shortcut runs, so its catch-all fallback
 * cannot execute the method either.
 *
 * @internal
 */
#[Package('framework')]
final class TemplateContextGuard
{
    /**
     * Methods that change a request context or run a callback with changed state, next to set/add/remove/lock methods.
     */
    private const DENIED_CONTEXT_METHODS = ['scope', 'state', 'live', 'withPermissions', 'enableInheritance', 'disableInheritance', 'assign', 'assignRecursive'];

    /**
     * Add methods a template may still call on a context: extensions only carry data for templates and PHP checks their type.
     */
    private const ALLOWED_CONTEXT_METHODS = ['addExtension', 'addArrayExtension', 'addExtensions'];

    /**
     * Request methods that rebuild the request or change process-wide state, next to set methods.
     */
    private const DENIED_REQUEST_METHODS = ['initialize', 'createFromGlobals', 'create', 'duplicate', 'overrideGlobals', 'enableHttpMethodParameterOverride'];

    /**
     * Denied methods by class, keyed by lower-case name as PHP resolves them; empty for unrestricted classes.
     *
     * @var array<class-string, array<string, string>>
     */
    private static array $deniedMethodsByClass = [];

    /**
     * Same signature as the core shortcut, the compiled templates pass the arguments positionally.
     *
     * @param list<mixed> $arguments
     */
    public static function getAttribute(
        Environment $env,
        Source $source,
        mixed $object,
        mixed $item,
        array $arguments = [],
        string $type = Template::ANY_CALL,
        bool $isDefinedTest = false,
        bool $ignoreStrictCheck = false,
        bool $sandboxed = false,
        int $lineno = -1
    ): mixed {
        if (\is_object($object)) {
            self::assertCallAllowed($object, (string) $item, $type);
        }

        return SwTwigFunction::getAttribute($env, $source, $object, $item, $arguments, $type, $isDefinedTest, $ignoreStrictCheck, $sandboxed, $lineno);
    }

    public static function assertCallAllowed(object $object, string $item, string $type): void
    {
        $deniedMethods = self::$deniedMethodsByClass[$object::class] ??= self::deniedMethods($object);
        $method = $deniedMethods[strtolower($item)] ?? null;
        if ($method === null) {
            return;
        }

        if ($type !== Template::METHOD_CALL) {
            // Mirrors the lookup order of the attribute access: Structs prefer get/is accessors, other objects public properties.
            if ($object instanceof Struct) {
                if (method_exists($object, 'get' . $item) || method_exists($object, 'is' . $item)) {
                    return;
                }
            } elseif (\array_key_exists($item, get_object_vars($object))) {
                return;
            }
        }

        throw TemplateContextChangeException::twigMethodCallNotAllowed($object::class, $method);
    }

    /**
     * @return array<string, string>
     */
    private static function deniedMethods(object $object): array
    {
        $allowed = [];
        if ($object instanceof Context || $object instanceof SalesChannelContext || $object instanceof ContextSource) {
            $pattern = '/^(set|add|remove|lock)[A-Z]/';
            $named = self::DENIED_CONTEXT_METHODS;
            $allowed = self::ALLOWED_CONTEXT_METHODS;
        } elseif ($object instanceof Request) {
            $pattern = '/^set[A-Z]/';
            $named = self::DENIED_REQUEST_METHODS;
        } else {
            return [];
        }

        $deniedMethods = [];
        foreach (get_class_methods($object) as $method) {
            if (\in_array($method, $allowed, true)) {
                continue;
            }

            if (preg_match($pattern, $method) === 1 || \in_array($method, $named, true)) {
                $deniedMethods[strtolower($method)] = $method;
            }
        }

        return $deniedMethods;
    }
}
