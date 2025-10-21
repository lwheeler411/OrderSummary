# WI Status for SO Lines - Implementation Summary

## Overview
Added line-level WI Status tracking for Sales Order Lines in the Order Summary web application using a new `OrderSummaryDetails` table.

## Implementation Details

### 1. Database Layer ✅

**New Table: `OrderSummaryDetails`**
- Location: `database/create_ordersummarydetails_table.sql`
- Primary Key: `osdID` (auto-increment)
- Foreign Key: `osdOrderNumber` → `OrderSummary(ordernumber)` with CASCADE delete
- Unique Constraint: Prevents duplicate entries per order/line combination
- Indexed: Fast lookups on order number + line ID

**Columns:**
- `osdID` - Primary key
- `osdOrderNumber` - Links to OrderSummary.ordernumber
- `osdSalesOrderLineID` - Sales order line ID from M1
- `osdWIStatus` - Work instruction status text (up to 500 characters)
- `osdLastUpdated` - Auto-updated timestamp
- `osdUpdatedBy` - User who made the update

**To Create the Table:**
Run the SQL script: `database/create_ordersummarydetails_table.sql` on your SQL Server database

### 2. Backend Layer ✅

**OrderModel.php - New Methods Added:**

```php
// Get WI Status for a specific line
public function getLineWIStatus($orderNumber, $lineId)

// Update or insert WI Status (upsert)
public function updateLineWIStatus($orderNumber, $lineId, $wiStatus, $updatedBy = 'System')

// Get all line details for an order
public function getAllLineDetails($orderNumber)
```

**OrderController.php - Updated:**
- Added loading of line details in `showSingleOrder()` method
- Line details passed to view via `$lineDetails` variable
- Keyed by line ID for easy lookup

**New LineDetailsController.php:**
- Location: `controllers/LineDetailsController.php`
- Handles AJAX requests for updating WI Status
- Endpoint: `controllers/LineDetailsController.php?action=updateWIStatus`
- Returns JSON responses with success/error status

### 3. Frontend Layer ✅

**sales-order-lines.php - UI Updates:**

**New WI Status Field:**
- Input field for each SO Line
- Shows current WI Status value from database
- Displays last update timestamp and user
- Real-time save feedback indicator
- Icon: Clipboard with checkmark (green)

**Features:**
- ✅ Auto-save with 1-second debounce (prevents excessive saves while typing)
- ✅ Success feedback: Green checkmark "Saved" (disappears after 2 seconds)
- ✅ Error feedback: Red warning icon "Error saving"
- ✅ Shows last updated timestamp and username
- ✅ Works independently for each line (no page refresh needed)

**JavaScript Functionality:**
```javascript
// Debounced auto-save prevents saving on every keystroke
// Only saves after user stops typing for 1 second
saveWIStatus(orderNumber, lineId, wiStatus, feedbackEl)
```

## Usage

### For Users:
1. Navigate to any order's single view page
2. Expand a sales order line to see details
3. Scroll to the "WI Status" field (below Line Comments)
4. Type work instruction status
5. Wait 1 second - changes save automatically
6. See "Saved" confirmation appear briefly

### For Developers:

**To retrieve WI Status in code:**
```php
// Get specific line
$lineDetails = $orderModel->getLineWIStatus($orderNumber, $lineId);
$wiStatus = $lineDetails['osdWIStatus'];

// Get all lines for order
$allLineDetails = $orderModel->getAllLineDetails($orderNumber);
foreach ($allLineDetails as $lineId => $details) {
    echo $details['osdWIStatus'];
}
```

**To update WI Status programmatically:**
```php
$orderModel->updateLineWIStatus(
    $orderNumber, 
    $lineId, 
    'WI completed and approved', 
    'John Doe'
);
```

## Files Modified/Created

### Created:
- ✅ `database/create_ordersummarydetails_table.sql`
- ✅ `controllers/LineDetailsController.php`

### Modified:
- ✅ `models/OrderModel.php` - Added 3 new methods
- ✅ `controllers/OrderController.php` - Load line details in showSingleOrder()
- ✅ `views/orders/partials/sales-order-lines.php` - Added WI Status UI and JavaScript

## Testing Checklist

- [ ] Run SQL script to create OrderSummaryDetails table
- [ ] Verify table was created with proper constraints
- [ ] Navigate to an order with sales order lines
- [ ] Expand a line to see the WI Status field
- [ ] Type text in WI Status field
- [ ] Verify "Saved" message appears after 1 second
- [ ] Refresh page and verify text persists
- [ ] Test on multiple lines within same order
- [ ] Verify last updated timestamp displays correctly
- [ ] Test with long text (near 500 character limit)

## Future Enhancements

Potential additions to OrderSummaryDetails table:
- Line-level priority flags
- Line-level status codes
- Custom due dates per line
- Line-specific attachments/references
- Audit trail of all changes

## Database Schema Diagram

```
OrderSummary (existing)
├─ ordernumber (PK)
├─ poreview
├─ bomentry
└─ ... other fields

    ↓ (1-to-many)

OrderSummaryDetails (new)
├─ osdID (PK)
├─ osdOrderNumber (FK) ────→ OrderSummary.ordernumber
├─ osdSalesOrderLineID (part of unique constraint)
├─ osdWIStatus
├─ osdLastUpdated
└─ osdUpdatedBy
```

## Notes

- WI Status is stored per line, not per order
- Uses upsert logic (insert if not exists, update if exists)
- Automatic timestamp tracking
- Cascading delete: if order is deleted from OrderSummary, related details are automatically deleted
- Text limit: 500 characters (adjustable in table definition)
- Auto-save prevents data loss from accidental page navigation
