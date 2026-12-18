<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Shopware\Core\Framework\Log\Package;
use Twig\Compiler;
use Twig\Environment;

/**
 * Compiles templates with the guard in place of the core attribute call.
 *
 * The replacement runs on the whole compiled template, like the rewrite of the core environment, so it covers every
 * node that emits the call, the object destructuring of Twig 3.23+ among them. The core rewrite then finds nothing left.
 *
 * @internal
 */
#[Package('framework')]
final class GuardCompiler extends Compiler
{
    /**
     * @param class-string $guardClass
     */
    public function __construct(Environment $env, private readonly string $guardClass = TemplateContextGuard::class)
    {
        parent::__construct($env);
    }

    public function getSource(): string
    {
        return str_replace(
            'CoreExtension::getAttribute(',
            '\\' . $this->guardClass . '::getAttribute(',
            parent::getSource()
        );
    }
}
