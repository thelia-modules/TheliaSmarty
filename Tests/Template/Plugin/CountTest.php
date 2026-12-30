<?php

declare(strict_types=1);

namespace TheliaSmarty\Tests\Template\Plugin;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use TheliaSmarty\Template\Plugins\TheliaLoop;
use Thelia\Core\Security\SecurityContext;
use Thelia\Core\Template\Element\LoopInterface;
use Thelia\Test\IntegrationTestCase;

/**
 * {count} finds a loop by the names {loop} accepts.
 */
final class CountTest extends IntegrationTestCase
{
    public function testTheTypeMayBeWrittenWithUnderscores(): void
    {
        $plugin = $this->plugin(['order-product' => 3]);

        self::assertSame(3, $plugin->theliaCount(['type' => 'order-product'], null));
        self::assertSame(3, $plugin->theliaCount(['type' => 'order_product'], null));
        self::assertSame(3, $plugin->theliaCount(['type' => 'ORDER_PRODUCT'], null));
    }

    public function testALoopDeclaredWithUnderscoresIsStillFound(): void
    {
        self::assertSame(5, $this->plugin(['rewrite_url' => 5])->theliaCount(['type' => 'rewrite_url'], null));
    }

    public function testAnUnknownLoopCountsZero(): void
    {
        self::assertSame(0, $this->plugin([])->theliaCount(['type' => 'no_such_loop'], null));
    }

    /**
     * @param array<string, int> $counts
     */
    private function plugin(array $counts): TheliaLoop
    {
        $loops = [];
        foreach ($counts as $name => $count) {
            $loop = $this->createStub(LoopInterface::class);
            $loop->method('count')->willReturn($count);
            $loops['loop.'.$name] = $loop;
        }

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->willReturnCallback(static fn (string $id): LoopInterface => $loops[$id]);

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $plugin = new TheliaLoop(
            $container,
            new RequestStack(),
            $this->createStub(EventDispatcherInterface::class),
            $this->createStub(SecurityContext::class),
            $translator,
            false,
            [],
            'test',
        );

        (new \ReflectionProperty(TheliaLoop::class, 'loopDefinition'))->setValue(
            $plugin,
            array_combine(array_keys($counts), array_map(static fn (string $name): string => 'loop.'.$name, array_keys($counts))),
        );

        return $plugin;
    }
}
