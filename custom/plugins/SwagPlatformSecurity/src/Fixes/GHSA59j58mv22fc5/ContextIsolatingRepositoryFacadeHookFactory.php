<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\Acl\AclCriteriaValidator;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Facade\RepositoryFacade;
use Shopware\Core\Framework\DataAbstractionLayer\Facade\RepositoryFacadeHookFactory;
use Shopware\Core\Framework\DataAbstractionLayer\Search\RequestCriteriaBuilder;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Script\Execution\Hook;
use Shopware\Core\Framework\Script\Execution\Script;

/**
 * Replaces the core factory of the `repository` script service (see {@see TemplateContextChangeFix::buildContainer()}).
 *
 * @internal
 */
#[Package('framework')]
class ContextIsolatingRepositoryFacadeHookFactory extends RepositoryFacadeHookFactory
{
    private readonly AppContextFactoryBuilder $contextFactoryBuilder;

    /**
     * @param object $appContextCreator the core app context creator, passed through to the parent; its class moved within 6.7
     */
    public function __construct(
        private readonly DefinitionInstanceRegistry $registry,
        object $appContextCreator,
        private readonly RequestCriteriaBuilder $criteriaBuilder,
        private readonly AclCriteriaValidator $criteriaValidator,
        Connection $connection
    ) {
        // @phpstan-ignore argument.type (the creator moved from DataAbstractionLayer\Facade to Script within 6.7, the parent signature decides)
        parent::__construct($registry, $appContextCreator, $criteriaBuilder, $criteriaValidator);
        $this->contextFactoryBuilder = new AppContextFactoryBuilder($connection);
    }

    public function factory(Hook $hook, Script $script): RepositoryFacade
    {
        return new ContextIsolatingRepositoryFacade(
            $this->registry,
            $this->criteriaBuilder,
            $this->criteriaValidator,
            $this->contextFactoryBuilder->build($hook, $script)
        );
    }
}
