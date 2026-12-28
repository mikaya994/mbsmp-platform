# MBSMP Database Structure

Engine: MySQL / MariaDB (XAMPP). Database: `mbsmp` (tests use `mbsmp_test`).
Charset: `utf8mb4_unicode_ci`. All tables are created by the 11 files in `database/migrations`.
The Laravel framework tables `password_resets`, `failed_jobs` and `personal_access_tokens` are kept from the default scaffold.

**Tenancy rule:** every business-owned table carries `business_id` (FK → `businesses.id`) and is filtered by the `BelongsToBusiness` global scope for business users. Every business-owned table is listed below with its key columns, FKs and indexes.

---

## 1. Core Platform

### users
Laravel auth + role fields. Soft deletes.

| Column | Notes |
|---|---|
| id | PK |
| name, email (unique), username (unique, nullable), phone | login identifier = email or username |
| password | bcrypt hash (never plain text) |
| role | `super_admin` / `business_admin` / `staff` |
| business_id | FK → businesses.id, NULL for super admin, index |
| status | `active` / `inactive` (inactive cannot log in) |
| must_change_password | forces password change at next login |
| timestamps, deleted_at | soft deletes |

### platform_settings
`id, key (unique), value (text), group, timestamps` — platform name, tagline, default currency, support email.

### businesses
Soft deletes.

| Column | Notes |
|---|---|
| id | PK |
| name, slug (unique) | slug is the public URL segment |
| email, phone, address | contact |
| status | `active` / `suspended` / `expired` |
| subscription_starts_at, subscription_expires_at | dates; expires_at indexed |
| notes, created_by | internal |
| timestamps, deleted_at | |

### business_subscriptions (subscription history)
`id, business_id (FK cascade), starts_at, expires_at, action (created|extended|activated|reactivated|suspended), previous_expires_at, note, performed_by (user id), created_at`. Index (business_id, created_at).

### business_settings (1:1 with business)
`business_id (unique FK cascade), currency (default TSh), timezone, reference_prefix, payment_instructions, submission_enabled, meta_title, meta_description, maintenance_message, notify_new_request, notify_subscription, timestamps`.

### business_brandings (1:1 with business)
`business_id (unique FK cascade), primary_color, secondary_color, background_color, font_family, logo, favicon, banner, welcome_message, description, about_text, contact_email, contact_phone, whatsapp_number, address, footer_text, social_links (json), draft_data (json draft), published_at, timestamps`.

### support_tickets
`id, business_id (FK nullOnDelete), user_id, subject, message, priority (low|normal|high), status (open|in_progress|resolved|closed), response, responded_by, responded_at, timestamps`. Index (business_id, status).

---

## 2. RBAC

| Table | Columns / relations |
|---|---|
| roles | id, business_id (FK cascade), name, slug, description, is_system; unique (business_id, slug) |
| permissions | id, name, slug (unique), group, description — catalog in `App\Support\Permissions` (23 permissions in 4 groups) |
| role_permissions | id, role_id (FK cascade), permission_id (FK cascade); unique (role_id, permission_id) |
| user_roles | id, user_id (FK cascade), role_id (FK cascade), timestamps; unique (user_id, role_id) |

Business Admins implicitly have all business permissions; Super Admins pass all checks; Staff permissions are the union of their roles’ permissions.

---

## 3. Catalog & Forms

### categories
Soft deletes. Unlimited hierarchy via `parent_id`.

`id, business_id (FK cascade), parent_id (self, nullable, indexed), name, slug, description, image, icon, is_active, is_visible, sort_order, timestamps, deleted_at`.
Unique (business_id, slug). Index (business_id, parent_id, sort_order).

### forms
Soft deletes.

`id, business_id (FK cascade), category_id (FK categories nullOnDelete), service_id (FK services nullOnDelete), title, slug, description, status (draft|published), is_template, template_name, appearance (json: theme_color), available_from, expires_at, success_message, submit_label, sort_order, timestamps, deleted_at`.
Unique (business_id, slug). Index (business_id, status).

### services
Soft deletes.

`id, business_id (FK cascade), category_id (FK categories cascade), name, slug, description, price (decimal 12,2), duration, image, icon, is_featured, is_active, sort_order, form_id (FK forms nullOnDelete), timestamps, deleted_at`.
Unique (business_id, slug). Index (business_id, category_id, is_active).

### Form builder tables

| Table | Columns |
|---|---|
| form_sections | id, business_id, form_id (FK cascade), title, description, sort_order, timestamps; index (form_id, sort_order) |
| form_fields | id, business_id, form_id (FK cascade), section_id (FK form_sections cascade, nullable), type (40), label, field_key, placeholder, help_text, is_required, default_value, settings (json), sort_order, timestamps; unique (form_id, field_key); index (business_id, form_id, section_id) |
| form_field_options | id, business_id, field_id (FK form_fields cascade), label, value, sort_order, timestamps; index (field_id, sort_order) |
| form_conditions | id, business_id, form_id (FK cascade), target_field_id (FK form_fields cascade), action (show|hide), match (all|any), rules (json array of {field_key, operator, value}), timestamps; index (form_id, target_field_id) |
| form_templates | id, business_id (FK cascade, NULL = global platform template), name, description, schema (json), is_global, timestamps |

Field types are registered in `App\Support\FormFieldTypes` (18 types). Operators: `equals, not_equals, contains, not_contains, gt, lt, is_empty, is_not_empty`.

---

## 4. Customer Requests & Jobs

### customers
Soft deletes. `id, business_id (FK cascade), name, phone, email, address, notes, timestamps, deleted_at`. Index (business_id, phone). Auto-created/updated during submissions by phone per business.

### form_submissions
`id, business_id (FK cascade), form_id (FK forms nullOnDelete), customer_id (FK customers nullOnDelete), reference_no (unique), status (see below), customer_name, customer_phone, customer_email, form_title, submitted_at, ip_address, meta (json), timestamps`.
Indexes: (business_id, status), (business_id, customer_phone), (business_id, created_at).

Statuses (shared by submissions and jobs): `pending_review, under_review, accepted, rejected, awaiting_payment, payment_confirmed, in_progress, completed, ready_for_delivery, delivered, cancelled`.

### submission_answers
`id, business_id, submission_id (FK cascade), form_field_id (FK form_fields nullOnDelete), field_key, field_label, value (longText; arrays stored as JSON), file_path, timestamps`. Index submission_id.

### jobs
`id, business_id, submission_id (unique FK cascade), assigned_to (FK users nullOnDelete), title, description, priority (low|normal|high|urgent), status, payment_status (pending|partially_paid|paid|failed|refunded), price (decimal 12,2), due_date, delivery_authorized, delivery_authorized_at, delivery_message, completed_at, delivered_at, timestamps`.
Indexes: (business_id, status), (business_id, assigned_to). One job per submission.

### attachments
`id, business_id, submission_id (FK cascade), job_id (FK jobs cascade), uploaded_by (FK users nullOnDelete), type (submission|completed_work|signature), original_name, path (private disk), mime, size, customer_visible, timestamps`. Index (business_id, submission_id). Files are stored under `storage/app/private/businesses/{business_id}/submissions/{submission_id}/...` and never in `public/`.

### job_assignments
`id, business_id, job_id (FK cascade), user_id (FK users cascade), assigned_by (FK users nullOnDelete), note, created_at`. Index (job_id, user_id).

### job_status_histories
`id, business_id, job_id (FK cascade), submission_id, from_status, to_status, note, changed_by (FK users nullOnDelete), created_at`. Index (job_id, created_at).

### job_internal_notes
`id, business_id, job_id (FK cascade), user_id (FK users nullOnDelete), note, created_at`. Internal only — never shown on public tracking.

---

## 5. Financial Management

### expense_categories
Soft deletes. `id, business_id (FK cascade), name, description, is_active, timestamps, deleted_at`. Unique (business_id, name).

### expenses
Soft deletes. `id, business_id, expense_category_id (FK expense_categories nullOnDelete), title, description, amount (decimal 14,2), expense_date, payment_method, reference, recorded_by (FK users nullOnDelete), attachment_path, timestamps, deleted_at`. Index (business_id, expense_date).

### payments
`id, business_id, job_id (FK jobs nullOnDelete), submission_id (FK submissions nullOnDelete), customer_id (FK customers nullOnDelete), reference_no, amount_payable (decimal 14,2), amount_paid (decimal 14,2), method (cash|mobile_money|bank_transfer|card|other), transaction_ref, payment_date, status (pending|partially_paid|paid|failed|refunded), notes, recorded_by, confirmed_by, confirmed_at, timestamps`.
Indexes: (business_id, payment_date), (business_id, status).

**Rules:** a payment is `pending` until confirmed; confirming sets `paid` when `amount_paid >= amount_payable` on that record else `partially_paid`. `PaymentService::syncJob()` recalculates `jobs.payment_status` from the sum of confirmed payments vs `jobs.price`; when fully paid, jobs in `pending_review/under_review/accepted/awaiting_payment` move to `payment_confirmed` and a history row is written.

---

## 6. System

### notifications
`id, business_id (nullable), user_id, type, title, message, data (json), action_url, channels (json), read_at, timestamps`. Index (user_id, read_at).

### activity_logs
`id, business_id (nullable), user_id, action, description, subject_type, subject_id, ip_address, user_agent, properties (json), created_at`. Indexes: (business_id, created_at), action.

---

## 7. Relationship Overview

```
Business 1─n User (business admins & staff) / Role / Category / Service / Form / Customer / FormSubmission / Job / Payment / Expense / SupportTicket / ActivityLog / Notification
Business 1─1 BusinessSetting, 1─1 BusinessBranding, 1─n BusinessSubscription (history)

Category (self parent_id) 1─n Category (children) ; Category 1─n Service ; Category 1─n Form
Form 1─n FormSection ; Form 1─n FormField ; FormSection 1─n FormField ; FormField 1─n FormFieldOption
FormField 1─0..1 FormCondition (target_field_id) ; Form 1─n FormCondition
Service 0..1─1 Form (services.form_id) ; Form n─0..1 Service (forms.service_id)

FormSubmission n─1 Form ; n─1 Customer ; 1─n SubmissionAnswer ; 1─0..1 Job ; 1─n Attachment
Job n─1 User (assigned_to) ; 1─n JobAssignment ; 1─n JobStatusHistory ; 1─n JobInternalNote ; 1─n Payment ; 1─n Attachment

User n─n Role (user_roles) ; Role n─n Permission (role_permissions)
Payment n─1 Job ; n─1 User (recorded_by, confirmed_by)
Expense n─1 ExpenseCategory ; n─1 User (recorded_by)
```

## 8. Soft Deletes & Data Preservation

- Soft deleted: `users`, `businesses`, `categories`, `services`, `forms`, `customers`, `expense_categories`, `expenses`.
- Deleting a category with children is blocked; deleting a leaf soft-deletes it while historical submissions, jobs, answers and existing forms/services remain intact.
- Deleting a staff member is blocked while they have active jobs.
- Expired/suspended businesses are never deleted; only access is restricted.
- Deleting a form soft-deletes it; existing submissions keep a snapshot of `form_title` and answers keep `field_label` snapshots.

## 9. Seeded Data Summary

`database/seedersDatabaseSeeder` runs: `PermissionSeeder` → `PlatformSeeder` (super admin, platform settings, 3 global form templates) → `BusinessASeeder` → `BusinessBSeeder` → `BusinessCSeeder`.

- **Business A — ApplicationConnect Center** (`applicationconnect-center`): 5 main categories with 18 subcategories as per the brief, 12 services, 4 forms (HESLB Loan Application with conditional logic + file + signature, Printing Request, Graphic Design Request, 1 draft Website Inquiry), 3 staff/admin roles/users, 3 sample requests in different stages, payments (paid, pending, partial), 1 completed delivered PDF, 4 expense categories + 6 expenses.
- **Business B — AutoCare Garage & Car Hire** (`autocare-garage-car-hire`): completely different categories (Car Wash, Diagnostics, Repairs, Car Hire), 7 services, 1 published booking form with conditional logic and image upload, 1 staff, 1 sample accepted job.
- **Business C — Lakeside Events & Catering** (`lakeside-events-catering`): expired subscription sample (data preserved, dashboard blocked).
## Financial Management & Localization additions (migrations 2026_01_01_000008 / 000009)

- **income_transactions** (business_id, service_id nullable FK services, service_name snapshot, amount, transaction_at, payment_method, reference, description, recorded_by, status posted|reversed, reversed_at, reversed_by, reversal_reason).
- **expenses** new columns: expense_time, supplier, status posted|reversed, reversed_at, reversed_by, reversal_reason (existing softDeletes kept).
- **stock_purchases** (business_id, expense_category_id, category, product_name, description, quantity, unit, unit_price, total_cost, supplier, purchase_date, payment_status unpaid|partial|paid, amount_paid, payment_method, reference, receipt_path private, recorded_by, status, reversal columns).
- **cash_openings** (business_id + opening_date unique, opening_balance, note, recorded_by).
- **financial_audit_logs** (business_id, auditable_type, auditable_id, action, user_id, changes JSON, note, created_at) - immutable audit trail for every finance mutation.
- **users.locale** (en|sw). Bilingual columns: categories(name_sw, description_sw), services(name_sw, description_sw), forms(title_sw, description_sw, success_message_sw, submit_label_sw), form_sections(title_sw, description_sw), form_fields(label_sw, placeholder_sw, help_text_sw, default_value_sw), form_field_options(label_sw), expense_categories(name_sw, description_sw), business_brandings(welcome_message_sw, description_sw, about_text_sw, footer_text_sw).
- New permissions: finance.income.record, finance.income.manage, finance.purchases.manage, finance.approve, finance.reports.view. Run `php artisan db:seed --class=PermissionSeeder` after migrating an existing database.
