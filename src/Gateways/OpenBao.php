<?php

namespace audunru\ConfigSecrets\Gateways;

use Exception;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use JsonException;
use RuntimeException;
use SensitiveParameter;
use UnexpectedValueException;

class OpenBao
{
    public function __construct(private Factory $http) {}

    /**
     * Log in with AppRole and read one secret from the KV v2 secrets engine of OpenBao or Vault.
     */
    public function getSecrets(
        string $address,
        #[SensitiveParameter] string $roleId,
        #[SensitiveParameter] string $secretId,
        string $mount,
        string $path,
    ): Collection {
        $address = rtrim($address, '/');
        $mount = trim($mount, '/');
        $path = trim($path, '/');

        $this->checkOptions([
            'address' => $address,
            'role-id' => $roleId,
            'secret-id' => $secretId,
            'mount' => $mount,
            'path' => $path,
        ]);

        $token = $this->login($address, $roleId, $secretId);

        return collect($this->read($address, $token, $mount, $path));
    }

    /**
     * Throw if an option is empty, so that the gateway never reads another path.
     */
    private function checkOptions(#[SensitiveParameter] array $options): void
    {
        foreach ($options as $name => $value) {
            if ($value === '') {
                $exception = new InvalidArgumentException(sprintf('OpenBao option "%s" is empty', $name));
                logger()->alert('Invalid OpenBao options', ['exception' => $exception]);
                throw $exception;
            }
        }
    }

    /**
     * Log in with AppRole and return the client token.
     */
    private function login(string $address, #[SensitiveParameter] string $roleId, #[SensitiveParameter] string $secretId): string
    {
        try {
            $token = $this->http
                ->post($address.'/v1/auth/approle/login', ['role_id' => $roleId, 'secret_id' => $secretId])
                ->throw()
                ->json('auth.client_token');
        } catch (Exception $exception) {
            $this->logAndThrow('Error logging in to OpenBao', $this->withoutArguments($exception));
        }

        if (! is_string($token) || $token === '') {
            $this->logAndThrow('Error logging in to OpenBao', new UnexpectedValueException('OpenBao login response has no client token'));
        }

        return $token;
    }

    /**
     * Read the secret and return its key/value pairs.
     */
    private function read(string $address, #[SensitiveParameter] string $token, string $mount, string $path): array
    {
        try {
            $body = $this->http
                ->withHeaders(['X-Vault-Token' => $token])
                ->get($address.'/v1/'.$mount.'/data/'.$path)
                ->throw()
                ->body();
        } catch (Exception $exception) {
            $this->logAndThrow('Error reading secret from OpenBao', $this->withoutArguments($exception));
        }

        try {
            $data = data_get(json_decode($body, true, 512, JSON_THROW_ON_ERROR), 'data.data');

            if (! is_array($data)) {
                throw new UnexpectedValueException('OpenBao response has no data.data object');
            }

            return $data;
        } catch (JsonException $exception) {
            $this->logAndThrow('Error decoding response from OpenBao', new JsonException($exception->getMessage(), $exception->getCode()));
        } catch (UnexpectedValueException $exception) {
            $this->logAndThrow('Error decoding response from OpenBao', $exception);
        }
    }

    /**
     * Log the exception as an alert and throw it.
     */
    private function logAndThrow(string $message, Exception $exception): never
    {
        logger()->alert($message, ['exception' => $exception]);
        throw $exception;
    }

    /**
     * Make a new exception with the same class and message, but with a trace that starts in this
     * gateway and no previous exception. The trace of an HTTP client exception has the request body
     * and headers (the AppRole credentials and the token) as arguments of the HTTP client frames, and
     * its response keeps the request in its transfer stats. The new response has only the status and
     * the body of the error response.
     */
    private function withoutArguments(#[SensitiveParameter] Exception $exception): Exception
    {
        return match (true) {
            $exception instanceof RequestException => new RequestException(new Response(
                new PsrResponse($exception->response->status(), [], $exception->response->body())
            )),
            $exception instanceof ConnectionException => new ConnectionException($exception->getMessage(), $exception->getCode()),
            default => new RuntimeException(get_class($exception).': '.$exception->getMessage(), $exception->getCode()),
        };
    }
}
