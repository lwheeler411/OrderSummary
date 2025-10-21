# Troubleshooting Guide - On Track Status

## Issue: Debug Tool Shows Different Status Than Order Page

### Root Cause Identified
The risk detection methods in `OrderModel.php` were using the **PRIMARY** database connection, but should use the **SECONDARY** connection to access M1 tables (JobMaterials, JobOperations, etc.).

### Fix Applied
Updated `getLatePOLinesCount()` and `getOverdueJobOpsCount()` methods to use:
```php
$m1Conn = Database::getConnection('secondary');
```

---

## How to Verify the Fix

### Step 1: Clear Any Cached Data
1. Refresh the browser with Ctrl+F5
2. Or clear browser cache

### Step 2: Test with Debug Mode
Add `&debug=1` to the order URL:
```
http://[server]/OrderSummary/viewOrderSummary.php?ordernumber=XXXXX&debug=1
```

This will show a blue debug box with:
- Project ID
- Automated Status
- Late PO Lines count
- Overdue Ops count
- Saved Status (from database)

### Step 3: Compare with Debug Tool
1. Note the Project ID from the order page
2. Open the debug tool: `http://[server]/OrderSummary/debug/test-ontrack-status.php`
3. Enter the same Project ID
4. Verify the counts match

---

## Common Issues and Solutions

### Issue 1: "Project not found in database"
**Cause:** Debug tool was querying PRIMARY database for project info  
**Status:** FIXED - Now uses SECONDARY connection  
**Verification:** Project info should now display correctly

### Issue 2: Status shows "ON TRACK" when should be "AT RISK"
**Cause:** Risk queries were running against wrong database  
**Status:** FIXED - Now uses SECONDARY connection  
**Verification:** Refresh order page and check automated status alert

### Issue 3: Counts are zero when they shouldn't be
**Possible Causes:**
1. **Wrong database** (FIXED)
2. **Project ID mismatch** - Check debug mode shows correct project ID
3. **Data timing** - Operations completed since last check
4. **Query filters** - Check the WHERE conditions match your data

**Debugging:**
```sql
-- Run this on the SECONDARY database (192.168.168.126)
-- Replace XXXXX with your project ID

-- Check if project exists
SELECT * FROM projects WHERE prpProjectID = 'XXXXX'

-- Check for late PO lines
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
  AND jmpProjectID = 'XXXXX'

-- Check for overdue operations
SELECT COUNT(*) AS OverdueJobOpsCount
FROM JobOperations
LEFT OUTER JOIN jobs on jmoJobID = jmpJobID
WHERE jmoProductionComplete = 0 
  AND jmoDueDate < CAST(GETDATE() AS DATE) 
  AND jmpClosed = 0 
  AND jmpProductionComplete = 0 
  AND jmoJobAssemblyID = 0 
  AND jmpProjectID = 'XXXXX'
```

### Issue 4: Manual status overriding automated
**This is by design!** 
- If a user has manually saved a status, it takes precedence
- The alert still shows the automated status
- A blue info message appears: "Manual override active"

**To reset to automated:**
- Select the dropdown option that matches the automated status
- Click "Save Changes"

---

## Database Connection Reference

### PRIMARY Connection
- **Server:** m1.williams-pyro.com
- **Database:** M1_L1
- **Used for:** OrderSummary tables (local tracking data)

### SECONDARY Connection
- **Server:** 192.168.168.126
- **Database:** M1_L1
- **Used for:** M1 ERP tables (JobMaterials, JobOperations, etc.)

---

## Testing Checklist

After applying the fix:

- [ ] Debug tool shows project info correctly (no "not found" error)
- [ ] Debug tool risk counts are accurate
- [ ] Order page with `&debug=1` shows same counts as debug tool
- [ ] Automated status alert displays correctly
- [ ] Green alert for projects with no risks
- [ ] Yellow alert for projects with risks
- [ ] Yellow alert shows specific counts (e.g., "2 late PO lines")
- [ ] Manual override still works
- [ ] Override warning appears when manual differs from automated

---

## Quick Test Script

Run this in your browser console on an order page to verify the fix:

```javascript
// Get the current URL
console.log('Current URL:', window.location.href);

// Check if debug mode is on
if (!window.location.href.includes('debug=1')) {
    console.log('Add &debug=1 to URL to see debug info');
    window.location.href = window.location.href + '&debug=1';
}
```

---

## If Issue Persists

1. **Check error logs:**
   ```
   OrderSummary/logs/error_[date].log
   ```
   Look for messages containing "getLatePOLinesCount" or "getOverdueJobOpsCount"

2. **Verify database connections:**
   - Create a test file: `debug/test-connections.php`
   ```php
   <?php
   require_once '../config/database.php';
   
   echo "Testing PRIMARY: ";
   $primary = Database::getConnection('primary');
   echo $primary ? "OK\n" : "FAILED\n";
   
   echo "Testing SECONDARY: ";
   $secondary = Database::getConnection('secondary');
   echo $secondary ? "OK\n" : "FAILED\n";
   
   // Test query on secondary
   $result = sqlsrv_query($secondary, "SELECT COUNT(*) as cnt FROM projects");
   if ($result) {
       $row = sqlsrv_fetch_array($result);
       echo "Projects in SECONDARY DB: " . $row['cnt'] . "\n";
   }
   ?>
   ```

3. **Compare data directly:**
   - Open SQL Server Management Studio
   - Connect to 192.168.168.126
   - Run the test queries manually
   - Compare counts with what the app shows

4. **Check for caching:**
   - Some servers cache PHP files
   - Restart web server if changes don't appear
   - Or add a version query string: `?v=2`

---

## Files Changed in This Fix

1. **models/OrderModel.php**
   - Line ~390: Added `$m1Conn = Database::getConnection('secondary');` to `getLatePOLinesCount()`
   - Line ~427: Added `$m1Conn = Database::getConnection('secondary');` to `getOverdueJobOpsCount()`
   - Changed `$this->conn` to `$m1Conn` in both methods

2. **debug/test-ontrack-status.php**
   - Line ~58: Changed to `Database::getConnection('secondary')`
   - Added `$m1Conn` variable for detail queries

3. **views/orders/partials/edit-form.php**
   - Added debug mode display (shows when `?debug=1` in URL)

---

## Contact Information

If you continue to have issues:
1. Note the Project ID that's showing incorrect status
2. Take a screenshot with `&debug=1` added to URL
3. Run the SQL queries manually and note the results
4. Check the error logs for any SQL errors
5. Provide all of the above information for further assistance
