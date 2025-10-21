-- Add WI Status column to OrderSummary table
-- Migration Date: 2025-10-01

USE [your_database_name];
GO

-- Check if column exists before adding
IF NOT EXISTS (
    SELECT 1 
    FROM sys.columns 
    WHERE object_id = OBJECT_ID(N'[dbo].[OrderSummary]') 
    AND name = 'wistatus'
)
BEGIN
    ALTER TABLE [dbo].[OrderSummary]
    ADD [wistatus] NVARCHAR(500) NULL;
    
    PRINT 'Column wistatus added successfully to OrderSummary table';
END
ELSE
BEGIN
    PRINT 'Column wistatus already exists in OrderSummary table';
END
GO

-- Verify the column was added
SELECT 
    c.name AS ColumnName,
    t.name AS DataType,
    c.max_length AS MaxLength,
    c.is_nullable AS IsNullable
FROM sys.columns c
INNER JOIN sys.types t ON c.user_type_id = t.user_type_id
WHERE c.object_id = OBJECT_ID(N'[dbo].[OrderSummary]')
AND c.name = 'wistatus';
GO
