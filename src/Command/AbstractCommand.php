<?php

namespace DatabaseCopy\Command;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * AbstractCommand
 */
abstract class AbstractCommand extends Command
{
    use ConfigTrait;

    protected function validateSchema(array $config, bool $required = true): ?bool
    {
        $result = null;

        if (($db = $this->getOptionalConfig('dbname', $config)) !== null) {
            $_config = $config;
            unset($_config['dbname']);

            $conn = DriverManager::getConnection($_config);
            $sm = $conn->createSchemaManager();

            try {
                $schemas = $sm->listDatabases();
                $result = in_array($db, $schemas, true);

                if ($required && !$result) {
                    throw new \Exception('Database schema ' . $db . " doesn't exist.");
                }
            } catch (Exception $e) {
                $result = true;
            }
        }

        return $result;
    }

    protected function truncateTable(Connection $conn, $table): void
    {
        $sql = $conn->getDatabasePlatform()->getTruncateTableSQL($table->getName());
        $conn->executeStatement($sql);
    }

    /**
     * Get existing tables by name
     */
    protected function getTables(AbstractSchemaManager $sm): array
    {
        return array_map(static function ($table) {
            return $table->getName();
        }, $sm->listTables());
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->output = $output;
        $this->loadConfig($input);

        $this->sc = DriverManager::getConnection($this->getConfig('source'));
        $this->tc = DriverManager::getConnection($this->getConfig('target'));

        if ($this->sc->getDatabasePlatform()->getName() === 'mysql') {
            $this->sc->executeStatement('SET NAMES utf8');
        }
        if ($this->tc->getDatabasePlatform()->getName() === 'mysql') {
            $this->tc->executeStatement('SET NAMES utf8');
        }

        return 0;
    }
}
