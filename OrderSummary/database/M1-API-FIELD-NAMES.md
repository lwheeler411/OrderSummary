# M1 API Field Name Reference
## Purchase Order Lines

**IMPORTANT:** The M1 API returns different field names than what you might expect from the database table names.

## Correct Field Names for Purchase Order Lines

| What You Want | **Use This Field** | ❌ NOT This |
|---------------|-------------------|-------------|
| **Line Number** | `pmlPurchaseOrderLineID` | ~~pmlPurchaseOrderLineNumber~~ |
| **Quantity Ordered** | `pmlPurchaseQuantity` | ~~pmlQuantityOrdered~~ |
| **Quantity Received** | `pmlPurchaseQuantityReceived` | ~~pmlQuantityReceived~~ |
| **Purchase Order ID** | `pmlPurchaseOrderID` | ✓ (correct) |
| **Part ID** | `pmlPartID` | ✓ (correct) |
| **Due Date** | `pmlDueDate` | ✓ (correct) |

## Full Field List from API

From the M1 PurchaseOrderLines API endpoint, here are the most commonly used fields:

### Identifiers
- `pmlPurchaseOrderID` - Purchase Order ID
- `pmlPurchaseOrderLineID` - Line number within the PO
- `pmlPartID` - Part number
- `pmlPartRevisionID` - Part revision
- `pmlProjectID` - Project ID

### Quantities
- `pmlPurchaseQuantity` - Quantity ordered (purchase UOM)
- `pmlPurchaseQuantityReceived` - Quantity received (purchase UOM)
- `pmlInventoryQuantity` - Quantity in inventory UOM
- `pmlInventoryQuantityReceived` - Quantity received in inventory UOM
- `pmlQuantityOnOrder` - Quantity on order

### Dates
- `pmlDueDate` - Due date (format: "2025-10-16T00:00:00")
- `pmlCreatedDate` - When line was created

### Costs
- `pmlPurchaseUnitCostBase` - Unit cost
- `pmlExtendedCostBase` - Extended cost (qty × unit cost)
- `pmlSetupChargeBase` - Setup charge
- `pmlTotalExtendedCostBase` - Total including setup

### Status Flags (boolean)
- `pmlReceivedComplete` - Is line fully received?
- `pmlClosed` - Is line closed?
- `pmlRequiresInspection` - Does it need inspection?
- `pmlInvoicedComplete` - Is it fully invoiced?

### Descriptions
- `pmlPartShortDescription` - Short part description
- `pmlPartLongDescriptionText` - Long description (plain text)
- `pmlPartLongDescriptionRtf` - Long description (RTF format)

### Units of Measure
- `pmlPurchaseUnitOfMeasure` - UOM for purchase (e.g., "EA")
- `pmlInventoryUnitOfMeasure` - UOM for inventory

### Type
- `pmlPurchaseType` - Type of purchase (2 = standard purchase)

## Code Example

```php
// CORRECT - Will work
$qtyOrdered = $line['pmlPurchaseQuantity'];
$qtyReceived = $line['pmlPurchaseQuantityReceived'];
$lineNumber = $line['pmlPurchaseOrderLineID'];

// WRONG - Will return NULL or 0
$qtyOrdered = $line['pmlQuantityOrdered'];  // ❌ Doesn't exist
$qtyReceived = $line['pmlQuantityReceived']; // ❌ Doesn't exist
$lineNumber = $line['pmlPurchaseOrderLineNumber']; // ❌ Doesn't exist
```

## Why the Confusion?

The database table `PurchaseOrderLines` may have different column names than what the API returns. The API uses:
- **pmlPurchaseQuantity** (emphasizes "purchase" UOM)
- **pmlPurchaseQuantityReceived** (emphasizes "purchase" UOM)
- **pmlPurchaseOrderLineID** (emphasizes it's an ID, not just a line number)

This naming convention helps distinguish between purchase UOM and inventory UOM quantities.

## Debugging

If you're unsure about field names, use the debug script:
```
/debug/check-po-lines-fields.php?project=PROJECT_ID
```

This will show you:
- All available fields in the API response
- Sample values for each field
- Which expected fields exist or are missing

## Files That Use These Fields

- `views/orders/partials/purchase-order-lines.php` - Main display
- `debug/check-po-status.php` - Debug script
- `services/M1ApiService.php` - API calls

---

**Last Updated:** October 15, 2025  
**Note:** Always refer to actual API response when in doubt. Field names may vary by M1 version.
