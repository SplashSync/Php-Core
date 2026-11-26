<?php

/*
 *  This file is part of SplashSync Project.
 *
 *  Copyright (C) Splash Sync  <www.splashsync.com>
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 *  For the full copyright and license information, please view the LICENSE
 *  file that was distributed with this source code.
 */

namespace Splash\Core\Models\AiTools;

use Exception;
use Splash\Core\Components\AiToolsValidator;
use Splash\Core\Dictionary\AiTools\SplAiToolKinds;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\ListsHelper;

/**
 * Definition of an AI Tool: what it is, what it takes, what it returns
 *
 * Built by the server, validated on construction, sent as an array and rebuilt
 * on the other side with fromArray(), which restores what the webservice flattens.
 *
 * @phpstan-import-type AiToolKind from SplAiToolKinds
 */
class AiToolDescription
{
    /**
     * Boolean properties of a field definition
     */
    private const FIELD_FLAGS = array(
        "required", "read", "write", "index", "inlist", "hlist", "log", "primary", "notest",
    );

    /**
     * Properties of a field definition that are null when empty
     */
    private const FIELD_NULLABLES = array("group", "itemtype", "itemprop", "tag");

    /**
     * Array properties of a field definition
     */
    private const FIELD_ARRAYS = array("choices", "asso", "options");

    /**
     * Tool Type: its unique name on the server
     */
    private string $type;

    /**
     * Tool Name
     */
    private string $name;

    /**
     * Tool Description, written for AI agents
     */
    private string $description;

    /**
     * Tool Kind
     *
     * @var AiToolKind
     */
    private string $kind;

    /**
     * Code of the implemented Capability, if any
     */
    private ?string $capability;

    /**
     * Version of the implemented Capability, if any
     */
    private ?int $version;

    /**
     * Inputs, as Splash fields definitions
     *
     * @var array<int, array<string, mixed>>
     */
    private array $inputs;

    /**
     * Outputs, as Splash fields definitions: fields of each returned item
     *
     * @var array<int, array<string, mixed>>
     */
    private array $outputs;

    /**
     * Tool also returns a raw, undeclared output
     */
    private bool $rawEnabled;

    /**
     * Max. size of the raw output, bytes
     */
    private int $rawMaxBytes;

    /**
     * Max. number of items returned by a call
     */
    private int $maxItems;

    /**
     * Seconds a response may be kept in cache by the caller
     */
    private int $cacheTtl;

    /**
     * Tool handles personal or sensitive data
     */
    private bool $sensitive;

    /**
     * Tool is disabled
     */
    private bool $disabled;

    /**
     * Fingerprint of the definition: structure only, no translated text
     */
    private string $fingerprint;

    /**
     * Build & validate a Tool Definition
     *
     * @param array<string, mixed> $definition Same keys as toArray(); fingerprint is computed when missing
     *
     * @throws Exception When the definition breaks the rules of its kind
     */
    public function __construct(array $definition)
    {
        $raw = self::toArrayValue($definition["raw"] ?? null);
        $limits = self::toArrayValue($definition["limits"] ?? null);

        $this->type = self::toStringValue($definition["type"] ?? null);
        $this->name = self::toStringValue($definition["name"] ?? null) ?: $this->type;
        $this->description = self::toStringValue($definition["description"] ?? null);
        $this->kind = self::toKind($this->type, self::toStringValue($definition["kind"] ?? null));
        $this->capability = self::toStringValue($definition["capability"] ?? null) ?: null;
        $this->version = $this->capability ? self::toIntValue($definition["version"] ?? null) : null;
        $this->inputs = self::toFields($definition["inputs"] ?? null);
        $this->outputs = self::toFields($definition["outputs"] ?? null);
        $this->rawEnabled = !$this->capability && !empty($raw["enabled"]);
        $this->rawMaxBytes = self::toIntValue($raw["maxBytes"] ?? null);
        $this->maxItems = self::toIntValue($limits["maxItems"] ?? null);
        $this->cacheTtl = self::toIntValue($limits["cacheTtl"] ?? null);
        $this->sensitive = $this->rawEnabled || !empty($definition["sensitive"]);
        $this->disabled = !empty($definition["disabled"]);
        if (empty($this->type)) {
            throw new Exception("An AI Tool requires a type");
        }
        //====================================================================//
        // Enforce the rules of the kind
        AiToolsValidator::validate($this->type, $this->kind, $this->inputs, $this->maxItems, $this->cacheTtl);
        //====================================================================//
        // Keep the received fingerprint: it identifies what the server declared
        $this->fingerprint = self::toStringValue($definition["fingerprint"] ?? null) ?: $this->computeFingerprint();
    }

    //====================================================================//
    // SERIALIZATION
    //====================================================================//

    /**
     * Rebuild a Definition from its array form, as received through the webservice
     *
     * @param array<string, mixed> $definition
     *
     * @throws Exception
     */
    public static function fromArray(array $definition): self
    {
        return new self($definition);
    }

    /**
     * @return array{
     *     type: string,
     *     name: string,
     *     description: string,
     *     kind: AiToolKind,
     *     capability: null|string,
     *     version: null|int,
     *     inputs: array<int, array<string, mixed>>,
     *     outputs: array<int, array<string, mixed>>,
     *     raw: array{enabled: bool, maxBytes: int},
     *     limits: array{maxItems: int, cacheTtl: int},
     *     sensitive: bool,
     *     disabled: bool,
     *     fingerprint: string
     * }
     */
    public function toArray(): array
    {
        return array(
            "type" => $this->type,
            "name" => $this->name,
            "description" => $this->description,
            "kind" => $this->kind,
            "capability" => $this->capability,
            "version" => $this->version,
            "inputs" => $this->inputs,
            "outputs" => $this->outputs,
            "raw" => array("enabled" => $this->rawEnabled, "maxBytes" => $this->rawMaxBytes),
            "limits" => array("maxItems" => $this->maxItems, "cacheTtl" => $this->cacheTtl),
            "sensitive" => $this->sensitive,
            "disabled" => $this->disabled,
            "fingerprint" => $this->fingerprint,
        );
    }

    //====================================================================//
    // GETTERS
    //====================================================================//

    /**
     * Tool Type: its unique name on the server
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Tool Name
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Tool Description, written for AI agents
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Tool Kind
     *
     * @return AiToolKind
     */
    public function getKind(): string
    {
        return $this->kind;
    }

    /**
     * Code of the implemented Capability, if any
     */
    public function getCapability(): ?string
    {
        return $this->capability;
    }

    /**
     * Version of the implemented Capability, if any
     */
    public function getVersion(): ?int
    {
        return $this->version;
    }

    /**
     * Inputs, as Splash fields definitions
     *
     * @return array<int, array<string, mixed>>
     */
    public function getInputs(): array
    {
        return $this->inputs;
    }

    /**
     * Outputs, as Splash fields definitions
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOutputs(): array
    {
        return $this->outputs;
    }

    /**
     * Tool also returns a raw, undeclared output
     */
    public function isRawEnabled(): bool
    {
        return $this->rawEnabled;
    }

    /**
     * Max. size of the raw output, bytes
     */
    public function getRawMaxBytes(): int
    {
        return $this->rawMaxBytes;
    }

    /**
     * Max. number of items returned by a call: one with a raw output
     */
    public function getMaxItems(): int
    {
        return $this->rawEnabled ? 1 : $this->maxItems;
    }

    /**
     * Seconds a response may be kept in cache by the caller
     */
    public function getCacheTtl(): int
    {
        return $this->cacheTtl;
    }

    /**
     * Tool handles personal or sensitive data
     */
    public function isSensitive(): bool
    {
        return $this->sensitive;
    }

    /**
     * Tool is disabled
     */
    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    /**
     * Tool is a resource or a resource template
     */
    public function isResource(): bool
    {
        return in_array($this->kind, SplAiToolKinds::RESOURCES, true);
    }

    /**
     * Tool changes something on the server
     */
    public function isWriting(): bool
    {
        return in_array($this->kind, SplAiToolKinds::WRITING, true);
    }

    /**
     * Tool implements a standard Capability
     */
    public function isCapability(): bool
    {
        return null !== $this->capability;
    }

    /**
     * Tool effect cannot be undone
     */
    public function isDestructive(): bool
    {
        return in_array($this->kind, SplAiToolKinds::DESTRUCTIVE, true);
    }

    /**
     * Fingerprint the server declared for this definition
     */
    public function getFingerprint(): string
    {
        return $this->fingerprint;
    }

    /**
     * Fingerprint computed from the definition: differs from the declared one when it was altered
     */
    public function computeFingerprint(): string
    {
        return hash("sha256", (string) json_encode(array(
            $this->type,
            $this->kind,
            $this->capability,
            $this->version,
            self::toShape($this->inputs),
            self::toShape($this->outputs),
            $this->rawEnabled,
            array($this->maxItems, $this->cacheTtl),
        )));
    }

    //====================================================================//
    // INPUTS & OUTPUTS
    //====================================================================//

    /**
     * Ids of the inputs, as expected in an execution
     *
     * @return string[]
     */
    public function getInputsIds(): array
    {
        return array_map(array(self::class, "toTopLevelKey"), $this->inputs);
    }

    /**
     * Keys of the outputs, as found in each returned item: a list counts for one key
     *
     * @return string[]
     */
    public function getOutputsIds(): array
    {
        return array_values(array_unique(array_map(array(self::class, "toTopLevelKey"), $this->outputs)));
    }

    /**
     * Keep declared inputs, verify required ones, give inline inputs as lists
     *
     * @param array<string, mixed> $inputs Received inputs
     *
     * @throws Exception When a required input is missing, or an inline input is not a list
     *
     * @return array<string, mixed>
     */
    public function filterInputs(array $inputs): array
    {
        $filtered = array();
        foreach ($this->inputs as $field) {
            $key = self::toTopLevelKey($field);
            if (array_key_exists($key, $inputs) && !in_array($inputs[$key], array(null, "", array()), true)) {
                //====================================================================//
                // An inline input is a list of values, whatever the form it was received in
                $filtered[$key] = (SplFields::INLINE === ($field["type"] ?? null))
                    ? self::toInlineList($key, $inputs[$key])
                    : $inputs[$key]
                ;

                continue;
            }
            if (!empty($field["required"])) {
                throw new Exception(sprintf("Missing required input: %s", $key));
            }
        }

        return $filtered;
    }

    /**
     * Keep declared outputs only on each item, with values cast to their declared type
     *
     * Outputs declared in a list are rows under the name of the list:
     * each row keeps the declared fields of the list only.
     *
     * @param mixed $items Items returned by the tool, or received through the webservice
     *
     * @return array<int, array<string, mixed>>
     */
    public function filterItems($items): array
    {
        $shape = self::toOutputsShape($this->outputs);
        $filtered = array();
        foreach (is_array($items) ? $items : array() as $item) {
            if (is_array($item)) {
                $filtered[] = self::filterValues($shape, $item);
            }
        }

        return $filtered;
    }

    //====================================================================//
    // INTERNALS
    //====================================================================//

    /**
     * Types of the outputs by key; for the fields of a list, types of the row fields by list name
     *
     * @param array<int, array<string, mixed>> $outputs
     *
     * @return array<string, array<string, string>|string>
     */
    private static function toOutputsShape(array $outputs): array
    {
        $shape = array();
        foreach ($outputs as $field) {
            $fieldId = self::toStringValue($field["id"] ?? null);
            $fieldType = self::toStringValue($field["type"] ?? null);
            $listName = ListsHelper::listName($fieldId);
            if (!$listName) {
                $shape[$fieldId] = $fieldType;

                continue;
            }
            $rows = is_array($shape[$listName] ?? null) ? $shape[$listName] : array();
            $rowType = (string) (ListsHelper::fieldName($fieldType) ?: $fieldType);
            $rows[(string) ListsHelper::fieldName($fieldId)] = $rowType;
            $shape[$listName] = $rows;
        }

        return $shape;
    }

    /**
     * Keep the declared keys of an item, or of a list row, with typed values
     *
     * @param array<string, array<string, string>|string> $shape
     * @param array<int|string, mixed>                    $values
     *
     * @return array<string, mixed>
     */
    private static function filterValues(array $shape, array $values): array
    {
        $filtered = array();
        foreach (array_intersect_key($values, $shape) as $key => $value) {
            $type = $shape[$key];
            if (!is_array($type)) {
                $filtered[(string) $key] = self::toTypedValue($type, $value);

                continue;
            }
            //====================================================================//
            // A list: rows of declared fields only
            $rows = array();
            foreach (is_array($value) ? $value : array() as $row) {
                if (is_array($row)) {
                    $rows[] = self::filterValues($type, $row);
                }
            }
            $filtered[(string) $key] = $rows;
        }

        return $filtered;
    }

    /**
     * Cast a value to the PHP type of a Splash field type; empty is null
     *
     * @param mixed $value
     *
     * @return mixed
     */
    private static function toTypedValue(string $fieldType, $value)
    {
        if (null === $value || "" === $value) {
            return null;
        }
        if (!is_scalar($value)) {
            return $value;
        }
        switch ($fieldType) {
            case SplFields::INT:
                return (int) $value;
            case SplFields::DOUBLE:
                return (float) $value;
            case SplFields::BOOL:
                return !empty($value);
            default:
                return $value;
        }
    }

    /**
     * Top level key of a field in inputs or outputs: the list name for list fields
     *
     * @param array<string, mixed> $field Field definition
     */
    private static function toTopLevelKey(array $field): string
    {
        $fieldId = self::toStringValue($field["id"] ?? null);

        return (string) (ListsHelper::listName($fieldId) ?: $fieldId);
    }

    /**
     * Read an inline input as a list of values: a list, or its JSON form, nothing else
     *
     * @param mixed $value
     *
     * @throws Exception When the input is not a list of scalar values
     *
     * @return array<int, scalar>
     */
    private static function toInlineList(string $key, $value): array
    {
        //====================================================================//
        // JSON form: decoding never throws, a malformed text gives null
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        if (!is_array($value)) {
            throw new Exception(sprintf('Input %s must be a list of values, i.e. ["A", "B"]', $key));
        }
        $list = array();
        foreach ($value as $item) {
            if (!is_scalar($item)) {
                throw new Exception(sprintf("Input %s must be a list of simple values", $key));
            }
            $list[] = $item;
        }

        return $list;
    }

    /**
     * Normalize fields definitions: a list of valid fields
     *
     * @param mixed $fields
     *
     * @return array<int, array<string, mixed>>
     */
    private static function toFields($fields): array
    {
        $normalized = array();
        foreach (is_array($fields) ? $fields : array() as $field) {
            if (is_array($field) && !empty($field["id"]) && !empty($field["type"])) {
                $normalized[] = self::toField($field);
            }
        }

        return $normalized;
    }

    /**
     * The webservice flattens field properties: restore flags, empty values & lists
     *
     * @param array<int|string, mixed> $field
     *
     * @return array<string, mixed>
     */
    private static function toField(array $field): array
    {
        foreach (self::FIELD_FLAGS as $flag) {
            $field[$flag] = !empty($field[$flag]);
        }
        foreach (self::FIELD_NULLABLES as $nullable) {
            $field[$nullable] = empty($field[$nullable]) ? null : $field[$nullable];
        }
        foreach (self::FIELD_ARRAYS as $list) {
            $field[$list] = is_array($field[$list] ?? null) ? $field[$list] : array();
        }

        return $field;
    }

    /**
     * Structure of fields definitions, for the fingerprint
     *
     * @param array<int, array<string, mixed>> $fields
     *
     * @return array<string, array{string, bool}>
     */
    private static function toShape(array $fields): array
    {
        $shape = array();
        foreach ($fields as $field) {
            $shape[self::toStringValue($field["id"] ?? null)] = array(
                self::toStringValue($field["type"] ?? null),
                !empty($field["required"]),
            );
        }
        ksort($shape);

        return $shape;
    }

    /**
     * Verify a kind is known
     *
     * @throws Exception
     *
     * @return AiToolKind
     */
    private static function toKind(string $type, string $kind): string
    {
        foreach (SplAiToolKinds::ALL as $known) {
            if ($known === $kind) {
                return $known;
            }
        }

        throw new Exception(sprintf("Tool %s: unknown kind %s", $type, $kind));
    }

    /**
     * Safe cast to string
     *
     * @param mixed $value
     */
    private static function toStringValue($value): string
    {
        return is_scalar($value) ? (string) $value : "";
    }

    /**
     * Safe cast to int
     *
     * @param mixed $value
     */
    private static function toIntValue($value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * Safe cast to array
     *
     * @param mixed $value
     *
     * @return array<int|string, mixed>
     */
    private static function toArrayValue($value): array
    {
        return is_array($value) ? $value : array();
    }
}
