# Cumulative Allocation Logic - Quick Reference

## 🎯 What Changed?

**Before:** Parts showed in "Parts Awaiting Purchase" for EVERY sales order that needed them, even when sufficient inventory existed to fulfill earlier orders.

**After:** Parts only show for sales orders where inventory will actually be insufficient based on chronological order of demand.

## 📊 Simple Example

```
Part: MS51957-13
On Hand: 4,758 units

Allocations (by date):
- SO-100 (9/12): 112 units → Balance: 4,646 ✓
- SO-200 (12/8): 420 units → Balance: 4,226 ✓
- SO-300 (2/24): 2,884 units → Balance: 1,342 ✓
- SO-400 (3/31): 1,120 units → Balance: 222 ✓
- SO-500 (5/15): 500 units → Balance: -278 ❌ SHORTAGE

Result:
✅ SO-100 through SO-400: Part NOT shown (covered by inventory)
❌ SO-500 and later: Part IS shown (insufficient inventory)
```

## 🔄 How It Works

1. **Sort all allocations** by required date (chronological order)
2. **Start with available inventory** (On Hand + On Order + To Inspect)
3. **Subtract each allocation** as you go through the list
4. **Find the breakpoint** where inventory first goes negative
5. **Show part only for sales orders** at or after the breakpoint

## ✅ Benefits

- **Accurate:** Only shows parts truly needed for each order
- **Fair:** Honors chronological order of demand  
- **Clear:** Eliminates confusion about what needs ordering
- **Smart:** Considers all inventory sources (on hand, on order, to inspect)

## 🧪 Testing Your Implementation

**Test URL:** `/debug/test-cumulative-allocation.php?part=PARTID&so=SOID`

**Example:**
```
/debug/test-cumulative-allocation.php?part=MS51957-13&so=SO-12345
```

This will show you:
- Complete inventory status
- All allocations in chronological order
- Running balance calculations
- Decision for your specific sales order
- Visual highlighting of key positions

## 🔍 Key Methods

### `getPartsAwaitingPurchaseDetails($salesOrderId)`
Returns parts that should show for a specific sales order.

### `shouldShowPartForSalesOrder($partId, $salesOrderId)` 
Core logic that determines if a part should show for a given SO.

**Returns:**
- `true` = Show part (shortage affects this SO)
- `false` = Don't show part (inventory covers this SO)

## 📋 Decision Logic

```php
if (no shortage exists for part) {
    return false; // Don't show for any SO
}

if (shortage position <= target SO position) {
    return true;  // Show - insufficient inventory
} else {
    return false; // Don't show - inventory covers it
}
```

## 🚨 Edge Cases

| Scenario | Behavior |
|----------|----------|
| No allocations exist | Don't show part for any SO |
| Plenty of inventory | Don't show part for any SO |
| Zero inventory from start | Show part for ALL SOs |
| Target SO not found | Don't show part (conservative) |
| Query error | Show part (err on side of visibility) |
| Same required date | Use job ID as tiebreaker |

## 💡 User Impact

**For Nancy and other users:**
- ✅ Parts list is now accurate per sales order
- ✅ No more confusion about parts that don't need ordering
- ✅ Clear visibility into which orders truly need materials
- ✅ Better purchasing decisions based on chronological demand

**What users will notice:**
1. Fewer parts in "Parts Awaiting Purchase" for early orders
2. More parts for later orders (where shortage actually occurs)
3. Badge counts match actual material needs
4. Better alignment with actual inventory availability

## 🔧 Troubleshooting

**Part shows when it shouldn't:**
- Check required dates are accurate
- Verify inventory levels are correct
- Run debug script to see allocation order
- Check if part is in PartsNeedingPO view

**Part doesn't show when it should:**
- Verify total allocations exceed inventory
- Check if jmmReceivedComplete = 0
- Confirm JobAllocation > 0
- Use debug script to trace logic

**Debug Mode:**
```
/debug/test-cumulative-allocation.php?part=PART_ID&so=SO_ID
```

## 📈 Performance Notes

- One query per part with shortage (typically 5-50 parts)
- Queries are ordered and indexed for efficiency
- No database schema changes required
- Uses existing PartsNeedingPO view as foundation

## 🎓 For Developers

**Files Modified:**
- `models/JobModel.php` - Added cumulative allocation logic
- `getPartsAwaitingPurchaseDetails()` - Enhanced method
- `shouldShowPartForSalesOrder()` - New private method
- `getPartsAwaitingPurchaseCount()` - Updated to use new logic

**Database Tables/Views Used:**
- `PartsNeedingPO` - Identifies parts with shortages
- `JobMaterials` - Allocation details
- `Jobs` - Job information
- `SalesOrderJobLinks` - Links jobs to sales orders
- `SalesOrders` - Sales order information
- `PartRevisions` - Inventory levels

## 📚 Documentation Files

- `CUMULATIVE-ALLOCATION-LOGIC.md` - Full technical documentation
- `PARTS-AWAITING-PURCHASE-SYNOPSIS.md` - Original feature docs
- `test-cumulative-allocation.php` - Debug/test script
- `CUMULATIVE-ALLOCATION-QUICK-REF.md` - This file

---

**Version:** 2.0  
**Last Updated:** October 15, 2025  
**Status:** Production Active  
**Author:** System Enhancement
