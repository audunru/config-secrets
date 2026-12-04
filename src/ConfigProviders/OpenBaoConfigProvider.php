<?php

namespace audunru\ConfigSecrets\ConfigProviders;

use audunru\ConfigSecrets\Contracts\ConfigProvider;
use audunru\ConfigSecrets\Gateways\OpenBao;
use Illuminate\Support\Arr;
use SensitiveParameter;

class OpenBaoConfigProvider implements ConfigProvider
{
    public function __construct(private OpenBao $openBao) {}

    public function getConfiguration(#[SensitiveParameter] array $options): array
    {
        $secrets = $this->openBao->getSecrets(
            (string) Arr::get($options, 'address'),
            (string) Arr::get($options, 'role-id'),
            (string) Arr::get($options, 'secret-id'),
            (string) (Arr::get($options, 'mount') ?: 'secret'),
            (string) Arr::get($options, 'path'),
        )->all();
        $config = Arr::get($options, 'configuration', []);
        $configWithSecrets = array_filter($config, fn (string $secretKey) => array_key_exists($secretKey, $secrets));

        return array_map(fn (string $secretKey) => $this->getDecodedValue($secrets[$secretKey]), $configWithSecrets);
    }

    /**
     * Decode the value if it is a string prefixed with base64:
     */
    private function getDecodedValue(mixed $value): mixed
    {
        if (is_string($value) && str_starts_with($value, 'base64:')) {
            return base64_decode(substr($value, 7));
        }

        return $value;
    }
}
