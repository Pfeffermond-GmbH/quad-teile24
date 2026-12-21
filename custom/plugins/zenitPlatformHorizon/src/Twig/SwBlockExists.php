<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Twig;

use Shopware\Core\Framework\Adapter\Twig\TemplateFinderInterface;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class SwBlockExists extends AbstractExtension
{
    public function __construct(
        private readonly TemplateFinderInterface $templateFinder
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('zenSwBlockExists', [$this, 'zenSwBlockExists'], ['needs_environment' => true]),
        ];
    }

    public function zenSwBlockExists(Environment $env, string $blockName, string $template): bool
    {
        try {
            return $env->load($this->templateFinder->find($template))->hasBlock($blockName);
        } catch (LoaderError) {
            return false;
        }
    }
}
