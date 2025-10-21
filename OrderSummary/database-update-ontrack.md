# Database Update Script - Add On Track Column

## SQL Script to Add On Track Column

Run this SQL script on your SQL Server database to add the `ontrack` column:

```sql
-- Check if column exists before adding it
IF NOT EXISTS (
    SELECT * 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'OrderSummary' 
    AND COLUMN_NAME = 'ontrack'
)
BEGIN
    ALTER TABLE OrderSummary
    ADD ontrack VARCHAR(10) DEFAULT 'green';
    
    -- Set existing records to green (On Track) by default
    UPDATE OrderSummary 
    SET ontrack = 'green' 
    WHERE ontrack IS NULL;
    
    PRINT 'Column ontrack added successfully to OrderSummary table';
END
ELSE
BEGIN
    PRINT 'Column ontrack already exists in OrderSummary table';
END
```

## Column Details

- **Column Name**: `ontrack`
- **Data Type**: VARCHAR(10)
- **Default Value**: 'green'
- **Possible Values**: 
  - 'green' = On Track
  - 'yellow' = At Risk
  - 'red' = Off Track

## What This Update Does

1. Adds the `ontrack` column to the OrderSummary table if it doesn't exist
2. Sets all existing records to 'green' (On Track) by default
3. The column will store the on-track status for each order

## After Running This Script

The application will:
- Show the On Track status in the order header (next to CSI/GSI indicators)
- Display the On Track status in the orders list table
- Allow editing the On Track status in the edit form
- Default all new orders to "On Track" (green)

## Verification Query

After running the update, verify with:

```sql
SELECT TOP 10 
    ordernumber,
    ontrack,
    overallorderstatus,
    expedite,
    earlydelivery
FROM OrderSummary
ORDER BY ordernumber DESC;
```