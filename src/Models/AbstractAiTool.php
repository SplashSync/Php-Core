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

namespace Splash\Core\Models;

use Exception;
use Splash\Core\Components\FieldsFactory;
use Splash\Core\Dictionary\AiTools\SplAiToolErrors;
use Splash\Core\Dictionary\AiTools\SplAiToolKinds;
use Splash\Core\Interfaces\AiTools\AiToolInterface;
use Splash\Core\Interfaces\AiTools\CapabilityAwareInterface;
use Splash\Core\Interfaces\AiTools\CapabilityInterface;
use Splash\Core\Models\AiTools\AiToolDescription;
use Splash\Core\Models\AiTools\AiToolResponse;

/**
 * Base Class for AI Tools exposed by a Splash server
 *
 * A Tool either implements a Capability (CapabilityAwareInterface), and takes its whole
 * definition from it, or declares its own inputs and outputs. The server only writes run(): input
 * validation, kind rules, outputs filtering and truncation are done here.
 *
 * @phpstan-import-type AiToolKind from SplAiToolKinds
 */
abstract class AbstractAiTool implements AiToolInterface
{
    /**
     * Tool Disable Flag
     */
    protected static bool $disabled = false;

    /**
     * Tool Type: unique name on the server
     */
    protected static string $toolType = __CLASS__;

    /**
     * Tool Name
     */
    protected static string $name = __CLASS__;

    /**
     * Tool Description, written for AI agents
     */
    protected static string $description = __CLASS__;

    /**
     * Tool Kind
     *
     * @var AiToolKind
     */
    protected static string $kind = SplAiToolKinds::READ;

    /**
     * Max. number of items returned by a call
     */
    protected static int $maxItems = 20;

    /**
     * Seconds a response may be kept in cache by the caller. Required for a resource.
     */
    protected static int $cacheTtl = 0;

    /**
     * Tool handles personal or sensitive data
     */
    protected static bool $sensitive = false;

    /**
     * Raw output: enabled flag & max. size in bytes. One item per call.
     *
     * @var array{enabled: bool, maxBytes: int}
     */
    protected static array $raw = array("enabled" => false, "maxBytes" => 65536);

    /**
     * Keys masked in raw outputs
     *
     * @var string[]
     */
    protected static array $rawMaskedKeys = array("password", "passwd", "token", "secret", "apikey", "api_key");

    //====================================================================//
    // PUBLIC API
    //====================================================================//

    /**
     * @inheritDoc
     */
    public static function isDisabled(): bool
    {
        return static::$disabled;
    }

    /**
     * @inheritDoc
     *
     * A Tool implementing a Capability takes the type of the Capability: same name on every server.
     * Otherwise defaults to the class name in snake case: ProductSheet => product_sheet
     */
    public function getType(): string
    {
        if ($this instanceof CapabilityAwareInterface) {
            return $this->getCapability()::getType();
        }
        if (__CLASS__ != static::$toolType) {
            return static::$toolType;
        }
        $baseName = (string) pathinfo(str_replace("\\", "/", static::class), PATHINFO_BASENAME);

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $baseName));
    }

    /**
     * @inheritDoc
     */
    final public function description(): AiToolDescription
    {
        $capability = $this->capability();

        return new AiToolDescription(array(
            "type" => $this->getType(),
            "name" => $capability ? $capability->getName() : static::$name,
            "description" => $capability ? $capability->getDescription() : static::$description,
            "kind" => $capability ? $capability::getKind() : static::$kind,
            "capability" => $capability ? $capability::getCode() : null,
            "version" => $capability ? $capability::getVersion() : null,
            "inputs" => $this->fieldsOf($capability, true),
            "outputs" => $this->fieldsOf($capability, false),
            "raw" => $capability ? array("enabled" => false) : static::$raw,
            "limits" => array(
                "maxItems" => $capability ? $capability->getMaxItems() : static::$maxItems,
                "cacheTtl" => $capability ? $capability->getCacheTtl() : static::$cacheTtl,
            ),
            "sensitive" => static::$sensitive,
            "disabled" => static::isDisabled(),
        ));
    }

    /**
     * @inheritDoc
     */
    final public function execute(array $inputs = array()): AiToolResponse
    {
        $start = microtime(true);

        //====================================================================//
        // Build the Definition
        try {
            $description = $this->description();
        } catch (Exception $exception) {
            return AiToolResponse::failure(SplAiToolErrors::EXECUTION_FAILED, $exception->getMessage());
        }

        //====================================================================//
        // Validate Inputs against the Definition
        try {
            $inputs = $description->filterInputs($inputs);
        } catch (Exception $exception) {
            return AiToolResponse::failure(SplAiToolErrors::INVALID_INPUTS, $exception->getMessage(), $description);
        }

        //====================================================================//
        // Execute
        try {
            $result = $this->run($inputs);
        } catch (Exception $exception) {
            return AiToolResponse::failure(SplAiToolErrors::EXECUTION_FAILED, $exception->getMessage(), $description);
        }
        //====================================================================//
        // Split Raw & Normalized Outputs
        $raw = null;
        if ($description->isRawEnabled()) {
            $raw = self::maskRaw($result["raw"] ?? null, static::$rawMaskedKeys);
            $result = $result["data"] ?? array();
        }

        return AiToolResponse::success(
            $description,
            $result,
            $raw,
            (int) round(1000 * (microtime(true) - $start))
        );
    }

    //====================================================================//
    // TO OVERRIDE
    //====================================================================//

    /**
     * Declare the Inputs of the Tool. Ignored when a Capability is implemented.
     *
     * @SuppressWarnings(UnusedFormalParameter)
     */
    protected function buildInputs(FieldsFactory $factory): void
    {
    }

    /**
     * Declare the Outputs of the Tool: fields of each returned item.
     * Ignored when a Capability is implemented.
     *
     * @SuppressWarnings(UnusedFormalParameter)
     */
    protected function buildOutputs(FieldsFactory $factory): void
    {
    }

    /**
     * Execute the Tool with validated inputs
     *
     * @param array<string, mixed> $inputs
     *
     * @throws Exception To fail with a message the caller will read
     *
     * @return array<int|string, mixed> List of items, each keyed by output field id.
     *                                  With a raw output: array("data" => items, "raw" => mixed)
     */
    abstract protected function run(array $inputs): array;

    //====================================================================//
    // INTERNALS
    //====================================================================//

    /**
     * Get the implemented Capability
     *
     * @throws Exception
     */
    private function capability(): ?CapabilityInterface
    {
        if (!$this instanceof CapabilityAwareInterface) {
            return null;
        }
        $class = $this->getCapability();
        if (!class_exists($class) || !is_subclass_of($class, CapabilityInterface::class)) {
            throw new Exception(sprintf("Invalid Capability Class: %s", $class));
        }

        return new $class();
    }

    /**
     * Build Inputs or Outputs fields definitions, from the Capability or from the Tool
     *
     * @return array<int, array<string, mixed>>
     */
    private function fieldsOf(?CapabilityInterface $capability, bool $inputs): array
    {
        $factory = new FieldsFactory();
        if ($capability) {
            $inputs ? $capability->buildInputs($factory) : $capability->buildOutputs($factory);
        } else {
            $inputs ? $this->buildInputs($factory) : $this->buildOutputs($factory);
        }
        $factory->build();
        if (empty($factory->getCollection()->count())) {
            return array();
        }

        return array_values($factory->publish() ?? array());
    }

    /**
     * Mask sensitive keys of a raw output, recursively
     *
     * @param mixed    $raw
     * @param string[] $maskedKeys
     *
     * @return mixed
     */
    private static function maskRaw($raw, array $maskedKeys)
    {
        if (!is_array($raw)) {
            return $raw;
        }
        foreach ($raw as $key => $value) {
            $normalized = strtolower((string) $key);
            foreach ($maskedKeys as $masked) {
                if (false !== strpos($normalized, $masked)) {
                    $raw[$key] = "***";

                    continue 2;
                }
            }
            $raw[$key] = self::maskRaw($value, $maskedKeys);
        }

        return $raw;
    }
}
