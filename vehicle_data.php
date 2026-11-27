<?php

function vehicle_catalogue(): array
{
    if (array_key_exists('vehicle_catalogue_cache', $GLOBALS)) {
        return $GLOBALS['vehicle_catalogue_cache'];
    }

    $GLOBALS['vehicle_catalogue_preview_mode'] = false;

    try {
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
        $GLOBALS['vehicle_catalogue_cache'] = $vehicles;
        return $vehicles;
    } catch (RuntimeException $exception) {
        error_log('Live vehicle catalogue unavailable; serving read-only sample inventory: ' . $exception->getMessage());
        $GLOBALS['vehicle_catalogue_preview_mode'] = true;
        $GLOBALS['vehicle_catalogue_cache'] = vehicle_catalogue_preview_data();
        return $GLOBALS['vehicle_catalogue_cache'];
    }
}

function vehicle_catalogue_is_preview(): bool
{
    return !empty($GLOBALS['vehicle_catalogue_preview_mode']);
}

function vehicle_catalogue_preview_notice(): ?string
{
    if (!vehicle_catalogue_is_preview()) {
        return null;
    }

    return 'Live inventory is temporarily unavailable. Showing read-only sample vehicles; purchases are disabled.';
}

function vehicle_catalogue_preview_data(): array
{
    return array(
        array('product_id' => -1, 'id' => 'aston-martin-vantage', 'year' => 2024, 'make' => 'Aston Martin', 'model' => 'Vantage', 'type' => 'Sports car', 'mileage' => '2,100 miles', 'engine' => '4.0L V8', 'price' => 126750, 'tag' => 'New arrival', 'photo' => 'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -2, 'id' => 'porsche-911-carrera-4s', 'year' => 2023, 'make' => 'Porsche', 'model' => '911 Carrera 4S', 'type' => 'Sports car', 'mileage' => '8,420 miles', 'engine' => '3.0L flat-six', 'price' => 112950, 'tag' => 'Featured', 'photo' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -3, 'id' => 'mercedes-amg-gt', 'year' => 2022, 'make' => 'Mercedes-AMG', 'model' => 'GT', 'type' => 'Sports car', 'mileage' => '12,180 miles', 'engine' => '4.0L V8', 'price' => 84500, 'tag' => 'Collection', 'photo' => 'https://images.unsplash.com/photo-1542282088-72c9c27ed0cd?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -4, 'id' => 'range-rover-sport-autobiography', 'year' => 2024, 'make' => 'Range Rover', 'model' => 'Sport Autobiography', 'type' => 'Luxury SUV', 'mileage' => '3,750 miles', 'engine' => '4.4L V8', 'price' => 138500, 'tag' => 'Featured', 'photo' => 'https://images.unsplash.com/photo-1606664515524-ed2f786a0bd6?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -5, 'id' => 'bentley-continental-gt', 'year' => 2023, 'make' => 'Bentley', 'model' => 'Continental GT', 'type' => 'Grand tourer', 'mileage' => '6,940 miles', 'engine' => '4.0L V8', 'price' => 159950, 'tag' => 'Collection', 'photo' => 'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -6, 'id' => 'ferrari-roma', 'year' => 2022, 'make' => 'Ferrari', 'model' => 'Roma', 'type' => 'Grand tourer', 'mileage' => '4,280 miles', 'engine' => '3.9L V8', 'price' => 189500, 'tag' => 'Rare example', 'photo' => 'https://images.unsplash.com/photo-1592198084033-aade902d1aae?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -7, 'id' => 'lamborghini-urus', 'year' => 2021, 'make' => 'Lamborghini', 'model' => 'Urus', 'type' => 'Luxury SUV', 'mileage' => '15,620 miles', 'engine' => '4.0L V8', 'price' => 174750, 'tag' => 'Performance', 'photo' => 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -8, 'id' => 'mclaren-artura', 'year' => 2023, 'make' => 'McLaren', 'model' => 'Artura', 'type' => 'Sports car', 'mileage' => '1,980 miles', 'engine' => '3.0L V6 hybrid', 'price' => 169900, 'tag' => 'New arrival', 'photo' => 'https://images.unsplash.com/photo-1553440569-bcc63803a83d?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -9, 'id' => 'maserati-mc20', 'year' => 2022, 'make' => 'Maserati', 'model' => 'MC20', 'type' => 'Sports car', 'mileage' => '5,410 miles', 'engine' => '3.0L V6', 'price' => 182500, 'tag' => 'Performance', 'photo' => 'https://images.unsplash.com/photo-1503736334956-4c8f8e92946d?auto=format&fit=crop&w=1000&q=85', 'stock' => 0),
        array('product_id' => -10, 'id' => 'bmw-m8-competition', 'year' => 2024, 'make' => 'BMW', 'model' => 'M8 Competition', 'type' => 'Grand tourer', 'mileage' => '1,250 miles', 'engine' => '4.4L V8', 'price' => 118750, 'tag' => 'New arrival', 'photo' => 'https://images.unsplash.com/photo-1555215695-3004980ad54e?auto=format&fit=crop&w=1000&q=85', 'stock' => 0)
    );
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
