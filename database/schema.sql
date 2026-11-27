IF OBJECT_ID('dbo.shopusers', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.shopusers (
        id INT IDENTITY(1,1) NOT NULL PRIMARY KEY,
        name NVARCHAR(100) NOT NULL,
        email NVARCHAR(255) NOT NULL UNIQUE,
        password NVARCHAR(255) NOT NULL,
        created_at DATETIME2 NOT NULL CONSTRAINT DF_shopusers_created_at DEFAULT SYSUTCDATETIME(),
        role NVARCHAR(20) NOT NULL CONSTRAINT DF_shopusers_role DEFAULT 'customer'
    );
END;
GO

IF COL_LENGTH('dbo.shopusers', 'role') IS NULL
BEGIN
    ALTER TABLE dbo.shopusers
    ADD role NVARCHAR(20) NOT NULL CONSTRAINT DF_shopusers_role DEFAULT 'customer';
END;
GO

IF COL_LENGTH('dbo.shopusers', 'mfa_enabled') IS NULL
BEGIN
    ALTER TABLE dbo.shopusers
    ADD mfa_enabled BIT NOT NULL CONSTRAINT DF_shopusers_mfa_enabled DEFAULT 0;
END;
GO

IF COL_LENGTH('dbo.shopusers', 'mfa_secret') IS NULL
BEGIN
    ALTER TABLE dbo.shopusers ADD mfa_secret NVARCHAR(64) NULL;
END;
GO

IF COL_LENGTH('dbo.shopusers', 'oauth_google_sub') IS NULL
BEGIN
    ALTER TABLE dbo.shopusers ADD oauth_google_sub NVARCHAR(255) NULL;
END;
GO

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'UX_shopusers_oauth_google_sub' AND object_id = OBJECT_ID('dbo.shopusers'))
BEGIN
    CREATE UNIQUE INDEX UX_shopusers_oauth_google_sub ON dbo.shopusers (oauth_google_sub) WHERE oauth_google_sub IS NOT NULL;
END;
GO

IF OBJECT_ID('dbo.Products', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.Products (
        ProductId INT IDENTITY(1,1) NOT NULL PRIMARY KEY,
        ProductSlug NVARCHAR(120) NOT NULL,
        ProductName NVARCHAR(220) NOT NULL,
        ModelYear SMALLINT NOT NULL,
        Make NVARCHAR(80) NOT NULL,
        Model NVARCHAR(120) NOT NULL,
        VehicleType NVARCHAR(40) NOT NULL,
        Mileage NVARCHAR(40) NOT NULL,
        Engine NVARCHAR(80) NOT NULL,
        Price DECIMAL(12,2) NOT NULL,
        Tag NVARCHAR(40) NOT NULL,
        PhotoUrl NVARCHAR(500) NOT NULL,
        StockQuantity INT NOT NULL CONSTRAINT DF_Products_Stock DEFAULT 1,
        IsActive BIT NOT NULL CONSTRAINT DF_Products_IsActive DEFAULT 1,
        UpdatedAt DATETIME2 NOT NULL CONSTRAINT DF_Products_UpdatedAt DEFAULT SYSUTCDATETIME(),
        CONSTRAINT CK_Products_Price CHECK (Price > 0),
        CONSTRAINT CK_Products_Stock CHECK (StockQuantity >= 0)
    );
END;
GO

IF COL_LENGTH('dbo.Products', 'ProductId') IS NULL
BEGIN
    IF EXISTS (
        SELECT 1
        FROM sys.columns
        WHERE object_id = OBJECT_ID('dbo.Products') AND is_identity = 1
    )
        ALTER TABLE dbo.Products ADD ProductId INT NULL;
    ELSE
        ALTER TABLE dbo.Products ADD ProductId INT IDENTITY(1,1) NOT NULL;
END;
GO

IF COL_LENGTH('dbo.Products', 'Price') IS NULL
BEGIN
    ALTER TABLE dbo.Products ADD Price DECIMAL(12,2) NULL;
END;
GO

IF COL_LENGTH('dbo.Products', 'StockQuantity') IS NULL
BEGIN
    ALTER TABLE dbo.Products ADD StockQuantity INT NULL;
END;
GO

IF COL_LENGTH('dbo.Products', 'ProductSlug') IS NULL
BEGIN
    ALTER TABLE dbo.Products ADD ProductSlug NVARCHAR(120) NULL;
END;
GO

IF COL_LENGTH('dbo.Products', 'ProductName') IS NULL
    ALTER TABLE dbo.Products ADD ProductName NVARCHAR(220) NULL;
IF COL_LENGTH('dbo.Products', 'ModelYear') IS NULL
    ALTER TABLE dbo.Products ADD ModelYear SMALLINT NULL;
IF COL_LENGTH('dbo.Products', 'Make') IS NULL
    ALTER TABLE dbo.Products ADD Make NVARCHAR(80) NULL;
IF COL_LENGTH('dbo.Products', 'Model') IS NULL
    ALTER TABLE dbo.Products ADD Model NVARCHAR(120) NULL;
IF COL_LENGTH('dbo.Products', 'VehicleType') IS NULL
    ALTER TABLE dbo.Products ADD VehicleType NVARCHAR(40) NULL;
IF COL_LENGTH('dbo.Products', 'Mileage') IS NULL
    ALTER TABLE dbo.Products ADD Mileage NVARCHAR(40) NULL;
IF COL_LENGTH('dbo.Products', 'Engine') IS NULL
    ALTER TABLE dbo.Products ADD Engine NVARCHAR(80) NULL;
IF COL_LENGTH('dbo.Products', 'Tag') IS NULL
    ALTER TABLE dbo.Products ADD Tag NVARCHAR(40) NULL;
IF COL_LENGTH('dbo.Products', 'PhotoUrl') IS NULL
    ALTER TABLE dbo.Products ADD PhotoUrl NVARCHAR(500) NULL;
IF COL_LENGTH('dbo.Products', 'IsActive') IS NULL
    ALTER TABLE dbo.Products ADD IsActive BIT NULL;
IF COL_LENGTH('dbo.Products', 'UpdatedAt') IS NULL
    ALTER TABLE dbo.Products ADD UpdatedAt DATETIME2 NULL;
GO

DECLARE @maxProductId INT = (SELECT ISNULL(MAX(ProductId), 0) FROM dbo.Products);
;WITH MissingProductIds AS (
    SELECT ProductId, ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) AS RowNumber
    FROM dbo.Products
    WHERE ProductId IS NULL
)
UPDATE MissingProductIds
SET ProductId = @maxProductId + RowNumber;
GO

UPDATE dbo.Products
SET ProductSlug = COALESCE(NULLIF(ProductSlug, ''), CONCAT('legacy-product-', ProductId)),
    ProductName = COALESCE(NULLIF(ProductName, ''), CONCAT(COALESCE(NULLIF(Make, ''), 'Legacy'), ' ', COALESCE(NULLIF(Model, ''), CONCAT('Product ', ProductId)))),
    ModelYear = COALESCE(ModelYear, 2026),
    Make = COALESCE(NULLIF(Make, ''), 'Legacy'),
    Model = COALESCE(NULLIF(Model, ''), CONCAT('Product ', ProductId)),
    VehicleType = COALESCE(NULLIF(VehicleType, ''), 'Sports car'),
    Mileage = COALESCE(NULLIF(Mileage, ''), 'Not specified'),
    Engine = COALESCE(NULLIF(Engine, ''), 'Not specified'),
    Price = COALESCE(NULLIF(Price, 0), 1),
    StockQuantity = COALESCE(StockQuantity, 0),
    Tag = COALESCE(NULLIF(Tag, ''), 'Legacy item'),
    PhotoUrl = COALESCE(NULLIF(PhotoUrl, ''), 'https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?auto=format&fit=crop&w=1000&q=85'),
    IsActive = COALESCE(IsActive, 0),
    UpdatedAt = COALESCE(UpdatedAt, SYSUTCDATETIME());
GO

ALTER TABLE dbo.Products ALTER COLUMN ProductId INT NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN ProductSlug NVARCHAR(120) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN ProductName NVARCHAR(220) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN ModelYear SMALLINT NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN Make NVARCHAR(80) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN Model NVARCHAR(120) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN VehicleType NVARCHAR(40) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN Mileage NVARCHAR(40) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN Engine NVARCHAR(80) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN Price DECIMAL(12,2) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN StockQuantity INT NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN Tag NVARCHAR(40) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN PhotoUrl NVARCHAR(500) NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN IsActive BIT NOT NULL;
ALTER TABLE dbo.Products ALTER COLUMN UpdatedAt DATETIME2 NOT NULL;
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.default_constraints dc
    INNER JOIN sys.columns c ON dc.parent_object_id = c.object_id AND dc.parent_column_id = c.column_id
    WHERE dc.parent_object_id = OBJECT_ID('dbo.Products') AND c.name = 'IsActive'
)
    ALTER TABLE dbo.Products ADD CONSTRAINT DF_Products_IsActive_Migration DEFAULT 1 FOR IsActive;
IF NOT EXISTS (
    SELECT 1 FROM sys.default_constraints dc
    INNER JOIN sys.columns c ON dc.parent_object_id = c.object_id AND dc.parent_column_id = c.column_id
    WHERE dc.parent_object_id = OBJECT_ID('dbo.Products') AND c.name = 'UpdatedAt'
)
    ALTER TABLE dbo.Products ADD CONSTRAINT DF_Products_UpdatedAt_Migration DEFAULT SYSUTCDATETIME() FOR UpdatedAt;
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.indexes i
    INNER JOIN sys.index_columns ic ON i.object_id = ic.object_id AND i.index_id = ic.index_id
    INNER JOIN sys.columns c ON ic.object_id = c.object_id AND ic.column_id = c.column_id
    WHERE i.object_id = OBJECT_ID('dbo.Products') AND i.is_unique = 1 AND ic.key_ordinal = 1 AND c.name = 'ProductId'
)
    CREATE UNIQUE INDEX UX_Products_ProductId ON dbo.Products (ProductId);
IF COLUMNPROPERTY(OBJECT_ID('dbo.Products'), 'ProductId', 'IsIdentity') = 0
   AND NOT EXISTS (
       SELECT 1 FROM sys.default_constraints dc
       INNER JOIN sys.columns c ON dc.parent_object_id = c.object_id AND dc.parent_column_id = c.column_id
       WHERE dc.parent_object_id = OBJECT_ID('dbo.Products') AND c.name = 'ProductId'
   )
BEGIN
    DECLARE @nextProductId INT = (SELECT ISNULL(MAX(ProductId), 0) + 1 FROM dbo.Products);
    IF OBJECT_ID('dbo.ProductIdSequence', 'SO') IS NULL
    BEGIN
        DECLARE @createSequence NVARCHAR(200) = N'CREATE SEQUENCE dbo.ProductIdSequence AS INT START WITH '
            + CONVERT(NVARCHAR(20), @nextProductId) + N' INCREMENT BY 1;';
        EXEC sp_executesql @createSequence;
    END;
    ALTER TABLE dbo.Products ADD CONSTRAINT DF_Products_ProductId DEFAULT (NEXT VALUE FOR dbo.ProductIdSequence) FOR ProductId;
END;
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'UX_Products_ProductSlug' AND object_id = OBJECT_ID('dbo.Products'))
    CREATE UNIQUE INDEX UX_Products_ProductSlug ON dbo.Products (ProductSlug);
GO

IF OBJECT_ID('dbo.Orders', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.Orders (
        OrderId BIGINT IDENTITY(1001,1) NOT NULL PRIMARY KEY,
        UserId INT NOT NULL,
        OrderStatus NVARCHAR(30) NOT NULL CONSTRAINT DF_Orders_Status DEFAULT 'Processing',
        PaymentMethod NVARCHAR(30) NOT NULL,
        PaymentStatus NVARCHAR(20) NOT NULL CONSTRAINT DF_Orders_PaymentStatus DEFAULT 'SimulatedApproved',
        PaymentReference NVARCHAR(80) NOT NULL,
        TotalAmount DECIMAL(12,2) NOT NULL,
        CreatedAt DATETIME2 NOT NULL CONSTRAINT DF_Orders_CreatedAt DEFAULT SYSUTCDATETIME(),
        UpdatedAt DATETIME2 NOT NULL CONSTRAINT DF_Orders_UpdatedAt DEFAULT SYSUTCDATETIME(),
        CONSTRAINT FK_Orders_shopusers FOREIGN KEY (UserId) REFERENCES dbo.shopusers(id),
        CONSTRAINT CK_Orders_Total CHECK (TotalAmount > 0),
        CONSTRAINT CK_Orders_Status CHECK (OrderStatus IN ('Processing', 'Dispatched', 'Delivered', 'Cancelled')),
        CONSTRAINT CK_Orders_PaymentMethod CHECK (PaymentMethod IN ('demo_card', 'demo_wallet', 'demo_bank')),
        CONSTRAINT CK_Orders_PaymentStatus CHECK (PaymentStatus = 'SimulatedApproved')
    );
END;
GO

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_Orders_User_Created' AND object_id = OBJECT_ID('dbo.Orders'))
BEGIN
    CREATE INDEX IX_Orders_User_Created ON dbo.Orders (UserId, CreatedAt DESC);
END;
GO

IF OBJECT_ID('dbo.OrderItems', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.OrderItems (
        OrderItemId BIGINT IDENTITY(1,1) NOT NULL PRIMARY KEY,
        OrderId BIGINT NOT NULL,
        ProductId INT NOT NULL,
        ProductName NVARCHAR(220) NOT NULL,
        Quantity INT NOT NULL,
        UnitPrice DECIMAL(12,2) NOT NULL,
        CONSTRAINT FK_OrderItems_Orders FOREIGN KEY (OrderId) REFERENCES dbo.Orders(OrderId),
        CONSTRAINT FK_OrderItems_Products FOREIGN KEY (ProductId) REFERENCES dbo.Products(ProductId),
        CONSTRAINT CK_OrderItems_Quantity CHECK (Quantity > 0),
        CONSTRAINT CK_OrderItems_UnitPrice CHECK (UnitPrice > 0)
    );
END;
GO

INSERT INTO dbo.Products
    (ProductSlug, ProductName, ModelYear, Make, Model, VehicleType, Mileage, Engine, Price, Tag, PhotoUrl, StockQuantity)
SELECT seed.ProductSlug, seed.ProductName, seed.ModelYear, seed.Make, seed.Model, seed.VehicleType, seed.Mileage, seed.Engine, seed.Price, seed.Tag, seed.PhotoUrl, seed.StockQuantity
FROM (VALUES
        ('aston-martin-vantage', 'Aston Martin Vantage', 2024, 'Aston Martin', 'Vantage', 'Sports car', '2,100 miles', '4.0L V8', 126750, 'New arrival', 'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1000&q=85', 1),
        ('porsche-911-carrera-4s', 'Porsche 911 Carrera 4S', 2023, 'Porsche', '911 Carrera 4S', 'Sports car', '8,420 miles', '3.0L flat-six', 112950, 'Featured', 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=1000&q=85', 1),
        ('mercedes-amg-gt', 'Mercedes-AMG GT', 2022, 'Mercedes-AMG', 'GT', 'Sports car', '12,180 miles', '4.0L V8', 84500, 'Collection', 'https://images.unsplash.com/photo-1542282088-72c9c27ed0cd?auto=format&fit=crop&w=1000&q=85', 1),
        ('range-rover-sport-autobiography', 'Range Rover Sport Autobiography', 2024, 'Range Rover', 'Sport Autobiography', 'Luxury SUV', '3,750 miles', '4.4L V8', 138500, 'Featured', 'https://images.unsplash.com/photo-1606664515524-ed2f786a0bd6?auto=format&fit=crop&w=1000&q=85', 1),
        ('bentley-continental-gt', 'Bentley Continental GT', 2023, 'Bentley', 'Continental GT', 'Grand tourer', '6,940 miles', '4.0L V8', 159950, 'Collection', 'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1000&q=85', 1),
        ('ferrari-roma', 'Ferrari Roma', 2022, 'Ferrari', 'Roma', 'Grand tourer', '4,280 miles', '3.9L V8', 189500, 'Rare example', 'https://images.unsplash.com/photo-1592198084033-aade902d1aae?auto=format&fit=crop&w=1000&q=85', 1),
        ('lamborghini-urus', 'Lamborghini Urus', 2021, 'Lamborghini', 'Urus', 'Luxury SUV', '15,620 miles', '4.0L V8', 174750, 'Performance', 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1000&q=85', 1),
        ('mclaren-artura', 'McLaren Artura', 2023, 'McLaren', 'Artura', 'Sports car', '1,980 miles', '3.0L V6 hybrid', 169900, 'New arrival', 'https://images.unsplash.com/photo-1553440569-bcc63803a83d?auto=format&fit=crop&w=1000&q=85', 1),
        ('maserati-mc20', 'Maserati MC20', 2022, 'Maserati', 'MC20', 'Sports car', '5,410 miles', '3.0L V6', 182500, 'Performance', 'https://images.unsplash.com/photo-1503736334956-4c8f8e92946d?auto=format&fit=crop&w=1000&q=85', 1),
        ('bmw-m8-competition', 'BMW M8 Competition', 2024, 'BMW', 'M8 Competition', 'Grand tourer', '1,250 miles', '4.4L V8', 118750, 'New arrival', 'https://images.unsplash.com/photo-1555215695-3004980ad54e?auto=format&fit=crop&w=1000&q=85', 1)
) AS seed (ProductSlug, ProductName, ModelYear, Make, Model, VehicleType, Mileage, Engine, Price, Tag, PhotoUrl, StockQuantity)
WHERE NOT EXISTS (SELECT 1 FROM dbo.Products existing WHERE existing.ProductSlug = seed.ProductSlug);
GO
