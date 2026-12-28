# Changelog

This project follows [Semantic Versioning](https://semver.org/).

## 4.0.0 - Unreleased

This version contains many breaking changes: see [Upgrading from 3.x to 4.0](#upgrading-from-3x-to-40).

### Added

- Database: `DatabaseManager` executes the SQL written by the developer, and creates or updates the database. Only MySQL and MariaDB are supported.
- Http: controllers can be functions, and not only classes.
- Http: a different page can be defined for each number of route parameters, and `*` matches any path segment.
- Http: pages have a title, which can come from an entity (`EntTitle`). `PageFactory` creates the `Page` of a route, with its ancestors.
- Http: the app defines its own roles (`IRole`, `IRoleProvider`).
- Constraint: `StringEnumModel`, for properties whose value is a case of an enum.
- Repo: `IRepo`, an interface for retrieving entities.
- Profiling: `Profiler`, for time measurements.
- ErrorHandling: `Log::warn()`.

### Changed

- The configuration is written in PHP, with one class per module, instead of JSON.
- `guzzlehttp/guzzle` is no longer a dependency, only `guzzlehttp/psr7` is.
- The PHP extension `mbstring` is required. `fileinfo`, `gd`, `pdo` and `pdo_mysql` are only needed by some modules.
- Thumbnails that would not be smaller than the original image are not created.

### Fixed

- `ArrayValidator` accepts null if the model is nullable, including for nullable foreign entities.
- `StringValidator` returns all the violations, and not only the first one.
- `SearchEngine::rankResult()` returns 0 if the query has no keywords, instead of dividing by zero.
- Images whose filename does not have exactly one dot can be uploaded.
- An invalid date submitted in a form is refused by the validator, instead of throwing an exception.
- `FileService::getUploadedImages()` looks for images in the correct folder.
- Several `Set-Cookie` headers can be sent in the same response.

### Security

- The CSRF token is checked before the fields of a form are processed. Images were previously saved even if the token was wrong.
- `FormFactory::createFormTransformer()` checks the CSRF token by default.
- The session cookie is only sent through HTTPS, is not readable by JavaScript, and has the `SameSite` attribute.
- The session ID and the CSRF token are renewed when the user logs in, and the session is emptied when they log out.

### Known limitations

- `DatabaseManager` sends all parameters as strings, which MySQL refuses in `LIMIT ?`. Cast the value to an integer and put it in the query instead: `'... LIMIT ' . (int) $limit`.

## Upgrading from 3.x to 4.0

`tests/Example/AppConf.php` is a complete example of the new configuration.

### Configuration

`lmwf_app.json`, `.lmwf_app.local.json` and `LMWF\Conf\AppConf` no longer exist. `Kernel::init()` now receives one object per module:

```php
$container = Kernel::init(
    new KernelConf(isDev: false, cacheDirPath: __DIR__ . '/var/cache'),
    $httpConf,
    fileConf: $fileConf, // Only if the app handles uploaded files.
    logger: $logger,
    databaseConf: $databaseConf, // Only if the app uses DatabaseManager.
);
```

| 3.x setting | 4.0 |
| --- | --- |
| `isDev` | `KernelConf::$isDev` |
| `appRootPath` | `KernelConf::$cacheDirPath` (the cache was in `var/cache`) |
| `homeUrl` | `HttpConf::$baseUrl`, without trailing slash |
| `rootRoute`, `csp`, `errorControllers` | `HttpConf` |
| `uploadRelPath`, `thumbnailFormats` | `FileConf`, with an absolute path |
| `handleExceptions`, `language`, `publicRelPath` | Removed |
| The app's own settings | Your own class, given to `Kernel::init()` in `containerDefinitions` |

Empty the cache folder when deploying the new version.

### Routes

Routes are `RouteDef` objects, inside a `RootRouteDef`.

| 3.x route | 4.0 |
| --- | --- |
| `fqcn` | `noParamConf: new PageConf(MyController::class, 'Title')` |
| `fqcnIfParams`, `minArgs`, `maxArgs` | `params`: one `PageConf` per number of parameters, or null if that number is not allowed |
| `routes` | `children` |
| `roles` | `roles`: cases of your own enum, `Access::Public` or `Inherit::FromParent` (default) |

- The page of `/` is the `page` of `RootRouteDef`. The root route cannot have a child whose segment is empty.
- An empty list of roles is refused: use `Access::Public` instead.
- `ADMIN` and `VISITOR` are no longer given automatically to users who are logged in or not. Create an enum implementing `IRole`, and a class implementing `IRoleProvider` that returns the roles of the current user, then give its name to `HttpConf`.
- `Route` is now in `LMWF\Http\Struct`. Replace `getFqcn()` by `$route->pageConf?->controller`, `getPath()` by `$route->path` and `getRoles()` by `$route->roles`.
- `Route::getParamOrNull()` throws an exception if the index is higher than what the route definition allows.
- `HttpRequestHandler::generateResponseFromRouteException()` is now `generateResponseFromRoutingIssue()`.
- `SinglePageOwner` no longer exists: use `PageFactory`.

### Session

- **The session cookie requires HTTPS.** For a development server without HTTPS, give `new SessionConf(isCookieSecure: false)` to `Kernel::init()`.
- Replace `setCurrentUsername(null)` by `logOut()`, which deletes all the data of the session.
- `setCurrentUsername()` and `logOut()` must be called before sending the response.
- The constructor of `SessionManager` takes a `SessionConf` as its first argument.

### Models

- The classes of `LMWF\Constraint\Type` and `LMWF\Constraint\Value` are now in `LMWF\Constraint\Struct`.
- Getters are replaced by properties: `$model->getProperties()` becomes `$model->properties`, `$model->isNullable()` becomes `$model->isNullable`, etc. `getReferencedKeyInChild()` becomes `referenceKeyInChild`.

### Forms and validation

- `FormFactory::createFormTransformer()` checks the CSRF token by default. Set `withCsrf` to false for a form nested in another one.
- `FormFactory::createTransformer()` no longer exists: use `createFieldTransformer()` or `createFormTransformer()`.
- `ListTransformer` no longer exists, and there is no replacement for fields that are lists.
- The order of the arguments of the constructor of `FormFactory` has changed.
- `DateTimeTransformer` returns an `InvalidDateTime` if the date is not valid. Always validate the data of a form before using it.
- `EntityValidator` is now `ArrayValidator`, and `ForeignEntityValidator` no longer exists: use `ValidatorFactory`.
- The classes of `LMWF\Validation\Violation` are now in `LMWF\Validation\Struct`, except `ConstraintViolationCode`, which is in `LMWF\Validation\Enum`.

### Other changes

- `DbEntityManager::convertAppArrayIntoDbArray()` is now `convertAppArrayToDbArray()`.
- `FileService::getAvailablePathForUploadedImg()` is replaced by `getAvailableImgFilename()`, which returns a filename, and `getUploadPath()`, which returns its path.
- `ExceptionCode` is now in `LMWF\ErrorHandling\Enum`.
- A `Page` that is in the hierarchy cannot have a parent that is not.
- Most classes are final. The classes in `LMWF\Tests` are no longer autoloaded in apps.
- If the app uses Guzzle's HTTP client, add `guzzlehttp/guzzle` to its own dependencies.
