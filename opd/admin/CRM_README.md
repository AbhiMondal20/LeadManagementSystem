# CRM Module README

This document summarizes the CRM module pages, permissions, masters, integrations, and key behaviors used in the CRM section of the application.

## Module Completion Status
- [x] CRM Module – Completed

---

## Authentication and Access Control
- [x] Secure login using password hashing and verification
- [x] Session-based authentication
- [x] Role-based access control
- [x] Page-level permission system using `user_access`
- [x] Automatic redirect based on access priority
  - crm_dashboard
---

## User and Clinic Management
- [x] User login linked with clinic
- [x] Multi-clinic support
- [x] Proper session initialization
- [x] Dynamic clinic name handling

---

## CRM Core Features
- [x] CRM dashboard
- [x] Leads management
- [x] Assigned leads view
- [x] Team-based access control
- [x] Activity logging for login success and failure
- [x] Error handling with flash messages

---

## UI and UX
- [x] Glass-style login interface
- [x] Animated background
- [x] Password visibility toggle
- [x] Login loading state
- [x] Alert-based success and error messages
- [x] Fully responsive layout

---

## Security Measures
- [x] Prepared SQL statements
- [x] Password hashing
- [x] Session validation
- [x] Debug mode disabled in production

---

## Technologies Used
- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- SweetAlert2
- Particles.js
- Font Awesome

---

## 1) Module Overview

The CRM module provides:

- Lead capture (manual + integrations)
- Source / Platform management
- Stage & Tag management
- User & Team management
- User access control (page-level permissions)
- Activity Type configuration
- Reports (dashboard + conversion + performance)
- Integrations: Facebook Lead Ads webhook + Justdial

---

## 2) CRM Pages & Routes

### Dashboard
- `crm_dashboard`

### Master
- `crm_platform_master` (Platform Master)
- `crm_source_master` (Source Master + webhook endpoint)
- `crm_facebook_forms` (Facebook Forms)
- `crm_stage_master` (Stage Master)
- `crm_tag_master` (Tag Master)
- `crm_team_master` (Team Master)
- `crm_user_master` (CRM Users)
- `crm_user_access_master` (User Access Master / permissions)
- `crm_activity_type` (Activity Type)
- `crm_mail_parser_setup` (Mail Parser Setup)
- `crm_mail_parser_leads` (Mail Parser Leads)
- `crm_justdial_integration` (Justdial Integration)

### Transactions
- `crm_leads`
- `crm_lead_activity`
- `crm_deals`

### Reports
- `crm_dashboard_report`
- `crm_lead_summary_report`
- `crm_conversion_report`
- `crm_source_performance_report`

---

## 3) Permission System

CRM uses a **page-based permission model** stored in `user_access`.

### Table: `user_access`
Each record maps:
- `user_id`
- `page_name`
- `can_view`, `can_add`, `can_edit`, `can_delete`

### Access Logic
- Header loads allowed pages:
  - Any page where `(can_view OR can_add OR can_edit OR can_delete) = 1`
- `hasAccess($key)`:
  - If `$key` is a module (e.g., `CRM`), it checks whether the user has access to at least one page inside that module.
  - If `$key` is a page name, it checks direct match in allowed pages.

### UI Checks
- Pages also use:
  - `checkPageAccess($conn, '<page>', '<action>')`
  - `canPerformAction($conn, '<page>', '<action>')`
for showing buttons and enforcing action permissions.

---

## 4) CRM Master Features

### 4.1 Platform Master (`crm_platform_master`)
- CRUD for platforms (example: Facebook, Justdial, Website, etc.)

### 4.2 Source Master (`crm_source_master`)
- CRUD for lead sources
- Fields typically include:
  - `source_name`, `platform`, `form_id`, `api_key`, `endpoint_url`, `status`
- For Facebook platform:
  - Auto-generates endpoint URL:
    - `https://rhythm.abhitechbot.in/opd/API/ramkrishanivfc_<FORM_ID>_facebook_webhook.php`
  - Can auto-create the webhook PHP file in `/opd/API/` if it does not exist
  - Webhook fetch uses Facebook Graph API and imports into `crm_leads` (duplicate-safe using `INSERT IGNORE`)

### 4.3 Stage Master (`crm_stage_master`)
- CRUD for stages
- Uses `sequence` ordering

### 4.4 Tag Master (`crm_tag_master`)
- CRUD for tags
- Clinic-wise filtering supported in listing

### 4.5 Team Master (`crm_team_master`)
- Team creation & management (used for assignment / grouping)

### 4.6 User Master (`crm_user_master`)
- CRM user list and management
- Supports multi-team mapping using JSON array in user record (`team_name`)
- List query resolves team names with `JSON_SEARCH()` and `GROUP_CONCAT()`

### 4.7 Activity Type (`crm_activity_type`)
- CRUD for activity types
- Fields:
  - `name`, `default_summary`, `planned_in`, `type`
- Includes duplicate name validation

---

## 5) Integrations

### 5.1 Facebook Lead Ads
- Managed via Source Master (Facebook platform)
- Stores Form ID + API key
- Creates a webhook fetch script in `/opd/API/`
- Webhook fetch behavior:
  - Reads last fetch time from `fb_lead_sync`
  - Calls Graph API to fetch new leads since last fetch
  - Inserts into `crm_leads` (duplicate-safe)
  - Updates `fb_lead_sync.last_fetched`

### 5.2 Justdial Integration (`crm_justdial_integration`)
- Stores Justdial configuration per clinic
- Config sections (UI tabs):
  - Company Info
  - Justdial API
  - Lead Fetch settings
  - Auto Assignment
  - Notification toggles
  - Duplicate Control

---

## 7) Sidebar CRM Menu Visibility

CRM menu appears if user has access to at least one of these CRM pages:
- `crm_dashboard`, `crm_platform_master`, `crm_source_master`, `crm_stage_master`,
  `crm_tag_master`, `crm_user_master`, `crm_user_access_master`,
  `crm_team_master`, `crm_mail_parser_setup`, `crm_mail_parser_leads`,
  `crm_justdial_integration`, `crm_activity_type`,
  `crm_leads`, `crm_lead_activity`, `crm_deals`,
  `crm_dashboard_report`, `crm_lead_summary_report`,
  `crm_conversion_report`, `crm_source_performance_report`

---

## 8) Notes / Conventions

- All CRM pages should call:
  - `checkPageAccess($conn, '<page>', '<action>')`
- Buttons should be wrapped by:
  - `canPerformAction($conn, '<page>', '<action>')`
- Clinic isolation:
  - Prefer filtering all CRM master data by `clinic_id` where applicable.
- Naming:
  - Use consistent page_name keys as stored in `user_access.page_name`.

---
## CRM Dashboard
  - [x] Dashboard page implemented
  - [x] Stage Kanban view (drag and drop stage update)
  - [x] Source Kanban view
  - [x] List view with search and stage filter
  - [x] Calendar view (reminder/imported date events, drag to reschedule)
  - [x] Activity scheduling modal (prefill last activity via API)
  - [x] Lead assignment update on activity save
  - [x] Rating update (star click handler)
  - [x] Source filter dropdown (client-side filtering)
  - [x] Role-based restrictions (centre sees own leads, admin sees clinic leads)

---
## CRM User Master
  - [x] CRM User Master page implemented
  - [x] User listing with DataTable
  - [x] Team name mapping using JSON team ids and crm_team join
  - [x] Role display
  - [x] Add user button with permission check
  - [x] Edit user action with permission check
  - [x] Delete user with confirmation popup and permission check
  - [x] Delete query restricted by clinic_id

---
## CRM User Access Master
  - [x] User Access Master page implemented
  - [x] User selection with searchable datalist and auto-submit
  - [x] Loads existing access rights for selected user
  - [x] Saves permissions (view/add/edit/delete) per page to `user_access`
  - [x] Global Select All checkbox
  - [x] Module-level Select All
  - [x] Category-level Select All
  - [x] Auto-sync module/category checkbox state based on child permissions
  - [x] Search filter for modules
  - [x] Role-based user listing (superadmin sees all users; others filtered by clinic)

---
## CRM Platform Master
  - [x] Platform Master page implemented
  - [x] Platform listing table
  - [x] Add new platform button with permission check
  - [x] Edit platform action with permission check
  - [x] Delete platform with confirmation popup and permission check
  - [x] Delete query restricted by clinic_id

---
## CRM Platform Add/Edit
  - [x] Add/Edit Platform page implemented
  - [x] Add platform form
  - [x] Edit platform form with prefilled values
  - [x] Insert platform into `crm_platform`
  - [x] Update platform (edit mode)
  - [x] Activity logging on insert/update
  - [x] Permission checks for add and edit

---
## CRM Source Master
  - [x] Source Master page implemented
  - [x] Source listing with platform and status
  - [x] Add new source button with permission check
  - [x] Edit source action with permission check
  - [x] Delete source with permission check and clinic restriction
  - [x] Status badges (active/inactive)

---
## CRM Source Add/Edit
  - [x] Add/Edit CRM Source page implemented
  - [x] Add source form (source name, platform, api key, status)
  - [x] Edit mode loads existing source by id and clinic_id
  - [x] Auto endpoint URL generation for Facebook form id
  - [x] Endpoint URL copy button
  - [x] Insert into `crm_source_master`
  - [x] Update `crm_source_master`
  - [x] Auto-create Facebook webhook PHP file when platform=facebook

---
## CRM Justdial Integration
  - [x] Justdial Integration master page implemented
  - [x] Integration listing filtered by clinic
  - [x] Add new integration button with permission check
  - [x] Edit integration action with permission check
  - [x] Delete integration with permission check and clinic restriction
  - [x] Status badges (active/inactive)

---
## CRM Justdial Integration Add/Edit
  - [x] Add/Edit Justdial integration page implemented
  - [x] Edit mode loads integration by id and clinic_id
  - [x] Insert integration settings into `crm_justdial_integration`
  - [x] Update integration settings with clinic restriction
  - [x] Tab-based UI sections (Company Info, API, Lead Fetch, Auto Assignment, Notification, Duplicate Control)
  - [x] SweetAlert success message and redirect to listing page

---
## CRM Stage Master
  - [x] Stage Master page implemented
  - [x] Stage listing ordered by sequence
  - [x] Add stage button with permission check
  - [x] Edit stage action with permission check
  - [x] Delete stage with confirmation and permission check
  - [x] Dropdown action menu (edit/delete)

---
## CRM Stage Add/Edit
  - [x] Add/Edit CRM Stage page implemented
  - [x] Add stage form (name, sequence)
  - [x] Edit stage form with prefilled values
  - [x] Insert stage into `crm_stage`
  - [x] Update stage in `crm_stage`
  - [x] Success alert and redirect to stage master
  - [x] Permission checks for add and edit

---
## CRM Tag Master
  - [x] Tag Master page implemented
  - [x] Tag listing filtered by clinic
  - [x] Add new tag button with permission check
  - [x] Edit tag action with permission check
  - [x] Delete tag with confirmation popup and permission check
  - [x] Delete query restricted by clinic_id

---
## CRM Tag Add/Edit
  - [x] Add/Edit Tag page implemented
  - [x] Add tag form
  - [x] Edit tag form with prefilled values
  - [x] Insert tag into `crm_tag`
  - [x] Update tag in `crm_tag`
  - [x] Activity logging on insert/update
  - [x] Permission checks for add and edit

---
## CRM Activity Type Master
  - [x] Activity Type master page implemented
  - [x] List all activity types (name, default summary, planned in, type)
  - [x] Add new activity type button with permission check
  - [x] Edit activity type action with permission check
  - [x] Delete activity type with confirmation popup and permission check

---
## CRM Activity Type Add/Edit
  - [x] Add/Edit Activity Type page implemented
  - [x] Form fields: name, default summary, planned in, type
  - [x] Edit mode loads existing record
  - [x] Duplicate name validation (excluding current id)
  - [x] Insert into `activity_type` with added_by and date
  - [x] Update `activity_type` with updated_by and updated_date
  - [x] Success/error alerts and redirect to activity type list
  - [x] Permission checks for add and edit

---

