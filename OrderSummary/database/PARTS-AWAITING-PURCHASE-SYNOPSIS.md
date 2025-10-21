# Parts Awaiting Purchase Section
## Complete Synopsis

## 📋 Overview

The **Parts Awaiting Purchase** section displays parts that are required for jobs but have **not yet been ordered** (no purchase order exists). This helps identify material procurement gaps that could delay production.

## 🎯 Purpose

**Primary Goals:**
1. Show which parts need to be purchased but haven't been ordered yet
2. Identify critical shortages (zero stock parts)
3. Highlight low stock situations
4. Prevent production delays by ensuring all needed parts are ordered

## 📍 Location in UI

**Found in:** Separate collapsible card below "Purchase Order Lines - Parts Awaiting Delivery"  
**Displays:** Parts that need POs but don't have them  
**File:** `views/orders/partials/parts-awaiting-purchase.php`

## 🔄 Data Flow

### Step 1: Controller Retrieves Data
**File:** `controllers/OrderController.php` → `showSingleOrder()` method

```php
// Get parts awaiting purchase details
if (!empty($salesOrderInfo['ompSalesOrderID'])) {
    try {
        $partsAwaitingPurchase = $this->jobModel->getPartsAwaitingPurchaseDetails($salesOrderInfo['ompSalesOrderID']);
    } catch (Exception $e) {
        error_log("Error getting parts awaiting purchase: " . $e->getMessage());
    }
}
```

### Step 2: Model Queries M1 Database
**File:** `models/JobModel.php` → `getPartsAwaitingPurchaseDetails()`

**Query:**
```sql
SELECT * 
FROM PartsNeedingPO 
WHERE ompSalesOrderID = ? 
ORDER BY jmmPartID
```

**Returns:** Array of parts with details about what's needed and what's in stock

### Step 3: View Renders the Display
**File:** `views/orders/partials/parts-awaiting-purchase.php`

Uses `$partsAwaitingPurchase` to display the parts list

## 📊 Display Components

### 1. Header Badge
```
┌──────────────────────────────────────┐
│ 🛒 Parts Awaiting Purchase          │
│    ⚠️ 5 Parts Need PO    [Collapse ▼]│
└──────────────────────────────────────┘
```

**Badge States:**
- **⚠️ X Parts Need PO** (Yellow) = Has parts needing orders
- **✅ All Ordered** (Green) = Everything has been purchased

### 2. Detail Table

Shows all parts with these columns:

| Column | Source | Description |
|--------|--------|-------------|
| **Part ID** | `jmmPartID` | Part number needing purchase |
| **Job ID** | `jmpJobID` | Which job needs this part |
| **Qty Needed** | `jmmEstimatedQuantity` | Total quantity needed for job |
| **Stock On Hand** | `imrQuantityOnHand` | Current inventory level |
| **Shortage** | Calculated | Qty Needed - Stock On Hand |
| **Status** | Calculated | CRITICAL or Low Stock badge |

### 3. Row Color Coding

**Red background:** Critical shortage (zero stock)  
**Yellow background:** Low stock (some inventory but not enough)

### 4. Status Badges

| Badge | Condition | Color | Icon |
|-------|-----------|-------|------|
| **CRITICAL - No Stock** | Stock On Hand = 0 | Red | ⚠️ |
| **Low Stock** | Stock On Hand > 0 but < Needed | Yellow | ⚠️ |

### 5. Summary Cards

```
┌──────────────────────┐    ┌──────────────────────┐
│         5            │    │         3            │
│  Total Parts         │    │  Critical Shortages  │
│  Needing Purchase    │    │  (Zero Stock)        │
└──────────────────────┘    └──────────────────────┘
```

## 🔍 What Gets Included

The `PartsNeedingPO` view in M1 database includes parts that meet ALL these criteria:

✅ Part is required for a job (`JobMaterials` table)  
✅ Job belongs to this sales order  
✅ Part has NOT been received complete (`jmmReceivedComplete = 0`)  
✅ Part shortage exists (Needed > On Hand)  
✅ NO active purchase order exists for this part (`pmlReceivedComplete = 0`)  
✅ Part is NOT MISC type (`jmmPartID NOT LIKE 'MISC%'`)

## 💡 Key Business Rules

### 1. Critical vs Low Stock
**Critical (Red):**
- `imrQuantityOnHand = 0`
- Absolutely no inventory available
- Highest priority for purchasing

**Low Stock (Yellow):**
- `imrQuantityOnHand > 0` but `< jmmEstimatedQuantity`
- Some inventory but insufficient
- Still needs PO for remaining quantity

### 2. Shortage Calculation
```php
$shortage = $qtyNeeded - $qtyOnHand
```

### 3. MISC Parts Excluded
Parts with IDs starting with "MISC" are excluded as they represent miscellaneous materials that don't require specific POs.

## 🎨 Visual States

### Empty State
```
┌──────────────────────────────────────────┐
│ ✓ All parts have been ordered!          │
│   No parts awaiting purchase for this SO │
└──────────────────────────────────────────┘
```

### With Critical Shortages
```
┌────────────────────────────────────────────────────┐
│ ⚠️ Action Required: Create POs needed              │
├────────────────────────────────────────────────────┤
│ Part ID │ Job ID │ Needed │ On Hand │ Shortage │..│
├─────────┼────────┼────────┼─────────┼──────────┼──┤
│ ABC-001 │ J00123 │  100   │    0    │   100    │..│ 🔴 CRITICAL
│ XYZ-002 │ J00124 │   50   │   10    │    40    │..│ 🟡 Low Stock
└────────────────────────────────────────────────────┘

🔴 Critical: 1 part has zero stock. Create PO immediately.
```

## 🔢 Example Scenario

**Job Materials Needed:**
- Part ABC-001: Need 100, Stock = 0, No PO exists ❌ **CRITICAL**
- Part XYZ-002: Need 50, Stock = 10, No PO exists ❌ **Low Stock**
- Part DEF-003: Need 25, Stock = 30, No PO needed ✅ (Sufficient stock)
- Part GHI-004: Need 75, Stock = 20, PO exists ✅ (Already ordered)

**Display Shows:**
- Badge: "2 Parts Need PO"
- Table: Only ABC-001 and XYZ-002
- Summary: "2 Total Parts | 1 Critical Shortage"
- Alert: "Critical: 1 part has zero stock"

## 📈 Related Metrics

This section corresponds to the **"Parts Awaiting Purchase"** metric in the header which shows a simple count.

| Metric | Source | Purpose |
|--------|--------|---------|
| **Parts Awaiting Purchase** | `getPartsAwaitingPurchaseCount()` | Count for header metric |
| **Parts Awaiting Delivery** | `getOpenPurchaseOrderLines()` | Parts ordered but not received |
| Jobs in Machining WIP | Process-based count | Production status |
| Jobs in QA Inspection | Process-based count | Quality control status |

## 🔗 Database Source

### M1 Database View/Query:
**View:** `PartsNeedingPO`

This view/query typically includes:
- `JobMaterials` (jmm) - What's needed for jobs
- `PartRevisions` (imr) - Current stock levels
- `Jobs` (jmp) - Job information
- `SalesOrders` (omp) - Links to sales orders
- LEFT JOIN to `PurchaseOrderLines` (pml) - Check for existing POs

**Key Columns:**
- `jmmPartID` - Part number
- `jmpJobID` - Job ID
- `jmmEstimatedQuantity` - Quantity needed
- `imrQuantityOnHand` - Current stock
- `ompSalesOrderID` - Sales order ID

## 🎯 User Perspective

**What users see:**
1. A collapsible card showing "X Parts Need PO"
2. Click to expand and see detailed list
3. Critical items highlighted in red
4. Exact shortage quantities shown
5. Clear count of critical vs low stock

**What users should do:**
1. Review the list of parts needing POs
2. Prioritize critical shortages (red items)
3. Create purchase orders for these parts
4. Track low stock items for future orders

**Action Items:**
- **Critical (Red):** Create PO immediately - zero inventory
- **Low Stock (Yellow):** Create PO soon - will run out
- Monitor this section regularly to prevent production delays

## 💡 Differences from Parts Awaiting Delivery

| Aspect | Parts Awaiting Purchase | Parts Awaiting Delivery |
|--------|------------------------|-------------------------|
| **Status** | Not ordered yet | Already ordered |
| **PO Exists** | No | Yes |
| **Priority** | Need to create PO | Track delivery status |
| **Source** | `PartsNeedingPO` view | `PurchaseOrderLines` table |
| **Action** | Create purchase orders | Follow up with vendors |
| **Stock** | May have partial stock | Usually none/waiting |

## 🚨 Alert Conditions

### Warning Alert (Yellow)
Appears when `count($partsAwaitingPurchase) > 0`

**Message:** "The following parts are needed for jobs but have not been ordered yet."

### Critical Alert (Red)
Appears when `$criticalShortageCount > 0`

**Message:** "Critical: X part(s) have zero stock. Create purchase orders immediately."

## 📝 Code Files Reference

| File | Purpose |
|------|---------|
| `controllers/OrderController.php` | Gets parts data from model |
| `models/JobModel.php` | Queries `PartsNeedingPO` view |
| `views/orders/partials/parts-awaiting-purchase.php` | Renders the UI |
| `views/orders/single-enhanced.php` | Includes the partial |

## ✅ Benefits

1. **Prevents Delays** - Identifies missing orders before they impact production
2. **Prioritizes Action** - Critical shortages clearly highlighted
3. **Complete Visibility** - Shows ALL parts needing orders in one place
4. **Job Context** - Shows which jobs need which parts
5. **Stock Awareness** - Displays current inventory levels

## 🔄 Typical Workflow

1. **Planner reviews** Parts Awaiting Purchase section
2. **Identifies critical** shortages (red items with zero stock)
3. **Creates POs** for needed parts
4. **Parts move** to "Parts Awaiting Delivery" section once ordered
5. **Eventually arrive** and become available stock
6. **Section clears** when all parts are ordered

---

**Last Updated:** October 14, 2025  
**Version:** 1.0  
**Status:** Production Active
