<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Shopware\Core\Framework\Log\Package;
use Twig\Environment;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\NodeVisitor\NodeVisitorInterface;

/**
 * Switches the environment to the {@see GuardCompiler} when a template is parsed, before it is compiled.
 *
 * @internal
 */
#[Package('framework')]
final class TemplateContextGuardNodeVisitor implements NodeVisitorInterface
{
    /**
     * @param class-string $guardClass
     */
    public function __construct(private readonly string $guardClass = TemplateContextGuard::class)
    {
    }

    public function enterNode(Node $node, Environment $env): Node
    {
        if ($node instanceof ModuleNode) {
            $this->useGuardCompiler($env);
        }

        return $node;
    }

    public function leaveNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    public function getPriority(): int
    {
        // The object-method guard also preserves the context guard and must win when both fixes are active.
        return $this->guardClass === TemplateContextGuard::class ? 0 : 10;
    }

    private function useGuardCompiler(Environment $env): void
    {
        $compiler = new GuardCompiler($env, $this->guardClass);
        $env->setCompiler($compiler);

        // Before 6.7.10 the core environment compiles with a compiler of its own, which setCompiler() does not reach.
        $class = new \ReflectionClass($env);
        while ($class !== false && $class->getName() !== Environment::class) {
            if ($class->hasProperty('compiler') && $class->getProperty('compiler')->class === $class->getName()) {
                $class->getProperty('compiler')->setValue($env, $compiler);
            }
            $class = $class->getParentClass();
        }
    }
}
