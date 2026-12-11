<?php

declare(strict_types=1);

namespace Nanovision\OpenApiValidation;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use League\OpenAPIValidation\PSR7\OperationAddress;
use League\OpenAPIValidation\PSR7\ValidatorBuilder;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class OpenApiValidator
{
    private array $requestValidators = [];
    private array $responseValidators = [];

    /**
     * Validate the request envelope, then each record in the first matching list.
     *
     * @param list<string> $recordPaths Use an empty path for a top-level list.
     * @param null|callable(ServerRequestInterface): ServerRequestInterface $prepare
     * @return array<int, Throwable> Record validation errors keyed by their original index.
     */
    public function validateRequest(Request $request, string $schema, array $recordPaths = [], ?callable $prepare = null): array
    {
        $body = $request->json()->all();
        $records = [];
        $recordPath = null;

        foreach ($recordPaths as $path) {
            $candidate = $path === '' ? $body : Arr::get($body, $path);
            if (is_array($candidate) && $candidate !== [] && array_is_list($candidate)) {
                $records = $candidate;
                $recordPath = $path;
                $body = $this->withRecords($body, $path, []);
                break;
            }
        }

        $this->validatePayload($request, $schema, $body, $prepare);

        $errors = [];
        foreach ($records as $index => $record) {
            try {
                $this->validatePayload($request, $schema, $this->withRecords($body, $recordPath, [$record]), $prepare);
            } catch (Throwable $error) {
                $errors[$index] = $error;
            }
        }

        return $errors;
    }

    public function validateResponse(Request $request, Response $response, string $schema): void
    {
        $validator = $this->responseValidators[$schema] ??= (new ValidatorBuilder())
            ->fromYamlFile($schema)
            ->getResponseValidator();
        $factory = new Psr17Factory();
        $psrResponse = (new PsrHttpFactory($factory, $factory, $factory, $factory))->createResponse($response);
        $operation = new OperationAddress('/' . $request->path(), strtolower($request->method()));

        $validator->validate($operation, $psrResponse);
    }

    private function withRecords(array $body, string $path, array $records): array
    {
        if ($path === '') {
            return $records;
        }

        Arr::set($body, $path, $records);

        return $body;
    }

    private function validatePayload(Request $request, string $schema, array $body, ?callable $prepare): void
    {
        $psrRequest = $this->createPsrRequest($request, $body);
        if ($prepare !== null) {
            $psrRequest = $prepare($psrRequest);
        }

        $validator = $this->requestValidators[$schema] ??= (new ValidatorBuilder())
            ->fromYamlFile($schema)
            ->getServerRequestValidator();
        $validator->validate($psrRequest);
    }

    private function createPsrRequest(Request $request, array $body): ServerRequestInterface
    {
        $factory = new Psr17Factory();
        $json = json_encode($body, JSON_THROW_ON_ERROR);
        $psrRequest = $factory->createServerRequest($request->getMethod(), $request->getUri())
            ->withQueryParams($request->query())
            ->withCookieParams($request->cookie());

        foreach ($request->headers->all() as $key => $values) {
            $psrRequest = $psrRequest->withHeader($key, $values);
        }

        $contentType = $request->headers->get('Content-Type') ?? '';
        if ($contentType === '') {
            $psrRequest = $psrRequest->withHeader('Content-Type', 'application/json');
        }
        if (str_contains($contentType, 'form-')) {
            return $psrRequest->withParsedBody($request->request->all());
        }

        return $psrRequest
            ->withHeader('Content-Length', (string) strlen($json))
            ->withBody($factory->createStream($json));
    }
}
