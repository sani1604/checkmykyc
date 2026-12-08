<?php

namespace Tests\Concerns;

use Illuminate\Contracts\Console\Kernel;
use RuntimeException;

/**
 * RefreshDatabase equivalent that avoids $this->artisan()/PendingCommand —
 * destroying that object crashes the PHP-WASM runtime ("zend_objects_store_del").
 * Migrations run once per process via Kernel::call(); each test then runs
 * inside a rolled-back transaction.
 */
trait RefreshesDatabaseSafely
{
    protected function refreshDatabaseSafely(): void
    {
        // A fresh application (and a fresh :memory: database) is built for
        // every test method, so migrations must run on each setUp.
        $kernel = $this->app->make(Kernel::class);
        $exit = $kernel->call('migrate', ['--force' => true]);
        $kernel->setArtisan(null);

        if ($exit !== 0) {
            throw new RuntimeException('artisan migrate failed with exit code ' . $exit);
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('users')) {
            throw new RuntimeException('migrate ran but users table is missing');
        }

        $this->beginDatabaseTransactionSafely();
    }

    protected function beginDatabaseTransactionSafely(): void
    {
        $database = $this->app->make('db');

        foreach ($this->connectionsToTransactSafely() as $name) {
            $connection = $database->connection($name);
            $dispatcher = $connection->getEventDispatcher();
            $connection->unsetEventDispatcher();
            $connection->beginTransaction();
            $connection->setEventDispatcher($dispatcher);
        }

        $this->beforeApplicationDestroyed(function () use ($database) {
            foreach ($this->connectionsToTransactSafely() as $name) {
                $connection = $database->connection($name);
                $dispatcher = $connection->getEventDispatcher();
                $connection->unsetEventDispatcher();
                $connection->rollBack();
                $connection->setEventDispatcher($dispatcher);
            }
        });
    }

    protected function connectionsToTransactSafely(): array
    {
        return property_exists($this, 'connectionsToTransact') ? $this->connectionsToTransact : [null];
    }
}
