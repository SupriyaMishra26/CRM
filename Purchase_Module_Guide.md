# Purchase Module Guide

## Overview
The Purchase module manages vendor relationships, purchase bills, payments, and vendor credits within the CRM system. It provides tools for tracking purchases, managing vendor information, and handling financial transactions related to procurement. The module includes support for vendor management, payment processing, and basic bill tracking.

## Features Implemented

### 1. Vendors Management
- **Create Vendors**: Add new vendor profiles with contact and payment details.
- **Edit Vendors**: Update vendor information.
- **View Vendors**: Display vendor details and transaction history.
- **Vendor List**: Browse all registered vendors.

### 2. Payments Made
- **Record Payments**: Log payments made to vendors.
- **Payment Transfers**: Manage transfers between payment accounts.
- **Payment Allocations**: Track how payments are allocated to bills or credits.
- **PDF Generation**: Generate payment receipts.

### 3. Bills (Basic Implementation)
- **View Bills**: List and view purchase bills.
- **Bill Forms**: Basic forms for bill creation and editing.
- **Bill Details**: Show individual bill information.

### 4. Vendor Credits (Basic Implementation)
- **View Vendor Credits**: List vendor credit notes.
- **Credit Forms**: Basic forms for credit management.
- **Credit Details**: Display credit note information.

## Technical Implementation

### Controllers
- `VendorController.php`: Handles vendor CRUD operations.
- `PaymentController.php`: Manages payments made to vendors.
- `PaymentTransferController.php`: Handles payment transfers.

### Models
- `VendorModel.php`: Core vendor data management.
- `VendorPaymentModel.php`: Handles payments to vendors.
- `VendorPaymentAllocationModel.php`: Manages payment allocations.

### Views
Located in `app/Views/purchase/`:
- `vendors/`: `index.php`, `form.php`, `show.php` - Vendor management interface.
- `payments/`: `index.php`, `form.php`, `show.php`, `pdf.php` - Payment management with PDF support.
- `bills/`: `index.php`, `form.php`, `show.php` - Basic bill viewing (limited functionality).
- `vendor-credits/`: `index.php`, `form.php`, `show.php` - Basic vendor credit viewing (limited functionality).

### Database Tables
The following tables may be created (check migrations):
- `vendors`: Stores vendor information.
- `vendor_payments`: Records payments made to vendors.
- `vendor_payment_allocations`: Tracks payment allocations.
- (Bills and credits tables may not be fully implemented yet)

### Routes
- `purchase/vendors`: Vendor management.
- `purchase/payments`: Payments made.
- `purchase/bills`: Basic bill listing (may not be fully functional).
- `purchase/vendor-credits`: Basic vendor credits (may not be fully functional).

## Configuration
- **Navigation**: Purchase module is integrated into the sidebar with submenu items.
- **Permissions**: Access control for purchase-related operations.
- **PDF Integration**: Payment receipts and possibly bill PDFs.

## Current Status
- **Fully Implemented**: Vendors and Payments Made.
- **Partially Implemented**: Bills and Vendor Credits (views exist but controllers may be missing).
- **Not Implemented**: Recurring Bills.

## Future Enhancements
- Complete Bills management (controllers, models, full CRUD).
- Recurring Bills functionality.
- Advanced Vendor Credits with full workflow.
- Purchase orders and requisitions.
- Vendor performance analytics.
- Integration with inventory for received items.

## Usage Instructions

### Managing Vendors
1. Navigate to Purchase > Vendors.
2. Click "Add Vendor" to create new vendors.
3. Edit or view existing vendors from the list.

### Recording Payments
1. Go to Purchase > Payments Made.
2. Click "Add Payment".
3. Select vendor, enter amount, and allocate to bills if applicable.
4. Generate PDF receipt if needed.

### Viewing Bills (Limited)
1. Access Purchase > Bills.
2. View the list of bills (creation may not be fully functional).

## Troubleshooting
- **Missing Controllers**: Bills and Vendor Credits may not work fully due to missing controllers.
- **Database Errors**: Ensure migrations are run for purchase-related tables.
- **PDF Issues**: Check PDF library installation for payment receipts.

## Dependencies
- CodeIgniter 4 framework
- Database: MySQL/MariaDB
- PDF generation libraries
- Email integration for notifications

## Conclusion
The Purchase module provides essential vendor and payment management with foundations for bill and credit handling. Further development is needed to complete the bill and credit features for full procurement management.</content>
<parameter name="filePath">c:\xampp\htdocs\CRM\Purchase_Module_Guide.md