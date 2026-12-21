<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use zenit\PlatformHorizon\Service\Helper\ZenShopwareVersionHelperService;

class GetSwVersion extends AbstractExtension
{
    public function __construct(
        private readonly ZenShopwareVersionHelperService $versionHelper
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('zenGetSwVersion', [$this, 'zenGetSwVersion']),
            new TwigFunction('zenSwVersionCompare', [$this, 'zenSwVersionCompare']),
        ];
    }

    public function zenGetSwVersion(): string
    {
        return $this->versionHelper->getVersion();
    }

    public function zenSwVersionCompare(string $version, string $operator): bool
    {
        return $this->versionHelper->compareVersion($version, $operator);
    }
}