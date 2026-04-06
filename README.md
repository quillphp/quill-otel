# Quill OpenTelemetry Middleware

Distributed tracing for the [Quill PHP Framework](https://quillphp.com). Powered by [OpenTelemetry PHP](https://opentelemetry.io/).

## Installation

```bash
composer require quillphp/otel
```

## Usage

```php
use Quill\Otel\Otel;
use OpenTelemetry\API\Trace\TracerInterface;

$tracer = $container->get(TracerInterface::class);

$app->use(Otel::new([
    'tracer' => $tracer,
]));
```

## Configuration

| Option | Default | Description |
|---|---|---|
| \`name\` | \`'quill.request'\` | The name of the server span. |
| \`attributes\` | \`[]\` | Additional static attributes for each span. |

## License

MIT
