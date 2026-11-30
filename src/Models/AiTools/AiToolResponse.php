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

/**
 * Response of an AI Tool: always the same keys, whether it succeeded or not
 *
 * success, error (code & message), data (items), meta, raw, logs.
 * Built with success() or failure(), sent with toArray(), rebuilt with fromArray().
 */
class AiToolResponse
{
    /**
     * Tool executed without error
     */
    private bool $success;

    /**
     * Error code, one of SplAiToolErrors
     */
    private ?string $errorCode;

    /**
     * Error message, written so the caller can fix its request
     */
    private ?string $errorMessage;

    /**
     * Returned items, each keyed by output field id
     *
     * @var array<int, array<string, mixed>>
     */
    private array $data;

    /**
     * Raw output, when the tool declares one
     *
     * @var mixed
     */
    private $raw;

    /**
     * Response metadata: tool, capability, count, truncated, duration, rawTruncated...
     *
     * @var array<string, mixed>
     */
    private array $meta;

    /**
     * Splash logs collected while executing
     *
     * @var array<string, mixed>
     */
    private array $logs = array();

    /**
     * Use success(), failure() or fromArray()
     *
     * @param array<int, array<string, mixed>> $data
     * @param mixed                            $raw
     * @param array<string, mixed>             $meta
     */
    private function __construct(bool $success, array $data, $raw, array $meta, ?string $code, ?string $message)
    {
        $this->success = $success;
        $this->data = $data;
        $this->raw = $raw;
        $this->errorCode = $code;
        $this->errorMessage = $message;
        $this->meta = $meta + array(
            "tool" => null,
            "capability" => null,
            "fingerprint" => null,
            "count" => count($data),
            "truncated" => false,
            "duration" => 0,
            "rawTruncated" => false,
        );
    }

    //====================================================================//
    // BUILDERS
    //====================================================================//

    /**
     * Build the response of a successful execution
     *
     * Items are filtered on the declared outputs and truncated to the limit;
     * a raw output over its size limit is dropped, never cut.
     *
     * @param mixed $items Items returned by the tool
     * @param mixed $raw   Raw output, already masked
     */
    public static function success(AiToolDescription $description, $items, $raw = null, int $duration = 0): self
    {
        $filtered = $description->filterItems($items);
        $data = array_slice($filtered, 0, $description->getMaxItems());
        $rawTruncated = $description->isRawEnabled()
            && (strlen((string) json_encode($raw)) > $description->getRawMaxBytes())
        ;

        return new self(
            true,
            $data,
            ($description->isRawEnabled() && !$rawTruncated) ? $raw : null,
            self::describe($description) + array(
                "count" => count($data),
                "truncated" => count($filtered) > count($data),
                "duration" => $duration,
                "rawTruncated" => $rawTruncated,
            ),
            null,
            null
        );
    }

    /**
     * Build the response of a failed execution
     *
     * @param string $code One of SplAiToolErrors
     */
    public static function failure(string $code, string $message, ?AiToolDescription $description = null): self
    {
        return new self(false, array(), null, $description ? self::describe($description) : array(), $code, $message);
    }

    //====================================================================//
    // SERIALIZATION
    //====================================================================//

    /**
     * Rebuild a Response from its array form, as received through the webservice
     *
     * With the tool definition, items get their declared types back.
     *
     * @param array<string, mixed> $response
     */
    public static function fromArray(array $response, ?AiToolDescription $description = null): self
    {
        $error = is_array($response["error"] ?? null) ? $response["error"] : array();
        $self = new self(
            !empty($response["success"]),
            self::toItems($response["data"] ?? null, $description),
            empty($response["raw"]) ? null : $response["raw"],
            self::toMeta($response["meta"] ?? null),
            self::toNullableString($error["code"] ?? null),
            self::toNullableString($error["message"] ?? null)
        );
        if (is_array($response["logs"] ?? null)) {
            $self->logs = $response["logs"];
        }

        return $self;
    }

    /**
     * @return array{
     *     success: bool,
     *     error: null|array{code: null|string, message: null|string},
     *     data: array<int, array<string, mixed>>,
     *     meta: array<string, mixed>,
     *     raw: mixed,
     *     logs: array<string, mixed>
     * }
     */
    public function toArray(): array
    {
        return array(
            "success" => $this->success,
            "error" => $this->success
                ? null
                : array("code" => $this->errorCode, "message" => $this->errorMessage),
            "data" => $this->data,
            "meta" => $this->meta,
            "raw" => $this->raw,
            "logs" => $this->logs,
        );
    }

    //====================================================================//
    // GETTERS & SETTERS
    //====================================================================//

    /**
     * Tool executed without error
     */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * Error code, one of SplAiToolErrors
     */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * Error message
     */
    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    /**
     * Returned items, each keyed by output field id
     *
     * @return array<int, array<string, mixed>>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Raw output, when the tool declares one
     *
     * @return mixed
     */
    public function getRaw()
    {
        return $this->raw;
    }

    /**
     * Response metadata, or one of its values
     *
     * @return mixed
     */
    public function getMeta(?string $key = null)
    {
        return $key ? ($this->meta[$key] ?? null) : $this->meta;
    }

    /**
     * Add a metadata, i.e. the server the response comes from
     *
     * @param mixed $value
     */
    public function setMeta(string $key, $value): self
    {
        $this->meta = array($key => $value) + $this->meta;

        return $this;
    }

    /**
     * Give items their declared types back, once the tool definition is known
     */
    public function retype(AiToolDescription $description): self
    {
        $this->data = $description->filterItems($this->data);

        return $this;
    }

    /**
     * Splash logs collected while executing
     *
     * @return array<string, mixed>
     */
    public function getLogs(): array
    {
        return $this->logs;
    }

    /**
     * Attach the Splash logs collected while executing
     *
     * @param array<string, mixed> $logs
     */
    public function setLogs(array $logs): self
    {
        $this->logs = $logs;

        return $this;
    }

    //====================================================================//
    // INTERNALS
    //====================================================================//

    /**
     * Rebuild items: typed from the definition when given, else as received
     *
     * @param mixed $items
     *
     * @return array<int, array<string, mixed>>
     */
    private static function toItems($items, ?AiToolDescription $description): array
    {
        if ($description) {
            return $description->filterItems($items);
        }

        return array_values(array_filter(is_array($items) ? $items : array(), "is_array"));
    }

    /**
     * The webservice flattens scalars: restore metadata types
     *
     * @param mixed $meta
     *
     * @return array<string, mixed>
     */
    private static function toMeta($meta): array
    {
        $meta = is_array($meta) ? $meta : array();
        foreach (array("count", "duration") as $key) {
            $meta[$key] = is_numeric($meta[$key] ?? null) ? (int) $meta[$key] : 0;
        }
        foreach (array("truncated", "rawTruncated") as $key) {
            $meta[$key] = !empty($meta[$key]);
        }
        foreach (array("tool", "capability") as $key) {
            $meta[$key] = empty($meta[$key]) ? null : $meta[$key];
        }

        return $meta;
    }

    /**
     * Cast to a non empty string, or null
     *
     * @param mixed $value
     */
    private static function toNullableString($value): ?string
    {
        return (is_scalar($value) && ("" !== (string) $value)) ? (string) $value : null;
    }

    /**
     * Metadata identifying the tool
     *
     * @return array{tool: string, capability: null|string}
     */
    private static function describe(AiToolDescription $description): array
    {
        return array(
            "tool" => $description->getType(),
            "capability" => $description->getCapability(),
            "fingerprint" => $description->getFingerprint(),
        );
    }
}
