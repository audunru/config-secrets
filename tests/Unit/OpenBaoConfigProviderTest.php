<?php

namespace audunru\ConfigSecrets\Tests\Unit;

use audunru\ConfigSecrets\ConfigProviders\OpenBaoConfigProvider;
use audunru\ConfigSecrets\ConfigSecretsServiceProvider;
use audunru\ConfigSecrets\Services\UpdateConfiguration;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use SensitiveParameterValue;

class OpenBaoConfigProviderTest extends TestCase
{
    private const LOGIN_URL = 'http://openbao:8200/v1/auth/approle/login';

    private const READ_URL = 'http://openbao:8200/v1/secret/data/myapp/production';

    protected function setUp(): void
    {
        parent::setUp();

        UpdateConfiguration::flush();
        Http::preventStrayRequests();

        config([
            'database.connections.mysql.password' => 'original-password',
            'config-secrets.providers.openbao' => [
                'provider' => OpenBaoConfigProvider::class,
                'address' => 'http://openbao:8200',
                'role-id' => 'role-123',
                'secret-id' => 'secret-456',
                'path' => 'myapp/production',
                'configuration' => [
                    'database.connections.mysql.password' => 'DB_PASSWORD',
                ],
            ],
            'config-secrets.environments.testing' => [
                'openbao',
            ],
        ]);
    }

    private function fakeSecret(array $secret, string $readUrl = self::READ_URL): void
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['auth' => ['client_token' => 's.token']]),
            $readUrl => Http::response(['data' => ['data' => $secret]]),
        ]);
    }

    public function test_it_overrides_configuration()
    {
        $this->fakeSecret(['DB_PASSWORD' => 'secret-password']);

        ConfigSecretsServiceProvider::updateConfiguration(app());

        $this->assertEquals('secret-password', config('database.connections.mysql.password'));
        Http::assertSent(fn (Request $request) => $request->url() === self::READ_URL);
    }

    public function test_it_overrides_only_if_secret_exists()
    {
        config([
            'app.key' => 'original-key',
            'config-secrets.providers.openbao.configuration' => [
                'database.connections.mysql.password' => 'DB_PASSWORD',
                'app.key' => 'APP_KEY',
            ],
        ]);
        $this->fakeSecret(['DB_PASSWORD' => 'secret-password']);

        ConfigSecretsServiceProvider::updateConfiguration(app());

        $this->assertEquals('secret-password', config('database.connections.mysql.password'));
        $this->assertEquals('original-key', config('app.key'));
    }

    public function test_it_ignores_secret_keys_that_are_not_mapped()
    {
        $this->fakeSecret(['DB_PASSWORD' => 'secret-password', 'OTHER' => 'other-value']);

        ConfigSecretsServiceProvider::updateConfiguration(app());

        $this->assertNull(config('OTHER'));
        $this->assertStringNotContainsString('other-value', json_encode(config()->all()));
    }

    public function test_configuration_overrides_supports_base64()
    {
        $publicKey = "-----BEGIN PUBLIC KEY-----\nabc\n-----END PUBLIC KEY-----";
        config(['config-secrets.providers.openbao.configuration' => ['passport.public_key' => 'PUBLIC_KEY']]);
        $this->fakeSecret(['PUBLIC_KEY' => 'base64:'.base64_encode($publicKey)]);

        ConfigSecretsServiceProvider::updateConfiguration(app());

        $this->assertSame($publicKey, config('passport.public_key'));
    }

    public function test_it_uses_environment_options()
    {
        config(['config-secrets.environments.testing' => ['openbao' => ['path' => 'myapp/staging', 'mount' => 'kv']]]);
        $this->fakeSecret(['DB_PASSWORD' => 'staging-password'], 'http://openbao:8200/v1/kv/data/myapp/staging');

        ConfigSecretsServiceProvider::updateConfiguration(app());

        $this->assertEquals('staging-password', config('database.connections.mysql.password'));
    }

    public function test_values_that_are_not_strings_are_kept()
    {
        config([
            'app.nothing' => 'old',
            'config-secrets.providers.openbao.configuration' => [
                'app.port' => 'PORT',
                'app.debug' => 'DEBUG',
                'app.proxies' => 'PROXIES',
                'app.nothing' => 'NOTHING',
            ],
        ]);
        $this->fakeSecret(['PORT' => 123, 'DEBUG' => false, 'PROXIES' => ['a', 'b'], 'NOTHING' => null]);

        ConfigSecretsServiceProvider::updateConfiguration(app());

        $this->assertSame(123, config('app.port'));
        $this->assertSame(false, config('app.debug'));
        $this->assertSame(['a', 'b'], config('app.proxies'));
        $this->assertNull(config('app.nothing'));
    }

    public function test_missing_options_are_an_error()
    {
        $this->expectException(InvalidArgumentException::class);

        config(['config-secrets.providers.openbao.path' => null]);
        Http::fake();

        try {
            ConfigSecretsServiceProvider::updateConfiguration(app());
        } finally {
            Http::assertNothingSent();
            $this->assertEquals('original-password', config('database.connections.mysql.password'));
        }
    }

    public function test_login_error_keeps_the_original_configuration()
    {
        Http::fake([self::LOGIN_URL => Http::response([], 403)]);

        $this->expectException(RequestException::class);

        try {
            ConfigSecretsServiceProvider::updateConfiguration(app());
        } finally {
            $this->assertEquals('original-password', config('database.connections.mysql.password'));
        }
    }

    public function test_error_keeps_the_original_configuration()
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['auth' => ['client_token' => 's.token']]),
            self::READ_URL => Http::response([], 404),
        ]);

        $this->expectException(RequestException::class);

        try {
            ConfigSecretsServiceProvider::updateConfiguration(app());
        } finally {
            $this->assertEquals('original-password', config('database.connections.mysql.password'));
        }
    }

    public function test_options_are_hidden_in_stack_traces()
    {
        $ignoreArgs = ini_set('zend.exception_ignore_args', '0');
        Http::fake([self::LOGIN_URL => Http::response([], 403)]);

        try {
            ConfigSecretsServiceProvider::updateConfiguration(app());
            $exception = null;
        } catch (RequestException $caught) {
            $exception = $caught;
        } finally {
            ini_set('zend.exception_ignore_args', $ignoreArgs);
        }

        $frame = collect($exception?->getTrace())->firstWhere('class', OpenBaoConfigProvider::class);
        $this->assertNotNull($frame);
        $this->assertInstanceOf(SensitiveParameterValue::class, $frame['args'][0]);
    }
}
