# [9.0.0](https://github.com/audunru/config-secrets/compare/v8.2.0...v9.0.0) (2026-12-22)

* feat!: require PHP 8.4 ([#149](https://github.com/audunru/config-secrets/issues/149)) ([85c6d78](https://github.com/audunru/config-secrets/commit/85c6d78e221e1043c1a462b2a46a32ae5ef7dce2))

### BREAKING CHANGES

* PHP 8.4 is now the minimum required version.

# [8.2.0](https://github.com/audunru/config-secrets/compare/v8.1.0...v8.2.0) (2026-12-05)

### Features

* add OpenBao config provider ([#144](https://github.com/audunru/config-secrets/issues/144)) ([c243fba](https://github.com/audunru/config-secrets/commit/c243fbaca9e24a8b2dd2e99cafd16fe3dcde93d6))

# [8.1.0](https://github.com/audunru/config-secrets/compare/v8.0.1...v8.1.0) (2026-11-23)


### Features

* get the secrets one time for each PHP process ([#137](https://github.com/audunru/config-secrets/issues/137)) ([1104bba](https://github.com/audunru/config-secrets/commit/1104bba8728c956f1bee537bcd4fe3be1904fce5))

## [8.0.1](https://github.com/audunru/config-secrets/compare/v8.0.0...v8.0.1) (2026-11-13)


### Bug Fixes

* log exceptions under the exception context key ([#134](https://github.com/audunru/config-secrets/issues/134)) ([af57bf9](https://github.com/audunru/config-secrets/commit/af57bf9f6b527269df09c7a5ef995d2cec32acd3))

# [8.0.0](https://github.com/audunru/config-secrets/compare/v7.1.0...v8.0.0) (2026-11-13)


* fix!: use per-environment AWS options in AwsSecretsManager ([c1223e7](https://github.com/audunru/config-secrets/commit/c1223e7e03c36d45815137c3156cd30fb2a636a3))


### BREAKING CHANGES

* AwsSecretsManager no longer reads config-secrets.providers.aws.*
in its constructor. getSecrets() now takes the region, secret name, tag key and
tag value as arguments.

# [7.1.0](https://github.com/audunru/config-secrets/compare/v7.0.0...v7.1.0) (2026-05-25)


### Features

* add Trivy security scan workflow ([#104](https://github.com/audunru/config-secrets/issues/104)) ([5cb9e35](https://github.com/audunru/config-secrets/commit/5cb9e3549b65c957bb417bd9f3ff04bf5ea5044e))

# [7.0.0](https://github.com/audunru/config-secrets/compare/v6.0.0...v7.0.0) (2026-03-24)


### Features

* laravel 13 support ([#98](https://github.com/audunru/config-secrets/issues/98)) ([e71a00d](https://github.com/audunru/config-secrets/commit/e71a00d90b68f6bbb1eeaf6bb16df1c41fb70963))


### BREAKING CHANGES

* Laravel 13 is now the minimum required version, which also means PHP 8.3 is required

# [6.0.0](https://github.com/audunru/config-secrets/compare/v5.0.2...v6.0.0) (2026-03-01)


### Features

* do not log supplied values count by default ([#94](https://github.com/audunru/config-secrets/issues/94)) ([e2fd74d](https://github.com/audunru/config-secrets/commit/e2fd74d108f0ebf106c8a20be30c1475556e3e1c))


### BREAKING CHANGES

* Previously logging was always enabled.

## [5.0.2](https://github.com/audunru/config-secrets/compare/v5.0.1...v5.0.2) (2025-11-15)


### Bug Fixes

* force semantic release ([6f62b09](https://github.com/audunru/config-secrets/commit/6f62b0956453dd681fb5ed8b19319c08de182e02))

# [1.1.0](https://github.com/audunru/config-secrets/compare/v1.0.0...v1.1.0) (2025-11-15)


### Features

* environment overrides ([9a5a437](https://github.com/audunru/config-secrets/commit/9a5a437a61345b6c91cbe338375e7dd8b0c26e42))
* laravel 11 support ([#12](https://github.com/audunru/config-secrets/issues/12)) ([895f434](https://github.com/audunru/config-secrets/commit/895f434c219eb67f449bfb99b80b29023fc8d02c))
* update configuration only when running certain console commands ([#17](https://github.com/audunru/config-secrets/issues/17)) ([83f058d](https://github.com/audunru/config-secrets/commit/83f058d92e3a6b03a9ef21edd38b315e3256bfd9))


### Performance Improvements

* service provider is deferrable ([ce5bd4e](https://github.com/audunru/config-secrets/commit/ce5bd4e8ca145bba6f55e2eb9f062970e205b3d2))


### Reverts

* service provider is deferrable ([c486360](https://github.com/audunru/config-secrets/commit/c486360ad63f1ed2b416a239c7a2fca6da91dd4f))

# Changelog

## [5.0.0](https://github.com/audunru/config-secrets/compare/v4.1.3...v5.0.0) (2025-03-16)


### ⚠ BREAKING CHANGES

* laravel 12 support ([#51](https://github.com/audunru/config-secrets/issues/51))

### Features

* laravel 12 support ([#51](https://github.com/audunru/config-secrets/issues/51)) ([9e41488](https://github.com/audunru/config-secrets/commit/9e41488bab09765fcf08970cab5f8d24469a6d6b))


### Miscellaneous Chores

* rename master branch to main ([ed6b53c](https://github.com/audunru/config-secrets/commit/ed6b53cc5f5cab0a2d04f28412229b43b17cde15))

## [4.1.3](https://github.com/audunru/config-secrets/compare/v4.1.2...v4.1.3) (2025-02-01)


### Miscellaneous Chores

* dependabot config ([d003005](https://github.com/audunru/config-secrets/commit/d0030051682c85342cf9996a088916db2bebcbe0))

## [4.1.2](https://github.com/audunru/config-secrets/compare/v4.1.1...v4.1.2) (2024-08-25)


### Miscellaneous Chores

* update dependencies ([0811881](https://github.com/audunru/config-secrets/commit/081188187171ad0802a45428f320195672e8b125))

## [4.1.1](https://github.com/audunru/config-secrets/compare/v4.1.0...v4.1.1) (2024-05-20)


### Miscellaneous Chores

* parallel php-cs-fixer ([9ac0757](https://github.com/audunru/config-secrets/commit/9ac075704eb2efa02cf8a6bf734f1e11a143c123))
* update dependencies ([1848ec4](https://github.com/audunru/config-secrets/commit/1848ec4606c628a5128179f7e5f3bd72f1ad32ea))

## [4.1.0](https://github.com/audunru/config-secrets/compare/v4.0.0...v4.1.0) (2024-05-10)


### Features

* update configuration only when running certain console commands ([#17](https://github.com/audunru/config-secrets/issues/17)) ([450280b](https://github.com/audunru/config-secrets/commit/450280b5e43dded971cc5de64a1cbc0dcc170ad3))

## [4.0.0](https://github.com/audunru/config-secrets/compare/v3.0.1...v4.0.0) (2024-05-08)


### ⚠ BREAKING CHANGES

* do not update configuration when package is booted

### Bug Fixes

* do not update configuration when package is booted ([a04f6a4](https://github.com/audunru/config-secrets/commit/a04f6a4de16e1ace3fa4226e82b4f7372199c184))


### Reverts

* service provider is deferrable ([c2cf2fc](https://github.com/audunru/config-secrets/commit/c2cf2fce2e436ea28c08ec53ffd1c8f4d1031374))

## [3.0.1](https://github.com/audunru/config-secrets/compare/v3.0.0...v3.0.1) (2024-05-05)


### Performance Improvements

* service provider is deferrable ([5c3f297](https://github.com/audunru/config-secrets/commit/5c3f297c81bf25ccec22ae0447c969984487b5ae))

## [3.0.0](https://github.com/audunru/config-secrets/compare/v2.0.0...v3.0.0) (2024-04-07)


### ⚠ BREAKING CHANGES

* new config format ([#9](https://github.com/audunru/config-secrets/issues/9))

### Code Refactoring

* new config format ([#9](https://github.com/audunru/config-secrets/issues/9)) ([cad4ce2](https://github.com/audunru/config-secrets/commit/cad4ce2a2048f651ad5a4280697a22ec889d8fd4))

## [2.0.0](https://github.com/audunru/config-secrets/compare/v1.1.1...v2.0.0) (2024-04-07)


### Features

* laravel 11 support ([#12](https://github.com/audunru/config-secrets/issues/12)) ([218fa33](https://github.com/audunru/config-secrets/commit/218fa3344f920587fc09d166001c819d720fe5e4))


### Miscellaneous Chores

* release 2.0.0 ([f119f11](https://github.com/audunru/config-secrets/commit/f119f110b582170a3f5c22560f91e7b314509647))

## [1.1.1](https://github.com/audunru/config-secrets/compare/v1.1.0...v1.1.1) (2024-04-07)


### Miscellaneous Chores

* update dependencies ([685a3d3](https://github.com/audunru/config-secrets/commit/685a3d35fbf9024479ee31e39bcd0f2e661c31dd))

## [1.1.0](https://github.com/audunru/config-secrets/compare/v1.0.0...v1.1.0) (2023-08-20)


### Features

* environment overrides ([c1d69cb](https://github.com/audunru/config-secrets/commit/c1d69cb76d1071c0d5e11911fd6f131d0ee14722))
