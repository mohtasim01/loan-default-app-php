<?php
declare(strict_types=1);

use App\App;
use App\Config;
use App\Database;
use App\Http\Request;
use App\Ml\HttpMlClient;
use App\Validator;

require dirname(__DIR__) . '/vendor/autoload.php';

$config = Config::fromEnv();
$app = new App(
    $config,
    Database::connect($config->dbPath),
    new HttpMlClient($config->mlUrl, $config->mlTimeout),
    Validator::fromFile($config->schemaPath),
);
$app->handle(Request::fromGlobals())->send();
