<?php

namespace DevKandil\NotiFire\Tests;

use DevKandil\NotiFire\FcmServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function getPackageProviders($app): array
    {
        return [
            FcmServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        // The tests fake the FCM API and the Google access token, so no real Firebase project is needed
        $app['config']->set('fcm.project_id', env('FIREBASE_PROJECT_ID', 'test-project-id'));
        $app['config']->set('fcm.credentials_path', storage_path('firebase.json'));
        $app['config']->set('fcm.logging_enabled', true);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}