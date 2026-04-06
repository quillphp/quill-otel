<?php

declare(strict_types=1);

namespace Quill\Otel;

use Quill\Contracts\ConfigurableMiddleware;
use Quill\Contracts\MiddlewareInterface;
use Quill\Http\Request;
use Quill\Http\HttpResponse;
use OpenTelemetry\API\Trace\TracerInterface;
use OpenTelemetry\API\Trace\SpanKind;
use OpenTelemetry\API\Trace\StatusCode;

/**
 * OpenTelemetry observability middleware for Quill.
 * Provides distributed tracing for API requests.
 */
class Otel implements MiddlewareInterface
{
    use ConfigurableMiddleware;

    /** @var array<string, mixed> */
    protected array $config = [];

    private TracerInterface $tracer;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge(self::defaults(), $config);
        $this->tracer = $this->config['tracer'];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function defaults(): array
    {
        return [
            'tracer'        => null, // REQUIRED: TracerInterface
            'name'          => 'quill.request',
            'attributes'    => [],
        ];
    }

    public function handle(Request $request, callable $next): mixed
    {
        $span = $this->tracer->spanBuilder($this->config['name'])
            ->setSpanKind(SpanKind::KIND_SERVER)
            ->setAttribute('http.method', $request->method())
            ->setAttribute('http.url', $request->path())
            ->setAttribute('http.target', $request->path())
            ->startSpan();

        $scope = $span->activate();

        try {
            /** @var mixed $response */
            $response = $next($request);

            if ($response instanceof HttpResponse) {
                $span->setAttribute('http.status_code', $response->status);
                if ($response->status >= 400) {
                    $span->setStatus(StatusCode::STATUS_ERROR);
                }
            }

            return $response;
        } catch (\Throwable $e) {
            $span->setStatus(StatusCode::STATUS_ERROR, $e->getMessage());
            $span->recordException($e);
            throw $e;
        } finally {
            $span->end();
            $scope->detach();
        }
    }
}
