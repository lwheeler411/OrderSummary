# Sales Order Delivery Details Reformatting Documentation

## Overview
Complete redesign and reformatting of the Sales Order Delivery Details section with improved logic for NRE (Non-Recurring Engineering) items, proper stock badging, overdue detection, and enhanced styling.

## Key Changes

### 1. NRE (Non-Recurring Engineering) Detection
**Logic:** Lines are identified as NRE when `omdDeliveryType == 3`

**NRE Line Behavior:**
- ✅ Displays "NRE" badge next to part number
- ✅ Shows informational alert explaining it's a service line
- ✅ Displays amount to invoice if available
- ❌ **Does NOT show stock badges** (No Stock, Low Stock, In Stock)
- ❌ **Does NOT show overdue badges** (jobs don't apply)
- ❌ **Does NOT display stock/inventory cards**
- ❌ **Does NOT display job details section**

### 2. Stock Badge Logic (Non-NRE Items Only)
Stock badges only appear for non-NRE items:

**No Stock (Red Badge):**
```php
$stockInfo['imrQuantityOnHand'] <= 0
```

**Low Stock (Yellow Badge):**
```php
$stockInfo['imrQuantityOnHand'] > 0 AND 
$stockInfo['imrQuantityOnHand'] < $lineData['orderQty']
```

**In Stock (Green Badge):**
```php
$stockInfo['imrQuantityOnHand'] >= $lineData['orderQty']
```

### 3. Overdue Badge Logic (Non-NRE Items Only)
**Job Overdue badge** only shows when:
- Line is NOT an NRE item
- `$lineData['isOverdue'] == true` (calculated in OrderService)
- At least one job for the line has a due date in the past

The overdue calculation is done in `OrderService::processActiveLines()`:
```php
foreach ($jobs as $job) {
    if ($job['jmpProductionComplete'] != 1 && $job['jmpScheduledDueDate'] != null) {
        $duedate = date_format($job['jmpScheduledDueDate'], 'Y-m-d');
        if ($duedate < $datenow) {
            $isOverdue = true;
            break;
        }
    }
}
```

### 4. Layout & Styling Improvements

#### Header Section
- **Line Numbers:** Clear display of SO Line and PO Line
- **Part Info:** Part number with NRE badge if applicable, description below
- **Dates:** Forecast Date and Contract Date (with overdue highlighting)
- **Badges:** Stock status, Job Overdue, Ship Hold (context-aware)

#### Expanded Content Section

**For Non-NRE Items:**
1. **Info Cards Grid** - Modern card layout with icons:
   - Stock On Hand (with icon and color coding)
   - Allocated (with available quantity)
   - Order Quantity
   
2. **Alerts:**
   - Stock Shortage warning (if applicable)
   - Shipping Hold (if active)
   - Overdue Jobs (if applicable)

3. **Comments Field** - Line-specific notes

4. **Job Details** - Full job information section

**For NRE Items:**
1. **NRE Info Alert** - Blue informational alert explaining NRE status
2. **Shipping Hold** - (if applicable)
3. **Comments Field** - Line-specific notes
4. **No Job Details** - Section hidden for NRE

### 5. Visual Design Updates

#### Color Coding
- **Success (Green):** In Stock, completed items
- **Warning (Yellow/Orange):** Low Stock, shortages, at-risk items
- **Danger (Red):** No Stock, overdue, ship holds
- **Info (Blue):** NRE items, informational messages
- **Primary:** Icons and labels

#### Typography
- **Part Numbers:** 1.1rem, bold, dark color
- **Descriptions:** 0.875rem, muted
- **Labels:** 0.75rem, uppercase, letter-spaced
- **Values:** 0.95-1.5rem depending on context

#### Interactive Elements
- Hover effects on line items
- Smooth transitions
- Card elevation on hover
- Collapsible sections with animated chevrons

### 6. Responsive Grid Layout
```css
grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
```
Cards automatically adjust to screen size

### 7. Contract Date Enhancements
Contract dates now show:
- "No Contract Date" badge if missing
- Red text + warning icon if overdue
- Normal display if on-time

### 8. Label Changes
- Changed "Due Date" to "Job Due Date" throughout (in job-details.php)
- Changed "Comments" to "Line Comments" for clarity
- Added helpful sublabels to all info cards

## File Structure

### Modified Files:
1. **`views/orders/partials/sales-order-lines.php`** - Complete rewrite
2. **Styling** - Inline CSS added for custom components

### Unchanged Files:
- `views/orders/partials/job-details.php` - Already uses "Job Due Date"
- `services/OrderService.php` - Logic already correct
- `models/JobModel.php` - No changes needed

## Testing Checklist

### NRE Lines
- [ ] NRE badge appears for delivery type 3
- [ ] No stock badges show for NRE items
- [ ] No overdue badges show for NRE items
- [ ] Info alert displays correctly
- [ ] Job details section hidden for NRE
- [ ] Comments field still appears

### Non-NRE Lines
- [ ] Stock badges display correctly (No/Low/In Stock)
- [ ] Overdue badge shows only when jobs are past due
- [ ] Stock cards display with correct values
- [ ] Job details section appears
- [ ] Alerts show appropriately

### Visual & Interactive
- [ ] Line items collapse/expand smoothly
- [ ] Hover effects work correctly
- [ ] Cards have proper spacing and alignment
- [ ] Responsive layout works on mobile
- [ ] Colors and badges are clear and readable

### Edge Cases
- [ ] Lines with no contract date
- [ ] Lines with no jobs
- [ ] Lines with completed jobs
- [ ] Lines on shipping hold
- [ ] Mixed NRE and non-NRE orders

## Key Variables Reference

### From `$lineData`:
```php
$delivery         // Delivery record
$line             // Sales order line record
$stockInfo        // Stock quantities
$jobs             // Associated jobs
$orderQty         // Order quantity
$availableQty     // Available quantity
$hasIssues        // Has any issues
$isOverdue        // Has overdue jobs
$contractDate     // Formatted contract date
```

### Calculated in View:
```php
$isNRE            // Delivery type == 3
$showStockBadge   // !$isNRE
$hasNoStock       // Stock <= 0 (non-NRE only)
$hasLowStock      // Stock < order qty (non-NRE only)
$hasGoodStock     // Stock >= order qty (non-NRE only)
$showOverdueBadge // !$isNRE && $isOverdue
```

## Benefits

1. **Clarity:** Clear distinction between NRE and production items
2. **Accuracy:** Badges only show when relevant and accurate
3. **Visual:** Modern, clean design with proper color coding
4. **Responsive:** Works well on all screen sizes
5. **Performance:** Efficient conditional rendering
6. **Maintainability:** Well-structured code with clear logic

## Future Enhancements

Potential improvements to consider:
1. Make comments field editable/saveable
2. Add inline status updates
3. Export line details to PDF
4. Add filtering/sorting options
5. Bulk actions on multiple lines
6. Real-time stock updates
7. Job progress indicators
8. Estimated completion dates
