<?php

namespace JerseyMike\ImsbLink\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use JerseyMike\ImsbLink\ImsbServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [ImsbServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
        $app['config']->set('imsb.disk', 'local');
        $app['config']->set('imsb.exportables', [
            'customers' => Stubs\Customer::class,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('company')->nullable();
            $table->string('street1');
            $table->string('street2')->nullable();
            $table->string('city');
            $table->string('state', 2);
            $table->string('postal_code', 10);
            $table->string('imb_barcode')->nullable();
            $table->string('imb_tray_id')->nullable();
            $table->string('imb_presort_date')->nullable();
            $table->timestamps();
        });
    }
}
