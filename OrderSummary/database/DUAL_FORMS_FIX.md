# CRITICAL FIX - Dual Edit Forms Issue

## Problem Discovered

The Order Summary app has **TWO different edit forms**:

### 1. Inline Form (in single-enhanced.php)
- **Used for:** Orders WITH M1 data (most orders)
- **Location:** Lines 306-474 in `single-enhanced.php`
- **Status:** NOW FIXED - Added automated status logic

### 2. Partial Include (partials/edit-form.php)
- **Used for:** Orders WITHOUT M1 data (rare cases)
- **Location:** `views/orders/partials/edit-form.php`
- **Status:** Already had automated status logic

## Why This Caused Issues

**Before the fix:**
```
Order WITH M1 data → Uses inline form → NO automated status ❌
Order WITHOUT M1 data → Uses partial form → HAS automated status ✅
```

Since most orders have M1 data, most users never saw the automated status!

**After the fix:**
```
Order WITH M1 data → Uses inline form → HAS automated status ✅
Order WITHOUT M1 data → Uses partial form → HAS automated status ✅
```

## What Was Fixed

### Files Modified:
1. **models/OrderModel.php** - Fixed database connections (PRIMARY → SECONDARY)
2. **debug/test-ontrack-status.php** - Fixed database connections
3. **views/orders/single-enhanced.php** - Added automated status to inline form
4. **views/orders/partials/edit-form.php** - Already had it (unchanged)

### Changes in single-enhanced.php:

Added these sections to the inline edit form (around line 420):

1. **Debug Info Box** (shows with `&debug=1`)
   ```php
   <?php if (isset($_GET['debug'])): ?>
       <div class="alert alert-info mb-2 py-2 px-3" style="font-size: 11px;">
           Debug info showing project ID, counts, etc.
       </div>
   <?php endif; ?>
   ```

2. **Automated Status Alert** (always visible)
   ```php
   <div class="alert <?php echo $automatedOnTrackStatus == 'green' ? 'alert-success' : 'alert-warning'; ?>">
       Shows ON TRACK or AT RISK with specific risk counts
   </div>
   ```

3. **Smart Dropdown Selection**
   ```php
   $currentStatus = isset($order['ontrack']) 
       ? $order['ontrack']  // Use saved if exists
       : (isset($automatedOnTrackStatus) ? $automatedOnTrackStatus : 'green'); // Otherwise use automated
   ```

4. **Manual Override Warning**
   ```php
   <?php if (manual differs from automated): ?>
       Shows blue info message about override
   <?php endif; ?>
   ```

## How to Verify the Fix

### Test 1: Clear Browser Cache
```
Ctrl + F5 (or Cmd + Shift + R on Mac)
```

### Test 2: Enable Debug Mode
Add `&debug=1` to any order URL:
```
http://server/OrderSummary/viewOrderSummary.php?ordernumber=XXXXX&debug=1
```

You should now see a blue debug info box showing:
- Project ID
- Automated Status
- Late PO Lines count
- Overdue Ops count
- Saved Status

### Test 3: Compare with Debug Tool
1. Note the Project ID from the order page
2. Open `debug/test-ontrack-status.php`
3. Enter the same Project ID
4. **Counts should now match!**

## Expected Results After Fix

### For Orders WITH M1 Data (most orders):
- ✅ Shows automated status alert (green or yellow)
- ✅ Shows specific risk counts when at risk
- ✅ Debug mode works (`&debug=1`)
- ✅ Matches debug tool results
- ✅ Smart dropdown pre-selection
- ✅ Manual override warning when applicable

### For Orders WITHOUT M1 Data (rare):
- ✅ Same features as above
- ✅ Uses the partial include (was already working)

## Quick Verification Checklist

After deploying the fix:

- [ ] Browser cache cleared (Ctrl+F5)
- [ ] Open an order WITH M1 data (has project ID)
- [ ] See automated status alert box (green or yellow)
- [ ] Add `&debug=1` to URL
- [ ] See blue debug info box
- [ ] Note the Project ID and risk counts
- [ ] Open debug tool, enter same Project ID
- [ ] Verify counts match between both pages
- [ ] Remove `&debug=1` from URL
- [ ] Manually select different status than automated
- [ ] Save and reload
- [ ] See blue "Manual override active" message

## Why Debug Box Wasn't Showing

The debug box checks for two conditions:
```php
<?php if (isset($automatedOnTrackStatus) && isset($onTrackRiskDetails)): ?>
    <?php if (isset($_GET['debug'])): ?>
        <!-- Debug info -->
    <?php endif; ?>
<?php endif; ?>
```

**Before fix:** 
- `$automatedOnTrackStatus` and `$onTrackRiskDetails` were set in controller ✅
- But inline form didn't have the display code ❌
- So even with `&debug=1`, nothing showed

**After fix:**
- Variables set in controller ✅
- Both forms have display code ✅
- Debug box shows when `&debug=1` added ✅

## Root Cause Analysis

### Why Two Forms Exist?

Looking at the code history:
1. Original app had one simple edit form
2. Enhanced version added M1 integration
3. Enhanced version needed different layout for M1 vs non-M1 orders
4. Developer created inline form for M1 orders in single-enhanced.php
5. Kept separate partial for backwards compatibility
6. Our automated status was only added to the partial
7. Most orders are M1 orders = most users never saw automation

### Why Database Connection Mattered?

Even though both connections point to same server:
1. OrderModel defaulted to PRIMARY connection
2. Risk queries need M1 tables
3. Using wrong connection pool slot caused issues
4. Fixed by explicitly using SECONDARY for M1 queries

### Combined Impact

Both issues needed fixing:
1. **Connection issue** - Queries weren't returning correct data
2. **Display issue** - Even if data correct, wasn't showing in UI

## Future Recommendations

### Option 1: Consolidate Forms (Recommended)
Refactor to use ONLY the partial:
```php
// In single-enhanced.php, replace inline form with:
<?php include __DIR__ . '/partials/edit-form.php'; ?>
```

**Pros:**
- Single source of truth
- Easier maintenance
- No duplicate code

**Cons:**
- Need to test M1 vs non-M1 styling
- May require partial modifications

### Option 2: Keep Dual Forms (Current)
Maintain both forms but document clearly:
- Update both when making changes
- Add comments explaining which is used when
- Create automated tests to ensure parity

## Lessons Learned

1. **Always search entire codebase** for duplicate functionality
2. **Test with real production scenarios** (M1 vs non-M1 orders)
3. **Document architectural decisions** (why two forms exist)
4. **Consider consolidation** when finding duplicates

## Files Changed Summary

### Critical Changes:
1. `models/OrderModel.php` - Database connections
2. `views/orders/single-enhanced.php` - Added automated status to inline form

### Supporting Changes:
3. `debug/test-ontrack-status.php` - Database connections
4. `views/orders/partials/edit-form.php` - Already had automation (no change)

### Documentation:
5. `database/ONTRACK_STATUS_AUTOMATION.md` - Technical docs
6. `database/ONTRACK_STATUS_QUICK_REFERENCE.md` - User guide
7. `database/TROUBLESHOOTING.md` - This file
8. `database/IMPLEMENTATION_SUMMARY.md` - Overview

## Contact

If issues persist after this fix:
1. Clear browser cache (Ctrl+F5)
2. Check error logs: `logs/error_[date].log`
3. Try different order numbers
4. Compare M1 orders vs non-M1 orders
5. Use debug mode (`&debug=1`)
6. Check database connections in config
7. Verify PHP changes were deployed

All files should now be in sync and working correctly!
