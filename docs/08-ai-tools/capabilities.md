# Capabilities & Resources

## Capabilities

A tool is either **specific** to a server, or the implementation of a **capability**.

A capability is a standard definition: a code, a version, a kind, inputs and outputs. Every server
implementing it answers the same question the same way, so an agent learns it once and uses it on
any server.

| | Specific tool | Capability tool |
|---|---|---|
| Type | Class name in snake case, or `$toolType` | Given by the capability |
| Definition | Declared by the tool | Taken from the capability |
| Marker | None | Implements `CapabilityAwareInterface` |
| `description()->isCapability()` | `false` | `true` |
| Raw output | Allowed | Disabled |

### Defining a Capability

Extend `Splash\Core\Models\AbstractCapability`. Defaults: version `1`, kind `READ`, 20 items, no
cache, and a tool type built from the whole code: `Splash.Capabilities.Stock.Check` gives
`splash_capabilities_stock_check`. Override `getType()` to give another one.

```php
<?php

namespace Splash\Capabilities\Stock;

use Splash\Core\Components\FieldsFactory;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Models\AbstractCapability;

class Check extends AbstractCapability
{
    public static function getCode(): string
    {
        return "Splash.Capabilities.Stock.Check";
    }

    public function getName(): string
    {
        return "Stock check";
    }

    public function getDescription(): string
    {
        return "Returns the current stock of products, by reference (SKU).";
    }

    public function buildInputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "sku", "Product reference")->isRequired();
    }

    public function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "sku", "Product reference")->isReadOnly();
        $factory->create(SplFields::INT, "stock", "Current stock level")->isReadOnly();
    }
}
```

The code is stable. Removing a field or changing a type bumps `getVersion()`.

### Implementing a Capability

Implement `CapabilityAwareInterface` and return the capability class. The tool only writes
`run()`:

```php
<?php

namespace Splash\Local\AiTools;

use Splash\Capabilities\Stock\Check;
use Splash\Core\Interfaces\AiTools\CapabilityAwareInterface;
use Splash\Core\Models\AbstractAiTool;

class StockCheck extends AbstractAiTool implements CapabilityAwareInterface
{
    public function getCapability(): string
    {
        return Check::class;
    }

    protected function run(array $inputs): array
    {
        // Return items keyed by the capability outputs ids
    }
}
```

Type, name, description, kind, inputs, outputs and limits come from the capability. The type is
the same on every server: `Splash.Capabilities.Stock.Check` is always exposed as
`splash_capabilities_stock_check`, whatever the class of the tool is called. The static
properties and the `buildInputs()` / `buildOutputs()` of the tool are ignored.

### Fingerprint

Each definition carries a fingerprint: a SHA-256 hash of its structure only, no translated text.
It covers the type, the kind, the capability and its version, the id, type and required flag of
every input and output, the raw flag and the limits.

A caller keeps it to detect that a tool changed since it was last described. `getFingerprint()`
returns the one the server declared, `computeFingerprint()` computes it again from the received
definition: they differ when the definition was altered on the way.

## Resources

Resources are tools of a dedicated kind: content an agent reads rather than calls. They follow
the same format, the same response and the same discovery as any tool.

### Resource

Reference data of the server. No input, and a cache lifetime:

```php
class Warehouses extends AbstractAiTool
{
    protected static string $name = "Warehouses";
    protected static string $description = "Warehouses of this shop, with their code.";
    protected static string $kind = SplAiToolKinds::RESOURCE;
    protected static int $cacheTtl = 3600;

    protected function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "code", "Code")->isReadOnly();
        $factory->create(SplFields::VARCHAR, "name", "Name")->isReadOnly();
    }

    protected function run(array $inputs): array
    {
        return MyApp::listWarehouses();
    }
}
```

### Resource Template

Content addressed by its inputs, as the variables of an url. Every input is required and of a
simple type:

```php
class ProductSheet extends AbstractAiTool
{
    protected static string $name = "Product sheet";
    protected static string $description = "Summary sheet of one product, by reference (SKU).";
    protected static string $kind = SplAiToolKinds::RESOURCE_TEMPLATE;

    protected function buildInputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "sku", "Product reference")->isRequired();
    }

    protected function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "title", "Title")->isReadOnly();
        $factory->create(SplFields::TEXT, "contents", "Contents")->isReadOnly();
    }

    protected function run(array $inputs): array
    {
        return array(MyApp::buildProductSheet($inputs["sku"]));
    }
}
```

`description()->isResource()` is true for both kinds.
