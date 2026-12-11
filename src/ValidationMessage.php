<?php

declare(strict_types=1);

namespace Nanovision\OpenApiValidation;

use Illuminate\Support\Str;
use League\OpenAPIValidation\Schema\Exception\KeywordMismatch;
use League\OpenAPIValidation\Schema\Exception\NotEnoughValidSchemas;
use Throwable;

final class ValidationMessage
{
    /**
     * @param list<string> $lowerPriorityPaths
     */
    public static function format(Throwable $error, array $lowerPriorityPaths = []): string
    {
        $collected = [];
        $queue = [$error];

        while ($queue !== []) {
            $current = array_shift($queue);
            $path = null;
            if (method_exists($current, 'dataBreadCrumb') && $current->dataBreadCrumb()) {
                $path = implode('.', $current->dataBreadCrumb()->buildChain());
            }

            $depth = $path ? substr_count($path, '.') : 0;
            $keyword = $current instanceof KeywordMismatch ? $current->keyword() : null;
            $score = $depth * 10;
            if ($keyword && !in_array($keyword, ['oneOf', 'anyOf', 'allOf', 'not'])) {
                $score += Str::contains($path ?? '', $lowerPriorityPaths) ? -1 : 5;
            }

            $collected[] = ['exception' => $current, 'path' => $path, 'score' => $score];

            if ($current instanceof NotEnoughValidSchemas) {
                foreach ($current->innerExceptions() as $inner) {
                    $queue[] = $inner;
                }
            }
            if ($current->getPrevious()) {
                $queue[] = $current->getPrevious();
            }
        }

        usort($collected, static fn (array $first, array $second): int => $second['score'] <=> $first['score']);

        $best = $collected[0];
        $exception = $best['exception'];
        $message = $exception->getMessage();
        if ($best['path']) {
            $message = $best['path'] . ': ' . $message;
        }
        $message = str_replace('Keyword validation failed:', '', $message);

        if (method_exists($exception, 'data')) {
            $data = $exception->data();
            if (is_scalar($data)) {
                $message .= ' (Value: ' . substr((string) $data, 0, 50) . ')';
            }
        }

        return $message;
    }
}
