<?php

namespace KayStrobach\Migrations;

use Doctrine\Common\EventManager;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\EventDispatcher;
use KayStrobach\Migrations\EventListener\PrintMigrationVersionListener;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Log\LogManager;

/**
 * Implements the doctrine/migration DependencyFactory for TYPO3 specific purposes
 * - Gets the DBAL connection from the ConnectionPool
 * - Uses the Typo3ConfigurationLoader as our implementation for the ConfigurationLoader
 */
class Typo3DependencyFactory extends DependencyFactory
{
    public static function create(
        LogManager $logManager,
        ConnectionPool $connectionPool,
        Typo3ConfigurationLoader $configurationLoader
    ): DependencyFactory {
        $connection = $connectionPool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
        $connectionLoader = new ExistingConnection($connection);

        $dependencyFactory = DependencyFactory::fromConnection(
            $configurationLoader,
            $connectionLoader,
            $logManager->getLogger()
        );

        $listener = new PrintMigrationVersionListener($dependencyFactory);
        if (method_exists($connection, 'getEventManager')) {
            // doctrine/dbal 3: doctrine/migrations dispatches its events through the connection event manager
            $connection->getEventManager()->addEventSubscriber($listener);
        } else {
            // doctrine/dbal 4 removed the connection event manager. doctrine/migrations then falls back to
            // a private event manager that can't be reached from outside, so the migrations event dispatcher
            // is defined here with an event manager carrying our subscriber.
            // @todo EventDispatcher is marked @internal in doctrine/migrations. Switch to a public API once
            //       one exists, and drop the doctrine/dbal 3 branch together with TYPO3 v12 support.
            $eventManager = new EventManager();
            $eventManager->addEventSubscriber($listener);
            $dependencyFactory->setDefinition(
                EventDispatcher::class,
                static fn (DependencyFactory $dependencyFactory): EventDispatcher => new EventDispatcher(
                    $dependencyFactory->getConnection(),
                    $eventManager
                )
            );
        }

        return $dependencyFactory;
    }
}
