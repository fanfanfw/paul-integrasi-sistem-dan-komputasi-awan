<?php

namespace Cotton;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ProblemDetails
{
    public static function render(Throwable $error, Request $request): ?JsonResponse
    {
        if (! $request->is('api', 'api/*')) {
            return null;
        }

        $status = match (true) {
            $error instanceof ValidationException => $error->status,
            $error instanceof HttpExceptionInterface => $error->getStatusCode(),
            default => 500,
        };
        $title = Response::$statusTexts[$status] ?? 'API Error';
        $headers = $error instanceof HttpExceptionInterface ? $error->getHeaders() : [];
        $detail = $status === 500 ? 'Terjadi galat internal.' : ($error->getMessage() ?: $title);

        return response()->json([
            'type' => 'about:blank',
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => '/'.$request->path(),
        ], $status, ['Content-Type' => 'application/problem+json'] + $headers);
    }
}
