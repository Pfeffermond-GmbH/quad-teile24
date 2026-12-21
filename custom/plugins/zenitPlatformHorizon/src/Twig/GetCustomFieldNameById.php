<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Twig;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class GetCustomFieldNameById extends AbstractExtension
{
    private EntityRepository $customFieldRepository;

    public function __construct(EntityRepository $customFieldRepository) {
        $this->customFieldRepository = $customFieldRepository;
    }

    public function getFunctions(): array {
        return [
            new TwigFunction('zenSearchCustomFieldNames', [$this, 'zenSearchCustomFieldNames']),
        ];
    }

    public function zenSearchCustomFieldNames(array $customFieldIds, Context $context): array {
        if (empty($customFieldIds)) {
            return [];
        }

        $criteria = new Criteria($customFieldIds);
        $customFields = $this->customFieldRepository->search($criteria, $context);

        $customFieldNames = [];
        foreach ($customFields as $customField) {
            $customFieldNames[$customField->getName()] = [
                'name' => $customField->getName(),
                'type' => $customField->getConfig()['customFieldType'] ?? null,
            ];
        }

        return $customFieldNames;
    }
}