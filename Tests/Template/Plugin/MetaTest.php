<?php

declare(strict_types=1);

namespace TheliaSmarty\Tests\Template\Plugin;

use Thelia\Model\MetaDataQuery;
use Thelia\Test\IntegrationTestCase;
use TheliaSmarty\Template\Plugins\DataAccessFunctions;

/**
 * {meta} gives the same result the first time a value is read and the next ones, when it comes from the cache.
 */
final class MetaTest extends IntegrationTestCase
{
    private object $smarty;

    protected function setUp(): void
    {
        parent::setUp();

        (new \ReflectionProperty(DataAccessFunctions::class, 'dataAccessCache'))->setValue(null, []);

        // Only assign() is called on the template.
        $this->smarty = new class {
            /** @var array<string, mixed> */
            public array $assigned = [];

            public function assign(string $name, mixed $value): void
            {
                $this->assigned[$name] = $value;
            }
        };

        MetaDataQuery::setVal('colour', 'smarty-meta-test', 42, 'red');
    }

    protected function tearDown(): void
    {
        (new \ReflectionProperty(DataAccessFunctions::class, 'dataAccessCache'))->setValue(null, []);

        parent::tearDown();
    }

    public function testOutIsAssignedEachTimeTheValueIsRead(): void
    {
        $params = ['meta' => 'colour', 'key' => 'smarty-meta-test', 'id' => 42];

        self::assertTrue($this->read($params + ['out' => 'first']));
        self::assertTrue($this->read($params + ['out' => 'second']));
        self::assertSame('red', $this->read($params));

        self::assertSame(['first' => 'red', 'second' => 'red'], $this->smarty->assigned);
    }

    public function testAMissingValueAnswersFalseEachTime(): void
    {
        $params = ['meta' => 'size', 'key' => 'smarty-meta-test', 'id' => 42, 'out' => 'size'];

        self::assertFalse($this->read($params));
        self::assertFalse($this->read($params));
        self::assertSame(['size' => null], $this->smarty->assigned);
    }

    public function testAllTheValuesAreAssignedEachTime(): void
    {
        $params = ['key' => 'smarty-meta-test', 'id' => 42];

        $this->read($params + ['out' => 'first']);
        $this->read($params + ['out' => 'second']);

        self::assertSame(['colour' => 'red'], $this->smarty->assigned['second']);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function read(array $params): mixed
    {
        // {meta} uses none of the services the plugin is built with.
        $plugin = (new \ReflectionClass(DataAccessFunctions::class))->newInstanceWithoutConstructor();

        return $plugin->metaAccess($params, $this->smarty);
    }
}
