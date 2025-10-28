<?php

namespace App\Exceptions;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler
{
    public function __invoke(Exceptions $exceptions): Exceptions
    {
        // Обработка кастомных исключений
        $this->renderCustomExceptions($exceptions);

        // Обработка стандартных исключений Laravel
        $this->renderStandardExceptions($exceptions);

        // Обработка всех остальных исключений
        $this->renderFallback($exceptions);

        // Настройка отчетов (логирование)
        $this->configureReporting($exceptions);

        return $exceptions;
    }

    /**
     * Обработка кастомных исключений приложения
     */
    protected function renderCustomExceptions(Exceptions $exceptions): void
    {
        $exceptions->renderable(
            fn (UserNotFoundException $e, Request $request) => $this->apiResponse(
                message: $e->getMessage(),
                code: 404,
                type: 'USER_NOT_FOUND'
            )
        );

        $exceptions->renderable(
            fn (InsufficientFundsException $e, Request $request) => $this->apiResponse(
                message: $e->getMessage(),
                code: 409,
                type: 'INSUFFICIENT_FUNDS'
            )
        );

        $exceptions->renderable(
            fn (TransactionException $e, Request $request) => $this->apiResponse(
                message: 'Internal server error',
                code: 500,
                type: 'INTERNAL_ERROR'
            )
        );

        $exceptions->renderable(
            fn (\InvalidArgumentException $e, Request $request) => $this->apiResponse(
                message: $e->getMessage(),
                code: 422,
                type: 'INVALID_ARGUMENT'
            )
        );
    }

    /**
     * Обработка стандартных исключений Laravel
     */
    protected function renderStandardExceptions(Exceptions $exceptions): void
    {
        $exceptions->renderable(
            fn (AuthenticationException $e, Request $request) => $this->apiResponse(
                message: 'Unauthorized',
                code: 401,
                type: 'UNAUTHORIZED'
            )
        );

        $exceptions->renderable(
            fn (ValidationException $e, Request $request) => $this->apiResponse(
                message: 'Validation failed',
                code: 422,
                type: 'VALIDATION_ERROR',
                errors: $e->errors()
            )
        );

        $exceptions->renderable(
            fn (ModelNotFoundException $e, Request $request) => $this->apiResponse(
                message: 'Resource not found',
                code: 404,
                type: 'NOT_FOUND'
            )
        );

        $exceptions->renderable(
            fn (NotFoundHttpException $e, Request $request) => $this->apiResponse(
                message: 'Endpoint not found',
                code: 404,
                type: 'ENDPOINT_NOT_FOUND'
            )
        );
    }

    /**
     * Обработка всех остальных исключений
     */
    protected function renderFallback(Exceptions $exceptions): void
    {
        $exceptions->renderable(
            fn (Throwable $e, Request $request) => $this->handleUnknownException($e, $request)
        );
    }

    /**
     * Обработка неизвестных исключений
     */
    protected function handleUnknownException(Throwable $e, Request $request): ?JsonResponse
    {
        // Логируем все неизвестные исключения
        \Log::error('Unhandled exception', [
            'exception' => get_class($e),
            'message' => $e->getMessage(),
            'url' => $request->url(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        // Для API запросов возвращаем JSON
        if ($request->is('api/*') || $request->expectsJson()) {
            $statusCode = $this->getHttpStatusCode($e);
            $message = $this->getErrorMessage($e, $statusCode);

            return $this->apiResponse(
                message: $message,
                code: $statusCode,
                type: 'UNKNOWN_ERROR'
            );
        }

        // Для web запросов возвращаем null, чтобы Laravel использовал стандартную обработку
        return null;
    }

    /**
     * Определение HTTP статус кода для исключения
     */
    protected function getHttpStatusCode(Throwable $e): int
    {
        if (method_exists($e, 'getStatusCode')) {
            return $e->getStatusCode();
        }

        if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
            return $e->getStatusCode();
        }

        return 500;
    }

    /**
     * Получение сообщения об ошибке
     */
    protected function getErrorMessage(Throwable $e, int $statusCode): string
    {
        // В production не показываем детали 500 ошибок
        if ($statusCode === 500 && !config('app.debug')) {
            return 'Internal server error';
        }

        return $e->getMessage() ?: 'An error occurred';
    }

    /**
     * Настройка отчетов (логирование)
     */
    protected function configureReporting(Exceptions $exceptions): void
    {
        // Отчет для всех исключений
        $exceptions->reportable(function (Throwable $e) {
            \Log::error('Exception reported', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        });

        // Игнорируем некоторые исключения для отчетов
        $exceptions->dontReport([
            \Illuminate\Auth\AuthenticationException::class,
            \Illuminate\Auth\Access\AuthorizationException::class,
            \Illuminate\Validation\ValidationException::class,
        ]);
    }

    /**
     * Универсальный метод для формирования JSON ответа
     */
    protected function apiResponse(string $message, int $code, string $type, array $errors = []): JsonResponse
    {
        return ApiResponse::error(
            message: $message,
            code: $code,
            errors: $errors,
            type: $type
        );
    }
}
