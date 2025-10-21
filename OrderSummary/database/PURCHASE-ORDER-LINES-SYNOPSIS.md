# Purchase Order Lines - Parts Awaiting Delivery Section
## Updated Synopsis

## 📋 Overview

The **Purchase Order Lines - Parts Awaiting Delivery** section displays **only** the purchase order line items that are actively awaiting delivery from **open** purchase orders. OUTPLANT items and closed PO lines are completely excluded from the display.

## 🎯 Purpose

**Primary Goals:**
1. Show which purchased parts are still awaiting delivery from active (open) POs
2. Track quantities ordered vs. received
3. Identify overdue deliveries
4. Focus only on actionable items (exclude OUTPLANT and closed POs)
5. Provide clear visibility for follow-up actions

## 📍 Location in UI

**Found in:** Purchase Order Lines card (separate collapsible section)
**Displays:** Only lines from open POs, excluding OUTPLANT  
**File:** `views/orders/partials/purchase-order-lines.php`

## 🔄 Data Flow

### Step 1: Controller Retrieves Data
**File:** `controllers/OrderController.php` → `showSingleOrder()` method

```php
// Get filtered open PO lines ONLY (for display AND count)
$poLinesAwaitingDelivery = $this->apiService->getOpenPurchaseOrderLines($projectId);
```

### Step 2: API Service Fetches from M1
**File:** `services/M1ApiService.php`

#### Method: `getOpenPurchaseOrderLines($projectId)`
**Purpose:** Get ONLY incomplete lines from open POs, excluding OUTPLANT

**Process:**
1. Get all open POs using `getPO()` (where pmpClosed = 0)
2. Extract PO IDs from open POs
3. Get all incomplete PO lines using `getPurchaseOrder()`
4. Filter to include ONLY:
   - Lines from open POs (pmpClosed = 0)
   - Lines where pmlPartID ≠ 'OUTPLANT'
   - Lines not fully received (pmlReceivedComplete = 0)

**Returns:** Filtered array ready for display

### Step 3: View Renders the Display
**File:** `views/orders/partials/purchase-order-lines.php`

Uses **ONLY** `$poLinesAwaitingDelivery` - no unfiltered data, no color coding needed.

## 📊 Display Components

### 1. Header Badge
```
┌─────────────────────────────────────────┐
│ 🚚 Purchase Order Lines - Parts        │
│    Awaiting Delivery                    │
│    ⚠️ 5 Lines Awaiting      [Collapse ▼]│
└─────────────────────────────────────────┘
```

**Badge States:**
- **⚠️ X Lines Awaiting** (Yellow) = Has incomplete lines
- **✅ All Delivered** (Green) = Nothing outstanding

### 2. Detail Table

Shows only filtered lines with these columns:

| Column | Source | Description |
|--------|--------|-------------|
| **PO ID** | `pmlPurchaseOrderID` | Purchase order number |
| **Line #** | `pmlPurchaseOrderLineNumber` | Line number within PO |
| **Part ID** | `pmlPartID` | Part number being purchased |
| **Qty Ordered** | `pmlQuantityOrdered` | Total quantity ordered |
| **Qty Received** | `pmlQuantityReceived` | Quantity already received |
| **Remaining** | Calculated | Qty Ordered - Qty Received |
| **Due Date** | `pmlDueDate` | Expected delivery date |
| **Status** | Calculated | OVERDUE or On Track badge |

### 3. Row Highlighting

**Yellow background:** Line is overdue (due date < today)
**White background:** Line is on track

### 4. Status Badges

| Badge | Condition | Color |
|-------|-----------|-------|
| **🔴 OVERDUE** | Due date < today | Red |
| **✅ On Track** | Due date >= today or no date | Green |

### 5. Summary Cards

```
┌──────────────────────┐    ┌──────────────────────┐
│         5            │    │         2            │
│  Total Lines         │    │  Overdue Lines       │
│  Awaiting Delivery   │    │  (Need Follow-up)    │
└──────────────────────┘    └──────────────────────┘
```

## 🔍 Filtering Logic - SIMPLIFIED

### What IS Displayed:
✅ Lines from **open** POs (pmpClosed = 0)  
✅ Lines **NOT** fully received (pmlReceivedComplete = 0)  
✅ Lines of purchase type 1  
✅ Lines belonging to this project  
✅ Lines where pmlPartID ≠ 'OUTPLANT'

### What is EXCLUDED (Not Shown At All):
❌ Lines from **closed** POs  
❌ Lines fully received  
❌ **OUTPLANT parts** (completely hidden)  
❌ Lines from different projects

## 💡 Key Business Rules

### 1. OUTPLANT Parts Completely Excluded
**Why:** OUTPLANT represents outsourced services/work, not physical materials awaiting delivery  
**How:** Filtered out in `getOpenPurchaseOrderLines()` before reaching the view  
**Result:** Never displayed, never counted

### 2. Closed PO Lines Completely Excluded
**Why:** Closed POs represent completed procurement activities  
**How:** Only lines from open POs are retrieved  
**Result:** Never displayed, never counted

### 3. Overdue Highlighting
**Logic:**
```php
if ($dueDate < today) {
    // Yellow row background
    // Red OVERDUE badge
    // Warning icon
}
```

## 🎨 Visual States

### Empty State
```
┌──────────────────────────────────────────┐
│ ✓ All parts have been delivered!        │
│   No incomplete PO lines from open POs.  │
└──────────────────────────────────────────┘
```

### With Data - Normal
```
┌────────────────────────────────────────────┐
│ PO-123 │ 1 │ ABC-001 │ 100 │ 50 │ 50 │... │ ✅ On Track
│ PO-124 │ 2 │ XYZ-002 │  50 │  0 │ 50 │... │ ✅ On Track
└────────────────────────────────────────────┘
```

### With Overdue Items
```
┌────────────────────────────────────────────┐
│ PO-123 │ 1 │ ABC-001 │ 100 │ 50 │ 50 │... │ 🔴 OVERDUE (yellow row)
│ PO-124 │ 2 │ XYZ-002 │  50 │  0 │ 50 │... │ ✅ On Track
└────────────────────────────────────────────┘

⚠️ Action Required: 1 line is overdue. Consider expediting with vendors.
```

## 🔢 Example Scenario

**Project has these PO lines in M1:**
- PO-123, Line 1: Steel bar stock - **Open PO**, 50 ordered, 25 received ✅
- PO-123, Line 2: Aluminum plate - **Open PO**, 100 ordered, 0 received ✅
- PO-456, Line 1: OUTPLANT heat treat - Open PO, 1 ordered, 0 received ❌ **EXCLUDED**
- PO-789, Line 1: Brass bushings - **Closed PO**, 20 ordered, 10 received ❌ **EXCLUDED**

**Display Shows:**
- Badge: "2 Lines Awaiting"
- Table: Only lines 1 & 2 (steel and aluminum)
- Summary: "2 Total Lines | 0 Overdue"
- **OUTPLANT and closed PO lines are completely invisible**

## 📈 Related Data

The filtered data comes from `$poLinesAwaitingDelivery` which is also used for:
- The "Parts Awaiting Delivery" metric in the progress card
- Ensuring consistency between count and display

## 🔗 Database Tables

### M1 Database Tables:
1. **PurchaseOrderLines** - Line item details
   - pmlPurchaseOrderID
   - pmlPartID (must NOT be 'OUTPLANT')
   - pmlQuantityOrdered
   - pmlQuantityReceived
   - pmlReceivedComplete (must be 0)
   - pmlDueDate
   - pmlProjectID

2. **PurchaseOrders** - Header information
   - pmpPurchaseOrderID
   - pmpClosed (must be 0)
   - pmpProjectID

## 🎯 Comparison: Old vs New Logic

| Aspect | OLD Logic (Before) | NEW Logic (Current) |
|--------|-------------------|---------------------|
| **Data Source** | `$allPOLines` (unfiltered) | `$poLinesAwaitingDelivery` (filtered) |
| **OUTPLANT** | Shown with red highlight | Completely hidden |
| **Closed POs** | Shown with red highlight | Completely hidden |
| **Color Coding** | Red = excluded, White = counted | Yellow = overdue, White = on track |
| **Legend** | Needed to explain exclusions | Not needed - everything shown is valid |
| **Summary** | Counted vs Excluded | Total vs Overdue |

## 📝 Code Files Reference

| File | Purpose |
|------|---------|
| `controllers/OrderController.php` | Gets filtered data |
| `services/M1ApiService.php` | Filters PO lines (no OUTPLANT, open POs only) |
| `views/orders/partials/purchase-order-lines.php` | Displays filtered list |

## 🎓 User Perspective

**What users see:**
1. A collapsible card showing "X Lines Awaiting Delivery"
2. Click to expand and see **only actionable items**
3. Each line shows remaining quantity to receive
4. Overdue items are highlighted in yellow
5. Clear count of total lines and overdue lines

**What users DON'T see:**
- OUTPLANT items (hidden)
- Lines from closed POs (hidden)
- Any confusing color coding or legends

**What users can do:**
- Identify which parts need follow-up
- See exactly how much quantity is still expected
- Prioritize overdue items
- Focus on actionable open PO lines only

## ✅ Benefits of New Logic

1. **Cleaner Display** - No clutter from irrelevant items
2. **Actionable Focus** - Only shows items that matter
3. **Consistent** - Display matches the metric count
4. **Simpler** - No need for legends or exclusion explanations
5. **Overdue Focus** - Highlights items needing attention

---

**Last Updated:** October 14, 2025  
**Version:** 2.0 (Simplified)  
**Status:** Production Active - OUTPLANT Excluded
