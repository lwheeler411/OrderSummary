-- Step 1: First, add a unique constraint to OrderSummary.ordernumber
-- This makes ordernumber a valid foreign key reference
ALTER TABLE OrderSummary
ADD CONSTRAINT UQ_OrderSummary_OrderNumber UNIQUE (ordernumber);

-- Step 2: Now create the OrderSummaryDetails table with foreign key
CREATE TABLE OrderSummaryDetails (
    osdID INT IDENTITY(1,1) PRIMARY KEY,
    osdOrderNumber VARCHAR(50) NOT NULL,
    osdSalesOrderLineID INT NOT NULL,
    osdWIStatus NVARCHAR(500),
    osdLastUpdated DATETIME DEFAULT GETDATE(),
    osdUpdatedBy VARCHAR(50),
    
    -- Foreign key to OrderSummary table
    CONSTRAINT FK_OrderSummaryDetails_OrderSummary 
        FOREIGN KEY (osdOrderNumber) 
        REFERENCES OrderSummary(ordernumber)
        ON DELETE CASCADE,
    
    -- Unique constraint to prevent duplicate lines
    CONSTRAINT UQ_OrderSummaryDetails_Line 
        UNIQUE (osdOrderNumber, osdSalesOrderLineID)
);

-- Create index for faster lookups
CREATE INDEX IX_OrderSummaryDetails_OrderLine 
    ON OrderSummaryDetails(osdOrderNumber, osdSalesOrderLineID);
