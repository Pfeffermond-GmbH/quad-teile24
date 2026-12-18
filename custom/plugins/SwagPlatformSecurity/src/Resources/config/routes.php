<?php declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->import('../../Api/**/*.php', 'attribute');
    $routes->import('../../Fixes/GHSAc4p7rwrgpf6p/AppSecretRotationController.php', 'attribute');
};
