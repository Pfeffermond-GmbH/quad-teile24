<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAp2rr2xvwf4qh;

use Shopware\Core\Framework\Adapter\AdapterException;
use Shopware\Core\Framework\DataAbstractionLayer\FieldVisibility;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Struct\Struct;
use Swag\Security\Fixes\GHSA59j58mv22fc5\TemplateContextChangeException;
use Swag\Security\Fixes\GHSA59j58mv22fc5\TemplateContextGuard;
use Symfony\Component\String\AbstractString;
use Twig\Environment;
use Twig\Extension\CoreExtension;
use Twig\Extension\SandboxExtension;
use Twig\Sandbox\SecurityError;
use Twig\Source;
use Twig\Template;

/**
 * Runs outside the core shortcut's catch-all fallback, including for nested calls.
 *
 * @internal
 */
#[Package('framework')]
final class TwigObjectMethodGuard
{
    private const METHOD_RESTRICTIONS = [
        \Closure::class => ['fromCallable', 'bind', 'bindTo', 'call'],
        \ArrayIterator::class => ['uasort', 'uksort'],
        \ArrayObject::class => ['uasort', 'uksort'],
        AbstractString::class => ['replaceMatches'],
    ];

    /**
     * @var array<class-string, array<string, string>>
     */
    private static array $deniedMethodsByClass = [];

    /**
     * @param array<array-key, mixed> $arguments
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
        $readingRestrictedData = false;
        try {
            if ($object instanceof Struct) {
                FieldVisibility::$isInTwigRenderingContext = true;
            }

            if ($sandboxed && $item instanceof \Stringable) {
                $env->getExtension(SandboxExtension::class)->ensureToStringAllowed($item, $lineno, $source);
            }

            if (!$sandboxed && $type === Template::ARRAY_CALL
                && (str_starts_with((string) $item, '__') || strtolower((string) $item) === 'unserialize'
                    || $object instanceof \ArrayIterator || $object instanceof \ArrayObject)
            ) {
                return self::getTwigAttribute($env, $source, $object, $item, $arguments, $type, $isDefinedTest, $ignoreStrictCheck, $sandboxed, $lineno);
            }

            if (\is_object($object)) {
                if (TwigObjectMethodFix::$guardContextMethods) {
                    TemplateContextGuard::assertCallAllowed($object, (string) $item, $type);
                }
                $denied = self::$deniedMethodsByClass[$object::class] ??= self::deniedMethods($object);
                $method = $denied[strtolower((string) $item)] ?? (str_starts_with((string) $item, '__') ? strtolower((string) $item) : null);

                if ($method !== null) {
                    if ($type !== Template::METHOD_CALL
                        && (!$object instanceof Struct || (!method_exists($object, (string) $item) && !method_exists($object, 'get' . $item) && !method_exists($object, 'is' . $item)))
                    ) {
                        if ($object instanceof \ArrayAccess) {
                            $arrayItem = \is_bool($item) || \is_float($item) ? (int) $item : $item;
                            if ($arrayItem instanceof \Stringable && ($object instanceof \ArrayObject || $object instanceof \ArrayIterator)) {
                                $arrayItem = (string) $arrayItem;
                            }
                            if ($sandboxed && (!\defined(CoreExtension::class . '::ARRAY_LIKE_CLASSES') || !\in_array($object::class, CoreExtension::ARRAY_LIKE_CLASSES, true))) {
                                $env->getExtension(SandboxExtension::class)->checkPropertyAllowed($object, $arrayItem, $lineno, $source);
                            }
                            $readingRestrictedData = true;
                            if ($object->offsetExists($arrayItem)) {
                                return $isDefinedTest ? true : $object->offsetGet($arrayItem);
                            }
                            $readingRestrictedData = false;
                        }
                        if (\array_key_exists((string) $item, get_object_vars($object))) {
                            if ($sandboxed) {
                                $env->getExtension(SandboxExtension::class)->checkPropertyAllowed($object, (string) $item, $lineno, $source);
                            }

                            /** @phpstan-ignore property.dynamicName */
                            return $isDefinedTest ? true : $object->$item;
                        }
                    }

                    if ($type !== Template::METHOD_CALL && $arguments === [] && !method_exists($object, (string) $item) && !method_exists($object, '__call')
                        && (!$object instanceof Struct || (!method_exists($object, 'get' . $item) && !method_exists($object, 'is' . $item)))
                    ) {
                        return self::getTwigAttribute($env, $source, $object, $item, $arguments, $type, $isDefinedTest, $ignoreStrictCheck, $sandboxed, $lineno);
                    }

                    if ($type === Template::METHOD_CALL || !$object instanceof Struct
                        || (!method_exists($object, 'get' . $item) && !method_exists($object, 'is' . $item))
                    ) {
                        throw TemplateContextChangeException::twigMethodCallNotAllowed($object::class, $method);
                    }
                    $readingRestrictedData = true;
                }
            }

            if ($object instanceof Struct) {
                if ($type === Template::METHOD_CALL) {
                    /** @phpstan-ignore method.dynamicName */
                    return $object->$item(...$arguments);
                }

                foreach (['get' . $item, 'is' . $item, (string) $item] as $getter) {
                    if (method_exists($object, $getter)) {
                        /** @phpstan-ignore method.dynamicName */
                        return $object->$getter();
                    }
                }
            }

            return self::getTwigAttribute($env, $source, $object, $item, $arguments, $type, $isDefinedTest, $ignoreStrictCheck, $sandboxed, $lineno);
        } catch (AdapterException|TemplateContextChangeException|SecurityError $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            if ($readingRestrictedData) {
                throw $exception;
            }

            return self::getTwigAttribute($env, $source, $object, $item, $arguments, $type, $isDefinedTest, $ignoreStrictCheck, $sandboxed, $lineno);
        } finally {
            FieldVisibility::$isInTwigRenderingContext = false;
        }
    }

    /**
     * @return array<string, string>
     */
    private static function deniedMethods(object $object): array
    {
        $denied = ['__construct' => '__construct', 'unserialize' => 'unserialize'];
        foreach (get_class_methods($object) as $method) {
            if (str_starts_with($method, '__')) {
                $denied[strtolower($method)] = $method;
            }
        }
        foreach (self::METHOD_RESTRICTIONS as $class => $methods) {
            if ($object instanceof $class) {
                foreach ($methods as $method) {
                    $denied[strtolower($method)] = $method;
                }
            }
        }

        return $denied;
    }

    /**
     * @param array<array-key, mixed> $arguments
     */
    private static function getTwigAttribute(Environment $env, Source $source, mixed $object, mixed $item, array $arguments, string $type, bool $isDefinedTest, bool $ignoreStrictCheck, bool $sandboxed, int $lineno): mixed
    {
        return CoreExtension::getAttribute($env, $source, $object, $item, $arguments, $type, $isDefinedTest, $ignoreStrictCheck, $sandboxed, $lineno);
    }
}
