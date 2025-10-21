# Cumulative Allocation Logic for Parts Awaiting Purchase
## Implementation Guide

## 📋 Overview

This document describes the **Cumulative Allocation Logic** implemented for the "Parts Awaiting Purchase" section. This enhancement addresses the issue where parts were shown as "awaiting purchase" for ALL sales orders, even when sufficient inventory existed to fulfill earlier orders.

## 🎯 Problem Statement

**Original Behavior:**
- A part appears in "Parts Awaiting Purchase" for EVERY sales order that needs it
- This happens even if there's enough inventory to fulfill earlier sales orders
- Creates confusion for users like Nancy who see parts listed when they actually have sufficient stock for their order

**Example Scenario:**
```
Part: MS51957-13
On Hand: 4,758 units
Total Allocations: 4,800 units (across multiple sales orders)

Original behavior:
- ALL sales orders showed this part as "awaiting purchase"
- Even though early orders could be fulfilled with existing inventory

Desired behavior:
- Only show part for sales orders where inventory will actually be short
- Early orders with coverage should NOT see the part
```

## 💡 Solution: Cumulative Allocation by Required Date

### Core Concept

Instead of checking if total demand > inventory, we:
1. **Sort all allocations by required date** (chronological order)
2. **Calculate a running balance** starting with available inventory
3. **Identify the "breakpoint"** where inventory first goes negative
4. **Only show part** for sales orders at or after the breakpoint

### Algorithm Steps

```
1. Get available inventory: On Hand + On Order + To Inspect
2. Get all allocations for the part, sorted by required date
3. Initialize running_balance = available_inventory
4. For each allocation in chronological order:
   a. Track position of first allocation for target sales order
   b. Subtract allocation from running_balance
   c. If running_balance < 0, mark this as the shortage position
   d. Stop when we've found both positions
5. Show part if shortage_position <= target_SO_position
```

## 🔧 Implementation Details

### Modified Methods

#### 1. `getPartsAwaitingPurchaseDetails($salesOrderId)`

**Location:** `models/JobModel.php`

**New Behavior:**
```php
public function getPartsAwaitingPurchaseDetails($salesOrderId) {
    // 1. Get all parts that have ANY shortage in system
    $partsWithShortage = [list of part IDs];
    
    // 2. For each part, determine if THIS sales order should see it
    foreach ($partsWithShortage as $partId) {
        if ($this->shouldShowPartForSalesOrder($partId, $salesOrderId)) {
            // Add to results
        }
    }
    
    return $partsForThisSO;
}
```

#### 2. `shouldShowPartForSalesOrder($partId, $salesOrderId)` - NEW

**Location:** `models/JobModel.php`

**Purpose:** Determines if a specific part should appear in "Parts Awaiting Purchase" for a given sales order using cumulative allocation logic.

**Key Logic:**
```php
private function shouldShowPartForSalesOrder($partId, $salesOrderId) {
    // Get all allocations for this part across ALL sales orders
    // Sorted by: jmmRequiredDate ASC, jmmJobID ASC
    
    $availableInventory = onHand + onOrder + toInspect;
    $runningBalance = $availableInventory;
    
    $targetSOIndexFirst = -1;  // When do we first see target SO?
    $shortageIndex = -1;       // When does inventory go negative?
    
    foreach ($allocations as $index => $allocation) {
        // Track first occurrence of target SO
        if (this is target SO && not yet tracked) {
            $targetSOIndexFirst = $index;
        }
        
        // Subtract from balance
        $runningBalance -= $allocation['JobAllocation'];
        
        // Track when shortage first occurs
        if ($runningBalance < 0 && not yet tracked) {
            $shortageIndex = $index;
            break if we've already seen target SO;
        }
    }
    
    // Show part if shortage occurs at or before target SO
    return ($shortageIndex <= $targetSOIndexFirst);
}
```

#### 3. `getPartsAwaitingPurchaseCount($salesOrderId)`

**Updated to use same logic:**
```php
public function getPartsAwaitingPurchaseCount($salesOrderId) {
    // Simply count the filtered results
    $parts = $this->getPartsAwaitingPurchaseDetails($salesOrderId);
    return count($parts);
}
```

## 📊 Example Walkthrough

### Scenario: MS51957-13

**Inventory Status:**
- On Hand: 4,758
- On Order: 0
- To Inspect: 0
- **Available: 4,758**

**Allocations (sorted by required date):**

| Index | Job | SO | Required Date | Qty | Running Balance |
|-------|-----|----|--------------|----|-----------------|
| 0 | 62517 | SO-100 | 9/12/2025 | 112 | 4,646 ✓ |
| 1 | 61785 | SO-100 | 9/15/2025 | 453 | 4,193 ✓ |
| 2 | 70742 | SO-200 | 12/8/2025 | 420 | 3,773 ✓ |
| 3 | 72729 | SO-200 | 1/19/2026 | 0 | 3,773 ✓ |
| 4 | 61761 | SO-100 | 2/5/2026 | 48 | 3,725 ✓ |
| 5 | 69628 | SO-300 | 2/12/2026 | 16 | 3,709 ✓ |
| 6 | 70448 | SO-300 | 2/13/2026 | 12 | 3,697 ✓ |
| 7 | 70740 | SO-300 | 2/24/2026 | 2,884 | 813 ✓ |
| 8 | 57707-001-01 | SO-400 | 2/25/2026 | 6 | 807 ✓ |
| 9 | 72757 | SO-400 | 3/31/2026 | 1,120 | **-313 ❌ SHORTAGE** |
| 10 | 70931 | SO-400 | 5/15/2026 | 12 | -325 ❌ |
| 11 | 67953 | SO-500 | 5/19/2026 | 16 | -341 ❌ |

**Results:**

| Sales Order | First Appears at Index | Shortage at Index | Show Part? |
|-------------|------------------------|-------------------|------------|
| SO-100 | 0 | 9 | ✓ NO (0 < 9) |
| SO-200 | 2 | 9 | ✓ NO (2 < 9) |
| SO-300 | 5 | 9 | ✓ NO (5 < 9) |
| SO-400 | 8 | 9 | ✓ NO (8 < 9) |
| SO-500 | 11 | 9 | ✗ YES (11 ≥ 9) |

**Interpretation:**
- Sales Orders 100-400: Have sufficient inventory from the 4,758 on hand
- Sales Order 500: Inventory depletes before reaching this order
- **Only SO-500 and beyond should see this part in "Parts Awaiting Purchase"**

## 🔍 SQL Query Details

### Key Query in `shouldShowPartForSalesOrder()`

**Important:** Jobs are linked to Sales Orders through the **Project**, not through a direct job-to-sales-order link table.

```sql
SELECT 
    jmm.jmmJobID,
    jmm.jmmPartID,
    jmm.jmmRequiredDate,
    jmm.jmmEstimatedQuantity as JobAllocation,
    omp.ompSalesOrderID,
    omp.ompProjectID,
    imr.imrQuantityOnHand,
    imr.imrQuantityOnOrderPurchases,
    imr.imrQuantityToInspect
FROM JobMaterials jmm
INNER JOIN Jobs jmp ON jmm.jmmJobID = jmp.jmpJobID
INNER JOIN SalesOrders omp ON jmp.jmpProjectID = omp.ompProjectID  -- Join through PROJECT
LEFT JOIN PartRevisions imr ON jmm.jmmPartID = imr.imrPartID
WHERE jmm.jmmPartID = ?
    AND jmm.jmmReceivedComplete = 0
    AND jmm.jmmPartID NOT LIKE 'MISC%'
    AND jmm.jmmEstimatedQuantity > 0
ORDER BY jmm.jmmRequiredDate ASC, jmm.jmmJobID ASC
```

**Key Points:**
- Gets ALL allocations across ALL sales orders for a part
- **Jobs are linked to Sales Orders through the PROJECT** (jmp.jmpProjectID = omp.ompProjectID)
- One Sales Order = One Project = Many Jobs
- All jobs in a project contribute to fulfilling that sales order
- Sorted by required date (chronological)
- Includes inventory levels (same for all rows of same part)
- Filters out completed materials and MISC parts
- Uses `jmmEstimatedQuantity` aliased as `JobAllocation` (the estimated quantity is the allocation for that job)

## ✅ Benefits

### 1. Accurate Shortage Reporting
- Only shows parts where inventory truly won't cover the order
- Eliminates false positives for early sales orders

### 2. Better Planning
- Purchasing knows which orders actually need materials
- Can prioritize based on which orders are truly at risk

### 3. User Satisfaction
- Resolves Nancy's complaint about seeing parts that don't need ordering
- Builds trust in the system's accuracy

### 4. Chronological Fairness
- Honors the order of demand based on required dates
- "First come, first served" for inventory allocation

## 🚨 Edge Cases Handled

### 1. Same Required Date for Multiple Jobs
```
- Sorted by jmmRequiredDate ASC, jmmJobID ASC
- Consistent ordering when dates match
```

### 2. No Shortage Exists
```
- Returns false for all sales orders
- Part won't appear in any "Parts Awaiting Purchase" section
```

### 3. Sales Order Not Found
```
- Returns false (conservative approach)
- Won't show part if we can't determine order position
```

### 4. Query Errors
```
- Returns true (err on side of showing)
- Prevents hiding critical information due to technical issues
```

### 5. Mixed Inventory Sources
```
- Considers: On Hand + On Order + To Inspect
- Accounts for all available and incoming inventory
```

## 🔄 Compatibility

### Database Views Still Used
- `PartsNeedingPO` view still determines which parts have shortages
- New logic adds an additional filter on top of existing view
- No changes to database schema required

### Backward Compatible
- Display format unchanged
- API/interface unchanged
- Only the filtering logic is enhanced

## 📈 Performance Considerations

### Query Count
- One query per part with shortage (not per part total)
- Most efficient for typical scenarios with few shortages

### Optimization Opportunities
- Could cache allocation lists if performance issues arise
- Could create a database view with pre-calculated positions
- Current implementation prioritizes accuracy over speed

### Typical Load
```
Scenario: 10 sales orders, 50 parts with shortages
Old: 1 query (but shows too many results)
New: 50 queries (but accurate results)
Trade-off: More queries for correct information
```

## 🧪 Testing Scenarios

### Test 1: Early Order with Coverage
```
Given: Part has 1000 units on hand
And: First SO needs 400 units (date: 1/1)
And: Second SO needs 400 units (date: 2/1)
And: Third SO needs 400 units (date: 3/1)
Then: First and Second SO should NOT see part
And: Third SO SHOULD see part (shortage starts here)
```

### Test 2: All Orders Covered
```
Given: Part has 1000 units on hand
And: Total allocations = 800 units across all SOs
Then: NO sales orders should see this part
```

### Test 3: Immediate Shortage
```
Given: Part has 0 units on hand, 0 on order
And: First SO needs 100 units
Then: ALL sales orders should see this part (shortage from start)
```

### Test 4: Safety Stock Orders
```
Given: Part has allocations for safety stock (no job)
Then: Handle gracefully (may show for all or none based on logic)
```

## 📝 Future Enhancements

### Possible Improvements

1. **Consider PO Due Dates**
   - Factor in when purchase orders will arrive
   - Adjust available inventory by date ranges

2. **Safety Stock Buffer**
   - Add configurable minimum stock levels
   - Show warnings before reaching absolute zero

3. **Priority Overrides**
   - Allow manual prioritization of certain orders
   - Override chronological allocation in special cases

4. **Visual Timeline**
   - Show graphical representation of inventory depletion
   - Highlight when shortage will occur

5. **Caching Layer**
   - Cache allocation calculations for performance
   - Invalidate on inventory or allocation changes

## 🔧 Troubleshooting

### Issue: Part Shows When Shouldn't
```
Check:
1. Is jmmReceivedComplete = 0? (should be)
2. Is JobAllocation > 0? (should be)
3. Is jmmRequiredDate accurate?
4. Is SQL query returning expected allocations?
```

### Issue: Part Doesn't Show When Should
```
Check:
1. Is part in PartsNeedingPO view?
2. Are allocations being retrieved correctly?
3. Is inventory calculation including all sources?
4. Check shortage position vs target SO position
```

### Debug Mode
```php
// Add logging to shouldShowPartForSalesOrder()
error_log("Part: $partId, SO: $salesOrderId");
error_log("Shortage at index: $shortageIndex");
error_log("Target SO at index: $targetSOIndexFirst");
error_log("Decision: " . ($shortageIndex <= $targetSOIndexFirst ? 'SHOW' : 'HIDE'));
```

## 📚 Related Documentation

- `PARTS-AWAITING-PURCHASE-SYNOPSIS.md` - Original feature documentation
- `PURCHASE-ORDER-LINES-SYNOPSIS.md` - Related PO tracking
- `models/JobModel.php` - Implementation code
- `views/orders/partials/parts-awaiting-purchase.php` - Display code

---

**Last Updated:** October 15, 2025  
**Version:** 2.0 (Cumulative Allocation Logic)  
**Status:** Production Active  
**Author:** System Enhancement
