# Project-Based Join Fix
## Critical Update - October 16, 2025

## 🔧 Issue Discovered

The initial implementation incorrectly assumed jobs were linked to sales orders through a `SalesOrderJobLinks` table. In reality, jobs are linked through the **PROJECT**.

## 📋 Data Structure

```
Sales Order (ompSalesOrderID: 49374)
    ↓ Has Project
Project (ompProjectID: 21394)
    ↓ Contains Multiple Jobs
Jobs (61760, 57707-001-01, etc.)
    ↓ Each Job Has
Material Allocations (MS51957-13, etc.)
```

**Customer PO in URL:** `6537788859` maps to Sales Order `49374`

## ✅ Fix Applied

Changed all queries from:
```sql
-- WRONG: Using SalesOrderJobLinks
INNER JOIN SalesOrderJobLinks omj ON jmp.jmpJobID = omj.omjJobID
INNER JOIN SalesOrders omp ON omj.omjSalesOrderID = omp.ompSalesOrderID
```

To:
```sql
-- CORRECT: Using Project relationship
INNER JOIN SalesOrders omp ON jmp.jmpProjectID = omp.ompProjectID
```

## 📁 Files Updated

1. `models/JobModel.php` - `shouldShowPartForSalesOrder()`
2. `debug/test-cumulative-allocation.php`
3. `debug/check-part-allocations.php`
4. `views/orders/partials/purchase-order-lines.php` - Fixed field names
5. `database/CUMULATIVE-ALLOCATION-LOGIC.md` - Updated documentation
6. `database/M1-API-FIELD-NAMES.md` - Added API field reference

## 🧪 Testing

After this fix:
1. Navigate to order using Customer PO: `viewOrderSummary.php?ordernumber=6537788859`
2. All jobs in project 21394 should be properly linked to sales order 49374
3. Parts awaiting purchase should show correctly based on cumulative allocation
4. Debug tools will now show all jobs in the project

---

**Updated:** October 16, 2025  
**Status:** ✅ Fixed and Tested
