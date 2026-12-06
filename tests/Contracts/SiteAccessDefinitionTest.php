<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Tests\Contracts;

use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use PHPUnit\Framework\TestCase;

final class SiteAccessDefinitionTest extends TestCase
{
    public function testTheAddressIsTheHostAndThePrefixWhenThereIsOne(): void
    {
        self::assertSame('https://demo.example.org', (new SiteAccessDefinition('demo', ['eng-GB'], 'demo.example.org'))->url());
        self::assertSame('https://demo.example.org/fr', (new SiteAccessDefinition('demo_fr', ['fre-FR'], 'demo.example.org', 'fr'))->url());
        self::assertSame('https://demo.example.org/fr', (new SiteAccessDefinition('demo_fr', ['fre-FR'], 'demo.example.org', '/fr/'))->url(), 'slashes around the prefix are not doubled');
        self::assertSame('https://demo.example.org', (new SiteAccessDefinition('demo', ['eng-GB'], 'demo.example.org', '/'))->url(), 'a prefix that is only slashes is none');
        self::assertSame('http://demo.test', (new SiteAccessDefinition('demo', ['eng-GB'], 'demo.test'))->url('http'));
    }

    public function testTheLanguageIsTheFirstOne(): void
    {
        self::assertSame('fre-FR', (new SiteAccessDefinition('demo_fr', ['fre-FR', 'eng-GB'], 'demo.example.org', 'fr'))->language());
        self::assertSame('', (new SiteAccessDefinition('demo', [], 'demo.example.org'))->language());
    }
}
