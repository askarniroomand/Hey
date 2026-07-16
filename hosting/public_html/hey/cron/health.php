<?php
declare(strict_types=1);

use Hey\Services\HealthService;

$service = new HealthService();
// lightweight: skip one_api in cron every 5 min — only local
$checks = [
    'api' => $service->api(),
    'database' => $service->database(),
    'server' => $service->server(),
];
// Once per hour include one_api
if ((int) gmdate('i') < 5) {
    $all = $service->checkAll();
    $checks = $all;
}
$service->persist($checks);
