# AI Tools Overview

AI Tools are operations a Splash server exposes to AI agents: a name, declared inputs, declared
outputs and an execution. They travel through the Splash webservice like Objects and Widgets, so
any client able to reach the server can list, describe and execute them.

A server declaring no tool is unchanged: the feature is purely additive.

## What is an AI Tool?

An AI Tool is a PHP class that:

- Extends `AbstractAiTool`
- Declares its inputs and outputs with the `FieldsFactory`
- Implements `run()`, and nothing else
- Lives in the `Splash\Local\AiTools` namespace

Inputs validation, outputs filtering, retyping, truncation and error handling are done by the
abstract class.

## Minimal Tool Structure

```php
<?php

namespace Splash\Local\AiTools;

use Splash\Core\Components\FieldsFactory;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Models\AbstractAiTool;

class StockCheck extends AbstractAiTool
{
    //====================================================================//
    // Tool Definition
    //====================================================================//

    protected static string $name = "Stock check";
    protected static string $description = "Returns the current stock of a product, by reference (SKU).";
    protected static int $maxItems = 20;

    //====================================================================//
    // Inputs & Outputs
    //====================================================================//

    protected function buildInputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "sku", "Product reference")->isRequired();
    }

    protected function buildOutputs(FieldsFactory $factory): void
    {
        $factory->create(SplFields::VARCHAR, "sku", "Product reference")->isReadOnly();
        $factory->create(SplFields::INT, "stock", "Current stock level")->isReadOnly();
    }

    //====================================================================//
    // Execution
    //====================================================================//

    protected function run(array $inputs): array
    {
        $product = MyApp::findProductBySku($inputs["sku"]);
        if (!$product) {
            return array();
        }

        return array(
            array("sku" => $product->sku, "stock" => $product->stock),
        );
    }
}
```

`run()` returns a **list of items**, each keyed by output field id. Throw an `Exception` to fail
with a message the caller will read.

## Tool Definition

| Property | Default | Purpose |
|----------|---------|---------|
| `$toolType` | Class name in snake case (`StockCheck` gives `stock_check`) | Unique name on the server, the one an agent calls |
| `$name` | | Short title |
| `$description` | | Written for AI agents: what it returns, what each input means |
| `$kind` | `read` | Nature of the tool, see [Kinds](#kinds) |
| `$maxItems` | `20` | Max. number of items returned by a call |
| `$cacheTtl` | `0` | Seconds a response may be cached by the caller |
| `$sensitive` | `false` | Tool handles personal or sensitive data |
| `$raw` | disabled | Raw output, see [Raw Output](#raw-output) |
| `$disabled` | `false` | Hide the tool |

## Kinds

Kinds are constants of `Splash\Core\Dictionary\AiTools\SplAiToolKinds`. The rules of each kind are
checked when the definition is built: a tool breaking them is refused.

| Kind | Purpose | Rules |
|------|---------|-------|
| `READ` | Reads data of the server | |
| `AGGREGATE` | Returns totals and counts | |
| `ACTION` | Triggers an operation carrying no data | Writing |
| `CREATE` | Creates a business object as a draft | Writing |
| `UPDATE` | Changes an existing business object | Writing, targeted |
| `DELETE` | Deletes an existing business object | Writing, targeted, destructive |
| `RESOURCE` | Reference data: languages, currencies, warehouses | No input, `$cacheTtl` required |
| `RESOURCE_TEMPLATE` | Content addressed by its inputs: a page, a record sheet | Inputs all required, simple types |

**Writing** tools take references and quantities, never copyable values. These input types are
refused: `text`, `mvarchar`, `mtext`, `price`, `double`, `file`, `image`, `stream`, `inline`,
`url`, `email`, `phone`. An agent can ask for 3 units of a SKU, it cannot write a description or
a price.

**Targeted** tools act on one existing object: at least one input must be required, it designates
the target.

**Resource templates** only accept `varchar`, `int`, `bool`, `date`, `lang`, `country` and
`currency` inputs, since they build an address.

## What the Abstract Does

On each execution, in this order:

1. Builds the definition and checks the rules of its kind.
2. Checks the inputs: unknown inputs are dropped, a missing required input fails.
3. Calls `run()` with the validated inputs.
4. Keeps only the declared outputs of each item, and gives each value its declared type.
5. Truncates the list to `$maxItems`.

An undeclared key never leaves the server, whatever `run()` returns.

### Inputs taking several values

Declare the input as an `inline` field. `run()` then always receives a list, even for one value.
The caller sends a list, or its JSON form. Anything else, a single value, CSV, a truncated JSON,
is refused with `invalid_inputs` before the tool runs.

```php
$factory->create(SplFields::INLINE, "skus", "Product references")->isRequired();
```

## Response

Every execution returns an `AiToolResponse`, success or not. It always carries the same six keys:

```json
{
    "success": true,
    "error": null,
    "data": [{"sku": "ABC-1", "stock": 42}],
    "meta": {"tool": "stock_check", "capability": null, "fingerprint": "9f2c...", "count": 1, "truncated": false, "duration": 12, "rawTruncated": false},
    "raw": null,
    "logs": []
}
```

`meta.fingerprint` is the fingerprint of the tool definition used to run it: a caller
that stored the definition compares it with its own copy to know whether to read the
definition again.

A failure is a response too:

```json
{
    "success": false,
    "error": {"code": "invalid_inputs", "message": "Missing required input: sku"},
    "data": [],
    "meta": {"tool": "stock_check", "capability": null, "fingerprint": "9f2c...", "count": 0, "truncated": false, "duration": 0, "rawTruncated": false},
    "raw": null,
    "logs": []
}
```

Error codes are constants of `SplAiToolErrors`:

| Code | Meaning |
|------|---------|
| `server_not_found` | The requested server does not exist |
| `tool_not_found` | The requested tool does not exist on this server |
| `invalid_inputs` | Inputs do not match the tool definition |
| `execution_failed` | The tool failed while executing |
| `invalid_response` | The response received from the server is not readable |

## Raw Output

A tool may return the record as stored by the application, next to its normalized outputs:

```php
protected static array $raw = array("enabled" => true, "maxBytes" => 65536);

protected function run(array $inputs): array
{
    $product = MyApp::findProductBySku($inputs["sku"]);

    return array(
        "data" => array(array("sku" => $product->sku)),
        "raw"  => $product->toArray(),
    );
}
```

Guards applied by the abstract:

- One item per call.
- Keys containing `password`, `passwd`, `token`, `secret`, `apikey` or `api_key` are replaced by
  `***`, at any depth. Override `$rawMaskedKeys` to change the list.
- Above `maxBytes` the raw output is dropped and `meta.rawTruncated` is true.

## Discovery

Tools are found without any registration: every class of the `AiTools/` folder of the local
module is a tool, unless `isDisabled()` returns true.

To provide tools another way, make the Local Class implement
`Splash\Core\Interfaces\Local\AiToolsProviderInterface`:

```php
public function aiTools(): array;                      // List of tool types
public function aiTool(string $toolType): AiToolInterface;
```

## Using Tools From PHP

```php
use Splash\Core\Client\Splash;

$types = Splash::aiTools();                            // array("stock_check", ...)
$tool = Splash::aiTool("stock_check");                 // Throws on an unknown type

$description = $tool->description();                   // AiToolDescription
$response = $tool->execute(array("sku" => "ABC-1"));   // AiToolResponse

if ($response->isSuccess()) {
    $items = $response->getData();
} else {
    $code = $response->getErrorCode();
    $message = $response->getErrorMessage();
}
```

`AiToolDescription` and `AiToolResponse` both offer `toArray()` and `fromArray()`. The webservice
turns every value into a string: `fromArray()` restores lists, booleans, integers and empty
values on the receiving side.

## Webservice

The `AiTools` service (`SplServices::AI_TOOLS`) handles three tasks, constants of
`SplAiToolsMethods`:

| Task | Returns |
|------|---------|
| `LIST` | Types of the tools of the server |
| `DEFINITION` | The definition of one tool |
| `EXECUTE` | The response of one execution |

## Next Steps

- [Capabilities & Resources](capabilities.md) - Standard tools shared by servers, reference data
