<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>CRM Module README</title>
  <style>
    :root{
      --bg:#0b1220;
      --card:#0f1a2d;
      --text:#e6edf7;
      --muted:#a9b4c7;
      --border:rgba(255,255,255,.10);
      --accent:#4aa3ff;
      --ok:#22c55e;
      --code:#0a0f1a;
    }
    body{
      margin:0;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background: linear-gradient(180deg, var(--bg), #070b14);
      color: var(--text);
      line-height:1.55;
      padding: 24px;
    }
    .wrap{max-width: 980px; margin: 0 auto;}
    .card{
      background: rgba(255,255,255,.03);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 22px;
      box-shadow: 0 12px 30px rgba(0,0,0,.35);
      backdrop-filter: blur(6px);
    }
    h1{margin:0 0 8px; font-size: 28px;}
    .sub{color:var(--muted); margin:0 0 18px;}
    h2{margin:28px 0 10px; font-size: 20px; color:#dbe7ff;}
    h3{margin:18px 0 10px; font-size: 16px; color:#dbe7ff;}
    hr{border:0; border-top:1px solid var(--border); margin: 18px 0;}
    ul{margin: 10px 0 0 20px;}
    li{margin: 6px 0;}
    .checklist{list-style:none; padding-left:0; margin-left:0;}
    .checklist li{
      padding-left: 28px;
      position: relative;
      margin: 8px 0;
      color: var(--text);
    }
    .checklist li::before{
      content:"✓";
      position:absolute;
      left:0;
      top:0;
      width: 20px;
      height: 20px;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      border-radius: 6px;
      background: rgba(34,197,94,.18);
      color: var(--ok);
      font-weight: 700;
    }
    .pill{
      display:inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      border: 1px solid var(--border);
      color: var(--muted);
      font-size: 12px;
      margin-left: 8px;
    }
    code, pre{
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
      font-size: 13px;
    }
    pre{
      background: var(--code);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 14px;
      overflow:auto;
      margin: 12px 0 0;
    }
    .note{
      border-left: 4px solid var(--accent);
      background: rgba(74,163,255,.08);
      padding: 12px 14px;
      border-radius: 12px;
      margin-top: 10px;
      color: var(--muted);
    }
    .small{color:var(--muted); font-size: 13px;}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>CRM Module README</h1>
      <p class="sub">
        This document summarizes the CRM module pages, permissions, masters, integrations,
        and key behaviors used in the CRM section of the application.
      </p>

      <h2>Module Completion Status <span class="pill">Completed</span></h2>
      <ul class="checklist">
        <li>CRM Module – Completed</li>
      </ul>

      <hr />

      <h2>Authentication and Access Control</h2>
      <ul class="checklist">
        <li>Secure login using password hashing and verification</li>
        <li>Session-based authentication</li>
        <li>Role-based access control</li>
        <li>Page-level permission system using <code>user_access</code></li>
        <li>Automatic redirect based on access priority (crm_dashboard)</li>
      </ul>

      <h2>User and Clinic Management</h2>
      <ul class="checklist">
        <li>User login linked with clinic</li>
        <li>Multi-clinic support</li>
        <li>Proper session initialization</li>
        <li>Dynamic clinic name handling</li>
      </ul>

      <h2>CRM Core Features</h2>
      <ul class="checklist">
        <li>CRM dashboard</li>
        <li>Leads management</li>
        <li>Assigned leads view</li>
        <li>Team-based access control</li>
        <li>Activity logging for login success and failure</li>
        <li>Error handling with flash messages</li>
      </ul>

      <h2>UI and UX</h2>
      <ul class="checklist">
        <li>Glass-style login interface</li>
        <li>Animated background</li>
        <li>Password visibility toggle</li>
        <li>Login loading state</li>
        <li>Alert-based success and error messages</li>
        <li>Fully responsive layout</li>
      </ul>

      <h2>Security Measures</h2>
      <ul class="checklist">
        <li>Prepared SQL statements</li>
        <li>Password hashing</li>
        <li>Session validation</li>
        <li>Debug mode disabled in production</li>
      </ul>

      <h2>Technologies Used</h2>
      <ul>
        <li>PHP</li>
        <li>MySQL</li>
        <li>HTML5</li>
        <li>CSS3</li>
        <li>JavaScript</li>
        <li>SweetAlert2</li>
        <li>Particles.js</li>
        <li>Font Awesome</li>
      </ul>

      <hr />

      <h2>1) Module Overview</h2>
      <p>The CRM module provides:</p>
      <ul>
        <li>Lead capture (manual + integrations)</li>
        <li>Source / Platform management</li>
        <li>Stage &amp; Tag management</li>
        <li>User &amp; Team management</li>
        <li>User access control (page-level permissions)</li>
        <li>Activity Type configuration</li>
        <li>Reports (dashboard + conversion + performance)</li>
        <li>Integrations: Facebook Lead Ads webhook + Justdial</li>
      </ul>

      <h2>2) CRM Pages &amp; Routes</h2>

      <h3>Dashboard</h3>
      <ul>
        <li><code>crm_dashboard</code></li>
      </ul>

      <h3>Master</h3>
      <ul>
        <li><code>crm_platform_master</code> (Platform Master)</li>
        <li><code>crm_source_master</code> (Source Master + webhook endpoint)</li>
        <li><code>crm_facebook_forms</code> (Facebook Forms)</li>
        <li><code>crm_stage_master</code> (Stage Master)</li>
        <li><code>crm_tag_master</code> (Tag Master)</li>
        <li><code>crm_team_master</code> (Team Master)</li>
        <li><code>crm_user_master</code> (CRM Users)</li>
        <li><code>crm_user_access_master</code> (User Access Master / permissions)</li>
        <li><code>crm_activity_type</code> (Activity Type)</li>
        <li><code>crm_mail_parser_setup</code> (Mail Parser Setup)</li>
        <li><code>crm_mail_parser_leads</code> (Mail Parser Leads)</li>
        <li><code>crm_justdial_integration</code> (Justdial Integration)</li>
      </ul>

      <h3>Transactions</h3>
      <ul>
        <li><code>crm_leads</code></li>
        <li><code>crm_lead_activity</code></li>
        <li><code>crm_deals</code></li>
      </ul>

      <h3>Reports</h3>
      <ul>
        <li><code>crm_dashboard_report</code></li>
        <li><code>crm_lead_summary_report</code></li>
        <li><code>crm_conversion_report</code></li>
        <li><code>crm_source_performance_report</code></li>
      </ul>

      <hr />

      <h2>3) Permission System</h2>
      <p>
        CRM uses a <strong>page-based permission model</strong> stored in <code>user_access</code>.
      </p>

      <h3>Table: <code>user_access</code></h3>
      <p class="small">Each record maps:</p>
      <ul>
        <li><code>user_id</code></li>
        <li><code>page_name</code></li>
        <li><code>can_view</code>, <code>can_add</code>, <code>can_edit</code>, <code>can_delete</code></li>
      </ul>

      <h3>Access Logic</h3>
      <ul>
        <li>
          Header loads allowed pages:
          <ul>
            <li>Any page where <code>(can_view OR can_add OR can_edit OR can_delete) = 1</code></li>
          </ul>
        </li>
        <li>
          <code>hasAccess($key)</code>:
          <ul>
            <li>If <code>$key</code> is a module (e.g., <code>CRM</code>), it checks whether the user has access to at least one page inside that module.</li>
            <li>If <code>$key</code> is a page name, it checks direct match in allowed pages.</li>
          </ul>
        </li>
      </ul>

      <h3>UI Checks</h3>
      <ul>
        <li>Pages also use: <code>checkPageAccess($conn, '&lt;page&gt;', '&lt;action&gt;')</code></li>
        <li>Buttons/Actions use: <code>canPerformAction($conn, '&lt;page&gt;', '&lt;action&gt;')</code></li>
      </ul>

      <hr />

      <h2>4) CRM Master Features</h2>

      <h3>4.1 Platform Master (<code>crm_platform_master</code>)</h3>
      <ul><li>CRUD for platforms (example: Facebook, Justdial, Website, etc.)</li></ul>

      <h3>4.2 Source Master (<code>crm_source_master</code>)</h3>
      <ul>
        <li>CRUD for lead sources</li>
        <li>Fields typically include: <code>source_name</code>, <code>platform</code>, <code>form_id</code>, <code>api_key</code>, <code>endpoint_url</code>, <code>status</code></li>
        <li>For Facebook platform:
          <ul>
            <li>Auto-generates endpoint URL</li>
            <li>Can auto-create the webhook PHP file in <code>/opd/API/</code> if it does not exist</li>
            <li>Webhook fetch uses Facebook Graph API and imports into <code>crm_leads</code> (duplicate-safe using <code>INSERT IGNORE</code>)</li>
          </ul>
        </li>
      </ul>

      <div class="note">
        Example endpoint format: <br />
        <code>https://rhythm.abhitechbot.in/opd/API/ramkrishanivfc_&lt;FORM_ID&gt;_facebook_webhook.php</code>
      </div>

      <h3>4.3 Stage Master (<code>crm_stage_master</code>)</h3>
      <ul>
        <li>CRUD for stages</li>
        <li>Uses <code>sequence</code> ordering</li>
      </ul>

      <h3>4.4 Tag Master (<code>crm_tag_master</code>)</h3>
      <ul>
        <li>CRUD for tags</li>
        <li>Clinic-wise filtering supported in listing</li>
      </ul>

      <h3>4.5 Team Master (<code>crm_team_master</code>)</h3>
      <ul>
        <li>Team creation &amp; management (used for assignment / grouping)</li>
      </ul>

      <h3>4.6 User Master (<code>crm_user_master</code>)</h3>
      <ul>
        <li>CRM user list and management</li>
        <li>Supports multi-team mapping using JSON array in user record (<code>team_name</code>)</li>
        <li>List query resolves team names with <code>JSON_SEARCH()</code> and <code>GROUP_CONCAT()</code></li>
      </ul>

      <h3>4.7 Activity Type (<code>crm_activity_type</code>)</h3>
      <ul>
        <li>CRUD for activity types</li>
        <li>Fields: <code>name</code>, <code>default_summary</code>, <code>planned_in</code>, <code>type</code></li>
        <li>Includes duplicate name validation</li>
      </ul>

      <hr />

      <h2>5) Integrations</h2>

      <h3>5.1 Facebook Lead Ads</h3>
      <ul>
        <li>Managed via Source Master (Facebook platform)</li>
        <li>Stores Form ID + API key</li>
        <li>Creates a webhook fetch script in <code>/opd/API/</code></li>
        <li>Webhook fetch behavior:
          <ul>
            <li>Reads last fetch time from <code>fb_lead_sync</code></li>
            <li>Calls Graph API to fetch new leads since last fetch</li>
            <li>Inserts into <code>crm_leads</code> (duplicate-safe)</li>
            <li>Updates <code>fb_lead_sync.last_fetched</code></li>
          </ul>
        </li>
      </ul>

      <h3>5.2 Justdial Integration (<code>crm_justdial_integration</code>)</h3>
      <ul>
        <li>Stores Justdial configuration per clinic</li>
        <li>Config sections (UI tabs):
          <ul>
            <li>Company Info</li>
            <li>Justdial API</li>
            <li>Lead Fetch settings</li>
            <li>Auto Assignment</li>
            <li>Notification toggles</li>
            <li>Duplicate Control</li>
          </ul>
        </li>
      </ul>

      <hr />

      <h2>7) Sidebar CRM Menu Visibility</h2>
      <p>CRM menu appears if user has access to at least one of these CRM pages:</p>
      <ul>
        <li><code>crm_dashboard</code>, <code>crm_platform_master</code>, <code>crm_source_master</code>, <code>crm_stage_master</code></li>
        <li><code>crm_tag_master</code>, <code>crm_user_master</code>, <code>crm_user_access_master</code></li>
        <li><code>crm_team_master</code>, <code>crm_mail_parser_setup</code>, <code>crm_mail_parser_leads</code></li>
        <li><code>crm_justdial_integration</code>, <code>crm_activity_type</code></li>
        <li><code>crm_leads</code>, <code>crm_lead_activity</code>, <code>crm_deals</code></li>
        <li><code>crm_dashboard_report</code>, <code>crm_lead_summary_report</code></li>
        <li><code>crm_conversion_report</code>, <code>crm_source_performance_report</code></li>
      </ul>

      <hr />

      <h2>8) Notes / Conventions</h2>
      <ul>
        <li>All CRM pages should call: <code>checkPageAccess($conn, '&lt;page&gt;', '&lt;action&gt;')</code></li>
        <li>Buttons should be wrapped by: <code>canPerformAction($conn, '&lt;page&gt;', '&lt;action&gt;')</code></li>
        <li>Clinic isolation: Prefer filtering all CRM master data by <code>clinic_id</code> where applicable.</li>
        <li>Naming: Use consistent <code>page_name</code> keys as stored in <code>user_access.page_name</code>.</li>
      </ul>

      <hr />

      <h2>CRM Dashboard</h2>
      <ul class="checklist">
        <li>Dashboard page implemented</li>
        <li>Stage Kanban view (drag and drop stage update)</li>
        <li>Source Kanban view</li>
        <li>List view with search and stage filter</li>
        <li>Calendar view (reminder/imported date events, drag to reschedule)</li>
        <li>Activity scheduling modal (prefill last activity via API)</li>
        <li>Lead assignment update on activity save</li>
        <li>Rating update (star click handler)</li>
        <li>Source filter dropdown (client-side filtering)</li>
        <li>Role-based restrictions (centre sees own leads, admin sees clinic leads)</li>
      </ul>

      <h2>CRM User Master</h2>
      <ul class="checklist">
        <li>CRM User Master page implemented</li>
        <li>User listing with DataTable</li>
        <li>Team name mapping using JSON team ids and crm_team join</li>
        <li>Role display</li>
        <li>Add user button with permission check</li>
        <li>Edit user action with permission check</li>
        <li>Delete user with confirmation popup and permission check</li>
        <li>Delete query restricted by clinic_id</li>
      </ul>

      <h2>CRM User Access Master</h2>
      <ul class="checklist">
        <li>User Access Master page implemented</li>
        <li>User selection with searchable datalist and auto-submit</li>
        <li>Loads existing access rights for selected user</li>
        <li>Saves permissions (view/add/edit/delete) per page to <code>user_access</code></li>
        <li>Global Select All checkbox</li>
        <li>Module-level Select All</li>
        <li>Category-level Select All</li>
        <li>Auto-sync module/category checkbox state based on child permissions</li>
        <li>Search filter for modules</li>
        <li>Role-based user listing (superadmin sees all users; others filtered by clinic)</li>
      </ul>

      <h2>CRM Platform Master</h2>
      <ul class="checklist">
        <li>Platform Master page implemented</li>
        <li>Platform listing table</li>
        <li>Add new platform button with permission check</li>
        <li>Edit platform action with permission check</li>
        <li>Delete platform with confirmation popup and permission check</li>
        <li>Delete query restricted by clinic_id</li>
      </ul>

      <h2>CRM Platform Add/Edit</h2>
      <ul class="checklist">
        <li>Add/Edit Platform page implemented</li>
        <li>Add platform form</li>
        <li>Edit platform form with prefilled values</li>
        <li>Insert platform into <code>crm_platform</code></li>
        <li>Update platform (edit mode)</li>
        <li>Activity logging on insert/update</li>
        <li>Permission checks for add and edit</li>
      </ul>

      <h2>CRM Source Master</h2>
      <ul class="checklist">
        <li>Source Master page implemented</li>
        <li>Source listing with platform and status</li>
        <li>Add new source button with permission check</li>
        <li>Edit source action with permission check</li>
        <li>Delete source with permission check and clinic restriction</li>
        <li>Status badges (active/inactive)</li>
      </ul>

      <h2>CRM Source Add/Edit</h2>
      <ul class="checklist">
        <li>Add/Edit CRM Source page implemented</li>
        <li>Add source form (source name, platform, api key, status)</li>
        <li>Edit mode loads existing source by id and clinic_id</li>
        <li>Auto endpoint URL generation for Facebook form id</li>
        <li>Endpoint URL copy button</li>
        <li>Insert into <code>crm_source_master</code></li>
        <li>Update <code>crm_source_master</code></li>
        <li>Auto-create Facebook webhook PHP file when platform=facebook</li>
      </ul>

      <h2>CRM Justdial Integration</h2>
      <ul class="checklist">
        <li>Justdial Integration master page implemented</li>
        <li>Integration listing filtered by clinic</li>
        <li>Add new integration button with permission check</li>
        <li>Edit integration action with permission check</li>
        <li>Delete integration with permission check and clinic restriction</li>
        <li>Status badges (active/inactive)</li>
      </ul>

      <h2>CRM Justdial Integration Add/Edit</h2>
      <ul class="checklist">
        <li>Add/Edit Justdial integration page implemented</li>
        <li>Edit mode loads integration by id and clinic_id</li>
        <li>Insert integration settings into <code>crm_justdial_integration</code></li>
        <li>Update integration settings with clinic restriction</li>
        <li>Tab-based UI sections (Company Info, API, Lead Fetch, Auto Assignment, Notification, Duplicate Control)</li>
        <li>SweetAlert success message and redirect to listing page</li>
      </ul>

      <h2>CRM Stage Master</h2>
      <ul class="checklist">
        <li>Stage Master page implemented</li>
        <li>Stage listing ordered by sequence</li>
        <li>Add stage button with permission check</li>
        <li>Edit stage action with permission check</li>
        <li>Delete stage with confirmation and permission check</li>
        <li>Dropdown action menu (edit/delete)</li>
      </ul>

      <h2>CRM Stage Add/Edit</h2>
      <ul class="checklist">
        <li>Add/Edit CRM Stage page implemented</li>
        <li>Add stage form (name, sequence)</li>
        <li>Edit stage form with prefilled values</li>
        <li>Insert stage into <code>crm_stage</code></li>
        <li>Update stage in <code>crm_stage</code></li>
        <li>Success alert and redirect to stage master</li>
        <li>Permission checks for add and edit</li>
      </ul>

      <h2>CRM Tag Master</h2>
      <ul class="checklist">
        <li>Tag Master page implemented</li>
        <li>Tag listing filtered by clinic</li>
        <li>Add new tag button with permission check</li>
        <li>Edit tag action with permission check</li>
        <li>Delete tag with confirmation popup and permission check</li>
        <li>Delete query restricted by clinic_id</li>
      </ul>

      <h2>CRM Tag Add/Edit</h2>
      <ul class="checklist">
        <li>Add/Edit Tag page implemented</li>
        <li>Add tag form</li>
        <li>Edit tag form with prefilled values</li>
        <li>Insert tag into <code>crm_tag</code></li>
        <li>Update tag in <code>crm_tag</code></li>
        <li>Activity logging on insert/update</li>
        <li>Permission checks for add and edit</li>
      </ul>

      <h2>CRM Activity Type Master</h2>
      <ul class="checklist">
        <li>Activity Type master page implemented</li>
        <li>List all activity types (name, default summary, planned in, type)</li>
        <li>Add new activity type button with permission check</li>
        <li>Edit activity type action with permission check</li>
        <li>Delete activity type with confirmation popup and permission check</li>
      </ul>

      <h2>CRM Activity Type Add/Edit</h2>
      <ul class="checklist">
        <li>Add/Edit Activity Type page implemented</li>
        <li>Form fields: name, default summary, planned in, type</li>
        <li>Edit mode loads existing record</li>
        <li>Duplicate name validation (excluding current id)</li>
        <li>Insert into <code>activity_type</code> with added_by and date</li>
        <li>Update <code>activity_type</code> with updated_by and updated_date</li>
        <li>Success/error alerts and redirect to activity type list</li>
        <li>Permission checks for add and edit</li>
      </ul>

      <hr />

      <h2>Code Snippet</h2>
      <pre><code>&lt;?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

include('header.php');
?&gt;

&lt;!-- ================= HTML ================= --&gt;
&lt;div class="content-wrapper"&gt;
    &lt;div class="container-full"&gt;
        &lt;div class="content-header d-flex justify-content-between align-items-center"&gt;
             &lt;a href="#" onclick="history.back()"&gt;
                &lt;i class="fa fa-arrow-left"&gt;&lt;/i&gt; Back
            &lt;/a&gt;
        &lt;/div&gt;
        &lt;section class="content"&gt;
            &lt;div class="box"&gt;
                &lt;div class="card-body"&gt;
                    
                &lt;/div&gt;
            &lt;/div&gt;
        &lt;/section&gt;
    &lt;/div&gt;
&lt;/div&gt;

&lt;?php include('footer.php'); ?&gt;</code></pre>

    </div>
  </div>
</body>
</html>
