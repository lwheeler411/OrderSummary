# Sales Order Line Status AJAX Implementation

## Overview
The Sales Order Line Item Status field allows users to add comments and status updates directly to sales order lines in the M1 database. The field auto-saves after 1 second of inactivity using AJAX.

## What Was Fixed

### 1. **File Path Corrections** ✅
Fixed incorrect relative paths in the JavaScript AJAX calls:

**Before:**
```javascript
fetch('../controllers/OperationController.php?action=updateLineStatus'
```

**After:**
```javascript
fetch('../../../controllers/OperationController.php?action=updateLineStatus'
```

**Reason:** The file `sales-order-lines.php` is located at:
- `views/orders/partials/sales-order-lines.php`

So to reach the `controllers` directory, we need to go up 3 levels:
- `..` = orders
- `../..` = views  
- `../../..` = OrderSummary (root)
- `../../../controllers` = controllers directory

### 2. **Implementation Components** ✅

All components are properly implemented:

#### **Frontend** (`views/orders/partials/sales-order-lines.php`)
- Input field with clear label: "Sales Order Line Item Status"
- Helper text: "Updates M1 Sales Order Line record"
- Auto-save with 1-second debounce
- Visual feedback: "Saved to M1" (green) or error message (red)
- Data attributes for `salesOrderId` and `lineId`

#### **Controller** (`controllers/OperationController.php`)
- `updateLineStatus()` method handles POST requests
- Accepts JSON with: `salesOrderId`, `lineId`, `status`
- Validates input parameters
- Returns JSON response with success/error status

#### **Model** (`models/JobModel.php`)
- `updateSalesOrderLineStatus()` method
- Updates `uomlSalesOrderLineStatus` in M1 `SalesOrderLines` table
- Uses parameterized queries (SQL injection safe)
- Proper error handling and logging

## Database Details

### Table: `SalesOrderLines`
### Field: `uomlSalesOrderLineStatus`
- **Type:** VARCHAR or NVARCHAR
- **Purpose:** Stores user comments and status updates for each sales order line
- **Updated by:** Web interface via AJAX

## How It Works

1. **User Types** in the "Sales Order Line Item Status" field
2. **JavaScript Detects** the input change
3. **Debounce Timer** waits 1 second for user to finish typing
4. **AJAX Request** sends data to `OperationController.php`
5. **Controller** validates and calls `JobModel->updateSalesOrderLineStatus()`
6. **Model** updates M1 database `SalesOrderLines.uomlSalesOrderLineStatus`
7. **Response** returns success/failure
8. **UI Updates** shows "Saved to M1" feedback message

## Testing

### Manual Test (via Browser)
1. Navigate to a sales order with line items
2. Expand a sales order line
3. Type in the "Sales Order Line Item Status" field
4. Wait 1 second
5. Look for green "Saved to M1" message
6. Check M1 database to verify the update

### Automated Test Script
Run: `http://yourserver/OrderSummary/debug/test-line-status.php`

**Before running:**
1. Edit `debug/test-line-status.php`
2. Change test parameters to match a real order in your system:
   ```php
   $testSalesOrderId = 'SO-12345'; // Your real SO ID
   $testLineId = 1; // Your real line ID
   ```
3. Run in browser and verify success

### SQL Verification
Check the database directly:
```sql
SELECT omlSalesOrderLineID, omlPartID, uomlSalesOrderLineStatus
FROM SalesOrderLines
WHERE omlSalesOrderID = 'YOUR_SALES_ORDER_ID'
ORDER BY omlSalesOrderLineID
```

## Troubleshooting

### Issue: AJAX request fails (404 error)
**Cause:** Incorrect file path  
**Solution:** Verify the path to OperationController.php is correct (should be `../../../controllers/`)

### Issue: Update doesn't save to database
**Cause:** Database connection or permission issue  
**Solution:** 
1. Check `config/database.php` for correct M1 connection settings
2. Verify the web user has UPDATE permissions on `SalesOrderLines` table
3. Check error logs in `logs/` directory

### Issue: No feedback message appears
**Cause:** JavaScript error or missing feedback element  
**Solution:**
1. Open browser console (F12) and check for JavaScript errors
2. Verify the `.line-status-feedback` div exists in the HTML

### Issue: Saves but shows wrong message
**Cause:** Controller returning wrong response format  
**Solution:** Check that OperationController returns proper JSON:
```json
{"success": true, "message": "..."}
```

## Browser Console Debugging

Open browser console (F12) to see AJAX activity:

**Success:**
```
POST ../../../controllers/OperationController.php?action=updateLineStatus
Response: {"success":true,"message":"Sales Order Line Item Status updated successfully",...}
```

**Failure:**
```
POST ../../../controllers/OperationController.php?action=updateLineStatus
Response: {"success":false,"error":"Missing required parameters",...}
```

## Security Notes

- ✅ Uses parameterized SQL queries (prevents SQL injection)
- ✅ Server-side validation of input parameters
- ✅ JSON-based API (not vulnerable to CSRF in this implementation)
- ⚠️ Consider adding user authentication check in controller
- ⚠️ Consider adding audit trail (who updated, when)

## Future Enhancements

1. **User Tracking:** Store which user made the update
2. **History Log:** Keep history of all status changes
3. **Character Limit:** Add max length validation
4. **Rich Text:** Allow formatting (bold, lists, etc.)
5. **Notifications:** Alert relevant users when status changes

## Related Files

- `views/orders/partials/sales-order-lines.php` - Frontend UI
- `controllers/OperationController.php` - AJAX endpoint
- `models/JobModel.php` - Database operations
- `debug/test-line-status.php` - Test script

## Key Differences from Previous Conversation

In the previous conversation where you got stuck, the likely issue was:
- **Incorrect file paths** in the AJAX calls (now fixed)
- The paths were pointing to `../controllers/` when they should have been `../../../controllers/`

This has now been corrected and should work properly!
