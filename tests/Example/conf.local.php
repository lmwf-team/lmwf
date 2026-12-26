<?php

/**
 * In a real app, this file MUST NOT be committed. Commit a copy without the
 * secrets instead, for instance "conf.local.example.php".
 */

declare(strict_types=1);

use LMWF\Tests\Example\LocalConf;

return new LocalConf(
    isDev: true,
    dbHost: 'localhost',
    dbUsername: 'example',
    dbPwd: 'example',
);
