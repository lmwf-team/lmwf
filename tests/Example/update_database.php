<?php

/**
 * Example of a script creating the app's database, or updating it to the latest
 * version. To be executed after each deployment.
 */

declare(strict_types=1);

use LMWF\Database\DatabaseManager;
use LMWF\Tests\Example\AppConf;

require_once __DIR__ . '/../../vendor/autoload.php';

new DatabaseManager(AppConf::database())->createOrUpdate();

echo "The database is up to date.\n";
