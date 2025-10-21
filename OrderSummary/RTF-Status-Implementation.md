# Overall Status RTF Implementation Summary

## Changes Made

### 1. Created RTF Helper Class
**File:** `helpers/RtfHelper.php`
- New helper class to convert RTF (Rich Text Format) to HTML
- Provides two methods:
  - `rtfToHtml()`: Converts RTF to HTML with basic formatting (line breaks, etc.)
  - `rtfToPlainText()`: Strips all formatting and returns plain text
- Handles RTF control words, special characters, and formatting tags

### 2. Updated OrderModel
**File:** `models/OrderModel.php`
- Modified `getOpenOrdersPaginated()` method to include `uompSalesOrderStatusRTF` field
- Pulls the RTF status directly from SalesOrders table using `so.uompSalesOrderStatusRTF`
- `getOrderByNumber()` already had this field, so no changes needed there

### 3. Updated All Orders List Page
**File:** `views/orders/list.php`
- Added RtfHelper include at the top
- Modified "Overall Status" column logic:
  - **Priority 1:** Display `uompSalesOrderStatusRTF` from M1 (converted to HTML)
  - **Priority 2:** Fall back to `overallorderstatus` from OrderSummary table
  - Shows "-" if neither is available
- RTF content is automatically converted to HTML for web display

### 4. Updated Single Order View
**File:** `views/orders/partials/edit-form.php`
- Added RtfHelper include at the top
- Modified "Overall Order Status" field display:
  - **If M1 RTF status exists:** 
    - Shows as read-only in a blue info alert box
    - Displays: "Status from M1 (Read-only):"
    - Content is converted from RTF to HTML
  - **If no M1 RTF status:**
    - Shows the editable textarea (old behavior)
    - Uses `overallorderstatus` from OrderSummary table
    - Can be edited and saved

## Data Flow

1. **Data Source:** `SalesOrders.uompSalesOrderStatusRTF` (M1 database)
2. **Processing:** RTF content is converted to HTML using `RtfHelper::rtfToHtml()`
3. **Display:** HTML-formatted text appears on web pages

## Priority Logic

Both pages now follow this priority:
1. Try to use `uompSalesOrderStatusRTF` from M1 (converted to HTML)
2. Fall back to `overallorderstatus` from OrderSummary table
3. Show "-" or empty if neither exists

## User Experience

### All Orders Page
- Status column now shows RTF content from M1 formatted for web
- Seamless display with no user interaction required

### Single Order View
- When M1 has RTF status: Shows in a read-only info box (cannot be edited)
- When no M1 status: Shows editable textarea (can be saved to OrderSummary table)
- Clear visual distinction between M1 data (read-only) and local data (editable)

## Technical Notes

- RTF conversion is basic but handles common formatting
- Line breaks are preserved as `<br>` tags
- RTF control words are stripped
- HTML output is safe for display (no script injection)
- Original OrderSummary table field remains for backward compatibility
