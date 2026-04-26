# Sales Module Guide

## Overview
The Sales module is a core component of the CRM system designed to manage customer interactions, sales processes, and financial transactions. It provides comprehensive tools for handling invoices, payments, and related sales activities. Currently, the module focuses on invoice management with support for recurring invoices, payments, and document preferences.

## Features Implemented

### 1. Invoices Management
- **Create Invoices**: Generate new invoices with customer details, items, taxes, and totals.
- **Edit Invoices**: Modify existing invoices before finalization.
- **View Invoices**: Display invoice details in a user-friendly format.
- **Import Invoices**: Bulk import invoices from external sources.
- **PDF Templates**: Customize invoice PDF layouts and templates.
- **Invoice Preferences**: Configure default settings for invoices.
- **Template Settings**: Manage invoice template configurations.

### 2. Recurring Invoices
- **Recurring Invoice Templates**: Set up templates for automated invoice generation.
- **Recurring Runs**: Track and manage recurring invoice executions.
- **Workflow Events**: Handle invoice lifecycle events.

### 3. Payments
- **Payment Recording**: Record payments against invoices.
- **Payment Transfers**: Manage payment transfers between accounts.

### 4. Document Management
- **Sales Document Preferences**: Configure preferences for sales documents.
- **Invoice Items**: Manage individual items within invoices.

## Technical Implementation

### Controllers
- `InvoiceController.php`: Handles invoice CRUD operations, PDF generation, and imports.
- `InvoiceTransferController.php`: Manages invoice transfers and related operations.

### Models
- `InvoiceModel.php`: Core invoice data management.
- `InvoiceItemModel.php`: Handles invoice line items.
- `InvoicePaymentModel.php`: Manages payments linked to invoices.
- `InvoiceWorkflowEventModel.php`: Tracks invoice workflow events.
- `RecurringInvoiceRunModel.php`: Manages recurring invoice executions.
- `RecurringInvoiceTemplateModel.php`: Handles recurring invoice templates.
- `SalesDocumentPreferenceModel.php`: Stores document preferences.

### Views
Located in `app/Views/sales/invoices/`:
- `index.php`: List all invoices.
- `create.php`: Form to create new invoices.
- `edit.php`: Form to edit existing invoices.
- `show.php`: Detailed view of an invoice.
- `form.php`: Reusable form components.
- `import.php`: Import interface.
- `preferences.php`: Document preferences settings.
- `template_settings.php`: Template configuration.
- `pdf_templates/`: Directory for PDF template files.

### Database Tables
The following tables are created via migrations:
- `invoices`: Stores invoice header information.
- `invoice_items`: Stores invoice line items.
- `invoice_payments`: Records payments made against invoices.
- `invoice_workflow_events`: Logs invoice status changes.
- `recurring_invoice_runs`: Tracks recurring invoice executions.
- `recurring_invoice_templates`: Stores recurring invoice configurations.
- `sales_document_preferences`: Holds document preference settings.

### Routes
- `sales/invoices`: Main invoice listing and management.
- `sales/invoices/create`: Create new invoice.
- `sales/invoices/edit/{id}`: Edit specific invoice.
- `sales/invoices/show/{id}`: View invoice details.
- `sales/invoices/import`: Import invoices.
- `sales/invoices/recurring`: Manage recurring invoices.
- `sales/payments`: Handle payments.

## Configuration
- **Navigation**: Sales module is integrated into the sidebar with submenu items.
- **Permissions**: Access control based on user roles.
- **Email Integration**: Automated email notifications for invoices.
- **PDF Generation**: Uses libraries for generating professional PDFs.

## Future Enhancements
The following features are planned but not yet implemented:
- Customer management
- Sales dashboard
- Quotations
- Sales orders
- Credit notes
- GST reports
- Advanced reporting and analytics

## Usage Instructions

### Creating an Invoice
1. Navigate to Sales > Invoices.
2. Click "Create Invoice".
3. Fill in customer details, add items, and set taxes.
4. Save the invoice.

### Managing Payments
1. Go to Sales > Payments.
2. Select an invoice.
3. Record payment details.

### Importing Invoices
1. Access Sales > Invoices > Import.
2. Upload CSV or Excel file.
3. Map columns and import.

## Troubleshooting
- **PDF Generation Issues**: Ensure PDF libraries are installed.
- **Import Errors**: Check file format and data validation.
- **Permission Denied**: Verify user roles and access levels.

## Dependencies
- CodeIgniter 4 framework
- Database: MySQL/MariaDB
- PDF generation libraries (e.g., DomPDF)
- Email libraries for notifications

## Conclusion
The Sales module provides a solid foundation for invoice management with room for expansion. It integrates seamlessly with the CRM system and supports essential sales operations.</content>
<parameter name="filePath">c:\xampp\htdocs\CRM\Sales_Module_Guide.md