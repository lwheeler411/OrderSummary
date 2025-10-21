# On Track Status Automation - Quick Reference

## What Was Implemented

Automated the "On Track Status" dropdown on the Order Summary web app to automatically detect risk conditions based on real-time M1 data.

## Files Modified

1. **models/OrderModel.php**
   - Added 4 new methods for risk detection
   - `getLatePOLinesCount($projectId)` - Check for late materials
   - `getOverdueJobOpsCount($projectId)` - Check for overdue operations
   - `calculateOnTrackStatus($projectId)` - Simple status calculation
   - `getOnTrackRiskDetails($projectId)` - Detailed risk information

2. **controllers/OrderController.php**
   - Added automated status calculation in `showSingleOrder()`
   - Passes `$automatedOnTrackStatus` and `$onTrackRiskDetails` to view

3. **views/orders/partials/edit-form.php**
   - Added automated status alert box
   - Shows risk details (late PO lines, overdue operations)
   - Maintains manual override capability
   - Shows info when manual override differs from automated status

4. **database/ONTRACK_STATUS_AUTOMATION.md**
   - Complete documentation of the feature

## How It Works

### Status Determination

**ON TRACK (Green)** - When ALL conditions are true:
- Zero late PO lines
- Zero overdue job operations

**AT RISK (Yellow)** - When ANY condition is true:
- One or more late PO lines (materials delayed)
- One or more overdue job operations (production behind)

### User Interface

When viewing an order with a project:

1. **Automated Status Alert** appears above the dropdown
   - Green box = "ON TRACK"
   - Yellow box = "AT RISK" with specific counts

2. **Dropdown** pre-selects based on:
   - Saved manual status (if exists)
   - Automated status (if new/not manually set)

3. **Manual Override Warning** appears when:
   - User manually selects different status than automated

## Testing

To test the automation:

1. Open an order with a project in M1
2. Check the Edit Order Status section
3. Look for the automated status alert box
4. Verify the dropdown reflects appropriate status

### Test Scenarios

**Scenario 1: Order with Late Materials**
- Find project with PO lines due after required date
- Should show "AT RISK" with "X late PO line(s)"

**Scenario 2: Order with Overdue Operations**
- Find project with operations past due date
- Should show "AT RISK" with "X overdue operation(s)"

**Scenario 3: Clean Order**
- Find project with no delays
- Should show "ON TRACK"

**Scenario 4: Manual Override**
- Select different status than automated
- Should show info message about override

## SQL Test Queries

You can run these queries directly in SQL Server Management Studio to test the logic:

```sql
-- Replace ? with actual jmpProjectID

-- Test 1: Check for Late PO Lines
SELECT COUNT(*) as LatePOLinesCount
FROM JobMaterials
LEFT OUTER JOIN PurchaseOrderLines ON jmmPartID = pmlPartID
LEFT OUTER JOIN PartRevisions on jmmPartID = imrPartID and jmmPartRevisionID = imrPartRevisionID
LEFT OUTER JOIN JOBS on jmmJobID = jmpJobID
WHERE jmmQuantityAllocated > 0
  AND jmmReceivedComplete = 0
  AND pmlReceivedComplete = 0
  AND pmlDueDate > jmmRequiredDate
  AND imrQuantityOnHand < jmmQuantityAllocated
  AND jmpProjectID = ?  -- Replace with project ID

-- Test 2: Check for Overdue Operations
SELECT COUNT(*) AS OverdueJobOpsCount
FROM JobOperations
LEFT OUTER JOIN jobs on jmoJobID = jmpJobID
WHERE jmoProductionComplete = 0 
  AND jmoDueDate < CAST(GETDATE() AS DATE) 
  AND jmpClosed = 0 
  AND jmpProductionComplete = 0 
  AND jmoJobAssemblyID = 0 
  AND jmpProjectID = ?  -- Replace with project ID

-- Test 3: Get Details of Late PO Lines
SELECT 
    jmm.jmmPartID,
    jmm.jmmQuantityAllocated,
    jmm.jmmRequiredDate,
    pml.pmlDueDate,
    DATEDIFF(day, jmm.jmmRequiredDate, pml.pmlDueDate) as DaysLate,
    imr.imrQuantityOnHand
FROM JobMaterials jmm
LEFT OUTER JOIN PurchaseOrderLines pml ON jmm.jmmPartID = pml.pmlPartID
LEFT OUTER JOIN PartRevisions imr ON jmm.jmmPartID = imr.imrPartID 
    AND jmm.jmmPartRevisionID = imr.imrPartRevisionID
LEFT OUTER JOIN JOBS j ON jmm.jmmJobID = j.jmpJobID
WHERE jmm.jmmQuantityAllocated > 0
  AND jmm.jmmReceivedComplete = 0
  AND pml.pmlReceivedComplete = 0
  AND pml.pmlDueDate > jmm.jmmRequiredDate
  AND imr.imrQuantityOnHand < jmm.jmmQuantityAllocated
  AND j.jmpProjectID = ?  -- Replace with project ID
ORDER BY DaysLate DESC

-- Test 4: Get Details of Overdue Operations
SELECT 
    jmo.jmoJobID,
    jmo.jmoJobOperationID,
    jmo.jmoProcessID,
    jmo.jmoDueDate,
    DATEDIFF(day, jmo.jmoDueDate, GETDATE()) as DaysOverdue,
    j.jmpPartID
FROM JobOperations jmo
LEFT OUTER JOIN jobs j ON jmo.jmoJobID = j.jmpJobID
WHERE jmo.jmoProductionComplete = 0 
  AND jmo.jmoDueDate < CAST(GETDATE() AS DATE) 
  AND j.jmpClosed = 0 
  AND j.jmpProductionComplete = 0 
  AND jmo.jmoJobAssemblyID = 0 
  AND j.jmpProjectID = ?  -- Replace with project ID
ORDER BY DaysOverdue DESC
```

## Common Issues

### Issue: No automated status showing
**Solution:** Check that the order has a valid `ompProjectID` in M1

### Issue: Status always shows ON TRACK
**Solution:** Verify the SQL queries return data when run manually

### Issue: Performance concerns
**Solution:** The queries use indexed columns and should be fast. If slow, contact IT about adding indexes.

## Benefits

- **Proactive** - Identifies risks automatically
- **Transparent** - Shows specific risk counts
- **Flexible** - Manual override always available
- **Accurate** - Based on real M1 data

## Future Ideas

- Email alerts when status changes to AT RISK
- Dashboard showing all at-risk orders
- Historical tracking of status changes
- Additional risk factors (shortages without POs, etc.)
