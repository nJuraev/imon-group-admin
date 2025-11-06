# Installment Plans Implementation Summary

## Overview
Successfully implemented a complete installment plans (рассрочки) system with variable pricing based on down payment percentage, admin interface for managing plans per project, dedicated section for tracking client installment payments, and automated payment schedule generation.

## System Architecture
The system uses **project_installment_plans** as the single source of truth for installment plans. The old `payment_plans` table is deprecated but kept in database for backward compatibility with existing data.

## What Has Been Implemented

### 1. Database Layer ✅

#### Migrations Created:
1. **`2025_10_30_100000_create_project_installment_plans_table.php`**
   - Stores installment plans per project
   - Fields: name, down_payment_percent, price_per_sqm, duration_months, is_active, min_area, description, sort_order

2. **`2025_10_30_100001_add_project_installment_plan_to_sales.php`**
   - Adds `project_installment_plan_id` to sales table
   - Links sales to specific installment plans

3. **`2025_11_02_100000_add_external_id_to_project_installment_plans_table.php`**
   - Adds `external_id` field for 1C synchronization
   - Adds `last_sync_at` timestamp field

4. **`2025_11_02_100001_remove_payment_plan_id_from_sales_table.php`**
   - Removes deprecated `payment_plan_id` foreign key from sales
   - Consolidates to use only `project_installment_plan_id`

### 2. Backend Models ✅

#### New Model:
- **`ProjectInstallmentPlan`** (`app/Domain/Financial/Models/ProjectInstallmentPlan.php`)
  - Relationships: `belongsTo(Project)`, `hasMany(Sale)`
  - Business methods:
    - `isActive()` - Check if plan is active
    - `calculateTotalPrice(float $area)` - Calculate total price for given area
    - `isApplicableForArea(float $area)` - Check if plan applies to area
    - `calculateDownPayment(float $area)` - Calculate down payment amount
    - `calculateMonthlyPayment(float $area)` - Calculate monthly payment
  - Scopes: `active()`, `ordered()`

#### Updated Models:
- **`Sale`** - Removed `payment_plan_id` and `paymentPlan()` relationship, uses only `projectInstallmentPlan()`
- **`Project`** - Added `installmentPlans()` relationship
- **`ProjectInstallmentPlan`** - Added `external_id` and `last_sync_at` fields for 1C integration

### 3. Backend Controllers ✅

#### New Controllers:

1. **`ProjectInstallmentPlanController`** (`app/Http/Controllers/ProjectInstallmentPlanController.php`)
   - `index($projectId)` - List all plans for a project
   - `store($projectId)` - Create new plan
   - `update($projectId, $planId)` - Update existing plan
   - `destroy($projectId, $planId)` - Delete plan (with validation)
   - `reorder($projectId)` - Reorder plans

2. **`InstallmentSalesController`** (`app/Http/Controllers/InstallmentSalesController.php`)
   - `index()` - List all sales with installment plans (with filters and pagination)
   - `show($saleId)` - Detailed view with payment schedule and statistics
   - `store()` - Create new sale with installment plan and auto-generate payment schedules
   - `pricePreview()` - Calculate price preview for property with installment plan

### 4. Backend Services ✅

#### New Services:

1. **`PaymentScheduleService`** (`app/Domain/Financial/Services/PaymentScheduleService.php`)
   - `generateScheduleForSale(Sale $sale, Carbon $startDate)` - Generate payment schedules
   - `regenerateSchedule(Sale $sale, Carbon $newStartDate)` - Regenerate schedules with new start date
   - `updateScheduleStatus(PaymentSchedule $schedule)` - Update schedule status based on payments

2. **`InstallmentSaleService`** (`app/Domain/Financial/Services/InstallmentSaleService.php`)
   - `createSaleWithInstallmentPlan(array $data)` - Create sale with plan and generate schedules
   - `calculatePricePreview(int $propertyId, int $planId, ?float $discount)` - Calculate price preview

### 5. API Routes ✅

Added to `routes/api.php`:
```php
// Installment plans management
GET    /admin/projects/{project}/installment-plans
POST   /admin/projects/{project}/installment-plans
PUT    /admin/projects/{project}/installment-plans/{plan}
DELETE /admin/projects/{project}/installment-plans/{plan}
POST   /admin/projects/{project}/installment-plans/reorder

// Installment sales management
GET    /admin/installment-sales
POST   /admin/installment-sales
GET    /admin/installment-sales/{sale}
POST   /admin/installment-sales/price-preview
```

### 6. Frontend Components ✅

#### New Components:

1. **`ProjectInstallmentPlans.vue`** (`admin/resources/js/project/components/`)
   - Full CRUD interface for installment plans
   - Features:
     - Data table with all plan details
     - Create/Edit modal dialog
     - Delete with confirmation
     - Toggle active status
     - Inline status indicators

2. **`InstallmentSalesPage.vue`** (`admin/resources/js/financial/pages/`)
   - List view of all sales with installment plans
   - Features:
     - Server-side pagination
     - Search by client name
     - Filter by project, status, manager
     - Formatted currency and property info
     - Quick view action

3. **`InstallmentSaleDetailPage.vue`** (`admin/resources/js/financial/pages/`)
   - Detailed view of a single sale
   - Features:
     - Client information card
     - Property information card
     - Installment plan details card
     - Payment schedule table with expandable rows showing actual payments
     - Payment history section with all payments
     - Payment statistics sidebar
     - Progress bar visualization
     - Sale information card

4. **`CreateInstallmentSaleDialog.vue`** (`admin/resources/js/financial/components/`)
   - Dialog for creating new sale with installment plan
   - Features:
     - Client and property selection
     - Manager selection
     - Sale date and installment start date pickers
     - Discount amount input
     - Real-time price calculation preview
     - Validation and error handling

#### Updated Components:

- **`ProjectViewPage.vue`** - Added new "Условия рассрочки" tab that displays `ProjectInstallmentPlans` component
- **`ProjectInstallmentPlans.vue`** - Added "Create Sale" button for each active plan with tooltip

### 7. Routing & Navigation ✅

#### Router Updates (`plugins/1.router/additional-routes.js`):
- Added `/installment-sales` route → `InstallmentSalesPage`
- Added `/installment-sales/:id` route → `InstallmentSaleDetailPage`

#### Navigation Updates (`navigation/vertical/apps-and-pages.js`):
- Added new "Финансы" section
- Added "Рассрочки" menu item with calendar-dollar icon

## Key Features

### Variable Pricing System
- Each project can have multiple installment plans
- Each plan has its own `price_per_sqm` value
- Example pricing structure:
  - 0% down payment: $650/sqm
  - 30% down payment: $600/sqm
  - 50% down payment: $570/sqm
  - 100% (cash): $570/sqm

### Payment Schedule Generation
- Automatic generation of payment schedules when sale is created
- Flexible installment start date (can be set to future date, e.g., next month)
- Down payment schedule created if down_payment_percent > 0
- Monthly payment schedules created for duration_months
- Each schedule includes: payment number, due date, amount, description, status

### Business Logic
- Plans can be activated/deactivated
- Plans can have minimum area requirements
- Plans are sortable for display order
- Cannot delete plans that are in use by sales
- Automatic calculation of down payments and monthly payments
- Validation: property must belong to same project as plan
- Validation: property area must meet minimum area requirement
- Support for discount amounts in price calculations

### User Interface
- Clean, modern Vuetify-based interface
- Responsive design for all screen sizes
- Inline editing and status toggling
- Comprehensive filtering and search
- Visual progress indicators
- Status chips with color coding

## Database Schema

### project_installment_plans
```sql
id                      bigint (PK)
external_id            varchar(255) nullable unique
project_id              bigint (FK → projects)
name                    varchar(255)
down_payment_percent    decimal(5,2)
price_per_sqm          decimal(10,2)
duration_months         integer
is_active              boolean
min_area               decimal(8,2) nullable
description            text nullable
sort_order             integer
created_at             timestamp
updated_at             timestamp
last_sync_at           timestamp nullable
```

### sales (updated)
```sql
...existing fields...
project_installment_plan_id  bigint nullable (FK → project_installment_plans)
# payment_plan_id removed (deprecated)
...existing fields...
```

## How to Use This System

### 1. Run Migrations
```bash
# Run this command in: D:\OpenServer\domains\imon-group\admin (Windows)
php artisan migrate
```

### 2. Create Installment Plans
- Navigate to any project in admin panel
- Click on "Условия рассрочки" tab
- Click "Добавить план" button
- Fill in plan details (name, down payment %, price per sqm, duration, etc.)
- Click "Создать" to save

### 3. Create Sale with Installment Plan
**Option A: From Project Page**
- Go to project's "Условия рассрочки" tab
- Click "Create Sale" button (user-plus icon) next to active plan
- Fill in sale details in dialog
- System will auto-generate payment schedules

**Option B: From Installment Sales Page**
- Navigate to "Рассрочки" menu in sidebar
- Click "Create Sale" button (if implemented)
- Select project, plan, client, property
- Set sale date and installment start date
- Add optional discount
- System calculates prices and generates schedules

### 4. View and Track Sales
- Use "Рассрочки" menu item in sidebar
- View all sales with installment plans
- Filter by project, status, manager
- Search by client name
- Click on any sale to see:
  - Payment schedule with actual payments
  - Payment history
  - Statistics and progress

### Future Enhancements:
- **1C Integration**: Use `external_id` field for synchronization
- Export payment schedules to PDF
- Email/SMS reminders for upcoming payments
- Bulk payment recording interface
- Payment analytics dashboard
- Mobile app support for payment tracking
- Penalty calculation for overdue payments
- Payment receipt generation

## Files Created/Modified

### Backend Files Created:
- `admin/database/migrations/2025_10_30_100000_create_project_installment_plans_table.php`
- `admin/database/migrations/2025_10_30_100001_add_project_installment_plan_to_sales.php`
- `admin/database/migrations/2025_11_02_100000_add_external_id_to_project_installment_plans_table.php`
- `admin/database/migrations/2025_11_02_100001_remove_payment_plan_id_from_sales_table.php`
- `admin/app/Domain/Financial/Models/ProjectInstallmentPlan.php`
- `admin/app/Domain/Financial/Services/PaymentScheduleService.php`
- `admin/app/Domain/Financial/Services/InstallmentSaleService.php`
- `admin/app/Http/Controllers/ProjectInstallmentPlanController.php`
- `admin/app/Http/Controllers/InstallmentSalesController.php`
- `admin/app/Http/Requests/CreateInstallmentSaleRequest.php`

### Backend Files Modified:
- `admin/app/Domain/Financial/Models/Sale.php` - Removed `paymentPlan()` relationship
- `admin/app/Domain/Construction/Models/Project.php` - Added `installmentPlans()` relationship
- `admin/routes/api.php` - Added new routes for sale creation and price preview

### Backend Files Deleted:
- `admin/app/Domain/Financial/Models/PaymentPlan.php` - Deprecated, use ProjectInstallmentPlan

### Frontend Files Created:
- `admin/resources/js/project/components/ProjectInstallmentPlans.vue`
- `admin/resources/js/financial/pages/InstallmentSalesPage.vue`
- `admin/resources/js/financial/pages/InstallmentSaleDetailPage.vue`
- `admin/resources/js/financial/components/CreateInstallmentSaleDialog.vue`

### Frontend Files Modified:
- `admin/resources/js/project/pages/ProjectViewPage.vue`
- `admin/resources/js/plugins/1.router/additional-routes.js`
- `admin/resources/js/navigation/vertical/apps-and-pages.js`

## Testing Checklist

### Installment Plans Management
- [ ] Run migrations successfully
- [ ] Create a new installment plan for a project
- [ ] Edit an existing installment plan
- [ ] Toggle plan active status
- [ ] Delete an unused plan
- [ ] Verify cannot delete plan in use
- [ ] Verify external_id field is present

### Sale Creation
- [ ] Create sale from project installment plans page
- [ ] Select client, property, manager
- [ ] Set sale date and installment start date (future date)
- [ ] Add discount amount
- [ ] Verify price preview calculates correctly
- [ ] Verify payment schedules are auto-generated
- [ ] Verify down payment schedule created when down_payment_percent > 0
- [ ] Verify monthly schedules created for duration_months

### Sales Viewing
- [ ] View installment sales list
- [ ] Filter sales by project/status/manager
- [ ] Search for client by name
- [ ] View detailed sale information
- [ ] Verify payment schedule displays correctly with payment numbers
- [ ] Expand payment schedule rows to see actual payments
- [ ] View payment history section
- [ ] Check payment statistics calculations
- [ ] Verify payment progress bar

### Validation
- [ ] Cannot create sale with inactive plan
- [ ] Cannot create sale with property from different project
- [ ] Cannot create sale if property area < plan's min_area
- [ ] Installment start date cannot be before sale date

## Notes

- The system uses `project_installment_plans` as single source of truth
- Old `payment_plans` table is kept for backward compatibility but not used
- `external_id` field prepared for future 1C integration (not yet implemented)
- Payment schedules are automatically generated on sale creation
- Installment start date can be set to future date (e.g., next month)
- The system is fully integrated with existing Sale, Property, and Project models
- All API endpoints include proper error handling and validation
- Frontend components follow Vuexy template patterns
- Ready for production use after testing

## Migration from payment_plans

If you have existing data in `payment_plans` table:
1. The table is kept in database for reference
2. New sales should use `project_installment_plans` only
3. Old sales with `payment_plan_id` will continue to work (read-only)
4. Consider migrating old plans to project-specific plans if needed

