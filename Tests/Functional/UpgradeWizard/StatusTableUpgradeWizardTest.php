<?php

declare(strict_types=1);

namespace KayStrobach\Migrations\Tests\Functional\UpgradeWizard;

use KayStrobach\Migrations\Typo3ConfigurationLoader;
use KayStrobach\Migrations\UpgradeWizard\StatusTableUpgradeWizard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

#[CoversClass(StatusTableUpgradeWizard::class)]
class StatusTableUpgradeWizardTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'install',
    ];

    protected array $testExtensionsToLoad = [
        'kaystrobach/migrations',
        'typo3conf/ext/migrations/Tests/Functional/Command/Fixtures/test_migrations',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // The upgrade commands require an authenticated backend user, as on the TYPO3 CLI
        Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);

        // doctrine/migrations 2.x stored the plain version number instead of the class name
        $this->get(ConnectionPool::class)
            ->getConnectionForTable(Typo3ConfigurationLoader::MIGRATION_TABLE_NAME)
            ->insert(Typo3ConfigurationLoader::MIGRATION_TABLE_NAME, ['version' => '20230804102700']);
    }

    #[Test]
    public function upgradeWizardIsListed(): void
    {
        $commandTester = $this->executeCommand('upgrade:list', ['--all' => true]);

        self::assertStringContainsString('migration_statustable', $commandTester->getDisplay());
    }

    #[Test]
    public function upgradeWizardReplacesLegacyVersionNumbersWithClassNames(): void
    {
        $this->executeCommand('upgrade:run', ['wizardName' => 'migration_statustable']);

        $versions = $this->get(ConnectionPool::class)
            ->getConnectionForTable(Typo3ConfigurationLoader::MIGRATION_TABLE_NAME)
            ->select(['version'], Typo3ConfigurationLoader::MIGRATION_TABLE_NAME)
            ->fetchFirstColumn();

        self::assertSame([\KayStrobach\Migrations\TestFixtures\Migrations\Mysql\Version20230804102700::class], $versions);
    }

    /**
     * @param array<string, mixed> $input
     */
    private function executeCommand(string $identifier, array $input): CommandTester
    {
        $command = $this->get(CommandRegistry::class)->getCommandByIdentifier($identifier);
        $commandTester = new CommandTester($command);
        $commandTester->execute($input, ['interactive' => false]);
        $commandTester->assertCommandIsSuccessful();

        return $commandTester;
    }
}
