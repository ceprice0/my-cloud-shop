<?php

function vehicle_catalogue(): array
{
    $connection = db_connect();
    $statement = sqlsrv_query(
        $connection,
        'SELECT ProductId, ProductSlug, ModelYear, Make, Model, VehicleType, Mileage, Engine, Price, Tag, PhotoUrl, StockQuantity
         FROM Products WHERE IsActive = 1 ORDER BY ProductId'
    );

    if ($statement === false) {
        error_log('Product catalogue query failed: ' . json_encode(sqlsrv_errors() ?: array()));
        sqlsrv_close($connection);
        throw new RuntimeException('The product catalogue is temporarily unavailable.');
    }

    $vehicles = array();
    while ($row = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC)) {
        $vehicles[] = array(
            'product_id' => (int) $row['ProductId'],
            'id' => (string) $row['ProductSlug'],
            'year' => (int) $row['ModelYear'],
            'make' => (string) $row['Make'],
            'model' => (string) $row['Model'],
            'type' => (string) $row['VehicleType'],
            'mileage' => (string) $row['Mileage'],
            'engine' => (string) $row['Engine'],
            'price' => (float) $row['Price'],
            'tag' => (string) $row['Tag'],
            'photo' => (string) $row['PhotoUrl'],
            'stock' => (int) $row['StockQuantity']
        );
    }

    sqlsrv_close($connection);
    return $vehicles;
}

function vehicle_by_id(string $id): ?array
{
    foreach (vehicle_catalogue() as $vehicle) {
        if ($vehicle['id'] === $id) {
            return $vehicle;
        }
    }

    return null;
}
