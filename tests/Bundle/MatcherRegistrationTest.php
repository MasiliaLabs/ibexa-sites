<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Tests\Bundle;

use Ibexa\Core\MVC\Symfony\SiteAccess\Matcher;
use Masilia\Bundle\IbexaSites\DependencyInjection\MasiliaIbexaSitesExtension;
use Masilia\IbexaSites\Runtime\RegistryMatcher;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Ibexa builds a siteaccess matcher from its name: one that starts with a backslash is a full class name, any other is looked for among
 * its own matchers. 0.3.1 lost the backslash to an automatic rewrite and every request failed with a "class not found"; this keeps it.
 */
final class MatcherRegistrationTest extends TestCase
{
    public function testTheMatcherOfTheRegistryIsRegisteredByItsFullClassNameWithALeadingBackslash(): void
    {
        $names = self::matchers();

        self::assertSame(['\\'.RegistryMatcher::class], $names);
        self::assertSame('\\', $names[0][0]);
    }

    public function testIbexaFindsTheClassTheWayItBuildsAMatcher(): void
    {
        $identifier = self::matchers()[0];

        // What MatcherBuilder does with an identifier that starts with a backslash: it is the class.
        self::assertTrue(class_exists($identifier));
        self::assertTrue(is_subclass_of($identifier, Matcher::class));
    }

    /** @return list<string> The names of the matchers that the extension registers with Ibexa */
    private static function matchers(): array
    {
        $container = new ContainerBuilder();
        (new MasiliaIbexaSitesExtension())->prepend($container);
        $names = [];
        foreach ($container->getExtensionConfig('ibexa') as $config) {
            foreach (array_keys($config['siteaccess']['match'] ?? []) as $name) {
                $names[] = (string) $name;
            }
        }

        return $names;
    }
}
