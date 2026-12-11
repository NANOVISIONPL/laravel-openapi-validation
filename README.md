# Laravel OpenAPI Validation

Validates HTTP requests and responses against an OpenAPI document in Laravel and Lumen.

Install `nanovisionpl/laravel-openapi-validation` with Composer. When installing from GitHub VCS, require `dev-main` to follow `main`. Laravel discovers the service provider; in Lumen register `Nanovision\OpenApiValidation\OpenApiValidationServiceProvider` in `bootstrap/app.php` to enable the optional configuration.

```php
use Nanovision\OpenApiValidation\OpenApiValidator;

$validator = new OpenApiValidator();
$validator->validateRequest($request, $schemaPath);
$validator->validateResponse($request, $response, $schemaPath);
```

Pass paths such as `['items']` to `validateRequest()` to validate list entries independently. It returns validation exceptions keyed by the original record index and throws if the request envelope fails. `validateResponse()` throws if the response fails validation.

Run `php artisan openapi:publish-config` to override the default `schema_directory` (`resources/openapi/specs`). The package validator accepts the schema path explicitly; an application adapter can use this setting when resolving that path.
