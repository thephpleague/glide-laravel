# Glide adapter for Laravel

[![Latest Version](https://img.shields.io/packagist/v/anil/glide-laravel.svg?style=flat-square)](https://packagist.org/packages/anil/glide-laravel)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](https://github.com/anilkumarthakur60/glide-laravel/blob/master/LICENSE)
[![Build Status](https://github.com/anilkumarthakur60/glide-laravel/actions/workflows/ci.yml/badge.svg)](https://github.com/anilkumarthakur60/glide-laravel/actions/workflows/ci.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/anil/glide-laravel.svg?style=flat-square)](https://packagist.org/packages/anil/glide-laravel)

## Installation

```bash
$ composer require anil/glide-laravel
```

## Usage

Pass the factory to Glide's `ServerFactory` and return the generated image from a route:

```php
use Illuminate\Http\Request;
use League\Glide\ServerFactory;
use Anil\GlideLaravel\Responses\LaravelResponseFactory;

Route::get('img/{path}', function (Request $request, string $path) {
    $server = ServerFactory::create([
        'source' => storage_path('app/public'),
        'cache' => storage_path('app/glide-cache'),
        'response' => new LaravelResponseFactory($request),
    ]);

    return $server->getImageResponse($path, $request->query());
})->where('path', '.*');
```

Passing the request enables `304 Not Modified` answers for conditional requests. Responses are public and cached for one year, with `Last-Modified` set from the cached file.

> **Upgrading:** the class moved from `League\Glide\Responses\LaravelResponseFactory` to `Anil\GlideLaravel\Responses\LaravelResponseFactory`. The old name still works as a deprecated alias.

## Requirements

PHP 8.2+, `league/glide` 3.x or 4.x, and `symfony/http-foundation` 5.4+.

## Documentation

Full documentation can be found at [glide.thephpleague.com](https://glide.thephpleague.com).

## Continuous integration and releases

Pull requests, branch pushes, and version tags run Composer validation, the PHPUnit suite, static analysis, and a dependency audit across PHP 8.2 to 8.5 with both lowest and latest stable dependencies. Pushing a `v*` tag creates a GitHub release with a Composer package archive after all checks pass. Configure Packagist to monitor this repository to publish new package versions there.