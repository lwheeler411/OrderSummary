-- Create OrderSummaryDetails table WITHOUT foreign key constraint
-- Use this if OrderSummary.ordernumber doesn't have a PRIMARY KEY or UNIQUE constraint

CREATE TABLE OrderSummaryDetails (
    osdID INT IDENTITY(1,1) PRIMARY KEY,
    osdOrderNumber VARCHAR(50) NOT NULL,
    osdSalesOrderLineID INT NOT NULL,
    osdWIStatus NVARCHAR(500),
    osdLastUpdated DATETIME DEFAULT GETDATE(),
    osdUpdatedBy VARCHAR(50),
    
    -- Unique constraint to prevent duplicate lines
    CONSTRAINT UQ_OrderSummaryDetails_Line 
        UNIQUE (osdOrderNumber, osdSalesOrderLineID)
);

-- Create index for faster lookups
CREATE INDEX IX_OrderSummaryDetails_OrderLine 
    ON OrderSummaryDetails(osdOrderNumber, osdSalesOrderLineID);
