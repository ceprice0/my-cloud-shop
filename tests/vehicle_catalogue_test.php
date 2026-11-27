<?php

function db_connect()
{
    return new stdClass();
}

function sqlsrv_query($connection, $query)
{
    return false;
}

function sqlsrv_errors()
{
    return array();
}

function sqlsrv_close($connection)
{
}

require_once __DIR__ . '/../vehicle_data.php';

$vehicles = vehicle_catalogue();
if (count($vehicles) !== 10) {
    throw new RuntimeException('The preview catalogue did not include all sample vehicles.');
}
if (!vehicle_catalogue_is_preview()) {
    throw new RuntimeException('A database failure did not enable preview mode.');
}
if (vehicle_catalogue_preview_notice() === null) {
    throw new RuntimeException('Preview mode did not provide a user-facing notice.');
}

foreach ($vehicles as $vehicle) {
    if ($vehicle['product_id'] >= 0 || $vehicle['stock'] !== 0) {
        throw new RuntimeException('Preview vehicles must not be purchasable.');
    }
}

if (vehicle_catalogue() !== $vehicles) {
    throw new RuntimeException('The catalogue result was not cached for the request.');
}

echo "Vehicle catalogue fallback tests passed.\n";
