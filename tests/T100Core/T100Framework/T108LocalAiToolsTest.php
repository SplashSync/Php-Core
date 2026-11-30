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

namespace Splash\Core\Tests\T100Core\T100Framework;

use Exception;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;
use Splash\Core\Client\Splash;
use Splash\Core\Components\FieldsFactory;
use Splash\Core\Dictionary\AiTools\SplAiToolErrors;
use Splash\Core\Dictionary\AiTools\SplAiToolKinds;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Interfaces\AiTools\AiToolInterface;
use Splash\Core\Interfaces\AiTools\CapabilityAwareInterface;
use Splash\Core\Models\AbstractAiTool;
use Splash\Core\Models\AiTools\AiToolDescription;
use Splash\Core\Models\AiTools\AiToolResponse;

/**
 * Core Test Suite - Verify Tools Availability, Definitions & Execution Rules
 *
 * @phpstan-import-type AiToolKind from SplAiToolKinds
 */
class T108LocalAiToolsTest extends TestCase
{
    /**
     * Tools of the Tools folder are detected, named in snake case
     *
     * @throws Exception
     */
    public function testLocalToolsExists(): void
    {
        Assert::assertEquals(
            array("dummy_languages", "dummy_list", "dummy_page", "dummy_raw"),
            Splash::aiTools()
        );
        foreach (Splash::aiTools() as $toolType) {
            $tool = Splash::aiTool($toolType);
            Assert::assertInstanceOf(AiToolInterface::class, $tool);
            Assert::assertEquals($toolType, $tool->getType());
        }
    }

    /**
     * An unknown Tool is refused
     */
    public function testUnknownToolIsRefused(): void
    {
        $this->expectException(Exception::class);
        Splash::aiTool("not_a_tool");
    }

    /**
     * Definition holds every expected key, and a stable fingerprint
     *
     * @throws Exception
     */
    public function testDefinition(): void
    {
        $description = Splash::aiTool("dummy_list")->description();
        Assert::assertEquals("dummy_list", $description->getType());
        Assert::assertEquals("Dummy list", $description->getName());
        Assert::assertEquals(SplAiToolKinds::READ, $description->getKind());
        Assert::assertNull($description->getCapability());
        Assert::assertFalse($description->isCapability());
        Assert::assertNull($description->getVersion());
        Assert::assertEquals(array("prefix", "count"), $description->getInputsIds());
        Assert::assertEquals(array("name", "rank"), array_column($description->getOutputs(), "id"));
        Assert::assertEquals(5, $description->getMaxItems());
        Assert::assertEquals(0, $description->getCacheTtl());
        Assert::assertFalse($description->isSensitive());
        Assert::assertFalse($description->isResource());
        Assert::assertFalse($description->isWriting());
        //====================================================================//
        // Fingerprint is stable, and differs from one tool to another
        Assert::assertEquals($description->getFingerprint(), $description->computeFingerprint());
        Assert::assertEquals(
            $description->getFingerprint(),
            Splash::aiTool("dummy_list")->description()->getFingerprint()
        );
        Assert::assertNotEquals(
            $description->getFingerprint(),
            Splash::aiTool("dummy_raw")->description()->getFingerprint()
        );
    }

    /**
     * A definition survives the webservice: everything flattened to strings, lists to maps
     *
     * @throws Exception
     */
    public function testDefinitionSerialization(): void
    {
        foreach (Splash::aiTools() as $toolType) {
            $description = Splash::aiTool($toolType)->description();
            $rebuilt = AiToolDescription::fromArray(self::flatten($description->toArray()));
            Assert::assertSame($description->toArray(), $rebuilt->toArray());
            Assert::assertEquals($rebuilt->getFingerprint(), $rebuilt->computeFingerprint());
        }
        //====================================================================//
        // An altered definition no longer matches its declared fingerprint
        $altered = Splash::aiTool("dummy_list")->description()->toArray();
        $altered["limits"]["maxItems"] = 500;
        $rebuilt = AiToolDescription::fromArray($altered);
        Assert::assertNotEquals($rebuilt->getFingerprint(), $rebuilt->computeFingerprint());
    }

    /**
     * Outputs are truncated to the limit, undeclared keys are removed
     *
     * @throws Exception
     */
    public function testExecutionFiltersAndTruncates(): void
    {
        $response = Splash::aiTool("dummy_list")->execute(array("prefix" => "item", "count" => 8, "unknown" => "x"));
        Assert::assertTrue($response->isSuccess());
        Assert::assertNull($response->getErrorCode());
        Assert::assertCount(5, $response->getData());
        Assert::assertSame(array("name" => "item-1", "rank" => 1), $response->getData()[0]);
        Assert::assertEquals("dummy_list", $response->getMeta("tool"));
        //====================================================================//
        // The fingerprint tells a caller whether its stored definition is outdated
        Assert::assertEquals(
            Splash::aiTool("dummy_list")->description()->getFingerprint(),
            $response->getMeta("fingerprint")
        );
        Assert::assertEquals(5, $response->getMeta("count"));
        Assert::assertTrue($response->getMeta("truncated"));
        Assert::assertNull($response->getRaw());
        //====================================================================//
        // Under the limit: nothing truncated
        $response = Splash::aiTool("dummy_list")->execute(array("prefix" => "item", "count" => 2));
        Assert::assertCount(2, $response->getData());
        Assert::assertFalse($response->getMeta("truncated"));
    }

    /**
     * A response always holds the same keys, and survives the webservice
     *
     * @throws Exception
     */
    public function testResponseSerialization(): void
    {
        $tool = Splash::aiTool("dummy_list");
        $response = $tool->execute(array("prefix" => "item", "count" => 2));
        Assert::assertEquals(
            array("success", "error", "data", "meta", "raw", "logs"),
            array_keys($response->toArray())
        );
        //====================================================================//
        // Rebuilt with the definition, items get their types back
        $rebuilt = AiToolResponse::fromArray(self::flatten($response->toArray()), $tool->description());
        Assert::assertSame($response->toArray(), $rebuilt->toArray());
        Assert::assertSame(1, $rebuilt->getData()[0]["rank"]);
        //====================================================================//
        // Same for a failure
        $failure = $tool->execute(array());
        Assert::assertEquals(
            array("success", "error", "data", "meta", "raw", "logs"),
            array_keys($failure->toArray())
        );
        $rebuilt = AiToolResponse::fromArray(self::flatten($failure->toArray()), $tool->description());
        Assert::assertSame($failure->toArray(), $rebuilt->toArray());
        //====================================================================//
        // Logs & metadata are attached by whoever relays the response
        $rebuilt->setLogs(array("err" => array("an error")))->setMeta("server", "node-1");
        Assert::assertEquals(array("err" => array("an error")), $rebuilt->toArray()["logs"]);
        Assert::assertEquals("node-1", $rebuilt->getMeta("server"));
    }

    /**
     * A missing required input fails with a readable error, nothing is executed
     *
     * @throws Exception
     */
    public function testMissingRequiredInputFails(): void
    {
        $response = Splash::aiTool("dummy_list")->execute(array("count" => 2));
        Assert::assertFalse($response->isSuccess());
        Assert::assertEquals(SplAiToolErrors::INVALID_INPUTS, $response->getErrorCode());
        Assert::assertEquals("Missing required input: prefix", $response->getErrorMessage());
        Assert::assertEmpty($response->getData());
        Assert::assertEquals("dummy_list", $response->getMeta("tool"));
        Assert::assertNotEmpty($response->getMeta("fingerprint"));
    }

    /**
     * Raw output: one item, sensitive keys masked, flagged sensitive, size limited
     *
     * @throws Exception
     */
    public function testRawOutput(): void
    {
        $tool = Splash::aiTool("dummy_raw");
        Assert::assertTrue($tool->description()->isSensitive());
        Assert::assertTrue($tool->description()->isRawEnabled());
        Assert::assertEquals(1, $tool->description()->getMaxItems());

        $response = $tool->execute(array("name" => "record"));
        Assert::assertTrue($response->isSuccess());
        Assert::assertEquals(array(array("name" => "record")), $response->getData());
        Assert::assertEquals(array(
            "name" => "record",
            "nested" => array("api_token" => "***", "label" => "visible"),
            "Password" => "***",
            "padding" => "",
        ), $response->getRaw());
        Assert::assertFalse($response->getMeta("rawTruncated"));
        //====================================================================//
        // Over the size limit: raw is dropped, and said so
        $response = $tool->execute(array("name" => "record", "padding" => 2048));
        Assert::assertTrue($response->isSuccess());
        Assert::assertNull($response->getRaw());
        Assert::assertTrue($response->getMeta("rawTruncated"));
    }

    /**
     * A resource is reference data: no input, cacheable, readable as a list
     *
     * @throws Exception
     */
    public function testResource(): void
    {
        $tool = Splash::aiTool("dummy_languages");
        $description = $tool->description();
        Assert::assertEquals(SplAiToolKinds::RESOURCE, $description->getKind());
        Assert::assertTrue($description->isResource());
        Assert::assertEmpty($description->getInputs());
        Assert::assertEquals(3600, $description->getCacheTtl());

        $response = $tool->execute();
        Assert::assertTrue($response->isSuccess());
        Assert::assertEquals(array("en_US", "fr_FR"), array_column($response->getData(), "code"));
    }

    /**
     * A resource template is addressed by its inputs
     *
     * @throws Exception
     */
    public function testResourceTemplate(): void
    {
        $tool = Splash::aiTool("dummy_page");
        $description = $tool->description();
        Assert::assertEquals(SplAiToolKinds::RESOURCE_TEMPLATE, $description->getKind());
        Assert::assertEquals(array("section", "page"), $description->getInputsIds());

        $response = $tool->execute(array("section" => "guide", "page" => 3));
        Assert::assertTrue($response->isSuccess());
        Assert::assertEquals("guide, page 3", $response->getData()[0]["title"]);
        //====================================================================//
        // Every input is part of the address: none may miss
        $response = $tool->execute(array("section" => "guide"));
        Assert::assertEquals(SplAiToolErrors::INVALID_INPUTS, $response->getErrorCode());
    }

    /**
     * Resources kinds refuse a definition that does not fit them
     *
     * @dataProvider invalidResourcesProvider
     *
     * @phpstan-param AiToolKind $kind
     */
    public function testResourcesRules(
        string $kind,
        string $fieldType,
        bool $required,
        int $cacheTtl,
        string $message
    ): void {
        $tool = self::buildTool($kind, $fieldType, $required, $cacheTtl);
        $this->expectException(Exception::class);
        $this->expectExceptionMessage($message);
        $tool->description();
    }

    /**
     * A writing tool cannot take a copyable value as input
     *
     * @dataProvider forbiddenWritingInputsProvider
     *
     * @phpstan-param AiToolKind $kind
     */
    public function testWritingToolRefusesCopyableInputs(string $kind, string $fieldType): void
    {
        $tool = self::buildTool($kind, $fieldType);
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("References & quantities only");
        $tool->description();
    }

    /**
     * A writing tool takes references, quantities and flags
     *
     * @dataProvider allowedWritingInputsProvider
     *
     * @phpstan-param AiToolKind $kind
     *
     * @throws Exception
     */
    public function testWritingToolAcceptsReferences(string $kind, string $fieldType): void
    {
        $description = self::buildTool($kind, $fieldType, true)->description();
        Assert::assertEquals($kind, $description->getKind());
        Assert::assertTrue($description->isWriting());
        Assert::assertSame(SplAiToolKinds::DELETE === $kind, $description->isDestructive());
        Assert::assertEquals(array($fieldType), array_column($description->getInputs(), "type"));
    }

    /**
     * An update or a delete without a required input has no target
     *
     * @dataProvider targetedKindsProvider
     *
     * @phpstan-param AiToolKind $kind
     */
    public function testTargetedToolRequiresATarget(string $kind, string $fieldType): void
    {
        $tool = self::buildTool($kind, $fieldType);
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("requires a required input designating its target");
        $tool->description();
    }

    /**
     * Outputs declared in a list are rows: declared fields only, typed, also after the webservice
     *
     * @throws Exception
     */
    public function testListOutputsAreFilteredRows(): void
    {
        $tool = new class() extends AbstractAiTool {
            protected static string $toolType = "list_outputs";

            protected function buildOutputs(FieldsFactory $factory): void
            {
                $factory->create(SplFields::VARCHAR, "reference", "Reference")->isReadOnly();
                $factory->create(SplFields::VARCHAR, "name", "Name")->inList("places")->isReadOnly();
                $factory->create(SplFields::INT, "quantity", "Quantity")->inList("places")->isReadOnly();
            }

            /**
             * @SuppressWarnings(UnusedFormalParameter)
             */
            protected function run(array $inputs): array
            {
                return array(array(
                    "reference" => "A",
                    "places" => array(
                        array("name" => "Main", "quantity" => 3, "secret" => "removed"),
                        "not a row",
                        array("name" => "Shop", "quantity" => 0),
                    ),
                ));
            }
        };
        $expected = array(array(
            "reference" => "A",
            "places" => array(
                array("name" => "Main", "quantity" => 3),
                array("name" => "Shop", "quantity" => 0),
            ),
        ));
        //====================================================================//
        // Local execution
        $response = $tool->execute();
        Assert::assertTrue($response->isSuccess());
        Assert::assertSame($expected, $response->getData());
        //====================================================================//
        // Through the webservice: rows and types are restored
        $description = AiToolDescription::fromArray(self::flatten($tool->description()->toArray()));
        Assert::assertEquals(array("reference", "places"), $description->getOutputsIds());
        $received = AiToolResponse::fromArray(self::flatten($response->toArray()), $description);
        Assert::assertSame($expected, $received->getData());
    }

    /**
     * An inline input always reaches the tool as a list
     *
     * @dataProvider inlineInputsProvider
     *
     * @param mixed            $received
     * @param array<int,mixed> $expected
     *
     * @throws Exception
     */
    public function testInlineInputIsAlwaysAList($received, array $expected): void
    {
        $description = self::buildTool(SplAiToolKinds::READ, SplFields::INLINE, true)->description();
        Assert::assertSame(array("input" => $expected), $description->filterInputs(array("input" => $received)));
    }

    /**
     * An empty inline input is a missing input
     *
     * @throws Exception
     */
    public function testEmptyInlineInputIsMissing(): void
    {
        $description = self::buildTool(SplAiToolKinds::READ, SplFields::INLINE, true)->description();
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("Missing required input: input");
        $description->filterInputs(array("input" => array()));
    }

    /**
     * Forms an inline input may be received in
     *
     * @return array<string, array{mixed, array<int, mixed>}>
     */
    public function inlineInputsProvider(): array
    {
        return array(
            "a list" => array(array("A", "B"), array("A", "B")),
            "a list flattened by the webservice" => array(array("array-0" => "A", "array-1" => "B"), array("A", "B")),
            "its json form" => array('["A","B"]', array("A", "B")),
        );
    }

    /**
     * A malformed inline input is refused, and never breaks the server
     *
     * @dataProvider malformedInlineInputsProvider
     *
     * @param mixed $received
     */
    public function testMalformedInlineInputIsRefused($received, string $message): void
    {
        $tool = self::buildTool(SplAiToolKinds::READ, SplFields::INLINE, true);

        //====================================================================//
        // Definition level: an exception with a readable message
        try {
            $tool->description()->filterInputs(array("input" => $received));
            Assert::fail("A malformed list must be refused");
        } catch (Exception $exception) {
            Assert::assertStringContainsString($message, $exception->getMessage());
        }
        //====================================================================//
        // Execution level: a response carrying the error, the tool is not run
        $response = $tool->execute(array("input" => $received));
        Assert::assertFalse($response->isSuccess());
        Assert::assertEquals(SplAiToolErrors::INVALID_INPUTS, $response->getErrorCode());
        Assert::assertStringContainsString($message, (string) $response->getErrorMessage());
        Assert::assertSame(array(), $response->getData());
    }

    /**
     * Malformed forms of an inline input
     *
     * @return array<string, array{mixed, string}>
     */
    public function malformedInlineInputsProvider(): array
    {
        return array(
            "csv" => array("A,B,C", "must be a list of values"),
            "a single value" => array("A", "must be a list of values"),
            "truncated json" => array('["A","B"', "must be a list of values"),
            "a json string" => array('"A"', "must be a list of values"),
            "a number" => array(12, "must be a list of values"),
            "a list of lists" => array(array(array("A"), array("B")), "must be a list of simple values"),
            "a json list of objects" => array('[{"sku":"A"}]', "must be a list of simple values"),
        );
    }

    /**
     * Resources definitions that must be refused
     *
     * @return array<string, array{string, string, bool, int, string}>
     */
    public function invalidResourcesProvider(): array
    {
        return array(
            "resource with an input" => array(
                SplAiToolKinds::RESOURCE, SplFields::VARCHAR, true, 60, "a resource takes no input",
            ),
            "resource without cache lifetime" => array(
                SplAiToolKinds::RESOURCE, "", false, 0, "a resource requires a cache lifetime",
            ),
            "template without input" => array(
                SplAiToolKinds::RESOURCE_TEMPLATE, "", false, 0, "a resource template requires inputs",
            ),
            "template with an optional input" => array(
                SplAiToolKinds::RESOURCE_TEMPLATE, SplFields::VARCHAR, false, 0, "must be required and of a simple type",
            ),
            "template with a text input" => array(
                SplAiToolKinds::RESOURCE_TEMPLATE, SplFields::TEXT, true, 0, "must be required and of a simple type",
            ),
        );
    }

    /**
     * A tool implementing a capability takes its whole definition from it
     *
     * @throws Exception
     */
    public function testCapabilityDrivesTheDefinition(): void
    {
        $tool = new class() extends AbstractAiTool implements CapabilityAwareInterface {
            protected static string $toolType = "ignored_type";
            protected static string $name = "Ignored";
            protected static int $maxItems = 99;

            public function getCapability(): string
            {
                return SampleCapability::class;
            }

            protected function buildInputs(FieldsFactory $factory): void
            {
                $factory->create(SplFields::VARCHAR, "ignored", "Ignored");
            }

            protected function run(array $inputs): array
            {
                return array(array("reference" => $inputs["reference"], "quantity" => 3, "extra" => "removed"));
            }
        };

        $description = $tool->description();
        //====================================================================//
        // Type comes from the capability, not from the tool
        // Type comes from the capability, not from the tool: by default its whole code
        Assert::assertEquals("splash_capabilities_sample_check", SampleCapability::getType());
        Assert::assertEquals(SampleCapability::getType(), $tool->getType());
        Assert::assertEquals(SampleCapability::getType(), $description->getType());
        Assert::assertEquals("Sample check", $description->getName());
        Assert::assertEquals("Splash.Capabilities.Sample.Check", $description->getCapability());
        Assert::assertTrue($description->isCapability());
        Assert::assertEquals(2, $description->getVersion());
        Assert::assertEquals(3, $description->getMaxItems());
        Assert::assertEquals(array("reference"), $description->getInputsIds());
        Assert::assertEquals(array("reference", "quantity"), array_column($description->getOutputs(), "id"));
        Assert::assertFalse($description->isRawEnabled());

        $response = $tool->execute(array("reference" => "REF-1"));
        Assert::assertTrue($response->isSuccess());
        Assert::assertSame(array(array("reference" => "REF-1", "quantity" => 3)), $response->getData());
        Assert::assertEquals("Splash.Capabilities.Sample.Check", $response->getMeta("capability"));
    }

    /**
     * Field types a writing tool must refuse
     *
     * @return array<string, array{string, string}>
     */
    public function forbiddenWritingInputsProvider(): array
    {
        $dataset = array();
        foreach (SplAiToolKinds::WRITING as $kind) {
            foreach (SplAiToolKinds::WRITING_FORBIDDEN_INPUTS as $fieldType) {
                $dataset[$kind." ".$fieldType] = array($kind, $fieldType);
            }
        }

        return $dataset;
    }

    /**
     * Field types a writing tool accepts
     *
     * @return array<string, array{string, string}>
     */
    public function allowedWritingInputsProvider(): array
    {
        $dataset = array();
        foreach (SplAiToolKinds::WRITING as $kind) {
            foreach (array(SplFields::VARCHAR, SplFields::INT, SplFields::BOOL, SplFields::DATE) as $fieldType) {
                $dataset[$kind." ".$fieldType] = array($kind, $fieldType);
            }
        }

        return $dataset;
    }

    /**
     * Kinds acting on one existing object, without and with an optional input
     *
     * @return array<string, array{string, string}>
     */
    public function targetedKindsProvider(): array
    {
        $dataset = array();
        foreach (SplAiToolKinds::TARGETED as $kind) {
            $dataset[$kind." without input"] = array($kind, "");
            $dataset[$kind." with an optional input"] = array($kind, SplFields::VARCHAR);
        }

        return $dataset;
    }

    /**
     * Flatten an array as the webservice does: scalars to strings, lists to maps
     *
     * @param array<int|string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private static function flatten(array $data): array
    {
        $flat = array();
        foreach ($data as $key => $value) {
            $key = is_int($key) ? "array-".$key : $key;
            if (is_array($value)) {
                $flat[$key] = self::flatten($value);
            } elseif (is_bool($value)) {
                $flat[$key] = $value ? "1" : "0";
            } else {
                $flat[$key] = is_scalar($value) ? (string) $value : "";
            }
        }

        return $flat;
    }

    /**
     * Build a Tool of a given kind taking one input of a given type
     *
     * @phpstan-param AiToolKind $kind
     */
    private static function buildTool(
        string $kind,
        string $fieldType,
        bool $required = false,
        int $cacheTtl = 0
    ): AbstractAiTool {
        $tool = new class() extends AbstractAiTool {
            protected static string $toolType = "test_tool";
            protected static string $kind = SplAiToolKinds::READ;
            protected static int $cacheTtl = 0;
            private static string $fieldType = SplFields::VARCHAR;
            private static bool $required = false;

            /**
             * @phpstan-param value-of<SplAiToolKinds::ALL> $kind
             */
            public static function configure(
                string $kind,
                string $fieldType,
                bool $required = false,
                int $cacheTtl = 0
            ): void {
                self::$kind = $kind;
                self::$fieldType = $fieldType;
                self::$required = $required;
                self::$cacheTtl = $cacheTtl;
            }

            protected function buildInputs(FieldsFactory $factory): void
            {
                if (empty(self::$fieldType)) {
                    return;
                }
                $factory->create(self::$fieldType, "input", "Input");
                if (self::$required) {
                    $factory->isRequired();
                }
            }

            protected function run(array $inputs): array
            {
                return array();
            }
        };
        $tool::configure($kind, $fieldType, $required, $cacheTtl);

        return $tool;
    }
}
