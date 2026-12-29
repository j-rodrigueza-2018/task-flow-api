<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Slim\Factory\AppFactory;

$container = new ContainerBuilder()
    ->addDefinitions(__DIR__ . '/dependencies.php')
    ->build();

$app = AppFactory::createFromContainer($container);

(require __DIR__ . '/middleware.php')($app);
(require __DIR__ . '/routes.php')($app);

return $app;
