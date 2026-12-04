# Configuration secrets for Laravel

[![Build Status](https://github.com/audunru/config-secrets/actions/workflows/validate.yml/badge.svg)](https://github.com/audunru/config-secrets/actions/workflows/validate.yml)
[![Coverage Status](https://coveralls.io/repos/github/audunru/config-secrets/badge.svg?branch=main)](https://coveralls.io/github/audunru/config-secrets?branch=main)

Retrieve secrets from AWS Secrets Manager or OpenBao (or HashiCorp Vault) and override config variables in Laravel.

As an example, you could store your database password in AWS Secrets Manager instead of your .env file. This package does not modify your .env file or config files. Instead, the configuration values are set using Laravel's `config()` helper right after your application has started.

# Migration guides

- [v1 to v2](docs/v1-v2-migration.md)
- [v7 to v8](docs/v7-v8-migration.md)

# Installation

## Step 1: Install with Composer

```bash
composer require audunru/config-secrets
```

## Step 2: Publish configuration

Publish the configuration file by running:

```php
php artisan vendor:publish --tag=config-secrets-config
```

## Step 3: Edit configuration

This package supports three config providers: `aws` retrieves secrets from AWS Secrets Manager, `openbao` retrieves them from OpenBao or HashiCorp Vault, and the `array` provider simply retrieves them from [config-secrets.php](config/config-secrets.php).

### Aws

In [AWS Secrets Manager](https://aws.amazon.com/secrets-manager/):

1. Create a new secret.
2. Set the secret value to any number of key/value pairs. You can prefix the secret value with `base64:` followed by a base64 encoded string. This is useful for private and public keys, for instance.

In your Laravel application:

1. Set `AWS_DEFAULT_REGION` in `.env` or set the region directly in [config-secrets.php](config/config-secrets.php)
2. Set `AWS_ACCESS_KEY_ID` and `AWS_SECRET_ACCESS_KEY` in `.env` or [use any of the other options that AWS SDK offers](https://docs.aws.amazon.com/sdk-for-php/v3/developer-guide/guide_credentials.html)
3. Set `AWS_SECRET_NAME`, or both `AWS_SECRETS_TAG_KEY` and `AWS_SECRETS_TAG_VALUE`, in `.env` (see [Filter the secrets](#filter-the-secrets)), or set the filter per environment (see [Set the options per environment](#set-the-options-per-environment))
4. Map Laravel configuration keys to secret keys under the `aws` provider's `configuration` section in [config-secrets.php](config/config-secrets.php)

#### Filter the secrets

Always set a filter. Without a filter, the package reads all secrets in the AWS account (up to 100) and merges their key/value pairs. When two secrets have the same key, for example `APP_KEY`, the value from the secret that AWS returns last is used. In an account that holds secrets for more than one application or environment, your application can thus get the values of a different application or environment.

AWS matches the `name`, `tag-key` and `tag-value` filters as prefixes, not as exact values. For example, `AWS_SECRET_NAME=myapp` also matches a secret named `myapp-staging`. The tag key and the tag value are two separate filters, so they do not have to match the same tag. See the [AWS `Filter` documentation](https://docs.aws.amazon.com/secretsmanager/latest/apireference/API_Filter.html).

#### Set the options per environment

You can set `region`, `secret-name`, `tag-key` and `tag-value` for each environment under `environments.<env>.aws` in [config-secrets.php](config/config-secrets.php). The environment options override the options under `providers.aws`. Thus the secret name of each environment is in source control, and a server that does not set `AWS_SECRET_NAME` cannot read the secrets of a different environment.

```php
'environments' => [
    'staging' => [
        'aws' => ['secret-name' => 'my_app_staging'],
    ],
    'production' => [
        'aws' => ['secret-name' => 'my_app_production'],
    ],
],
```

### OpenBao

The `openbao` provider reads one secret from the KV v2 secrets engine of [OpenBao](https://openbao.org/). It logs in with the AppRole auth method. It also works with HashiCorp Vault, because Vault has the same API (see [HashiCorp Vault](#hashicorp-vault)). Other auth methods and KV v1 are not supported.

In OpenBao:

1. Enable the KV v2 secrets engine, for example at the mount `secret`: `bao secrets enable -path=secret kv-v2`
2. Write the secret as key/value pairs: `bao kv put secret/myapp/production DB_PASSWORD=secret-password`. You can prefix a value with `base64:` followed by a base64 encoded string, as for `aws`.
3. Write a policy that allows `read` on this one path only, for example in `myapp.hcl`, and add it with `bao policy write myapp myapp.hcl`:

   ```hcl
   path "secret/data/myapp/production" {
     capabilities = ["read"]
   }
   ```

4. Enable AppRole (`bao auth enable approle`) and make a role with this policy and a batch token:

   ```sh
   bao write auth/approle/role/myapp token_policies=myapp token_type=batch token_ttl=1m token_max_ttl=1m
   ```

   The package logs in at each config update and does not revoke the token. A batch token is cheap, is not stored, and expires by itself. HashiCorp recommends batch tokens for AppRole.

5. Read the role ID (`bao read auth/approle/role/myapp/role-id`) and make a secret ID (`bao write -f auth/approle/role/myapp/secret-id`).

In your Laravel application:

1. Set `OPENBAO_ADDR` (for example `http://openbao:8200`), `OPENBAO_ROLE_ID`, `OPENBAO_SECRET_ID` and `OPENBAO_PATH` (for example `myapp/production`) in `.env`. Set `OPENBAO_MOUNT` only if the mount is not `secret`.
2. Map Laravel configuration keys to secret keys under the `openbao` provider's `configuration` section in [config-secrets.php](config/config-secrets.php).
3. List `openbao` for your environments under `environments`. You can set `path` (and `mount`) for each environment, so the path of each environment is in source control:

   ```php
   'environments' => [
       'staging' => [
           'openbao' => ['path' => 'myapp/staging'],
       ],
       'production' => [
           'openbao' => ['path' => 'myapp/production'],
       ],
   ],
   ```

If you published `config-secrets.php` before the `openbao` provider was added, copy the `openbao` entry from [config-secrets.php](config/config-secrets.php) into your file. Laravel merges only the top-level keys of a package config.

Values that are not strings (numbers, booleans, arrays and null) go into the configuration with their JSON type. The `base64:` prefix applies only to strings.

Every error stops the application: an empty option, a network error, a login error, a path that does not exist or a response that is not valid JSON is logged as an alert, and the exception is thrown again. Thus your application never starts with partial configuration.

#### HashiCorp Vault

The provider also works with HashiCorp Vault, because the AppRole login and the KV v2 API are the same. Use `vault` where the examples above use `bao`. You can give the provider a different key, and you can change the env var names in your published config:

```php
'providers' => [
    'vault' => [
        'provider' => OpenBaoConfigProvider::class,
        'address' => env('VAULT_ADDR'),
        // ...
    ],
],
'environments' => [
    'production' => ['vault'],
],
```

Namespaces (`X-Vault-Namespace`) are not supported. Vault Enterprise works only in the root namespace, and HCP Vault Dedicated does not work.

#### Testing your application

`bootstrap/app.php` updates the configuration at each test boot, before your test can call `Http::fake()`. After that, `ConfigSecretsServiceProvider::updateConfiguration(app())` does nothing. Thus do not list `openbao` in `environments.testing`; use the `array` provider there. To test the OpenBao provider anyway, set the environment in the test itself:

```php
use audunru\ConfigSecrets\Services\UpdateConfiguration;

Http::fake([
    'http://openbao:8200/v1/auth/approle/login' => Http::response(['auth' => ['client_token' => 'token']]),
    'http://openbao:8200/v1/secret/data/myapp/testing' => Http::response(['data' => ['data' => ['DB_PASSWORD' => 'secret']]]),
]);
config(['config-secrets.environments.testing' => ['openbao' => ['path' => 'myapp/testing']]]);
UpdateConfiguration::flush();
(app(UpdateConfiguration::class))();
```

## Array

The array provider replaces configuration values with values from [config-secrets.php](config/config-secrets.php). Look in [config-secrets.php](config/config-secrets.php) for an example. This allows you to keep environment specific configuration values in source control. For obvious reasons, do not use the array provider for values that should be kept secret.

## Step 4: Update bootstrap/app.php

Add the following lines to `bootstrap/app.php` (recommended but not required):

```php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use audunru\ConfigSecrets\ConfigSecretsServiceProvider;

$app->afterBootstrapping(LoadConfiguration::class, fn (Application $app) => ConfigSecretsServiceProvider::registerAndUpdate($app));
```

Loading the secrets in `bootstrap/app.php` instead of in a service provider ensures that you can override (probably) any configuration value. For instance, Laravel's `RedisServiceProvider` uses the available configuration values when it is registered. Without the code above, you won't be able to override the Redis password.

## Step 5: Enable configuration cache

It is _very important_ that you cache your Laravel configuration with `php artisan config:cache` or `php artisan optimize` when you use this package. If not, secrets will be retrieved for every request. This process is slow and costly!

The values from each provider are kept in memory for the current PHP process, keyed on the provider name and its options. This way `php artisan config:cache` and `php artisan optimize` retrieve the secrets only once.

In your own test suite, every test boots a new application in the same PHP process, so all tests use the values that the first test retrieved. If your tests mock or change a provider, call `audunru\ConfigSecrets\Services\UpdateConfiguration::flush()` in `setUp()` of your base `TestCase`, before `parent::setUp()`.

# Alternatives

[AWS Secrets Manager](https://github.com/TappNetwork/laravel-aws-secrets-manager)

# Development

## Testing

Run tests:

```bash
composer verify
```
