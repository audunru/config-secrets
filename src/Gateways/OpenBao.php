<?php

namespace audunru\ConfigSecrets\Gateways;

use Exception;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use JsonException;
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

            if (! is_string($token) || $token === '') {
                throw new UnexpectedValueException('OpenBao login response has no client token');
            }

            return $token;
        } catch (Exception $exception) {
            logger()->alert('Error logging in to OpenBao', ['exception' => $exception]);
            throw $exception;
        }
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
            logger()->alert('Error reading secret from OpenBao', ['exception' => $exception]);
            throw $exception;
        }

        try {
            $data = data_get(json_decode($body, true, 512, JSON_THROW_ON_ERROR), 'data.data');

            if (! is_array($data)) {
                throw new UnexpectedValueException('OpenBao response has no data.data object');
            }

            return $data;
        } catch (JsonException|UnexpectedValueException $exception) {
            logger()->alert('Error decoding response from OpenBao', ['exception' => $exception]);
            throw $exception;
        }
    }
}
