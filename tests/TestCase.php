<?php

namespace Joselfonseca\LighthouseGraphQLPassport\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Joselfonseca\LighthouseGraphQLPassport\Providers\LighthouseGraphQLPassportServiceProvider;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\PassportServiceProvider;
use Laravel\Socialite\SocialiteServiceProvider;
use Nuwave\Lighthouse\LighthouseServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withFactories(__DIR__.'/factories');
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array
     */
    protected function getPackageProviders($app)
    {
        return [
            ServiceProvider::class,
            PassportServiceProvider::class,
            SocialiteServiceProvider::class,
            LighthouseServiceProvider::class,
            \Nuwave\Lighthouse\GlobalId\GlobalIdServiceProvider::class,
            \Nuwave\Lighthouse\OrderBy\OrderByServiceProvider::class,
            \Nuwave\Lighthouse\Pagination\PaginationServiceProvider::class,
            \Nuwave\Lighthouse\SoftDeletes\SoftDeletesServiceProvider::class,
            \Nuwave\Lighthouse\Validation\ValidationServiceProvider::class,
            LighthouseGraphQLPassportServiceProvider::class,
        ];
    }

    /**
     * Define environment setup.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:gG84rusPbDk6AGOjbj5foirqMZm6tdD2fKZrbP0BS+A=');
        $app['config']->set('lighthouse.schema_path', __DIR__.'/schema.graphql');
        $app['config']->set('auth.guards', [
            'web' => [
                'driver' => 'session',
                'provider' => 'users',
            ],
            'api' => [
                'driver' => 'passport',
                'provider' => 'users',
            ],
        ]);
        $app['config']->set('auth.providers', [
            'users' => [
                'driver' => 'eloquent',
                'model' => User::class,
            ],
        ]);
    }

    public function test_assert_true()
    {
        $this->assertTrue(true);
    }

    /**
     * Create a passport client for testing.
     */
    public function createClient()
    {
        $this->artisan('migrate');
        $clientRepository = app(ClientRepository::class);
        
        if (method_exists($clientRepository, 'createPasswordGrantClient')) {
            $reflection = new \ReflectionMethod($clientRepository, 'createPasswordGrantClient');
            $parameters = $reflection->getParameters();
            
            if (count($parameters) >= 3 && $parameters[0]->getName() === 'userId') {
                $client = $clientRepository->createPasswordGrantClient(null, 'test', 'http://localhost');
            } else {
                $client = $clientRepository->createPasswordGrantClient('test', null, true);
            }
        } else {
            throw new \RuntimeException('createPasswordGrantClient method not found');
        }
        
        config()->set('lighthouse-graphql-passport.client_id', $client->id);
        config()->set('lighthouse-graphql-passport.client_secret', $client->secret);
    }

    /**
     * Create a passport client for testing.
     */
    public function createClientPersonal($user)
    {
        $clientRepository = app(ClientRepository::class);
        
        if (method_exists($clientRepository, 'createPersonalAccessGrantClient')) {
            $client = $clientRepository->createPersonalAccessGrantClient('test', null);
        } elseif (method_exists($clientRepository, 'createPersonalAccessClient')) {
            $client = $clientRepository->createPersonalAccessClient($user->id, 'test', 'http://localhost');
        } else {
            throw new \RuntimeException('Personal access client creation method not found');
        }
        
        config()->set('lighthouse-graphql-passport.client_id', $client->id);
        config()->set('lighthouse-graphql-passport.client_secret', $client->secret);
    }

    /**
     * Execute a query as if it was sent as a request to the server.
     *
     * @param  mixed[]  $data
     * @param  mixed[]  $headers
     * @return \Illuminate\Foundation\Testing\TestResponse
     */
    protected function postGraphQL(array $data, array $headers = [])
    {
        return $this->postJson('graphql', $data, $headers);
    }
}
