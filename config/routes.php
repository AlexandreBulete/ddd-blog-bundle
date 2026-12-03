<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * Back-office actions beyond Sylius' own routes: starting a translation.
 */
return static function (RoutingConfigurator $routes): void {
    $routes->import(dirname(__DIR__) . '/src/Infrastructure/Symfony/Controller/', 'attribute');
};
