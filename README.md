<div align="center">
    <h1>Callsheet</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/refactor-circus/callsheet"><img src="https://img.shields.io/packagist/v/refactor-circus/callsheet.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/callsheet"><img src="https://img.shields.io/packagist/php-v/refactor-circus/callsheet.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/callsheet"><img src="https://badge.laravel.cloud/badge/refactor-circus/callsheet?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/refactor-circus/callsheet/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/refactor-circus/callsheet/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/refactor-circus/callsheet"><img src="https://img.shields.io/packagist/dt/refactor-circus/callsheet.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Address book for Laravel: contacts, international postal addresses and contact points, with vCard interchange, duplicates and privacy tooling

## Installation

You can install the package via Composer:

```bash
composer require refactor-circus/callsheet
```

You may publish all of the package's resources at once:

```bash
php artisan vendor:publish --tag="callsheet"
```

Or, you may publish each resource individually:

### Publishing the Configuration File

```bash
php artisan vendor:publish --tag="callsheet-config"
```

### Publishing and Running the Migrations

```bash
php artisan vendor:publish --tag="callsheet-migrations"
php artisan migrate
```

### Publishing the Translations

```bash
php artisan vendor:publish --tag="callsheet-lang"
```

## Usage

<!-- Add a basic usage example here. -->

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Callsheet! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Jay Fletcher](https://github.com/refactor-circus)
- [All Contributors](../../contributors)

## License

Callsheet is open-sourced software licensed under the [MIT license](LICENSE.md).
