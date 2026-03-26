erDiagram

  ACTIVITY_TYPE {
    INT id PK
    VARCHAR name
    VARCHAR default_summary
    VARCHAR planned_in
    VARCHAR type
    VARCHAR added_by
    DATETIME date
    VARCHAR updated_by
    DATETIME updated_date
  }

  CRM_ACTIVITY_LOG {
    INT id PK
    INT lead_id
    VARCHAR user_name
    VARCHAR activity_type
    VARCHAR due_date
    VARCHAR old_stage
    VARCHAR new_stage
    TEXT message
    DATETIME created_at
  }

  CRM_DEAL {
    INT id PK
    INT lead_id FK
    DECIMAL deal_value
    VARCHAR stage
    TIMESTAMP created_at
  }

  CRM_FACEBOOK_FORMS {
    INT id PK
    INT clinic_id
    VARCHAR lead_name
    VARCHAR facebook_page_id
    VARCHAR facebook_form_id
    VARCHAR campaign
    VARCHAR fetch_leads_after
    VARCHAR medium
    VARCHAR source_name
    JSON salesperson
    TINYINT status
    VARCHAR corn_jobs_url
    VARCHAR created_by
    DATETIME created_at
    DATETIME updated_at
  }

  CRM_FACEBOOK_FORM_FIELDS {
    INT id PK
    INT form_master_id FK
    VARCHAR form_field_name
    VARCHAR facebook_field
    VARCHAR crm_field
    DATETIME created_at
  }

  CRM_JUSTDIAL_INTEGRATION {
    INT id PK
    INT clinic_id
    VARCHAR company_name
    VARCHAR logo
    VARCHAR address
    VARCHAR jd_client_id
    VARCHAR jd_api_key
    VARCHAR jd_category_id
    VARCHAR fetch_type
    INT fetch_interval
    VARCHAR phone
    VARCHAR mobile
    VARCHAR email
    VARCHAR website
    VARCHAR distance_filter
    VARCHAR time_filter
    INT assign_to
    VARCHAR priority
    TINYINT notify_sms
    TINYINT notify_whatsapp
    TINYINT notify_email
    VARCHAR duplicate_check
    VARCHAR tax_id
    VARCHAR company_id
    VARCHAR currency
    VARCHAR backend_tab_favicon
    CHAR login_background_image
    VARCHAR color
    VARCHAR menubar_logo_icon
    VARCHAR menubar_logo
    VARCHAR is_GPS_feature
    INT status
  }

  CRM_LEADS {
    INT id PK
    INT source_id
    VARCHAR form_id
    INT clinic_id
    INT user_id
    VARCHAR message_id
    VARCHAR full_name
    VARCHAR email
    VARCHAR subject
    VARCHAR phone
    VARCHAR city
    TEXT message
    VARCHAR imported_at
    VARCHAR status
    VARCHAR branch
    INT rating
    DATE reminder_date
    VARCHAR expected_revenue
    VARCHAR probability
    VARCHAR customer
    VARCHAR contact_person
    VARCHAR mobile
    TEXT salesperson
    DATE closing_date
    VARCHAR project
    VARCHAR branch_pin
    VARCHAR parent_id
    TEXT tag
    VARCHAR received_at
    VARCHAR facebook_form_id
    JSON lead_data
  }

  CRM_LEAD_ACTIVITY {
    INT id PK
    INT lead_id FK
    VARCHAR activity_type
    TEXT notes
    TIMESTAMP date_done
    INT user_id FK
  }

  CRM_LEAD_SOCIAL {
    INT id PK
    VARCHAR name
    VARCHAR full_name
    VARCHAR email
    VARCHAR phone
    TEXT message_body
    INT source_id FK
    INT assigned_to FK
    INT stage_id FK
    TIMESTAMP imported_at
    TIMESTAMP created_at
  }

  CRM_MAIL_PARSER_LEADS {
    INT id PK
    VARCHAR source_id
    VARCHAR clinic_id
    VARCHAR message_id
    VARCHAR full_name
    VARCHAR email
    VARCHAR phone
    TEXT message
    DATETIME imported_at
    VARCHAR status
    VARCHAR branch
    VARCHAR rating
    DATE reminder_date
    DECIMAL expected_revenue
    INT probability
    VARCHAR customer
    VARCHAR contact_person
    VARCHAR mobile
    VARCHAR salesperson
    DATE closing_date
    VARCHAR project
    VARCHAR branch_pin
    INT parent_id
    VARCHAR tag
    VARCHAR received_at
  }

  CRM_MAIL_PARSER_SETUP {
    INT id PK
    VARCHAR username
    VARCHAR password
    VARCHAR sender_mail
    INT status
    VARCHAR clinic_id
    VARCHAR added_by
    VARCHAR added_date
    VARCHAR updated_by
    VARCHAR update_date
  }

  CRM_NOTES {
    INT id PK
    INT lead_id
    VARCHAR subject
    TEXT message
    VARCHAR template_name
    TIMESTAMP created_at
    VARCHAR added_at
    VARCHAR added_by
    VARCHAR update_by
    VARCHAR update_at
    INT clinic_id
    VARCHAR attachment
  }

  CRM_PLATFORM {
    INT id PK
    VARCHAR platform
    VARCHAR clinic_id
    VARCHAR added_by
    VARCHAR added_date
    VARCHAR update_by
    VARCHAR updated_date
  }

  CRM_SCHEDULE_ACTIVITIES {
    INT id PK
    VARCHAR activity_type
    VARCHAR due_date
    VARCHAR summary
    INT assigned_to
    TEXT note
    INT mark_as_done
    INT done_schedule_next
    INT lead_id
    VARCHAR added_by
    VARCHAR added_at
    VARCHAR update_by
    VARCHAR update_at
    INT clinic_id
    INT source_id
  }

  CRM_SOURCE_MASTER {
    INT id PK
    INT clinic_id
    VARCHAR source_name
    VARCHAR platform
    VARCHAR page_label
    VARCHAR form_id
    TEXT api_key
    TEXT endpoint_url
    TINYINT status
    VARCHAR created_at
    VARCHAR updated_at
  }

  CRM_STAGE {
    INT id PK
    VARCHAR name
    INT sequence
  }

  CRM_TAG {
    INT id PK
    VARCHAR tag
    INT clinic_id
    VARCHAR added_by
    VARCHAR added_date
    VARCHAR update_by
    VARCHAR updated_date
  }

  CRM_TEAM {
    INT id PK
    VARCHAR name
    VARCHAR username
    VARCHAR role
    INT user_id
    INT clinic_id
    VARCHAR added_by
    VARCHAR date
    VARCHAR updated_by
    VARCHAR update_date
  }

  FACEBOOK_FORM_MAPPINGS {
    INT id PK
    INT form_id FK
    VARCHAR field_label
    VARCHAR facebook_field
    VARCHAR crm_field
  }

  FACEBOOK_LEADS_FORM {
    INT id PK
    VARCHAR form_name
    INT clinic_id
    VARCHAR facebook_page_id
    VARCHAR form_id
    DATETIME fetch_leads_after
    VARCHAR campaign
    VARCHAR medium
    VARCHAR source
    VARCHAR full_name
    VARCHAR phone_number
    VARCHAR email
    VARCHAR city
    VARCHAR lead_source
    VARCHAR created_at
    VARCHAR added_by
    VARCHAR updated_at
    VARCHAR updated_by
  }

  FB_LEAD_SYNC {
    INT id PK
    DATETIME last_fetched
  }

  RES_USERS {
    INT id PK
    VARCHAR name
    VARCHAR team_name
    VARCHAR username
    VARCHAR password
    VARCHAR email
    VARCHAR phone
    VARCHAR role
    INT clinic_id
    DATETIME created_at
    VARCHAR updated_at
  }

  SOCIAL_MEDIA_SOURCE {
    INT id PK
    VARCHAR name
    VARCHAR platform
    TEXT api_key
    TEXT endpoint_url
    TINYINT active
    TIMESTAMP created_at
  }

  %% Relationships from your FK constraints
  CRM_FACEBOOK_FORMS ||--o{ CRM_FACEBOOK_FORM_FIELDS : "id -> form_master_id"
  FACEBOOK_LEADS_FORM  ||--o{ FACEBOOK_FORM_MAPPINGS : "id -> form_id"

  RES_USERS ||--o{ CRM_LEAD_ACTIVITY : "id -> user_id"
  CRM_LEAD_SOCIAL ||--o{ CRM_LEAD_ACTIVITY : "id -> lead_id"

  RES_USERS ||--o{ CRM_LEAD_SOCIAL : "id -> assigned_to"
  SOCIAL_MEDIA_SOURCE ||--o{ CRM_LEAD_SOCIAL : "id -> source_id"
  CRM_STAGE ||--o{ CRM_LEAD_SOCIAL : "id -> stage_id"

  CRM_LEAD_SOCIAL ||--o{ CRM_DEAL : "id -> lead_id"
