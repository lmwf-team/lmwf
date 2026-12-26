[![PSR-12](https://github.com/lmwf-team/lmwf/actions/workflows/phpcs.yml/badge.svg)](https://github.com/lmwf-team/lmwf/actions/workflows/phpcs.yml)
[![PHPUnit](https://github.com/lmwf-team/lmwf/actions/workflows/phpunit.yml/badge.svg)](https://github.com/lmwf-team/lmwf/actions/workflows/phpunit.yml)
[![PHPStan](https://github.com/lmwf-team/lmwf/actions/workflows/phpstan.yml/badge.svg)](https://github.com/lmwf-team/lmwf/actions/workflows/phpstan.yml)
![Code Coverage Badge](https://img.shields.io/endpoint?url=https://lmwf-team.github.io/lmwf/coverage.json)

# LMWF

**[Documentation](https://lmwf-team.github.io/lmwf/phpdoc/)**

Lightweight web framework that doesn’t require tons of dependencies and keeps you in control.

<p align="center">
<img width="256px" height="auto" src="./logo.png">
</p>

## Overview

This document provides a description of the project: its goals, its constraints (core values), and the way it implement these goals and constraints (guidelines).

## Modules

LMWF is composed of multiple modules. The following image is an overview of its modules. As it is dynamically generated, it is guaranteed to be up-to-date.

![Modules of LMWF](https://lmwf-team.github.io/lmwf/diagram.png)


| Module | Description |
| --- | --- |
| Constraint | Models describing the expected type and constraints of data. |
| Database | Converts data between the app's format and the database's (PDO) format. |
| DataStructures | Immutable collections and small value objects (slug, filename...). |
| ErrorHandling | Logging, exception codes and base exceptions. |
| File | Uploaded files and image thumbnails. |
| Form | Transforms submitted form data into the app's format, and checks CSRF tokens. |
| Http | Routing, controllers, access control, and request/response handling. |
| Kernel | Entry point: registers the configuration of each module, and initializes the container, logging and error handling. |
| Profiling | Time measurements. |
| Repo | Interface for retrieving persisted entities. |
| SearchEngine | Ranks results against a search query. |
| Session | Session data: current user, CSRF token, flash messages. |
| Validation | Validates data against Constraint models and lists the violations. |

## Security

 - Deactivate `display_errors` and `display_warnings` in PHP settings. LMWF does not take care of that for you.

## Project Guide

### Definitions

User: The user of the web application.
Developer: A person working on the web application's code.
Simple Web Application: A server-rendered, database-backed PHP website.

### Project summary

The goal of the LMWF project is to provide a library that makes it straightforward to create robust, maintainable, secure, performant web applications with only a recent version of PHP, a minimal number of extensions and Composer dependencies, and with a code that can be read and understood by humans (reducing the need for automated code generation and complex CLI tools). It attempts to avoid some of the pitfalls other more popular and powerful web framework possess, including: being too complex with a codebase too important, modifying known tools in obscure ways (e.g. adding scripts to Composer to modify its behavior) requiring too many dependencies and PHP extensions (Doctrine...).

Its goal is not to provide an ORM or a query builder.

Support for a custom templating engine is planned, as well as tools to facilitate PDO connections and interactions with the database (connecting to the database, creating the tables, updating the schema).

### Provided features

- A powerful type system, allowing validation of PHP variables based on a developer-defined format and a list of violations in case it is not valid, as well as conversion between user-submitted values, values used in the web application's own code, and values in the format needed by PDO for interacting with the database.
- A way to transform user-submitted data into the correct format after validation, to extract violations from the user-submitted data if the data does not fit the model defined by the developer, and to report CSRF violations.
- A way to transform data for use in a PDO statement, or to transform data received from the database into the format used in the web application's own code.
- A dependency injection initializer.
- The library is configured in PHP, with one class per module (`HttpConf`, `FileConf`...), so that the configuration can be checked with PHPStan. See [Configuration](#configuration).
- The library provides a robust routing system, making it possible to simplify the PHP code by configuring the app's routing in the configuration, including specifiying users allowed to access certain routes, wildcard routes, and parameters.
- Utility classes, including immutable arrays.

### Configuration

The app creates the configuration of each module, and gives it to `Kernel::init()`:

```php
$container = Kernel::init(
    AppConf::kernel(),
    AppConf::http(),
    AppConf::file(), // Only if the app handles uploaded files.
    containerDefinitions: [LocalConf::class => AppConf::local()], // The app's own settings and services.
);
$container->get(HttpRequestHandler::class)->respondToOngoingRequest();
```

`AppConf` and `LocalConf` belong to the app, not to the library. There is a complete example in [tests/Example](./tests/Example), including values that must not be committed (`conf.local.php`).

Sessions are secure by default. In particular, the session cookie is only sent through HTTPS: pass a `SessionConf` to `Kernel::init()` to change it. Use `SessionManager::setCurrentUsername()` to log a user in and `SessionManager::logOut()` to log them out, as they also renew the session ID.

The controller of a page can be:

```php
new PageConf(UserController::class, 'Users') // A class implementing IRoutedController.
new PageConf(ItemPages::show(...), 'Item') // A static method defined elsewhere.
new PageConf(fn () => new Response(200, body: 'pong'), 'Ping') // A function defined in place.
```

Functions receive the container, the route and the request, and only have to declare the parameters they need, in this order. Prefer static methods to plain functions, as they can be autoloaded. Prefer classes for controllers that need services, as they receive them in their constructor. Error pages work the same way, but their functions only receive the container and the request.

The app also defines the roles of its users, with an enum implementing `IRole`, and tells which ones the current user has, with a class implementing `IRoleProvider`.

PHPStan checks most of the configuration, but not everything: for instance, that a route is not accessible to more roles than its parent. This is checked when the configuration is created, so add a test to your app that calls each method of `AppConf`.

### Working on the library

If you want to run the library outside an existing web app (i.e. use this repo directly), you can use Docker.

```
# from the repository's root directory
docker compose up -d
./docker/composer.bash install
./docker/all.bash
```

### Core Values

1. The library strives for availability, which explains the emphasis on a minimal size, number of dependencies and explains why PHP was chosen. PHP is widely available on web servers and hosting platforms. In addition, it is a simple language to learn (though it is harder to write clean code with it). The only exception is the version of PHP: the library always requires the latest one. This is a deliberate tradeoff: fewer hosting platforms are supported at first, but newer versions of PHP allow for more static checks, and for simpler and faster code.
2. The project also aims for simplicity, so that it is easier to be used and mastered (and potentially, contributed by) by developers. This means the code's quantity needs to remain minimal, so that a developer can follow a request from entry point to repsonse by reading ordinary PHP.
3. In line with value #2, project must not modify Composer's behavior or provide complicated CLI tools particularly for code generation, unlike Symfony and Laravel. The code should be written by the developer directly (or by an AI), if it needs to be automated this could be a bad sign. 
4. In line with value #2, the project must not abstract SQL. SQL is a language that developers already know, and a query that is written in the code can be read, optimized and tested directly in the database.
   - The developer writes the queries, and executes them with PDO. The library must not generate, compose or hide them: no ORM, no query builder, no lazy loading.
   - The library only works on what surrounds a query: it converts the app's data into parameters for PDO, and the returned rows (including those of a join) into the app's format. The models it uses for that describe data, not queries.
   - The same goes for the planned database tools: they can connect to the database and apply changes to its schema, but these changes are written in SQL by the developer.
5. Errors are caught are early as possible (static first, then boot, then as early as possible at runtime), with a particular emphasis on static checking. This applies above all to the website's own code: prefer APIs that let PHPStan report the developer's mistakes, i.e. typed objects, enums and functions rather than strings, arrays, and files returning values.
6. Security-by-default: the library should only offer the most secure variants it has, and let the developer opt-out explicitely on a case-by-case basis.
7. Guidelines should be statically enforceable, to the extent it is possible.
8. Exceptions are for the developer's mistakes, return values are for everything else. Anything that a user can cause (invalid form, wrong CSRF token, unknown page, file too big...) is an expected result: it must be part of the function's return type, so that PHPStan reports the cases that the developer forgot to handle. An exception means that the code, the configuration or the server has to be fixed.
9. Performance: a request should only execute the code it needs. The code and the configuration of a website must be cacheable: they are written in plain PHP, which OPcache keeps in memory, and the dependency injection container is compiled in production. Data that is expensive to compute could also be cached with APCu, but it must remain optional, in line with value #1. Performance must not come at the expense of simplicity (value #2) or security (value #6).

### Development guideline

#### Repository layout

- `src/`: the library's code.
- `tests/`: its tests.
- `dev/`: development tools, meaning the scripts that run them and their configuration. They must not depend on Docker, as they are also used by the CI and the Git hooks.
- `docker/`: anything specific to Docker, including helper scripts. The only exception is `compose.yaml`, which stays at the root. When a script exists in `dev/`, its Docker helper must only call it, so that each command is defined once.

#### Coding

- Classes must be final, or abstract if they are meant to be extended. Checked by ergebnis/phpstan-rules's "final"; exceptions are listed in `dev/phpstan/phpstan.neon`.
- Prefer immutable classes, make classes readonly. Checked by @todo.
- Use `declare(strict_types=1)` at the top of every PHP file. Checked by ergebnis's "declareStrictTypes".
- Adhere to PSR-12 coding standard. Checked by phpcs (`dev/psr12.sh`).
- Follow the PSR-4 organisation. @todo PHP-CS-Fixer
- Use return types rather than exceptions for anything that is not a developer's mistake (see core value #8). Checked by @todo.
- Follow the dependency injection model: a class receives the services and the settings it needs through its constructor, and must not use global or static state. It must not fetch them from the container either, except to instantiate the classes named in the configuration (controllers, repositories, role provider). The only exception is `Log`, which is static and initialized by `Kernel`: it can be needed anywhere and never changes a result, so injecting it would only make constructors longer. Checked by @todo.
- Store data in structs: final readonly classes with public properties, which check their values in their constructor and do not depend on any service. Each module keeps its own, and the enums they use, in its `Struct` sub-namespace (e.g. `LMWF\Http\Struct`). Those shared by several modules are in the `DataStructures` module. Checked by @todo.
- Runtime errors should be limited, attempt to have as much as possible validable statically.

### Module

- The library's core code is divided into modules, one per folder in `src/` (except Kernel, whose classes are directly in `src/`). Dependencies between these modules are defined in `dev/deptrac/deptrac.yaml` and checked with deptrac (`dev/deptrac.sh`). This provides automatically generated documentation.
- The library's core only consists of PHP classes. Every class must belong to a module, and modules must not depend on each other in a circular way. When adding a module, add it to both `dev/deptrac/deptrac.yaml` and the table below.
- A module is meant to correspond to a feature or group of features available to the developer that makes sense in itself and not only in the context of another module.
- A module defines its own settings in a class (e.g. `FileConf`), received through constructors. It must never depend on the app's global configuration.
- Each module's structs (final, readonly class with only public properties) must go in its `Struct` sub-namespace, and each module's enums must go in its 'Enum' sub-namespace.

## Scripting

1. Scripts written in bash must use `set -euo pipefail` and use absolute paths when ambiguities are possible.
