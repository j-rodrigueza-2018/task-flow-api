<?php

declare(strict_types=1);

use App\Infrastructure\Http\Middleware\CorsMiddleware;
use Slim\App;

// The last middleware added is the first one to run
return function (App $app): void {
    $app->addBodyParsingMiddleware();
    $app->addRoutingMiddleware();

    // Error details are always logged, but only shown to the client in debug mode
    $app->addErrorMiddleware(getenv('APP_DEBUG') === 'true', true, true);

    $app->add(CorsMiddleware::class);
};
