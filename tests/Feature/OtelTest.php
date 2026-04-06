<?php

namespace Quill\Otel\Tests\Feature;

use Quill\Otel\Tests\TestCase;
use Quill\Otel\Otel;
use Quill\Http\HttpResponse;

class OtelTest extends TestCase
{
    /**
     * Verify that the middleware starts and ends a span correctly during a request.
     */
    public function test_otel_span_management(): void
    {
        $tracer = $this->getMockBuilder(\OpenTelemetry\API\Trace\TracerInterface::class)->getMock();
        $span = $this->getMockBuilder(\OpenTelemetry\API\Trace\SpanInterface::class)->getMock();
        $spanBuilder = $this->getMockBuilder(\OpenTelemetry\API\Trace\SpanBuilderInterface::class)->getMock();
        $scope = $this->getMockBuilder(\OpenTelemetry\Context\ScopeInterface::class)->getMock();

        // Support fluent interface in builder
        $tracer->method('spanBuilder')->willReturn($spanBuilder);
        $spanBuilder->method('setSpanKind')->willReturnSelf();
        $spanBuilder->method('setAttribute')->willReturnSelf();
        $spanBuilder->method('startSpan')->willReturn($span);
        
        $span->method('activate')->willReturn($scope);
        
        $middleware = Otel::new([
            'tracer' => $tracer,
            'name'   => 'api.test'
        ]);
        
        $request = $this->createRequest('GET', '/profile');
        
        // EXPECTATION: end() MUST be called in finally
        $span->expects($this->once())->method('end');

        $response = $middleware->handle($request, $this->getNextHandler(200, ['status' => 'traced']));
        
        $this->assertEquals(200, $response->status);
    }

    /**
     * Verify that the middleware records spans even on non-200 responses.
     */
    public function test_otel_span_on_error(): void
    {
        $tracer = $this->getMockBuilder(\OpenTelemetry\API\Trace\TracerInterface::class)->getMock();
        $span = $this->getMockBuilder(\OpenTelemetry\API\Trace\SpanInterface::class)->getMock();
        $spanBuilder = $this->getMockBuilder(\OpenTelemetry\API\Trace\SpanBuilderInterface::class)->getMock();
        $scope = $this->getMockBuilder(\OpenTelemetry\Context\ScopeInterface::class)->getMock();

        $tracer->method('spanBuilder')->willReturn($spanBuilder);
        $spanBuilder->method('setSpanKind')->willReturnSelf();
        $spanBuilder->method('setAttribute')->willReturnSelf();
        $spanBuilder->method('startSpan')->willReturn($span);
        $span->method('activate')->willReturn($scope);
        
        $middleware = Otel::new(['tracer' => $tracer]);
        $request = $this->createRequest('DELETE', '/post/1');
        
        $span->expects($this->once())->method('end');

        $response = $middleware->handle($request, $this->getNextHandler(403, ['error' => 'forbidden']));
        
        $this->assertEquals(403, $response->status);
    }
}
