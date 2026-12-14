<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * The MCP tools, loaded only when ddd-mcp-bundle is installed: an MCP client
 * reads and writes the posts and categories through the use cases, with its
 * role's permissions.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('AlexandreBulete\\DddBlogBundle\\Infrastructure\\Mcp\\', dirname(__DIR__) . '/src/Infrastructure/Mcp/');
};
