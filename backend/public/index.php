<?php

declare(strict_types=1);

use App\Kernel;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$container = Kernel::container();
AppFactory::setContainer($container);
$app = AppFactory::create();
Kernel::register($app);
$app->run();
