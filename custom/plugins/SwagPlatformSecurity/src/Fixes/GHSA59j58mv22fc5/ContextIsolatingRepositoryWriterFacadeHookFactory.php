<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA59j58mv22fc5;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Api\Sync\SyncService;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Facade\RepositoryWriterFacade;
use Shopware\Core\Framework\DataAbstractionLayer\Facade\RepositoryWriterFacadeHookFactory;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Script\Execution\Hook;
use Shopware\Core\Framework\Script\Execution\Script;

/**
 * Replaces the core factory of the `writer` script service (see {@see TemplateContextChangeFix::buildContainer()}).
 *
 * @internal
 */
#[Package('framework')]
class ContextIsolatingRepositoryWriterFacadeHookFactory extends RepositoryWriterFacadeHookFactory
{
    private readonly AppContextFactoryBuilder $contextFactoryBuilder;

    /**
     * @param object $appContextCreator the core app context creator, passed through to the parent; its class moved within 6.7
     */
    public function __construct(
        private readonly DefinitionInstanceRegistry $registry,
        object $appContextCreator,
        private readonly SyncService $syncService,
        Connection $connection
    ) {
        // @phpstan-ignore argument.type (the creator moved from DataAbstractionLayer\Facade to Script within 6.7, the parent signature decides)
        parent::__construct($registry, $appContextCreator, $syncService);
        $this->contextFactoryBuilder = new AppContextFactoryBuilder($connection);
    }

    public function factory(Hook $hook, Script $script): RepositoryWriterFacade
    {
        return new ContextIsolatingRepositoryWriterFacade(
            $this->registry,
            $this->syncService,
            $this->contextFactoryBuilder->build($hook, $script)
        );
    }
}
