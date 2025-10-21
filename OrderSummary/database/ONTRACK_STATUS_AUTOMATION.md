# On Track Status Automation

## Overview
The On Track Status dropdown now features automated status calculation based on real-time project data from the M1 ERP system. The system analyzes two critical risk factors to determine if an order is "ON TRACK" or "AT RISK".

## Risk Detection Logic

### 1. Late PO Lines (Material Risk)
**Query:** `OrderModel::getLatePOLinesCount()`

Checks for purchase order lines where materials won't arrive on time:
- Materials with allocated quantities
- Not yet received
- PO due date is AFTER the job's required date
- Insufficient inventory to cover the allocation

**Query Details:**
```sql
SELECT COUNT(*) as LatePOLinesCount
FROM JobMaterials
LEFT OUTER JOIN PurchaseOrderLines ON jmmPartID = pmlPartID
LEFT OUTER JOIN PartRevisions ON jmmPartID = imrPartID AND jmmPartRevisionID = imrPartRevisionID
LEFT OUTER JOIN JOBS ON jmmJobID = jmpJobID
WHERE jmmQuantityAllocated > 0
  AND jmmReceivedComplete = 0
  AND pmlReceivedComplete = 0
  AND pmlDueDate > jmmRequiredDate
  AND imrQuantityOnHand < jmmQuantityAllocated
  AND jmpProjectID = ?
```

### 2. Overdue Job Operations (Production Risk)
**Query:** `OrderModel::getOverdueJobOpsCount()`

Checks for production operations that are past their due date:
- Operations not yet complete
- Due date is before today
- Job is still active (not closed)
- Primary operations only (not sub-assemblies)

**Query Details:**
```sql
SELECT COUNT(*) AS OverdueJobOpsCount
FROM JobOperations
LEFT OUTER JOIN jobs ON jmoJobID = jmpJobID
WHERE jmoProductionComplete = 0 
  AND jmoDueDate < CAST(GETDATE() AS DATE) 
  AND jmpClosed = 0 
  AND jmpProductionComplete = 0 
  AND jmoJobAssemblyID = 0 
  AND jmpProjectID = ?
```

## Status Calculation

**Logic:** `OrderModel::calculateOnTrackStatus()`

```
IF (Late PO Lines > 0 OR Overdue Operations > 0)
    THEN Status = 'yellow' (AT RISK)
    ELSE Status = 'green' (ON TRACK)
```

## Implementation Details

### Model Methods (OrderModel.php)

1. **getLatePOLinesCount($projectId)**
   - Returns: Integer count of late PO lines
   - Used for: Risk detection

2. **getOverdueJobOpsCount($projectId)**
   - Returns: Integer count of overdue operations
   - Used for: Risk detection

3. **calculateOnTrackStatus($projectId)**
   - Returns: 'green' or 'yellow'
   - Used for: Simple status determination

4. **getOnTrackRiskDetails($projectId)**
   - Returns: Array with detailed risk information
   ```php
   [
       'status' => 'green|yellow',
       'latePOLines' => int,
       'overdueOps' => int,
       'hasRisks' => bool
   ]
   ```

### Controller Integration (OrderController.php)

In the `showSingleOrder()` method, the automated status is calculated:

```php
if (!empty($salesOrderInfo['ompProjectID'])) {
    $onTrackRiskDetails = $this->orderModel->getOnTrackRiskDetails($projectId);
    $automatedOnTrackStatus = $onTrackRiskDetails['status'];
}
```

Variables passed to view:
- `$automatedOnTrackStatus` - 'green' or 'yellow'
- `$onTrackRiskDetails` - Array with risk counts

### View Display (edit-form.php)

The edit form now shows:

1. **Automated Status Alert Box**
   - Green alert for "ON TRACK"
   - Yellow alert for "AT RISK"
   - Shows specific risk counts when at risk
   - Only displays when project data is available

2. **Manual Override Dropdown**
   - Still allows manual selection
   - Three options: On Track, At Risk, Off Track
   - "Red" (Off Track) is available for manual override only

## User Experience

### When Order is ON TRACK
- Green alert box displays "Automated Status: ON TRACK"
- User can still manually change if needed

### When Order is AT RISK
- Yellow alert box displays "Automated Status: AT RISK"
- Shows specific reasons:
  - "• X late PO line(s)"
  - "• X overdue operation(s)"
- User can see exactly why it's flagged
- Manual override still available

### Manual Override
- Users can still select any status manually
- Useful for:
  - Orders with known issues not captured by automation
  - Orders where risks have been mitigated but data not yet updated
  - Setting "Off Track" status for critical issues

## Benefits

1. **Proactive Risk Detection**
   - Automatically identifies material and production delays
   - Real-time visibility into order health

2. **Transparency**
   - Shows specific risk counts
   - Users understand why status is flagged

3. **Data-Driven Decisions**
   - Based on actual M1 data
   - Eliminates guesswork

4. **Flexibility**
   - Manual override always available
   - Accommodates special circumstances

## Future Enhancements

Potential improvements:
- Auto-update dropdown to match automated status on page load
- Add "Auto" option to dropdown to use automated status
- Historical tracking of status changes
- Email alerts when status changes to AT RISK
- Dashboard showing all at-risk orders
- Additional risk factors (e.g., material shortages without POs)

## Technical Notes

- Automated status only calculated when `ompProjectID` is available
- Falls back to 'green' if no project data
- Query errors logged but don't break page load
- Uses LEFT OUTER JOINs to handle missing data gracefully
- Date comparisons use `CAST(GETDATE() AS DATE)` for consistency
