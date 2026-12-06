<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSites\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $tree = new TreeBuilder('masilia_ibexa_sites');
        $tree->getRootNode()
            ->children()
                ->scalarNode('cache_pool')
                    ->info('The cache pool that holds the sites as the run time reads them. Every server that serves the project must read the same one (a shared pool such as Redis): invalidating it after a write is how the others see the change.')
                    ->defaultValue('cache.app')
                    ->cannotBeEmpty()
                ->end()
            ->end();

        return $tree;
    }
}
