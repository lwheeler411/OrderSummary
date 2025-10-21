-- Create OrderSummaryDetails table WITHOUT foreign key constraint
-- Use this if you cannot add a unique constraint to OrderSummary.ordernumber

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

-- Note: Without foreign key constraint, you won't get automatic cascade deletes
-- You'll need to manually clean up OrderSummaryDetails records when orders are deleted
