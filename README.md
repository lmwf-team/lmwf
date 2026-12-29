[![PSR-12](https://github.com/lmwf-team/lmwf/actions/workflows/phpcs.yml/badge.svg)](https://github.com/lmwf-team/lmwf/actions/workflows/phpcs.yml)
[![PHPUnit](https://github.com/lmwf-team/lmwf/actions/workflows/phpunit.yml/badge.svg)](https://github.com/lmwf-team/lmwf/actions/workflows/phpunit.yml)
[![PHPStan](https://github.com/lmwf-team/lmwf/actions/workflows/phpstan.yml/badge.svg)](https://github.com/lmwf-team/lmwf/actions/workflows/phpstan.yml)
![Code Coverage Badge](https://img.shields.io/endpoint?url=https://lmwf-team.github.io/lmwf/coverage.json)

# LMWF

**[Documentation](https://lmwf-team.github.io/lmwf/phpdoc/)** · **[Changelog and upgrade guide](CHANGELOG.md)**

Lightweight web framework that doesn’t require tons of dependencies and keeps you in control.

<p align="center">
<img width="256px" height="auto" src="./logo.png">
</p>

The goal of the LMWF project is to provide a library that makes it straightforward to create robust, maintainable, secure, performant web applications with only a recent version of PHP, a minimal number of extensions and Composer dependencies, and with a code that can be read and understood by humans (reducing the need for automated code generation and complex CLI tools). It attempts to avoid some of the pitfalls other more popular and powerful web framework possess, including: being too complex with a codebase too important, modifying known tools in obscure ways (e.g. adding scripts to Composer to modify its behavior) requiring too many dependencies and PHP extensions (Doctrine...).

Its goal is not to provide an ORM or a query builder.

Support for a custom templating engine is planned.

The following image is an overview of its modules. As it is dynamically generated, it is guaranteed to be up-to-date.

![Modules of LMWF](https://lmwf-team.github.io/lmwf/diagram.png)

| Module | Description |
| --- | --- |
| Constraint | Models describing the expected type and constraints of data. |
| Database | Connects to the database, creates it and updates its schema. Converts data between the app's format and the database's (PDO) format. |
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

### Working on the library

If you want to run the library outside an existing web app (i.e. use this repo directly), you can use Docker.

```
# from the repository's root directory
docker compose up -d
./docker/composer.sh install
./docker/all.bash
```
## Description of the library

Each version of the library is a folder.

### Glossary

| Term | Definition |
| ---- | ---------- |
| Library | Each version of the library is a folder. By "library", we usually mean a specific version of the library, usually the latest. |
| User | The user of the web application. |
| Developer | A person working on the web application's code. |
| Simple Web Application | A server-rendered, database-backed PHP website. |

### Folder hierarchy

The library contains several folders:

- `dev/`: development and code validation tools, meaning the scripts that run them and their configuration. This folder contains the scripts that check the folder against the library's rules. They must not depend on Docker, as they are also used by the CI and the Git hooks.
- `src/`: the library's core code. This code implements the functional requirements of the library.
- `tests/`: its tests.
- `docker/`: anything specific to Docker, including helper scripts. The only exception is `compose.yaml`, which stays at the root of the library. When a script exists in `dev/`, its Docker helper must only call it, so that each command is defined once.

### The `dev/` folder

This folder contains scripts that checks the library against most of its rules. The goal is to check against as many rules as possible. For instance, `psr12.sh` checks that all the PHP code follows the PSR-12 style, `stan.sh` checks the code against PHP Stan strict settings, for the use of strict types, etc.

### Core code

The `src/` folder only contains PHP files organized into folders. Each folder correspond to a namespace and each PHP file defines a PHP class, interface, or enum, and nothing else. Checked by 
`SrcFileRule.php`.

#### Modules

- The namespace corresponding to `src/` is `LMWF`.
- LMWF is composed of multiple modules, meaning namespaces directly under `LMWF`, except for `Kernel` and `KernelConf` (for now). The dependencies between modules must not be cyclic, and are defined in `deptrac.yml`. Checked by deptrac.
- A module is meant to correspond to a feature or group of features available to the developer that makes sense in itself and not only in the context of another module.
- A module defines its own settings in a class (e.g. `FileConf`), received through constructors. It must never depend on the app's global configuration.
- Each module's structs (final, readonly class with only public properties) must go in its `Struct` sub-namespace, and each module's enums must go in its 'Enum' sub-namespace. Checked by `StructRule` and `EnumRule` (`tests/PHPStan`): anything in these sub-namespaces must be a struct (or an interface or abstract class for structs) or an enum, respectively.

#### PHP Code

- Classes must be final, or abstract if they are meant to be extended. Checked by ergebnis/phpstan-rules's "final"; exceptions are listed in `dev/phpstan/phpstan.neon`.
- Prefer immutable classes, make classes readonly. Checked by @todo.
- Use `declare(strict_types=1)` at the top of every PHP file. Checked by ergebnis's "declareStrictTypes".
- Adhere to PSR-12 coding standard. Checked by phpcs (`dev/psr12.sh`).
- Remove unused imports (`use`). Checked by phpcs with a sniff from slevomat/coding-standard (`dev/psr12.sh`), and fixed by `dev/fixstyle.sh`.
- Follow the PSR-4 organisation. Checked by phpcs with a sniff from slevomat/coding-standard (`dev/psr12.sh`).
- `src/` must only contain PHP files, each with one class, interface or enum and nothing else. Checked by `SrcFileRule` (`tests/PHPStan`), and by `dev/psr12.sh` for the files that are not PHP files.
- Use return types rather than exceptions for anything that is not a developer's mistake (see core value #8). Checked by @todo.
- Give a code from `ExceptionCode` to each exception, and use each code only once, so that a code is enough to find where an exception comes from. An exception class can set the code itself (e.g. `UnexpectedPropertyType`). Checked by `ExceptionCodeRule` and `UniqueExceptionCodeRule` (`tests/PHPStan`).
- Follow the dependency injection model: a class receives the services and the settings it needs through its constructor, and must not use global or static state. It must not fetch them from the container either, except to instantiate the classes named in the configuration (controllers, repositories, role provider). The only exceptions are `Log`, which is static and initialized by `Kernel`, and `Profiler`, which only adds up durations: they can be needed anywhere (`Log` itself uses `Profiler`) and never change a result, so injecting them would only make constructors longer. Checked by @todo.
- Store data in structs: final readonly classes with public properties, which check their values in their constructor and do not depend on any service. Those shared by several modules are in the `DataStructures` module.
- Runtime errors should be limited, attempt to have as much as possible validable statically.


### Scripting

1. Scripts written in bash must use `set -euo pipefail` and use absolute paths when ambiguities are possible.

## Core Values

This section presents in more details the main goals of the project.

1. The library strives for availability, which explains the emphasis on a minimal size, number of dependencies and explains why PHP was chosen. PHP is widely available on web servers and hosting platforms. In addition, it is a simple language to learn (though it is harder to write clean code with it). The only exception is the version of PHP: the library always requires the latest one. This is a deliberate tradeoff: fewer hosting platforms are supported at first, but newer versions of PHP allow for more static checks, and for simpler and faster code.
2. The project also aims for simplicity, so that it is easier to be used and mastered (and potentially, contributed by) by developers. This means the code's quantity needs to remain minimal, so that a developer can follow a request from entry point to repsonse by reading ordinary PHP.
3. In line with value #2, the project must not modify Composer's behavior or provide complicated CLI tools particularly for code generation, unlike Symfony and Laravel. The code should be written by the developer directly (or by an AI), if it needs to be automated this could be a bad sign. 
4. In line with value #2, the project must not abstract SQL. SQL is a language that developers already know, and a query that is written in the code can be read, optimized and tested directly in the database.
   - The developer writes the queries, in the code or in SQL files, and the library executes them as they are. It must not generate, compose or hide them: no ORM, no query builder, no lazy loading.
   - The library only works on what surrounds a query: it converts the app's data into parameters for PDO, and the returned rows (including those of a join) into the app's format. The models it uses for that describe data, not queries.
   - The same goes for the database tools: they can connect to the database and apply changes to its schema, but these changes are written in SQL by the developer.
5. Errors are caught are early as possible (static first, then boot, then as early as possible at runtime), with a particular emphasis on static checking. This applies above all to the website's own code: prefer APIs that let PHPStan report the developer's mistakes, i.e. typed objects, enums and functions rather than strings, arrays, and files returning values.
6. Security-by-default: the library should only offer the most secure variants it has, and let the developer opt-out explicitely on a case-by-case basis.
7. Guidelines should be statically enforceable, to the extent it is possible.
8. Exceptions are for the developer's mistakes, return values are for everything else. Anything that a user can cause (invalid form, wrong CSRF token, unknown page, file too big...) is an expected result: it must be part of the function's return type, so that PHPStan reports the cases that the developer forgot to handle (from level 7, which websites should use too). `#[\NoDiscard]` must be added if ignoring the result is dangerous. An exception means that the code, the configuration or the server has to be fixed.
9. Performance: a request should only execute the code it needs. The code and the configuration of a website must be cacheable: they are written in plain PHP, which OPcache keeps in memory, and the dependency injection container is compiled in production. Data that is expensive to compute could also be cached with APCu, but it must remain optional, in line with value #1. Performance must not come at the expense of simplicity (value #2) or security (value #6).
