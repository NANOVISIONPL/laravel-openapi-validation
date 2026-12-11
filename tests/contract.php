<?php

declare(strict_types=1);

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use League\OpenAPIValidation\PSR7\Exception\ValidationFailed;
use Nanovision\OpenApiValidation\OpenApiValidator;
use Nanovision\OpenApiValidation\ValidationMessage;

require dirname(__DIR__) . '/vendor/autoload.php';

function check(bool $valid, string $message): void
{
    if (!$valid) {
        throw new RuntimeException($message);
    }
}

function jsonRequest(string $path, array $data): Request
{
    return Request::create(
        'http://example.test' . $path,
        'POST',
        server: ['CONTENT_TYPE' => 'application/json'],
        content: json_encode($data, JSON_THROW_ON_ERROR),
    );
}

$schema = __DIR__ . '/schema.yaml';
$validator = new OpenApiValidator();
$request = jsonRequest('/records', ['items' => [['number' => 1], ['number' => 'wrong'], ['number' => 3]]]);
$errors = $validator->validateRequest($request, $schema, ['items']);
check(array_keys($errors) === [1], 'Only the invalid record should be reported at its original index');
check(str_contains(ValidationMessage::format($errors[1]), 'number'), 'Record error should identify the property');
check($validator->validateRequest(jsonRequest('/records', ['items' => [['number' => 1]]]), $schema, ['items']) === [], 'Valid records should pass');

$root = jsonRequest('/list', [['number' => 'wrong'], ['number' => 2]]);
check(array_keys($validator->validateRequest($root, $schema, [''])) === [0], 'A top-level list should be validated record by record');

try {
    $validator->validateRequest(jsonRequest('/records', ['items' => 'wrong']), $schema, ['items']);
    throw new RuntimeException('An invalid envelope should throw');
} catch (ValidationFailed) {
}

$validator->validateResponse($request, new JsonResponse(['accepted' => 2]), $schema);
try {
    $validator->validateResponse($request, new JsonResponse(['accepted' => 'wrong']), $schema);
    throw new RuntimeException('An invalid response should throw');
} catch (ValidationFailed) {
}

echo "OpenAPI validation contracts passed.\n";
