<?php

namespace audunru\ConfigSecrets\Tests\Unit;

use audunru\ConfigSecrets\Gateways\OpenBao;
use audunru\ConfigSecrets\Services\UpdateConfiguration;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use JsonException;
use Mockery;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use UnexpectedValueException;

class OpenBaoTest extends TestCase
{
    private const LOGIN_URL = 'http://openbao:8200/v1/auth/approle/login';

    private const READ_URL = 'http://openbao:8200/v1/secret/data/myapp/production';

    protected function setUp(): void
    {
        parent::setUp();

        UpdateConfiguration::flush();
        Http::preventStrayRequests();
    }

    private function fakeLogin(): array
    {
        return [self::LOGIN_URL => Http::response(['auth' => ['client_token' => 's.token']])];
    }

    private function getSecrets(
        string $address = 'http://openbao:8200',
        string $roleId = 'role-123',
        string $secretId = 'secret-456',
        string $mount = 'secret',
        string $path = 'myapp/production',
    ) {
        return app(OpenBao::class)->getSecrets($address, $roleId, $secretId, $mount, $path);
    }

    private function assertAlert(string $message, string $exceptionClass): void
    {
        Log::shouldHaveReceived('alert')
            ->once()
            ->with($message, Mockery::on(
                fn ($context) => ($context['exception'] ?? null) instanceof $exceptionClass
            ));
    }

    public function test_it_logs_in_and_reads_the_secret()
    {
        Http::fake($this->fakeLogin() + [
            self::READ_URL => Http::response(['data' => ['data' => ['DB_PASSWORD' => 'secret-password']]]),
        ]);

        $secrets = $this->getSecrets();

        $this->assertSame(['DB_PASSWORD' => 'secret-password'], $secrets->toArray());
        Http::assertSentCount(2);
        Http::assertSentInOrder([
            fn (Request $request) => $request->method() === 'POST'
                && $request->url() === self::LOGIN_URL
                && $request->data() === ['role_id' => 'role-123', 'secret_id' => 'secret-456']
                && ! $request->hasHeader('X-Vault-Token'),
            fn (Request $request) => $request->method() === 'GET'
                && $request->url() === self::READ_URL
                && $request->hasHeader('X-Vault-Token', 's.token'),
        ]);
    }

    public function test_it_trims_slashes()
    {
        Http::fake($this->fakeLogin() + [
            self::READ_URL => Http::response(['data' => ['data' => ['DB_PASSWORD' => 'secret-password']]]),
        ]);

        $this->getSecrets(address: 'http://openbao:8200/', mount: '/secret/', path: '/myapp/production/');

        Http::assertSentInOrder([
            fn (Request $request) => $request->url() === self::LOGIN_URL,
            fn (Request $request) => $request->url() === self::READ_URL,
        ]);
    }

    public static function emptyOptions(): array
    {
        return [
            'address' => ['', 'role-123', 'secret-456', 'secret', 'myapp/production'],
            'role ID' => ['http://openbao:8200', '', 'secret-456', 'secret', 'myapp/production'],
            'secret ID' => ['http://openbao:8200', 'role-123', '', 'secret', 'myapp/production'],
            'mount' => ['http://openbao:8200', 'role-123', 'secret-456', '', 'myapp/production'],
            'mount of only a slash' => ['http://openbao:8200', 'role-123', 'secret-456', '/', 'myapp/production'],
            'path' => ['http://openbao:8200', 'role-123', 'secret-456', 'secret', ''],
            'path of only a slash' => ['http://openbao:8200', 'role-123', 'secret-456', 'secret', '/'],
        ];
    }

    #[DataProvider('emptyOptions')]
    public function test_empty_option_is_an_error(string $address, string $roleId, string $secretId, string $mount, string $path)
    {
        $this->expectException(InvalidArgumentException::class);

        Log::spy();
        Http::fake();

        try {
            $this->getSecrets($address, $roleId, $secretId, $mount, $path);
        } finally {
            $this->assertAlert('Invalid OpenBao options', InvalidArgumentException::class);
            Http::assertNothingSent();
        }
    }

    public function test_login_error_is_rethrown()
    {
        $this->expectException(RequestException::class);

        Log::spy();
        Http::fake([self::LOGIN_URL => Http::response(['errors' => ['permission denied']], 403)]);

        try {
            $this->getSecrets();
        } finally {
            $this->assertAlert('Error logging in to OpenBao', RequestException::class);
            Http::assertSentCount(1);
        }
    }

    public function test_login_without_token_is_an_error()
    {
        $this->expectException(UnexpectedValueException::class);

        Log::spy();
        Http::fake([self::LOGIN_URL => Http::response(['auth' => null])]);

        try {
            $this->getSecrets();
        } finally {
            $this->assertAlert('Error logging in to OpenBao', UnexpectedValueException::class);
            Http::assertSentCount(1);
        }
    }

    public function test_missing_path_is_rethrown()
    {
        $this->expectException(RequestException::class);

        Log::spy();
        Http::fake($this->fakeLogin() + [self::READ_URL => Http::response(['errors' => []], 404)]);

        try {
            $this->getSecrets();
        } finally {
            $this->assertAlert('Error reading secret from OpenBao', RequestException::class);
        }
    }

    public function test_network_error_is_rethrown()
    {
        $this->expectException(ConnectionException::class);

        Log::spy();
        Http::fake([self::LOGIN_URL => Http::failedConnection()]);

        try {
            $this->getSecrets();
        } finally {
            $this->assertAlert('Error logging in to OpenBao', ConnectionException::class);
        }
    }

    public function test_body_that_is_not_json_is_an_error()
    {
        $this->expectException(JsonException::class);

        Log::spy();
        Http::fake($this->fakeLogin() + [self::READ_URL => Http::response('not json')]);

        try {
            $this->getSecrets();
        } finally {
            $this->assertAlert('Error decoding response from OpenBao', JsonException::class);
        }
    }

    public function test_response_without_data_is_an_error()
    {
        $this->expectException(UnexpectedValueException::class);

        Log::spy();
        Http::fake($this->fakeLogin() + [self::READ_URL => Http::response(['data' => ['foo' => 'bar']])]);

        try {
            $this->getSecrets();
        } finally {
            $this->assertAlert('Error decoding response from OpenBao', UnexpectedValueException::class);
        }
    }

    public static function httpErrors(): array
    {
        return [
            'login connection error' => ['login', 'connection', 'secret-456'],
            'login 403' => ['login', 403, 'secret-456'],
            'read connection error' => ['read', 'connection', 's.token'],
            'read 404' => ['read', 404, 's.token'],
        ];
    }

    #[DataProvider('httpErrors')]
    public function test_credentials_are_not_in_stack_traces(string $request, int|string $error, string $credential)
    {
        $failure = $error === 'connection' ? Http::failedConnection() : Http::response([], $error);
        $responses = $request === 'login'
            ? [self::LOGIN_URL => $failure]
            : $this->fakeLogin() + [self::READ_URL => $failure];

        $ignoreArgs = ini_set('zend.exception_ignore_args', '0');
        Log::spy();
        Http::fake($responses);
        $exception = null;

        try {
            $this->getSecrets();
        } catch (Exception $caught) {
            $exception = $caught;
        } finally {
            ini_set('zend.exception_ignore_args', $ignoreArgs);
        }

        $this->assertNotNull($exception);
        Log::shouldHaveReceived('alert')->once()->with(Mockery::any(), ['exception' => $exception]);

        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            $strings = [];
            $frames = array_filter(
                $current->getTrace(),
                fn (array $frame) => ! str_starts_with($frame['class'] ?? '', 'audunru\\ConfigSecrets\\Tests\\')
                    && ! str_starts_with($frame['class'] ?? '', 'PHPUnit\\'),
            );
            $args = array_map(fn (array $frame) => $frame['args'] ?? [], $frames);
            array_walk_recursive($args, function ($value) use (&$strings) {
                if (is_string($value)) {
                    $strings[] = $value;
                }
            });
            $this->assertNotContains($credential, $strings);
        }
    }
}
