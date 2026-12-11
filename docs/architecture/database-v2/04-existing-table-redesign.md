# Existing table redesign catalog

Version 2.0 · Proposed target · Read with [type/profile rules](03-service-boundaries-and-standards.md) and [new tables](05-new-table-catalog.md).

This catalog maps all 126 current logical tables and all discovered field names. It is an additive, versioned specification: the full target for a retained table is its mapped existing fields with source types/defaults/nullability from document 01, the shared profile below, and the explicit additions/overrides. A field moved elsewhere is removed from the authoritative source owner but may remain there as a read projection. No source field is implicitly discarded.

The static field inventory expands timestamp/morph shorthand. Dynamic reward additions are explicitly included. Package roles retain conditional team behavior as source evidence, while target scope is non-null and explicit. Future DDL must resolve all remaining business-policy choices and engine-specific constraints; this is not generated executable SQL.

Universal target override: IDs and true relationship IDs become ID/REF; money → MONEY, quantities → QTY, calculation unit prices → PRICE, percentages → RATE, event timestamps → INSTANT under document 03. Local work-date/time stays local with timezone. Before changing a free numeric field, classify its semantics; GPS accuracy and speed may remain floating point. Framework cache/job/session types remain framework-compatible. No amount is changed by renaming or widening its type.

Default profiles: E for mutable masters/aggregates, C for owned detail rows, H for completed history, G for global geography. Retain source timestamps as provenance even when a target profile differs. Catalog units may be global G or tenant E as explicitly configured. Every business row carries tenant scope except genuine global reference data; tenant scope does not become a cross-service FK.

| Service owner | Current tables |
|---|---|
| Identity | `users`, `customer_accounts`, `permissions`, `roles`, `role_has_permissions`, `model_has_roles`, `model_has_permissions`, `password_reset_tokens`, `sessions`, `personal_access_tokens`, `login_histories`, `user_two_factor_settings`, `two_factor_login_challenges`, `two_factor_email_codes`, `two_factor_security_events`, `security_mail_settings` |
| Organization | `teams`, `offices`, `organization_events` |
| HR | `departments`, `designations`, `employment_types`, `attendances`, `leaves`, `holidays`, `leave_balances`, `attendance_corrections`, `employee_rosters`, `roster_events` |
| Customer/CRM | `parties`, `party_addresses`, `crops`, `irrigation_types`, `land_units`, `lead_sources` |
| Catalog | `products`, `categories`, `brands`, `units_of_measure`, `product_attributes`, `product_attribute_values`, `product_attribute_mapping` |
| Tax Reference | `tax_rates`, `hsn_codes` |
| Pricing & Promotions | `coupons`, `offers`, `referral_programs`, `referral_program_milestones`, `referral_rewards`, `promotion_locks` |
| Inventory | `warehouses`, `stocks`, `stock_batches`, `stock_movements`, `stock_reservations`, `stock_transfers`, `stock_transfer_items`, `inventory_adjustments`, `inventory_adjustment_items`, `user_warehouse` |
| Procurement | `suppliers`, `purchase_orders`, `purchase_order_items`, `goods_receipts`, `goods_receipt_items` |
| Orders & Checkout | `orders`, `order_items`, `order_status_logs`, `order_verification_logs`, `storefront_checkouts`, `cancel_reasons` |
| Finance | `invoices`, `payments`, `refunds`, `credit_notes`, `wallet_transactions`, `purchase_order_payments` |
| Fulfillment & Shipping | `shipments`, `shipment_tracking_events`, `services`, `village_service_mappings`, `service_provider_users`, `india_post_barcode_ranges`, `india_post_awb_trackings`, `delivery_failure_reasons`, `reschedule_reasons` |
| Returns | `order_returns`, `order_return_items`, `return_reasons` |
| Support & Engagement | `order_complaints`, `order_complaint_status_logs`, `order_complaint_replies`, `call_logs`, `call_log_metas`, `call_tags`, `call_tag_form_fields` |
| Messaging & Notifications | `chat_conversations`, `chat_members`, `chat_messages`, `chat_message_reads`, `chat_message_deliveries`, `chat_presence`, `chat_notifications`, `chat_audit_logs`, `notifications` |
| Field Operations | `employee_trips`, `employee_trip_logs`, `employee_trip_photos`, `employee_trip_options`, `employee_trip_visits`, `employee_trip_reviews`, `employee_trip_map_settings` |
| Audit | `audits`, `activity_log`, `user_read_activities` |
| Files | `system_files` |
| Configuration | `system_settings` |
| Geography | `villages` |
| Reporting | `targets`, `target_achievements` |
| Per-owner infrastructure | `business_sequences`, `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks` |

## Identity

### users → principals

[Current declarations](01-current-schema-inventory.md#users). **Profile:** E. **Target changes:** principals: principal_type STR(20), status STR(30), locale STR(20)?, timezone STR(64)?, disabled_at INSTANT?, auth_version bigint default 1. employees: principal_id REF UQ, legal_entity_id REF, office_id REF?, employment_status STR(30). employee_private_profiles: employee_id ID FK UQ, encryption_key_version STR(100). employee_emergency_contacts: employee_id ID FK, relationship STR(50)?, priority INT default 1. employee_addresses: employee_id ID FK, country_code STR(2).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.principals.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Identity.principals.name` | Retain; explicit overrides and profile apply |
| `first_name` | `Identity.principals.first_name` | Retain; explicit overrides and profile apply |
| `middle_name` | `Identity.principals.middle_name` | Retain; explicit overrides and profile apply |
| `last_name` | `Identity.principals.last_name` | Retain; explicit overrides and profile apply |
| `email` | `Identity.principals.email` | Retain; explicit overrides and profile apply |
| `employee_id` | `HR.employees.employee_number` | Move; preserve source employee number text, distinct from target employee primary key |
| `photo` | `Identity.principals.photo` | Retain; explicit overrides and profile apply |
| `joining_date` | `HR.employees.joining_date` | Move; manager/department/designation/employment references are local HR IDs; office is remote |
| `phone` | `Identity.principals.phone` | Retain; explicit overrides and profile apply |
| `department_id` | `HR.employees.department_id` | Move; manager/department/designation/employment references are local HR IDs; office is remote |
| `manager_id` | `HR.employees.manager_id` | Move; manager/department/designation/employment references are local HR IDs; office is remote |
| `employment_type` | `HR.employees.employment_type` | Move; manager/department/designation/employment references are local HR IDs; office is remote |
| `date_of_birth` | `HR.employee_private_profiles.date_of_birth` | Move; restricted access and encryption policy |
| `gender` | `HR.employee_private_profiles.gender` | Move; restricted access and encryption policy |
| `blood_group` | `HR.employee_private_profiles.blood_group` | Move; restricted access and encryption policy |
| `designation` | `HR.employees.designation` | Move; manager/department/designation/employment references are local HR IDs; office is remote |
| `designation_id` | `HR.employees.designation_id` | Move; manager/department/designation/employment references are local HR IDs; office is remote |
| `employment_type_id` | `HR.employees.employment_type_id` | Move; manager/department/designation/employment references are local HR IDs; office is remote |
| `address_line_1` | `HR.employee_addresses.address_line_1` | Move; preserve text plus geography reference |
| `address_line_2` | `HR.employee_addresses.address_line_2` | Move; preserve text plus geography reference |
| `village_id` | `HR.employee_addresses.village_id` | Move; preserve text plus geography reference |
| `village_name` | `HR.employee_addresses.village_name` | Move; preserve text plus geography reference |
| `post_office` | `HR.employee_addresses.post_office` | Move; preserve text plus geography reference |
| `taluka` | `HR.employee_addresses.taluka` | Move; preserve text plus geography reference |
| `district` | `HR.employee_addresses.district` | Move; preserve text plus geography reference |
| `city` | `HR.employee_addresses.city` | Move; preserve text plus geography reference |
| `state` | `HR.employee_addresses.state` | Move; preserve text plus geography reference |
| `pincode` | `HR.employee_addresses.pincode` | Move; preserve text plus geography reference |
| `emergency_contact_name` | `HR.employee_emergency_contacts.name` | Move; repeatable contact row |
| `emergency_contact_phone` | `HR.employee_emergency_contacts.phone` | Move; repeatable contact row |
| `email_verified_at` | `Identity.principals.email_verified_at` | Retain; explicit overrides and profile apply |
| `password` | `Identity.principals.password` | Retain; explicit overrides and profile apply |
| `is_active` | `Identity.principals.is_active` | Retain; explicit overrides and profile apply |
| `password_changed_at` | `Identity.principals.password_changed_at` | Retain; explicit overrides and profile apply |
| `suspended_until` | `Identity.principals.suspended_until` | Retain; explicit overrides and profile apply |
| `remember_token` | `Identity.principals.remember_token` | Retain; explicit overrides and profile apply |
| `created_at` | `Identity.principals.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Identity.principals.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Identity.principals.deleted_at` | Retain; explicit overrides and profile apply |
| `two_factor_required` | `Identity.principals.two_factor_required` | Retain; explicit overrides and profile apply |
| `office_id` | `HR.employees.office_id` | Move; manager/department/designation/employment references are local HR IDs; office is remote |
### customer_accounts → customer_accounts

[Current declarations](01-current-schema-inventory.md#customer_accounts). **Profile:** E. **Target changes:** principal_id ID FK UQ, customer_id REF UQ per tenant, identity_realm STR(30) default customer; ordering_enabled is a CRM policy projection, not an authentication authorization source.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.customer_accounts.id` | Remap ID through owner/source-table import map; retain old ID there |
| `customer_id` | `Identity.customer_accounts.customer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `email` | `Identity.customer_accounts.email` | Retain; explicit overrides and profile apply |
| `password` | `Identity.customer_accounts.password` | Retain; explicit overrides and profile apply |
| `email_verified_at` | `Identity.customer_accounts.email_verified_at` | Retain; explicit overrides and profile apply |
| `login_enabled` | `Identity.customer_accounts.login_enabled` | Retain; explicit overrides and profile apply |
| `ordering_enabled` | `CRM.customer_ordering_policies.ordering_enabled` | Move policy; Identity keeps versioned projection |
| `remember_token` | `Identity.customer_accounts.remember_token` | Retain; explicit overrides and profile apply |
| `created_at` | `Identity.customer_accounts.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Identity.customer_accounts.updated_at` | Retain; explicit overrides and profile apply |
### permissions → permissions

[Current declarations](01-current-schema-inventory.md#permissions). **Profile:** E. **Target changes:** service_code STR(80), resource STR(80), action STR(60), risk_level STR(20); UQ(tenant_id, service_code, resource, action, guard_name).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.permissions.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Identity.permissions.name` | Retain; explicit overrides and profile apply |
| `guard_name` | `Identity.permissions.guard_name` | Retain; explicit overrides and profile apply |
| `created_at` | `Identity.permissions.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Identity.permissions.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Identity.permissions.deleted_at` | Retain; explicit overrides and profile apply |
### roles → roles

[Current declarations](01-current-schema-inventory.md#roles). **Profile:** E. **Target changes:** scope_key STR(100) non-null (global or explicit organization scope), is_system BOOL default false, description TEXT?; UQ(tenant_id, scope_key, name, guard_name).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.roles.id` | Remap ID through owner/source-table import map; retain old ID there |
| `team_id` | `Identity.roles.team_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `name` | `Identity.roles.name` | Retain; explicit overrides and profile apply |
| `guard_name` | `Identity.roles.guard_name` | Retain; explicit overrides and profile apply |
| `created_at` | `Identity.roles.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Identity.roles.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Identity.roles.deleted_at` | Retain; explicit overrides and profile apply |
### role_has_permissions → role_has_permissions

[Current declarations](01-current-schema-inventory.md#role_has_permissions). **Profile:** C. **Target changes:** tenant_id ID; composite tenant-safe local FKs to roles and permissions; UQ(tenant_id, role_id, permission_id).

| Source field | Target field | Disposition |
|---|---|---|
| `permission_id` | `Identity.role_has_permissions.permission_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `role_id` | `Identity.role_has_permissions.role_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
### model_has_roles → model_has_roles

[Current declarations](01-current-schema-inventory.md#model_has_roles). **Profile:** E. **Target changes:** principal_id ID FK, scope_type STR(30), scope_key STR(100), valid_from INSTANT, valid_to INSTANT?, granted_by REF?; UQ(tenant_id, principal_id, role_id, scope_key). Replace PHP class morph with principal identity; retain original morph in import evidence.

| Source field | Target field | Disposition |
|---|---|---|
| `role_id` | `Identity.model_has_roles.role_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `model_type` | `Identity.model_has_roles.model_type` | Retain; explicit overrides and profile apply |
| `model_id` | `Identity.model_has_roles.model_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `team_id` | `Identity.model_has_roles.team_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
### model_has_permissions → model_has_permissions

[Current declarations](01-current-schema-inventory.md#model_has_permissions). **Profile:** E. **Target changes:** principal_id ID FK, scope_type STR(30), scope_key STR(100), valid_from INSTANT, valid_to INSTANT?, granted_by REF?; UQ(tenant_id, principal_id, permission_id, scope_key).

| Source field | Target field | Disposition |
|---|---|---|
| `permission_id` | `Identity.model_has_permissions.permission_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `model_type` | `Identity.model_has_permissions.model_type` | Retain; explicit overrides and profile apply |
| `model_id` | `Identity.model_has_permissions.model_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `team_id` | `Identity.model_has_permissions.team_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
### password_reset_tokens → password_reset_tokens

[Current declarations](01-current-schema-inventory.md#password_reset_tokens). **Profile:** native framework/internal. **Target changes:** id ID PK, principal_id ID FK, token_hash STR(128), expires_at INSTANT, used_at INSTANT?; IX(expires_at). Keep source token only as a protected credential migration artifact; do not create a second usable token copy.

| Source field | Target field | Disposition |
|---|---|---|
| `email` | `Identity.password_reset_tokens.email` | Retain; explicit overrides and profile apply |
| `token` | `Identity.password_reset_tokens.token` | Retain; explicit overrides and profile apply |
| `created_at` | `Identity.password_reset_tokens.created_at` | Retain; explicit overrides and profile apply |
### sessions → sessions

[Current declarations](01-current-schema-inventory.md#sessions). **Profile:** native framework/internal. **Target changes:** principal_id ID FK, device_id ID?, auth_level STR(20), expires_at INSTANT, revoked_at INSTANT?, last_seen_at INSTANT; IX(principal_id, revoked_at, expires_at).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.sessions.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Identity.sessions.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `ip_address` | `Identity.sessions.ip_address` | Retain; explicit overrides and profile apply |
| `user_agent` | `Identity.sessions.user_agent` | Retain; explicit overrides and profile apply |
| `payload` | `Identity.sessions.payload` | Retain; explicit overrides and profile apply |
| `last_activity` | `Identity.sessions.last_activity` | Retain; explicit overrides and profile apply |
### personal_access_tokens → personal_access_tokens

[Current declarations](01-current-schema-inventory.md#personal_access_tokens). **Profile:** E. **Target changes:** principal_id ID FK, audience STR(100), revoked_at INSTANT?, credential_version bigint, token_prefix STR(20)?; use typed scope children if scopes must be queryable.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.personal_access_tokens.id` | Remap ID through owner/source-table import map; retain old ID there |
| `tokenable_type` | `Identity.personal_access_tokens.tokenable_type` | Retain; explicit overrides and profile apply |
| `tokenable_id` | `Identity.personal_access_tokens.tokenable_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `name` | `Identity.personal_access_tokens.name` | Retain; explicit overrides and profile apply |
| `token` | `Identity.personal_access_tokens.token` | Retain; explicit overrides and profile apply |
| `abilities` | `Identity.personal_access_tokens.abilities` | Retain; explicit overrides and profile apply |
| `last_used_at` | `Identity.personal_access_tokens.last_used_at` | Retain; explicit overrides and profile apply |
| `expires_at` | `Identity.personal_access_tokens.expires_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Identity.personal_access_tokens.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Identity.personal_access_tokens.updated_at` | Retain; explicit overrides and profile apply |
### login_histories → login_histories

[Current declarations](01-current-schema-inventory.md#login_histories). **Profile:** H. **Target changes:** principal_id ID?, realm STR(30), request_id ID?, risk_score INT?, failure_code STR(60)?; append-only H, index tenant/principal/attempted_at/id and expire by policy.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.login_histories.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Identity.login_histories.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `email_attempted` | `Identity.login_histories.email_attempted` | Retain; explicit overrides and profile apply |
| `ip_address` | `Identity.login_histories.ip_address` | Retain; explicit overrides and profile apply |
| `user_agent` | `Identity.login_histories.user_agent` | Retain; explicit overrides and profile apply |
| `device_type` | `Identity.login_histories.device_type` | Retain; explicit overrides and profile apply |
| `status` | `Identity.login_histories.status` | Retain; explicit overrides and profile apply |
| `failure_reason` | `Identity.login_histories.failure_reason` | Retain; explicit overrides and profile apply |
| `attempted_at` | `Identity.login_histories.attempted_at` | Retain; explicit overrides and profile apply |
### user_two_factor_settings → user_two_factor_settings

[Current declarations](01-current-schema-inventory.md#user_two_factor_settings). **Profile:** E. **Target changes:** principal_id ID FK UQ, encryption_key_version STR(100), last_rotated_at INSTANT?; secrets remain encrypted; recovery hashes become individually consumable recovery-code children.

| Source field | Target field | Disposition |
|---|---|---|
| `user_id` | `Identity.user_two_factor_settings.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `secret` | `Identity.user_two_factor_settings.secret` | Retain; explicit overrides and profile apply |
| `pending_secret` | `Identity.user_two_factor_settings.pending_secret` | Retain; explicit overrides and profile apply |
| `pending_expires_at` | `Identity.user_two_factor_settings.pending_expires_at` | Retain; explicit overrides and profile apply |
| `confirmed_at` | `Identity.user_two_factor_settings.confirmed_at` | Retain; explicit overrides and profile apply |
| `recovery_hashes` | `Identity.user_two_factor_settings.recovery_hashes` | Retain; explicit overrides and profile apply |
| `last_used_step` | `Identity.user_two_factor_settings.last_used_step` | Retain; explicit overrides and profile apply |
| `version` | `Identity.user_two_factor_settings.version` | Retain; explicit overrides and profile apply |
| `method` | `Identity.user_two_factor_settings.method` | Retain; explicit overrides and profile apply |
| `email_address` | `Identity.user_two_factor_settings.email_address` | Retain; explicit overrides and profile apply |
| `pending_method` | `Identity.user_two_factor_settings.pending_method` | Retain; explicit overrides and profile apply |
| `pending_email` | `Identity.user_two_factor_settings.pending_email` | Retain; explicit overrides and profile apply |
### two_factor_login_challenges → two_factor_login_challenges

[Current declarations](01-current-schema-inventory.md#two_factor_login_challenges). **Profile:** E. **Target changes:** principal_id ID FK, consumed_at INSTANT?, credential_version bigint, request_id ID?; single-use consumption with attempt increment in one transaction, TTL cleanup on expires_at; never log secret/code material.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.two_factor_login_challenges.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Identity.two_factor_login_challenges.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `credential_fingerprint` | `Identity.two_factor_login_challenges.credential_fingerprint` | Retain; explicit overrides and profile apply |
| `version` | `Identity.two_factor_login_challenges.version` | Retain; explicit overrides and profile apply |
| `channel` | `Identity.two_factor_login_challenges.channel` | Retain; explicit overrides and profile apply |
| `remember` | `Identity.two_factor_login_challenges.remember` | Retain; explicit overrides and profile apply |
| `attempts` | `Identity.two_factor_login_challenges.attempts` | Retain; explicit overrides and profile apply |
| `expires_at` | `Identity.two_factor_login_challenges.expires_at` | Retain; explicit overrides and profile apply |
| `purpose` | `Identity.two_factor_login_challenges.purpose` | Retain; explicit overrides and profile apply |
### two_factor_email_codes → two_factor_email_codes

[Current declarations](01-current-schema-inventory.md#two_factor_email_codes). **Profile:** E. **Target changes:** principal_id ID FK, consumed_at INSTANT?, credential_version bigint, request_id ID?; single-use consumption with attempt increment in one transaction, TTL cleanup on expires_at; never log secret/code material.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.two_factor_email_codes.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Identity.two_factor_email_codes.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `purpose` | `Identity.two_factor_email_codes.purpose` | Retain; explicit overrides and profile apply |
| `email_address` | `Identity.two_factor_email_codes.email_address` | Retain; explicit overrides and profile apply |
| `code_hash` | `Identity.two_factor_email_codes.code_hash` | Retain; explicit overrides and profile apply |
| `attempts` | `Identity.two_factor_email_codes.attempts` | Retain; explicit overrides and profile apply |
| `expires_at` | `Identity.two_factor_email_codes.expires_at` | Retain; explicit overrides and profile apply |
| `sent_at` | `Identity.two_factor_email_codes.sent_at` | Retain; explicit overrides and profile apply |
### two_factor_security_events → two_factor_security_events

[Current declarations](01-current-schema-inventory.md#two_factor_security_events). **Profile:** H. **Target changes:** event_id ID, principal_id ID FK, correlation_id ID?, device_id ID?; H; allow retention independent of account erasure according to policy.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.two_factor_security_events.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Identity.two_factor_security_events.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `event` | `Identity.two_factor_security_events.event` | Retain; explicit overrides and profile apply |
| `ip_address` | `Identity.two_factor_security_events.ip_address` | Retain; explicit overrides and profile apply |
| `created_at` | `Identity.two_factor_security_events.created_at` | Retain; explicit overrides and profile apply |
### security_mail_settings → security_mail_settings

[Current declarations](01-current-schema-inventory.md#security_mail_settings). **Profile:** E. **Target changes:** tenant_id ID, provider_code STR(50), secret_reference STR(255), credential_version bigint; encrypted_payload kept as protected legacy evidence until verified reconfiguration.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Identity.security_mail_settings.id` | Remap ID through owner/source-table import map; retain old ID there |
| `encrypted_payload` | `Identity.security_mail_settings.encrypted_payload` | Retain; explicit overrides and profile apply |
| `updated_by` | `Identity.security_mail_settings.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_at` | `Identity.security_mail_settings.updated_at` | Retain; explicit overrides and profile apply |

## Organization

### teams → teams

[Current declarations](01-current-schema-inventory.md#teams). **Profile:** E. **Target changes:** unit_type STR(30) default state, parent_unit_id ID?, timezone STR(64)?; code UQ per tenant, not a tenant identifier.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Organization.teams.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Organization.teams.name` | Retain; explicit overrides and profile apply |
| `code` | `Organization.teams.code` | Retain; explicit overrides and profile apply |
| `state_name` | `Organization.teams.state_name` | Retain; explicit overrides and profile apply |
| `description` | `Organization.teams.description` | Retain; explicit overrides and profile apply |
| `is_active` | `Organization.teams.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Organization.teams.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Organization.teams.updated_at` | Retain; explicit overrides and profile apply |
### offices → offices

[Current declarations](01-current-schema-inventory.md#offices). **Profile:** E. **Target changes:** legal_entity_id ID?, timezone STR(64), country_code STR(2), effective_from DATE?, effective_to DATE?; preserve team/state assignment as organization history.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Organization.offices.id` | Remap ID through owner/source-table import map; retain old ID there |
| `team_id` | `Organization.offices.team_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `name` | `Organization.offices.name` | Retain; explicit overrides and profile apply |
| `code` | `Organization.offices.code` | Retain; explicit overrides and profile apply |
| `address` | `Organization.offices.address` | Retain; explicit overrides and profile apply |
| `city` | `Organization.offices.city` | Retain; explicit overrides and profile apply |
| `pincode` | `Organization.offices.pincode` | Retain; explicit overrides and profile apply |
| `description` | `Organization.offices.description` | Retain; explicit overrides and profile apply |
| `is_active` | `Organization.offices.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Organization.offices.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Organization.offices.updated_at` | Retain; explicit overrides and profile apply |
| `address_line_1` | `Organization.offices.address_line_1` | Retain; explicit overrides and profile apply |
| `address_line_2` | `Organization.offices.address_line_2` | Retain; explicit overrides and profile apply |
| `village_id` | `Organization.offices.village_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `village_name` | `Organization.offices.village_name` | Retain; explicit overrides and profile apply |
| `post_office` | `Organization.offices.post_office` | Retain; explicit overrides and profile apply |
| `taluka` | `Organization.offices.taluka` | Retain; explicit overrides and profile apply |
| `district` | `Organization.offices.district` | Retain; explicit overrides and profile apply |
| `state` | `Organization.offices.state` | Retain; explicit overrides and profile apply |
### organization_events → organization_events

[Current declarations](01-current-schema-inventory.md#organization_events). **Profile:** H. **Target changes:** event_id ID, entity_version bigint, source_schema_version INT; H; redact personal payloads.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Organization.organization_events.id` | Remap ID through owner/source-table import map; retain old ID there |
| `actor_id` | `Organization.organization_events.actor_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `entity_type` | `Organization.organization_events.entity_type` | Retain; explicit overrides and profile apply |
| `entity_id` | `Organization.organization_events.entity_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `event` | `Organization.organization_events.event` | Retain; explicit overrides and profile apply |
| `before` | `Organization.organization_events.before` | Retain; explicit overrides and profile apply |
| `after` | `Organization.organization_events.after` | Retain; explicit overrides and profile apply |
| `created_at` | `Organization.organization_events.created_at` | Retain; explicit overrides and profile apply |

## HR

### departments → departments

[Current declarations](01-current-schema-inventory.md#departments). **Profile:** E. **Target changes:** code STR(100), manager_employee_id ID?, valid_from DATE?, valid_to DATE?; cycle-safe parent hierarchy; manager ownership moves to HR employee IDs.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.departments.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `HR.departments.name` | Retain; explicit overrides and profile apply |
| `code` | `HR.departments.code` | Retain; explicit overrides and profile apply |
| `manager_id` | `HR.departments.manager_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `parent_id` | `HR.departments.parent_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `description` | `HR.departments.description` | Retain; explicit overrides and profile apply |
| `is_active` | `HR.departments.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.departments.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.departments.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `HR.departments.deleted_at` | Retain; explicit overrides and profile apply |
### designations → designations

[Current declarations](01-current-schema-inventory.md#designations). **Profile:** E. **Target changes:** code STR(100), grade_code STR(40)?, description TEXT?; UQ(tenant_id,code).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.designations.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `HR.designations.name` | Retain; explicit overrides and profile apply |
| `is_active` | `HR.designations.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.designations.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.designations.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `HR.designations.deleted_at` | Retain; explicit overrides and profile apply |
### employment_types → employment_types

[Current declarations](01-current-schema-inventory.md#employment_types). **Profile:** E. **Target changes:** code STR(100), contract_required BOOL default false; UQ(tenant_id,code).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.employment_types.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `HR.employment_types.name` | Retain; explicit overrides and profile apply |
| `is_active` | `HR.employment_types.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.employment_types.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.employment_types.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `HR.employment_types.deleted_at` | Retain; explicit overrides and profile apply |
### attendances → attendances

[Current declarations](01-current-schema-inventory.md#attendances). **Profile:** E. **Target changes:** employee_id ID FK, work_date DATE, timezone STR(64), first_check_in_at INSTANT?, last_check_out_at INSTANT?, worked_minutes INT default 0, calculation_version bigint; UQ(tenant_id,employee_id,work_date); old check_in/out retained as source-local evidence.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.attendances.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `HR.attendances.employee_id` | Convert via source user → HR employee mapping |
| `date` | `HR.attendances.date` | Retain; explicit overrides and profile apply |
| `check_in` | `HR.attendances.check_in` | Retain; explicit overrides and profile apply |
| `check_out` | `HR.attendances.check_out` | Retain; explicit overrides and profile apply |
| `status` | `HR.attendances.status` | Retain; explicit overrides and profile apply |
| `notes` | `HR.attendances.notes` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.attendances.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.attendances.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `HR.attendances.deleted_at` | Retain; explicit overrides and profile apply |
### leaves → leaves

[Current declarations](01-current-schema-inventory.md#leaves). **Profile:** E. **Target changes:** employee_id ID FK, leave_type_id ID FK, policy_version bigint, requested_units decimal(10,4), unit_type STR(20), timezone STR(64), cancelled_at INSTANT?; date intervals ordered, overlap and balance checks locked locally.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.leaves.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `HR.leaves.employee_id` | Convert via source user → HR employee mapping |
| `leave_type` | `HR.leaves.leave_type` | Retain; explicit overrides and profile apply |
| `start_date` | `HR.leaves.start_date` | Retain; explicit overrides and profile apply |
| `end_date` | `HR.leaves.end_date` | Retain; explicit overrides and profile apply |
| `reason` | `HR.leaves.reason` | Retain; explicit overrides and profile apply |
| `status` | `HR.leaves.status` | Retain; explicit overrides and profile apply |
| `approved_by` | `HR.leaves.approved_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `approved_at` | `HR.leaves.approved_at` | Retain; explicit overrides and profile apply |
| `applied_by` | `HR.leaves.applied_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `HR.leaves.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.leaves.updated_at` | Retain; explicit overrides and profile apply |
### holidays → holidays

[Current declarations](01-current-schema-inventory.md#holidays). **Profile:** E. **Target changes:** calendar_id ID FK, region_code STR(60)?, is_optional BOOL default false; UQ(tenant_id,calendar_id,date,name).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.holidays.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `HR.holidays.name` | Retain; explicit overrides and profile apply |
| `date` | `HR.holidays.date` | Retain; explicit overrides and profile apply |
| `type` | `HR.holidays.type` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.holidays.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.holidays.updated_at` | Retain; explicit overrides and profile apply |
### leave_balances → leave_balances

[Current declarations](01-current-schema-inventory.md#leave_balances). **Profile:** E. **Target changes:** employee_id ID FK, leave_type_id ID FK, period_id ID FK, reserved_units decimal(10,4) default 0; UQ(tenant_id,employee_id,leave_type_id,period_id); balance is accrual-posting projection.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.leave_balances.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `HR.leave_balances.employee_id` | Convert via source user → HR employee mapping |
| `leave_type` | `HR.leave_balances.leave_type` | Retain; explicit overrides and profile apply |
| `total_leaves` | `HR.leave_balances.total_leaves` | Retain; explicit overrides and profile apply |
| `used_leaves` | `HR.leave_balances.used_leaves` | Retain; explicit overrides and profile apply |
| `balance` | `HR.leave_balances.balance` | Retain; explicit overrides and profile apply |
| `is_active` | `HR.leave_balances.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.leave_balances.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.leave_balances.updated_at` | Retain; explicit overrides and profile apply |
### attendance_corrections → attendance_corrections

[Current declarations](01-current-schema-inventory.md#attendance_corrections). **Profile:** E. **Target changes:** employee_id ID FK, request_version bigint, original_attendance_version bigint?, idempotency_key STR(150); UQ(tenant_id,idempotency_key); approved corrections append events and recalculate summaries.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.attendance_corrections.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `HR.attendance_corrections.employee_id` | Convert via source user → HR employee mapping |
| `attendance_id` | `HR.attendance_corrections.attendance_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `date` | `HR.attendance_corrections.date` | Retain; explicit overrides and profile apply |
| `check_in_time` | `HR.attendance_corrections.check_in_time` | Retain; explicit overrides and profile apply |
| `check_out_time` | `HR.attendance_corrections.check_out_time` | Retain; explicit overrides and profile apply |
| `attendance_status` | `HR.attendance_corrections.attendance_status` | Retain; explicit overrides and profile apply |
| `notes` | `HR.attendance_corrections.notes` | Retain; explicit overrides and profile apply |
| `reason` | `HR.attendance_corrections.reason` | Retain; explicit overrides and profile apply |
| `original_values` | `HR.attendance_corrections.original_values` | Retain; explicit overrides and profile apply |
| `status` | `HR.attendance_corrections.status` | Retain; explicit overrides and profile apply |
| `reviewed_by` | `HR.attendance_corrections.reviewed_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `reviewed_at` | `HR.attendance_corrections.reviewed_at` | Retain; explicit overrides and profile apply |
| `reviewer_comment` | `HR.attendance_corrections.reviewer_comment` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.attendance_corrections.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.attendance_corrections.updated_at` | Retain; explicit overrides and profile apply |
### employee_rosters → employee_rosters

[Current declarations](01-current-schema-inventory.md#employee_rosters). **Profile:** E. **Target changes:** employee_id ID FK, timezone STR(64), shift_definition_id ID?, effective_version bigint; preserve explicit shift_start/shift_end including overnight next-day rule.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.employee_rosters.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `HR.employee_rosters.employee_id` | Convert via source user → HR employee mapping |
| `date` | `HR.employee_rosters.date` | Retain; explicit overrides and profile apply |
| `day_type` | `HR.employee_rosters.day_type` | Retain; explicit overrides and profile apply |
| `co_status` | `HR.employee_rosters.co_status` | Retain; explicit overrides and profile apply |
| `co_reason` | `HR.employee_rosters.co_reason` | Retain; explicit overrides and profile apply |
| `co_requested_at` | `HR.employee_rosters.co_requested_at` | Retain; explicit overrides and profile apply |
| `reviewed_by` | `HR.employee_rosters.reviewed_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `reviewed_at` | `HR.employee_rosters.reviewed_at` | Retain; explicit overrides and profile apply |
| `review_comment` | `HR.employee_rosters.review_comment` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.employee_rosters.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `HR.employee_rosters.updated_at` | Retain; explicit overrides and profile apply |
| `shift_start` | `HR.employee_rosters.shift_start` | Retain; explicit overrides and profile apply |
| `shift_end` | `HR.employee_rosters.shift_end` | Retain; explicit overrides and profile apply |
### roster_events → roster_events

[Current declarations](01-current-schema-inventory.md#roster_events). **Profile:** H. **Target changes:** roster_version bigint, event_id ID; H; UQ(tenant_id,roster_id,roster_version).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `HR.roster_events.id` | Remap ID through owner/source-table import map; retain old ID there |
| `roster_id` | `HR.roster_events.roster_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `actor_id` | `HR.roster_events.actor_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `action` | `HR.roster_events.action` | Retain; explicit overrides and profile apply |
| `details` | `HR.roster_events.details` | Retain; explicit overrides and profile apply |
| `created_at` | `HR.roster_events.created_at` | Retain; explicit overrides and profile apply |

## Customer/CRM

### parties → parties

[Current declarations](01-current-schema-inventory.md#parties). **Profile:** E. **Target changes:** customer_kind STR(30), preferred_locale STR(20)?, timezone STR(64)?, country_code STR(2)?, merged_into_customer_id ID?, profile_version bigint. Balances/counters become projections, not CRM-owned financial truth.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Customer/CRM.parties.id` | Remap ID through owner/source-table import map; retain old ID there |
| `uuid` | `Customer/CRM.parties.uuid` | Retain; explicit overrides and profile apply |
| `party_code` | `Customer/CRM.parties.party_code` | Retain; explicit overrides and profile apply |
| `referral_code` | `Pricing.customer_referral_profiles.referral_code` | Move; CRM keeps a read projection |
| `referred_by` | `Pricing.customer_referral_profiles.referred_by` | Move; CRM keeps a read projection |
| `type` | `Customer/CRM.parties.type` | Retain; explicit overrides and profile apply |
| `firstname` | `Customer/CRM.parties.firstname` | Retain; explicit overrides and profile apply |
| `middlename` | `Customer/CRM.parties.middlename` | Retain; explicit overrides and profile apply |
| `lastname` | `Customer/CRM.parties.lastname` | Retain; explicit overrides and profile apply |
| `avatar` | `Customer/CRM.parties.avatar` | Retain; explicit overrides and profile apply |
| `email` | `Customer/CRM.parties.email` | Retain; explicit overrides and profile apply |
| `phone` | `Customer/CRM.parties.phone` | Retain; explicit overrides and profile apply |
| `alternatemobile` | `Customer/CRM.parties.alternatemobile` | Retain; explicit overrides and profile apply |
| `relative_name` | `Customer/CRM.parties.relative_name` | Retain; explicit overrides and profile apply |
| `relative_phone` | `Customer/CRM.parties.relative_phone` | Retain; explicit overrides and profile apply |
| `source` | `Customer/CRM.parties.source` | Retain; explicit overrides and profile apply |
| `category` | `Customer/CRM.parties.category` | Retain; explicit overrides and profile apply |
| `company_name` | `Customer/CRM.parties.company_name` | Retain; explicit overrides and profile apply |
| `gst_no` | `Customer/CRM.parties.gst_no` | Retain; explicit overrides and profile apply |
| `pan_no` | `Customer/CRM.parties.pan_no` | Retain; explicit overrides and profile apply |
| `tax_no` | `Customer/CRM.parties.tax_no` | Retain; explicit overrides and profile apply |
| `land_area` | `CRM.customer_agricultural_profiles.land_area` | Move to optional extension; relational child mappings supplement original values |
| `land_unit` | `CRM.customer_agricultural_profiles.land_unit` | Move to optional extension; relational child mappings supplement original values |
| `crops` | `CRM.customer_agricultural_profiles.crops` | Move to optional extension; relational child mappings supplement original values |
| `irrigation_type` | `CRM.customer_agricultural_profiles.irrigation_type` | Move to optional extension; relational child mappings supplement original values |
| `credit_limit` | `Finance.customer_credit_profiles.credit_limit` | Move; balance fields are projections from Finance postings |
| `credit_days` | `Finance.customer_credit_profiles.credit_days` | Move; balance fields are projections from Finance postings |
| `outstanding_balance` | `Finance.customer_credit_profiles.outstanding_balance` | Move; balance fields are projections from Finance postings |
| `wallet_balance` | `Finance.customer_credit_profiles.wallet_balance` | Move; balance fields are projections from Finance postings |
| `credit_valid_till` | `Finance.customer_credit_profiles.credit_valid_till` | Move; balance fields are projections from Finance postings |
| `aadhaar_last4` | `Customer/CRM.parties.aadhaar_last4` | Retain; explicit overrides and profile apply |
| `kyc_completed` | `Customer/CRM.parties.kyc_completed` | Retain; explicit overrides and profile apply |
| `kyc_verified_at` | `Customer/CRM.parties.kyc_verified_at` | Retain; explicit overrides and profile apply |
| `first_purchase_at` | `CRM.customer_commerce_summaries.first_purchase_at` | Projection from Orders events; preserve old values as baseline evidence |
| `last_purchase_at` | `CRM.customer_commerce_summaries.last_purchase_at` | Projection from Orders events; preserve old values as baseline evidence |
| `orders_count` | `CRM.customer_commerce_summaries.orders_count` | Projection from Orders events; preserve old values as baseline evidence |
| `status` | `Customer/CRM.parties.status` | Retain; explicit overrides and profile apply |
| `is_active` | `Customer/CRM.parties.is_active` | Retain; explicit overrides and profile apply |
| `is_blacklisted` | `Customer/CRM.parties.is_blacklisted` | Retain; explicit overrides and profile apply |
| `internal_notes` | `Customer/CRM.parties.internal_notes` | Retain; explicit overrides and profile apply |
| `tags` | `Customer/CRM.parties.tags` | Retain; explicit overrides and profile apply |
| `account_type_id` | `Finance.customer_credit_profiles.legacy_account_type_id` | Preserve as legacy code; no reviewed authoritative account-type master exists |
| `created_by` | `Customer/CRM.parties.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Customer/CRM.parties.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Customer/CRM.parties.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Customer/CRM.parties.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Customer/CRM.parties.deleted_at` | Retain; explicit overrides and profile apply |
### party_addresses → party_addresses

[Current declarations](01-current-schema-inventory.md#party_addresses). **Profile:** E. **Target changes:** country_code STR(2), recipient_name STR(512)?, recipient_phone STR(30)?, address_type STR(30), valid_from INSTANT?, valid_to INSTANT?, latitude decimal(10,7)?, longitude decimal(10,7)?; one active default per customer/type enforced by owner transaction/live key.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Customer/CRM.party_addresses.id` | Remap ID through owner/source-table import map; retain old ID there |
| `party_id` | `Customer/CRM.party_addresses.party_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `label` | `Customer/CRM.party_addresses.label` | Retain; explicit overrides and profile apply |
| `address_line_1` | `Customer/CRM.party_addresses.address_line_1` | Retain; explicit overrides and profile apply |
| `address_line_2` | `Customer/CRM.party_addresses.address_line_2` | Retain; explicit overrides and profile apply |
| `village_id` | `Customer/CRM.party_addresses.village_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `village_name` | `Customer/CRM.party_addresses.village_name` | Retain; explicit overrides and profile apply |
| `post_office` | `Customer/CRM.party_addresses.post_office` | Retain; explicit overrides and profile apply |
| `taluka` | `Customer/CRM.party_addresses.taluka` | Retain; explicit overrides and profile apply |
| `district` | `Customer/CRM.party_addresses.district` | Retain; explicit overrides and profile apply |
| `city` | `Customer/CRM.party_addresses.city` | Retain; explicit overrides and profile apply |
| `state` | `Customer/CRM.party_addresses.state` | Retain; explicit overrides and profile apply |
| `pincode` | `Customer/CRM.party_addresses.pincode` | Retain; explicit overrides and profile apply |
| `status` | `Customer/CRM.party_addresses.status` | Retain; explicit overrides and profile apply |
| `is_default` | `Customer/CRM.party_addresses.is_default` | Retain; explicit overrides and profile apply |
| `created_at` | `Customer/CRM.party_addresses.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Customer/CRM.party_addresses.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Customer/CRM.party_addresses.deleted_at` | Retain; explicit overrides and profile apply |
### crops → crops

[Current declarations](01-current-schema-inventory.md#crops). **Profile:** E. **Target changes:** code STR(80), category_code STR(80)?; UQ(tenant_id,code).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Customer/CRM.crops.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Customer/CRM.crops.name` | Retain; explicit overrides and profile apply |
| `is_active` | `Customer/CRM.crops.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Customer/CRM.crops.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Customer/CRM.crops.updated_at` | Retain; explicit overrides and profile apply |
### irrigation_types → irrigation_types

[Current declarations](01-current-schema-inventory.md#irrigation_types). **Profile:** E. **Target changes:** code STR(80), description TEXT?; UQ(tenant_id,code).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Customer/CRM.irrigation_types.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Customer/CRM.irrigation_types.name` | Retain; explicit overrides and profile apply |
| `is_active` | `Customer/CRM.irrigation_types.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Customer/CRM.irrigation_types.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Customer/CRM.irrigation_types.updated_at` | Retain; explicit overrides and profile apply |
### land_units → land_units

[Current declarations](01-current-schema-inventory.md#land_units). **Profile:** E. **Target changes:** code STR(50), square_metres_factor decimal(24,10)?; ambiguous local units require region-specific conversions rather than a guessed global factor.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Customer/CRM.land_units.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Customer/CRM.land_units.name` | Retain; explicit overrides and profile apply |
| `is_active` | `Customer/CRM.land_units.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Customer/CRM.land_units.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Customer/CRM.land_units.updated_at` | Retain; explicit overrides and profile apply |
### lead_sources → lead_sources

[Current declarations](01-current-schema-inventory.md#lead_sources). **Profile:** E. **Target changes:** code STR(80), channel STR(30)?, attribution_model_version bigint; UQ(tenant_id,code).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Customer/CRM.lead_sources.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Customer/CRM.lead_sources.name` | Retain; explicit overrides and profile apply |
| `is_active` | `Customer/CRM.lead_sources.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Customer/CRM.lead_sources.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Customer/CRM.lead_sources.updated_at` | Retain; explicit overrides and profile apply |

## Catalog

### products → products

[Current declarations](01-current-schema-inventory.md#products). **Profile:** E. **Target changes:** product_type STR(30), lifecycle_status STR(30), version bigint, default_variant_id ID?, published_at INSTANT?, retired_at INSTANT?; source SKU maps to a default sellable variant; product SKU is a compatibility projection.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Catalog.products.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Catalog.products.name` | Retain; explicit overrides and profile apply |
| `sku` | `Catalog.products.sku` | Retain; explicit overrides and profile apply |
| `slug` | `Catalog.products.slug` | Retain; explicit overrides and profile apply |
| `category_id` | `Catalog.products.category_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `brand_id` | `Catalog.products.brand_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `supplier_id` | `Procurement.supplier_product_offers.supplier_id` | Move; remote Catalog product binding, preserve absent/ambiguous supplier evidence |
| `tax_rate_id` | `Catalog.products.tax_rate_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `hsn_code_id` | `Catalog.products.hsn_code_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `uom_id` | `Catalog.products.uom_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `default_warehouse_id` | `Inventory.product_inventory_policies.default_warehouse_id` | Move; policy per variant/warehouse, source value is initial default |
| `barcode` | `Catalog.products.barcode` | Retain; explicit overrides and profile apply |
| `image_path` | `Catalog.products.image_path` | Retain; explicit overrides and profile apply |
| `weight_g` | `Catalog.products.weight_g` | Retain; explicit overrides and profile apply |
| `length_cm` | `Catalog.products.length_cm` | Retain; explicit overrides and profile apply |
| `width_cm` | `Catalog.products.width_cm` | Retain; explicit overrides and profile apply |
| `height_cm` | `Catalog.products.height_cm` | Retain; explicit overrides and profile apply |
| `purchase_price` | `Procurement.supplier_product_offers.legacy_purchase_price` | Move; source did not identify a supplier offer/effective date, so retain provenance |
| `mrp` | `Pricing.product_price_defaults.mrp` | Move; compatibility/default price, migrate to effective price-list entries |
| `selling_price` | `Pricing.product_price_defaults.selling_price` | Move; compatibility/default price, migrate to effective price-list entries |
| `default_discount` | `Pricing.product_price_defaults.default_discount` | Move; compatibility/default price, migrate to effective price-list entries |
| `default_discount_type` | `Pricing.product_price_defaults.default_discount_type` | Move; compatibility/default price, migrate to effective price-list entries |
| `min_stock_level` | `Inventory.product_inventory_policies.min_stock_level` | Move; policy per variant/warehouse, source value is initial default |
| `batch_tracking` | `Inventory.product_inventory_policies.batch_tracking` | Move; policy per variant/warehouse, source value is initial default |
| `expiry_tracking` | `Inventory.product_inventory_policies.expiry_tracking` | Move; policy per variant/warehouse, source value is initial default |
| `allow_overselling` | `Inventory.product_inventory_policies.allow_overselling` | Move; policy per variant/warehouse, source value is initial default |
| `overselling_qty` | `Inventory.product_inventory_policies.overselling_qty` | Move; policy per variant/warehouse, source value is initial default |
| `manage_stock` | `Inventory.product_inventory_policies.manage_stock` | Move; policy per variant/warehouse, source value is initial default |
| `is_sku_enabled` | `Inventory.product_inventory_policies.is_sku_enabled` | Move; policy per variant/warehouse, source value is initial default |
| `is_active` | `Catalog.products.is_active` | Retain; explicit overrides and profile apply |
| `application_instructions` | `Catalog.products.application_instructions` | Retain; explicit overrides and profile apply |
| `status` | `Catalog.products.status` | Retain; explicit overrides and profile apply |
| `grade` | `Catalog.products.grade` | Retain; explicit overrides and profile apply |
| `description` | `Catalog.products.description` | Retain; explicit overrides and profile apply |
| `created_at` | `Catalog.products.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Catalog.products.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Catalog.products.deleted_at` | Retain; explicit overrides and profile apply |
| `storefront_visible` | `Catalog.products.storefront_visible` | Retain; explicit overrides and profile apply |
| `is_featured` | `Catalog.products.is_featured` | Retain; explicit overrides and profile apply |
| `min_order_qty` | `Catalog.products.min_order_qty` | Retain; explicit overrides and profile apply |
| `max_order_qty` | `Catalog.products.max_order_qty` | Retain; explicit overrides and profile apply |
| `selling_price_including_tax` | `Pricing.product_price_defaults.selling_price_including_tax` | Move; compatibility/default price, migrate to effective price-list entries |
| `gallery_image_paths` | `Catalog.products.gallery_image_paths` | Retain; explicit overrides and profile apply |
### categories → categories

[Current declarations](01-current-schema-inventory.md#categories). **Profile:** E. **Target changes:** code STR(100), sort_order INT default 0, depth INT default 0; prevent hierarchy cycles in an owner transaction; optional category closure table for deep subtree queries.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Catalog.categories.id` | Remap ID through owner/source-table import map; retain old ID there |
| `parent_id` | `Catalog.categories.parent_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `name` | `Catalog.categories.name` | Retain; explicit overrides and profile apply |
| `slug` | `Catalog.categories.slug` | Retain; explicit overrides and profile apply |
| `image` | `Catalog.categories.image` | Retain; explicit overrides and profile apply |
| `status` | `Catalog.categories.status` | Retain; explicit overrides and profile apply |
| `is_active` | `Catalog.categories.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Catalog.categories.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Catalog.categories.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Catalog.categories.deleted_at` | Retain; explicit overrides and profile apply |
### brands → brands

[Current declarations](01-current-schema-inventory.md#brands). **Profile:** E. **Target changes:** code STR(100), website STR(255)?, logo_file_id REF?; image/logo legacy paths preserved as import references.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Catalog.brands.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Catalog.brands.name` | Retain; explicit overrides and profile apply |
| `slug` | `Catalog.brands.slug` | Retain; explicit overrides and profile apply |
| `image` | `Catalog.brands.image` | Retain; explicit overrides and profile apply |
| `logo` | `Catalog.brands.logo` | Retain; explicit overrides and profile apply |
| `status` | `Catalog.brands.status` | Retain; explicit overrides and profile apply |
| `is_active` | `Catalog.brands.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Catalog.brands.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Catalog.brands.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Catalog.brands.deleted_at` | Retain; explicit overrides and profile apply |
### units_of_measure → units_of_measure

[Current declarations](01-current-schema-inventory.md#units_of_measure). **Profile:** E. **Target changes:** dimension STR(30), decimal_places INT default 6; conversions in new uom_conversions. If globally curated use G; private custom UOM uses E and explicit tenant ownership.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Catalog.units_of_measure.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Catalog.units_of_measure.name` | Retain; explicit overrides and profile apply |
| `short_name` | `Catalog.units_of_measure.short_name` | Retain; explicit overrides and profile apply |
| `slug` | `Catalog.units_of_measure.slug` | Retain; explicit overrides and profile apply |
| `code` | `Catalog.units_of_measure.code` | Retain; explicit overrides and profile apply |
| `is_base_unit` | `Catalog.units_of_measure.is_base_unit` | Retain; explicit overrides and profile apply |
| `status` | `Catalog.units_of_measure.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Catalog.units_of_measure.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Catalog.units_of_measure.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Catalog.units_of_measure.deleted_at` | Retain; explicit overrides and profile apply |
### product_attributes → product_attributes

[Current declarations](01-current-schema-inventory.md#product_attributes). **Profile:** E. **Target changes:** code STR(100), data_type STR(30), is_variant_axis BOOL default false, validation_schema JSON?, unit_code STR(30)?; UQ(tenant_id, code).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Catalog.product_attributes.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Catalog.product_attributes.name` | Retain; explicit overrides and profile apply |
| `type` | `Catalog.product_attributes.type` | Retain; explicit overrides and profile apply |
| `is_filterable` | `Catalog.product_attributes.is_filterable` | Retain; explicit overrides and profile apply |
| `status` | `Catalog.product_attributes.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Catalog.product_attributes.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Catalog.product_attributes.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Catalog.product_attributes.deleted_at` | Retain; explicit overrides and profile apply |
### product_attribute_values → product_attribute_values

[Current declarations](01-current-schema-inventory.md#product_attribute_values). **Profile:** E. **Target changes:** code STR(100)?, numeric_value decimal(21,8)?, boolean_value BOOL?, locale STR(20)?; enforce compatible typed value for the attribute data_type.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Catalog.product_attribute_values.id` | Remap ID through owner/source-table import map; retain old ID there |
| `product_attribute_id` | `Catalog.product_attribute_values.product_attribute_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `value` | `Catalog.product_attribute_values.value` | Retain; explicit overrides and profile apply |
| `color_code` | `Catalog.product_attribute_values.color_code` | Retain; explicit overrides and profile apply |
| `status` | `Catalog.product_attribute_values.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Catalog.product_attribute_values.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Catalog.product_attribute_values.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Catalog.product_attribute_values.deleted_at` | Retain; explicit overrides and profile apply |
### product_attribute_mapping → product_attribute_mapping

[Current declarations](01-current-schema-inventory.md#product_attribute_mapping). **Profile:** C. **Target changes:** attribute_id ID FK, value_text TEXT?, value_number decimal(21,8)?, value_boolean BOOL?; use typed values or local option FK, never conflicting representations.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Catalog.product_attribute_mapping.id` | Remap ID through owner/source-table import map; retain old ID there |
| `product_id` | `Catalog.product_attribute_mapping.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `attribute_value_id` | `Catalog.product_attribute_mapping.attribute_value_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Catalog.product_attribute_mapping.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Catalog.product_attribute_mapping.updated_at` | Retain; explicit overrides and profile apply |

## Tax Reference

### tax_rates → tax_rates

[Current declarations](01-current-schema-inventory.md#tax_rates). **Profile:** E. **Target changes:** jurisdiction_code STR(30), tax_type STR(30), valid_from INSTANT, valid_to INSTANT?, component_code STR(30), rate RATE; preserve historical tax rates via immutable calculation snapshots.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Tax Reference.tax_rates.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Tax Reference.tax_rates.name` | Retain; explicit overrides and profile apply |
| `rate` | `Tax Reference.tax_rates.rate` | Retain; explicit overrides and profile apply |
| `status` | `Tax Reference.tax_rates.status` | Retain; explicit overrides and profile apply |
| `is_active` | `Tax Reference.tax_rates.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Tax Reference.tax_rates.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Tax Reference.tax_rates.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Tax Reference.tax_rates.deleted_at` | Retain; explicit overrides and profile apply |
### hsn_codes → hsn_codes

[Current declarations](01-current-schema-inventory.md#hsn_codes). **Profile:** E. **Target changes:** jurisdiction_code STR(30), classification_version STR(50), valid_from DATE, valid_to DATE?; rate is legacy projection, effective-dated tax rules own rate truth.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Tax Reference.hsn_codes.id` | Remap ID through owner/source-table import map; retain old ID there |
| `code` | `Tax Reference.hsn_codes.code` | Retain; explicit overrides and profile apply |
| `description` | `Tax Reference.hsn_codes.description` | Retain; explicit overrides and profile apply |
| `rate` | `Tax Reference.hsn_codes.rate` | Retain; explicit overrides and profile apply |
| `status` | `Tax Reference.hsn_codes.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Tax Reference.hsn_codes.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Tax Reference.hsn_codes.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Tax Reference.hsn_codes.deleted_at` | Retain; explicit overrides and profile apply |

## Pricing & Promotions

### coupons → coupons

[Current declarations](01-current-schema-inventory.md#coupons). **Profile:** E. **Target changes:** campaign_id ID?, starts_at INSTANT?, ends_at INSTANT?, per_customer_limit INT?, rule_version bigint, currency_code STR(3)?, stack_policy STR(30); recipients remain enforced; usage is derived from redemption holds/commits, not a freely editable counter.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Pricing & Promotions.coupons.id` | Remap ID through owner/source-table import map; retain old ID there |
| `code` | `Pricing & Promotions.coupons.code` | Retain; explicit overrides and profile apply |
| `type` | `Pricing & Promotions.coupons.type` | Retain; explicit overrides and profile apply |
| `value` | `Pricing & Promotions.coupons.value` | Retain; explicit overrides and profile apply |
| `cashback_percent` | `Pricing & Promotions.coupons.cashback_percent` | Retain; explicit overrides and profile apply |
| `cashback_fixed` | `Pricing & Promotions.coupons.cashback_fixed` | Retain; explicit overrides and profile apply |
| `min_spend` | `Pricing & Promotions.coupons.min_spend` | Retain; explicit overrides and profile apply |
| `max_discount` | `Pricing & Promotions.coupons.max_discount` | Retain; explicit overrides and profile apply |
| `applicable_categories` | `Pricing & Promotions.coupons.applicable_categories` | Retain; explicit overrides and profile apply |
| `applicable_products` | `Pricing & Promotions.coupons.applicable_products` | Retain; explicit overrides and profile apply |
| `excluded_categories` | `Pricing & Promotions.coupons.excluded_categories` | Retain; explicit overrides and profile apply |
| `excluded_products` | `Pricing & Promotions.coupons.excluded_products` | Retain; explicit overrides and profile apply |
| `free_product_id` | `Pricing & Promotions.coupons.free_product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `free_qty` | `Pricing & Promotions.coupons.free_qty` | Retain; explicit overrides and profile apply |
| `expiry_date` | `Pricing & Promotions.coupons.expiry_date` | Retain; explicit overrides and profile apply |
| `usage_limit` | `Pricing & Promotions.coupons.usage_limit` | Retain; explicit overrides and profile apply |
| `used_count` | `Pricing & Promotions.coupons.used_count` | Retain; explicit overrides and profile apply |
| `status` | `Pricing & Promotions.coupons.status` | Retain; explicit overrides and profile apply |
| `is_active` | `Pricing & Promotions.coupons.is_active` | Retain; explicit overrides and profile apply |
| `created_by` | `Pricing & Promotions.coupons.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Pricing & Promotions.coupons.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Pricing & Promotions.coupons.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Pricing & Promotions.coupons.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Pricing & Promotions.coupons.deleted_at` | Retain; explicit overrides and profile apply |
| `recipient_party_id` | `Pricing & Promotions.coupons.recipient_party_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
### offers → offers

[Current declarations](01-current-schema-inventory.md#offers). **Profile:** E. **Target changes:** campaign_id ID?, rule_version bigint, stack_policy STR(30), currency_code STR(3)?, per_customer_limit INT?; relational targets replace ID arrays; preserve original JSON as rule-version evidence.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Pricing & Promotions.offers.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Pricing & Promotions.offers.name` | Retain; explicit overrides and profile apply |
| `type` | `Pricing & Promotions.offers.type` | Retain; explicit overrides and profile apply |
| `discount_type` | `Pricing & Promotions.offers.discount_type` | Retain; explicit overrides and profile apply |
| `value` | `Pricing & Promotions.offers.value` | Retain; explicit overrides and profile apply |
| `cashback_percent` | `Pricing & Promotions.offers.cashback_percent` | Retain; explicit overrides and profile apply |
| `cashback_fixed` | `Pricing & Promotions.offers.cashback_fixed` | Retain; explicit overrides and profile apply |
| `min_spend` | `Pricing & Promotions.offers.min_spend` | Retain; explicit overrides and profile apply |
| `max_discount` | `Pricing & Promotions.offers.max_discount` | Retain; explicit overrides and profile apply |
| `applicable_categories` | `Pricing & Promotions.offers.applicable_categories` | Retain; explicit overrides and profile apply |
| `applicable_products` | `Pricing & Promotions.offers.applicable_products` | Retain; explicit overrides and profile apply |
| `excluded_categories` | `Pricing & Promotions.offers.excluded_categories` | Retain; explicit overrides and profile apply |
| `excluded_products` | `Pricing & Promotions.offers.excluded_products` | Retain; explicit overrides and profile apply |
| `product_id` | `Pricing & Promotions.offers.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `buy_qty` | `Pricing & Promotions.offers.buy_qty` | Retain; explicit overrides and profile apply |
| `get_qty` | `Pricing & Promotions.offers.get_qty` | Retain; explicit overrides and profile apply |
| `starts_at` | `Pricing & Promotions.offers.starts_at` | Retain; explicit overrides and profile apply |
| `ends_at` | `Pricing & Promotions.offers.ends_at` | Retain; explicit overrides and profile apply |
| `priority` | `Pricing & Promotions.offers.priority` | Retain; explicit overrides and profile apply |
| `is_active` | `Pricing & Promotions.offers.is_active` | Retain; explicit overrides and profile apply |
| `used_count` | `Pricing & Promotions.offers.used_count` | Retain; explicit overrides and profile apply |
| `created_by` | `Pricing & Promotions.offers.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Pricing & Promotions.offers.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Pricing & Promotions.offers.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Pricing & Promotions.offers.updated_at` | Retain; explicit overrides and profile apply |
### referral_programs → referral_programs

[Current declarations](01-current-schema-inventory.md#referral_programs). **Profile:** E. **Target changes:** program_version bigint, qualifying_event STR(60), qualifying_delay_days INT default 0, reversal_policy STR(30), starts_at INSTANT?, ends_at INSTANT?; activation serialized per tenant, not one global lock across tenants.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Pricing & Promotions.referral_programs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Pricing & Promotions.referral_programs.name` | Retain; explicit overrides and profile apply |
| `description` | `Pricing & Promotions.referral_programs.description` | Retain; explicit overrides and profile apply |
| `start_date` | `Pricing & Promotions.referral_programs.start_date` | Retain; explicit overrides and profile apply |
| `end_date` | `Pricing & Promotions.referral_programs.end_date` | Retain; explicit overrides and profile apply |
| `is_active` | `Pricing & Promotions.referral_programs.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Pricing & Promotions.referral_programs.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Pricing & Promotions.referral_programs.updated_at` | Retain; explicit overrides and profile apply |
### referral_program_milestones → referral_program_milestones

[Current declarations](01-current-schema-inventory.md#referral_program_milestones). **Profile:** E. **Target changes:** milestone_version bigint, reward_amount MONEY?, reward_currency STR(3)?, reward_variant_id REF?, reward_coupon_template_id ID?; typed payload replaces overloaded reward_value; immutable published version and retired_at.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Pricing & Promotions.referral_program_milestones.id` | Remap ID through owner/source-table import map; retain old ID there |
| `referral_program_id` | `Pricing & Promotions.referral_program_milestones.referral_program_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `required_referrals` | `Pricing & Promotions.referral_program_milestones.required_referrals` | Retain; explicit overrides and profile apply |
| `reward_type` | `Pricing & Promotions.referral_program_milestones.reward_type` | Retain; explicit overrides and profile apply |
| `reward_value` | `Pricing & Promotions.referral_program_milestones.reward_value` | Retain; explicit overrides and profile apply |
| `created_at` | `Pricing & Promotions.referral_program_milestones.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Pricing & Promotions.referral_program_milestones.updated_at` | Retain; explicit overrides and profile apply |
| `retired_at` | `Pricing & Promotions.referral_program_milestones.retired_at` | Retain; explicit overrides and profile apply |
### referral_rewards → referral_rewards

[Current declarations](01-current-schema-inventory.md#referral_rewards). **Profile:** E. **Target changes:** program_version bigint, qualification_event_id ID, wallet_posting_id REF?, coupon_id ID?, issued_at INSTANT?, revoked_at INSTANT?; retain entitlement_key uniqueness and recovery_due; revocation produces a reversal/receivable, never silently removes value.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Pricing & Promotions.referral_rewards.id` | Remap ID through owner/source-table import map; retain old ID there |
| `referrer_id` | `Pricing & Promotions.referral_rewards.referrer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `referred_id` | `Pricing & Promotions.referral_rewards.referred_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `order_id` | `Pricing & Promotions.referral_rewards.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `referral_program_id` | `Pricing & Promotions.referral_rewards.referral_program_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `milestone_id` | `Pricing & Promotions.referral_rewards.milestone_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `reward_type` | `Pricing & Promotions.referral_rewards.reward_type` | Retain; explicit overrides and profile apply |
| `reward_value` | `Pricing & Promotions.referral_rewards.reward_value` | Retain; explicit overrides and profile apply |
| `coupon_code` | `Pricing & Promotions.referral_rewards.coupon_code` | Retain; explicit overrides and profile apply |
| `reward_amount` | `Pricing & Promotions.referral_rewards.reward_amount` | Retain; explicit overrides and profile apply |
| `status` | `Pricing & Promotions.referral_rewards.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Pricing & Promotions.referral_rewards.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Pricing & Promotions.referral_rewards.updated_at` | Retain; explicit overrides and profile apply |
| `referral_threshold` | `Pricing & Promotions.referral_rewards.referral_threshold` | Retain; explicit overrides and profile apply |
| `entitlement_key` | `Pricing & Promotions.referral_rewards.entitlement_key` | Retain; explicit overrides and profile apply |
| `recovery_due` | `Pricing & Promotions.referral_rewards.recovery_due` | Retain; explicit overrides and profile apply |
### promotion_locks → promotion_locks

[Current declarations](01-current-schema-inventory.md#promotion_locks). **Profile:** native framework/internal. **Target changes:** tenant_id ID, lock_scope STR(100); PK(tenant_id,name); coordination row remains internal, never a remote distributed transaction lock.

| Source field | Target field | Disposition |
|---|---|---|
| `name` | `Pricing & Promotions.promotion_locks.name` | Retain; explicit overrides and profile apply |

## Inventory

### warehouses → warehouses

[Current declarations](01-current-schema-inventory.md#warehouses). **Profile:** E. **Target changes:** legal_entity_id REF, office_id REF?, country_code STR(2), timezone STR(64), warehouse_type STR(30), fulfillment_priority INT default 0; licenses move to warehouse_licenses while legacy fields remain mapped evidence/projections.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.warehouses.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Inventory.warehouses.name` | Retain; explicit overrides and profile apply |
| `company_name` | `Inventory.warehouses.company_name` | Retain; explicit overrides and profile apply |
| `gstin` | `Inventory.warehouses.gstin` | Retain; explicit overrides and profile apply |
| `phone` | `Inventory.warehouses.phone` | Retain; explicit overrides and profile apply |
| `email` | `Inventory.warehouses.email` | Retain; explicit overrides and profile apply |
| `reference_no` | `Inventory.warehouses.reference_no` | Retain; explicit overrides and profile apply |
| `seed_lic_no` | `Inventory.warehouses.seed_lic_no` | Retain; explicit overrides and profile apply |
| `pesti_lic_no` | `Inventory.warehouses.pesti_lic_no` | Retain; explicit overrides and profile apply |
| `ebiller_id` | `Inventory.warehouses.ebiller_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `code` | `Inventory.warehouses.code` | Retain; explicit overrides and profile apply |
| `address` | `Inventory.warehouses.address` | Retain; explicit overrides and profile apply |
| `address_line_1` | `Inventory.warehouses.address_line_1` | Retain; explicit overrides and profile apply |
| `address_line_2` | `Inventory.warehouses.address_line_2` | Retain; explicit overrides and profile apply |
| `village_id` | `Inventory.warehouses.village_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `village_name` | `Inventory.warehouses.village_name` | Retain; explicit overrides and profile apply |
| `post_office` | `Inventory.warehouses.post_office` | Retain; explicit overrides and profile apply |
| `taluka` | `Inventory.warehouses.taluka` | Retain; explicit overrides and profile apply |
| `city` | `Inventory.warehouses.city` | Retain; explicit overrides and profile apply |
| `state` | `Inventory.warehouses.state` | Retain; explicit overrides and profile apply |
| `pincode` | `Inventory.warehouses.pincode` | Retain; explicit overrides and profile apply |
| `status` | `Inventory.warehouses.status` | Retain; explicit overrides and profile apply |
| `is_default` | `Inventory.warehouses.is_default` | Retain; explicit overrides and profile apply |
| `is_active` | `Inventory.warehouses.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Inventory.warehouses.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.warehouses.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Inventory.warehouses.deleted_at` | Retain; explicit overrides and profile apply |
### stocks → stocks

[Current declarations](01-current-schema-inventory.md#stocks). **Profile:** E. **Target changes:** variant_id REF, inventory_policy_id ID FK?, row_version VERSION; existing quantity/counters map to named buckets and reconciled stock balances; UQ(tenant_id, variant_id, warehouse_id) for warehouse summary. Never duplicate stock on resurrection.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.stocks.id` | Remap ID through owner/source-table import map; retain old ID there |
| `product_id` | `Inventory.stocks.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `warehouse_id` | `Inventory.stocks.warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `quantity` | `Inventory.stocks.quantity` | Retain; explicit overrides and profile apply |
| `reserved_qty` | `Inventory.stocks.reserved_qty` | Retain; explicit overrides and profile apply |
| `dispatched_qty` | `Inventory.stocks.dispatched_qty` | Retain; explicit overrides and profile apply |
| `committed_qty` | `Inventory.stocks.committed_qty` | Retain; explicit overrides and profile apply |
| `in_transit_qty` | `Inventory.stocks.in_transit_qty` | Retain; explicit overrides and profile apply |
| `damaged_qty` | `Inventory.stocks.damaged_qty` | Retain; explicit overrides and profile apply |
| `allow_overselling` | `Inventory.stocks.allow_overselling` | Retain; explicit overrides and profile apply |
| `overselling_qty` | `Inventory.stocks.overselling_qty` | Retain; explicit overrides and profile apply |
| `status` | `Inventory.stocks.status` | Retain; explicit overrides and profile apply |
| `is_sku_enabled` | `Inventory.stocks.is_sku_enabled` | Retain; explicit overrides and profile apply |
| `created_at` | `Inventory.stocks.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.stocks.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Inventory.stocks.deleted_at` | Retain; explicit overrides and profile apply |
### stock_batches → stock_batches

[Current declarations](01-current-schema-inventory.md#stock_batches). **Profile:** E. **Target changes:** lot_id ID FK, location_id ID FK, variant_id REF; stable lot metadata moves to inventory_lots. UQ(tenant_id, lot_id, location_id) for lot quantity summary, explicit sentinel for untracked lot in balance keys.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.stock_batches.id` | Remap ID through owner/source-table import map; retain old ID there |
| `product_id` | `Inventory.stock_batches.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `warehouse_id` | `Inventory.stock_batches.warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `batch_number` | `Inventory.stock_batches.batch_number` | Retain; explicit overrides and profile apply |
| `quantity` | `Inventory.stock_batches.quantity` | Retain; explicit overrides and profile apply |
| `manufacturing_date` | `Inventory.stock_batches.manufacturing_date` | Retain; explicit overrides and profile apply |
| `expiry_date` | `Inventory.stock_batches.expiry_date` | Retain; explicit overrides and profile apply |
| `status` | `Inventory.stock_batches.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Inventory.stock_batches.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.stock_batches.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Inventory.stock_batches.deleted_at` | Retain; explicit overrides and profile apply |
### stock_movements → stock_movements

[Current declarations](01-current-schema-inventory.md#stock_movements). **Profile:** H. **Target changes:** operation_id ID, entry_no INT, variant_id REF, lot_id ID?, location_id ID, from_bucket STR(30)?, to_bucket STR(30)?, quantity_delta QTY, reversal_of_id ID?, source_service STR(80), source_event_id ID; H; UQ(tenant_id, operation_id, entry_no).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.stock_movements.id` | Remap ID through owner/source-table import map; retain old ID there |
| `product_id` | `Inventory.stock_movements.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `batch_number` | `Inventory.stock_movements.batch_number` | Retain; explicit overrides and profile apply |
| `warehouse_id` | `Inventory.stock_movements.warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `reference_type` | `Inventory.stock_movements.reference_type` | Retain; explicit overrides and profile apply |
| `reference_id` | `Inventory.stock_movements.reference_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `quantity` | `Inventory.stock_movements.quantity` | Retain; explicit overrides and profile apply |
| `type` | `Inventory.stock_movements.type` | Retain; explicit overrides and profile apply |
| `status` | `Inventory.stock_movements.status` | Retain; explicit overrides and profile apply |
| `performed_by` | `Inventory.stock_movements.performed_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Inventory.stock_movements.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.stock_movements.legacy_updated_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
| `deleted_at` | `Inventory.stock_movements.legacy_deleted_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
### stock_reservations → stock_reservations

[Current declarations](01-current-schema-inventory.md#stock_reservations). **Profile:** E. **Target changes:** order_line_id REF, variant_id REF, reservation_key STR(150), allocated_qty QTY default 0, consumed_qty QTY default 0, released_qty QTY default 0, reservation_version VERSION; UQ(tenant_id, reservation_key), IX(tenant_id,status,expires_at,id).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.stock_reservations.id` | Remap ID through owner/source-table import map; retain old ID there |
| `product_id` | `Inventory.stock_reservations.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `warehouse_id` | `Inventory.stock_reservations.warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `order_id` | `Inventory.stock_reservations.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `batch_number` | `Inventory.stock_reservations.batch_number` | Retain; explicit overrides and profile apply |
| `quantity` | `Inventory.stock_reservations.quantity` | Retain; explicit overrides and profile apply |
| `expires_at` | `Inventory.stock_reservations.expires_at` | Retain; explicit overrides and profile apply |
| `status` | `Inventory.stock_reservations.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Inventory.stock_reservations.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.stock_reservations.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Inventory.stock_reservations.deleted_at` | Retain; explicit overrides and profile apply |
### stock_transfers → stock_transfers

[Current declarations](01-current-schema-inventory.md#stock_transfers). **Profile:** E. **Target changes:** legal_entity_id REF, requested_by REF, approved_by REF?, received_by REF?, operation_key STR(150), shipped_at INSTANT?; UQ(tenant_id, operation_key); from/to warehouses must differ.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.stock_transfers.id` | Remap ID through owner/source-table import map; retain old ID there |
| `transfer_no` | `Inventory.stock_transfers.transfer_no` | Retain; explicit overrides and profile apply |
| `from_warehouse_id` | `Inventory.stock_transfers.from_warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `to_warehouse_id` | `Inventory.stock_transfers.to_warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `status` | `Inventory.stock_transfers.status` | Retain; explicit overrides and profile apply |
| `sent_at` | `Inventory.stock_transfers.sent_at` | Retain; explicit overrides and profile apply |
| `received_at` | `Inventory.stock_transfers.received_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Inventory.stock_transfers.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.stock_transfers.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Inventory.stock_transfers.deleted_at` | Retain; explicit overrides and profile apply |
### stock_transfer_items → stock_transfer_items

[Current declarations](01-current-schema-inventory.md#stock_transfer_items). **Profile:** C. **Target changes:** variant_id REF, source_location_id ID?, destination_location_id ID?, lot_id ID?, shipped_qty QTY default 0, received_qty QTY default 0, damaged_qty QTY default 0, in_transit_qty QTY default 0; receive in partial acknowledgements.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.stock_transfer_items.id` | Remap ID through owner/source-table import map; retain old ID there |
| `stock_transfer_id` | `Inventory.stock_transfer_items.stock_transfer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `product_id` | `Inventory.stock_transfer_items.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `batch_number` | `Inventory.stock_transfer_items.batch_number` | Retain; explicit overrides and profile apply |
| `quantity` | `Inventory.stock_transfer_items.quantity` | Retain; explicit overrides and profile apply |
| `created_at` | `Inventory.stock_transfer_items.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.stock_transfer_items.updated_at` | Retain; explicit overrides and profile apply |
### inventory_adjustments → inventory_adjustments

[Current declarations](01-current-schema-inventory.md#inventory_adjustments). **Profile:** E. **Target changes:** adjustment_type STR(30), reason_code STR(80), approved_by REF?, approved_at INSTANT?, operation_key STR(150); UQ(tenant_id, operation_key); segregate requester and approver where policy requires.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.inventory_adjustments.id` | Remap ID through owner/source-table import map; retain old ID there |
| `reference_no` | `Inventory.inventory_adjustments.reference_no` | Retain; explicit overrides and profile apply |
| `warehouse_id` | `Inventory.inventory_adjustments.warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `adjusted_by` | `Inventory.inventory_adjustments.adjusted_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `reason` | `Inventory.inventory_adjustments.reason` | Retain; explicit overrides and profile apply |
| `status` | `Inventory.inventory_adjustments.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Inventory.inventory_adjustments.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.inventory_adjustments.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Inventory.inventory_adjustments.deleted_at` | Retain; explicit overrides and profile apply |
### inventory_adjustment_items → inventory_adjustment_items

[Current declarations](01-current-schema-inventory.md#inventory_adjustment_items). **Profile:** C. **Target changes:** variant_id REF, location_id ID, lot_id ID?, counted_at INSTANT, baseline_version bigint; difference = new_qty - current_qty. Do not apply a stale count silently.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.inventory_adjustment_items.id` | Remap ID through owner/source-table import map; retain old ID there |
| `adjustment_id` | `Inventory.inventory_adjustment_items.adjustment_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `product_id` | `Inventory.inventory_adjustment_items.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `current_qty` | `Inventory.inventory_adjustment_items.current_qty` | Retain; explicit overrides and profile apply |
| `new_qty` | `Inventory.inventory_adjustment_items.new_qty` | Retain; explicit overrides and profile apply |
| `difference` | `Inventory.inventory_adjustment_items.difference` | Retain; explicit overrides and profile apply |
| `created_at` | `Inventory.inventory_adjustment_items.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Inventory.inventory_adjustment_items.updated_at` | Retain; explicit overrides and profile apply |
### user_warehouse → warehouse_access_grants

[Current declarations](01-current-schema-inventory.md#user_warehouse). **Profile:** E. **Target changes:** principal_id REF, warehouse_id ID FK, permission_code STR(60), valid_from INSTANT, valid_to INSTANT?, granted_by REF?; UQ(tenant_id,principal_id,warehouse_id,permission_code). Empty current relationship is replaced by warehouse_access_grants.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Inventory.warehouse_access_grants.id` | Retain empty-row provenance; new grants require real principal/warehouse values |
| `created_at` | `Inventory.warehouse_access_grants.created_at` | Retain empty-row provenance; new grants require real principal/warehouse values |
| `updated_at` | `Inventory.warehouse_access_grants.updated_at` | Retain empty-row provenance; new grants require real principal/warehouse values |

## Procurement

### suppliers → suppliers

[Current declarations](01-current-schema-inventory.md#suppliers). **Profile:** E. **Target changes:** supplier_code STR(100), legal_name STR(255)?, country_code STR(2), default_currency STR(3), onboarding_status STR(30), preferred_payment_terms_id ID?; profile owned here, credit exposure from Finance.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Procurement.suppliers.id` | Remap ID through owner/source-table import map; retain old ID there |
| `uuid` | `Procurement.suppliers.uuid` | Retain; explicit overrides and profile apply |
| `party_code` | `Procurement.suppliers.party_code` | Retain; explicit overrides and profile apply |
| `firstname` | `Procurement.suppliers.firstname` | Retain; explicit overrides and profile apply |
| `lastname` | `Procurement.suppliers.lastname` | Retain; explicit overrides and profile apply |
| `email` | `Procurement.suppliers.email` | Retain; explicit overrides and profile apply |
| `phone` | `Procurement.suppliers.phone` | Retain; explicit overrides and profile apply |
| `company_name` | `Procurement.suppliers.company_name` | Retain; explicit overrides and profile apply |
| `gst_no` | `Procurement.suppliers.gst_no` | Retain; explicit overrides and profile apply |
| `pan_no` | `Procurement.suppliers.pan_no` | Retain; explicit overrides and profile apply |
| `credit_limit` | `Procurement.suppliers.credit_limit` | Retain; explicit overrides and profile apply |
| `credit_days` | `Procurement.suppliers.credit_days` | Retain; explicit overrides and profile apply |
| `status` | `Procurement.suppliers.status` | Retain; explicit overrides and profile apply |
| `is_active` | `Procurement.suppliers.is_active` | Retain; explicit overrides and profile apply |
| `internal_notes` | `Procurement.suppliers.internal_notes` | Retain; explicit overrides and profile apply |
| `address_line_1` | `Procurement.suppliers.address_line_1` | Retain; explicit overrides and profile apply |
| `address_line_2` | `Procurement.suppliers.address_line_2` | Retain; explicit overrides and profile apply |
| `village_id` | `Procurement.suppliers.village_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `village_name` | `Procurement.suppliers.village_name` | Retain; explicit overrides and profile apply |
| `post_office` | `Procurement.suppliers.post_office` | Retain; explicit overrides and profile apply |
| `taluka` | `Procurement.suppliers.taluka` | Retain; explicit overrides and profile apply |
| `district` | `Procurement.suppliers.district` | Retain; explicit overrides and profile apply |
| `city` | `Procurement.suppliers.city` | Retain; explicit overrides and profile apply |
| `state` | `Procurement.suppliers.state` | Retain; explicit overrides and profile apply |
| `pincode` | `Procurement.suppliers.pincode` | Retain; explicit overrides and profile apply |
| `created_at` | `Procurement.suppliers.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Procurement.suppliers.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Procurement.suppliers.deleted_at` | Retain; explicit overrides and profile apply |
### purchase_orders → purchase_orders

[Current declarations](01-current-schema-inventory.md#purchase_orders). **Profile:** E. **Target changes:** legal_entity_id REF, currency_code STR(3), supplier_snapshot JSON, order_revision bigint, payment_terms_snapshot JSON, approval_policy_version bigint, closed_at INSTANT?; paid_amount/payment_status are Finance projections.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Procurement.purchase_orders.id` | Remap ID through owner/source-table import map; retain old ID there |
| `po_number` | `Procurement.purchase_orders.po_number` | Retain; explicit overrides and profile apply |
| `supplier_id` | `Procurement.purchase_orders.supplier_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `warehouse_id` | `Procurement.purchase_orders.warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `status` | `Procurement.purchase_orders.status` | Retain; explicit overrides and profile apply |
| `approved_by` | `Procurement.purchase_orders.approved_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `approved_at` | `Procurement.purchase_orders.approved_at` | Retain; explicit overrides and profile apply |
| `rejection_reason` | `Procurement.purchase_orders.rejection_reason` | Retain; explicit overrides and profile apply |
| `expected_delivery_date` | `Procurement.purchase_orders.expected_delivery_date` | Retain; explicit overrides and profile apply |
| `total_amount` | `Procurement.purchase_orders.total_amount` | Retain; explicit overrides and profile apply |
| `tax_amount` | `Procurement.purchase_orders.tax_amount` | Retain; explicit overrides and profile apply |
| `discount_amount` | `Procurement.purchase_orders.discount_amount` | Retain; explicit overrides and profile apply |
| `net_amount` | `Procurement.purchase_orders.net_amount` | Retain; explicit overrides and profile apply |
| `paid_amount` | `Procurement.purchase_orders.paid_amount` | Retain; explicit overrides and profile apply |
| `payment_status` | `Procurement.purchase_orders.payment_status` | Retain; explicit overrides and profile apply |
| `notes` | `Procurement.purchase_orders.notes` | Retain; explicit overrides and profile apply |
| `invoice_path` | `Procurement.purchase_orders.invoice_path` | Retain; explicit overrides and profile apply |
| `created_by` | `Procurement.purchase_orders.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Procurement.purchase_orders.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Procurement.purchase_orders.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Procurement.purchase_orders.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Procurement.purchase_orders.deleted_at` | Retain; explicit overrides and profile apply |
### purchase_order_items → purchase_order_items

[Current declarations](01-current-schema-inventory.md#purchase_order_items). **Profile:** C. **Target changes:** line_no INT, variant_id REF, supplier_sku STR(150)?, uom_code STR(30), conversion_factor PRICE default 1, cancelled_qty QTY default 0, product_snapshot JSON; widen quantities to QTY and unit_price to PRICE; UQ(tenant_id,purchase_order_id,line_no).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Procurement.purchase_order_items.id` | Remap ID through owner/source-table import map; retain old ID there |
| `purchase_order_id` | `Procurement.purchase_order_items.purchase_order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `product_id` | `Procurement.purchase_order_items.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `quantity` | `Procurement.purchase_order_items.quantity` | Retain; explicit overrides and profile apply |
| `received_qty` | `Procurement.purchase_order_items.received_qty` | Retain; explicit overrides and profile apply |
| `unit_price` | `Procurement.purchase_order_items.unit_price` | Retain; explicit overrides and profile apply |
| `tax_rate` | `Procurement.purchase_order_items.tax_rate` | Retain; explicit overrides and profile apply |
| `tax_amount` | `Procurement.purchase_order_items.tax_amount` | Retain; explicit overrides and profile apply |
| `discount_amount` | `Procurement.purchase_order_items.discount_amount` | Retain; explicit overrides and profile apply |
| `total_price` | `Procurement.purchase_order_items.total_price` | Retain; explicit overrides and profile apply |
| `net_amount` | `Procurement.purchase_order_items.net_amount` | Retain; explicit overrides and profile apply |
| `created_at` | `Procurement.purchase_order_items.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Procurement.purchase_order_items.updated_at` | Retain; explicit overrides and profile apply |
### goods_receipts → goods_receipts

[Current declarations](01-current-schema-inventory.md#goods_receipts). **Profile:** E. **Target changes:** operation_key STR(150), inventory_ack_id REF?, inventory_status STR(30), supplier_delivery_no STR(100)?, accepted_at INSTANT?; UQ(tenant_id,operation_key); completed only after durable receipt acceptance semantics.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Procurement.goods_receipts.id` | Remap ID through owner/source-table import map; retain old ID there |
| `grn_number` | `Procurement.goods_receipts.grn_number` | Retain; explicit overrides and profile apply |
| `purchase_order_id` | `Procurement.goods_receipts.purchase_order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `warehouse_id` | `Procurement.goods_receipts.warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `received_date` | `Procurement.goods_receipts.received_date` | Retain; explicit overrides and profile apply |
| `status` | `Procurement.goods_receipts.status` | Retain; explicit overrides and profile apply |
| `notes` | `Procurement.goods_receipts.notes` | Retain; explicit overrides and profile apply |
| `created_by` | `Procurement.goods_receipts.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Procurement.goods_receipts.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Procurement.goods_receipts.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Procurement.goods_receipts.deleted_at` | Retain; explicit overrides and profile apply |
### goods_receipt_items → goods_receipt_items

[Current declarations](01-current-schema-inventory.md#goods_receipt_items). **Profile:** C. **Target changes:** line_no INT, variant_id REF, uom_code STR(30), inventory_lot_id REF?, inspection_status STR(30); widen quantities to QTY, check accepted_qty + rejected_qty <= received_qty; inventory-applied quantities tracked separately.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Procurement.goods_receipt_items.id` | Remap ID through owner/source-table import map; retain old ID there |
| `goods_receipt_id` | `Procurement.goods_receipt_items.goods_receipt_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `purchase_order_item_id` | `Procurement.goods_receipt_items.purchase_order_item_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `product_id` | `Procurement.goods_receipt_items.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `batch_number` | `Procurement.goods_receipt_items.batch_number` | Retain; explicit overrides and profile apply |
| `manufacturing_date` | `Procurement.goods_receipt_items.manufacturing_date` | Retain; explicit overrides and profile apply |
| `expiry_date` | `Procurement.goods_receipt_items.expiry_date` | Retain; explicit overrides and profile apply |
| `received_qty` | `Procurement.goods_receipt_items.received_qty` | Retain; explicit overrides and profile apply |
| `accepted_qty` | `Procurement.goods_receipt_items.accepted_qty` | Retain; explicit overrides and profile apply |
| `rejected_qty` | `Procurement.goods_receipt_items.rejected_qty` | Retain; explicit overrides and profile apply |
| `notes` | `Procurement.goods_receipt_items.notes` | Retain; explicit overrides and profile apply |
| `created_at` | `Procurement.goods_receipt_items.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Procurement.goods_receipt_items.updated_at` | Retain; explicit overrides and profile apply |

## Orders & Checkout

### orders → orders

[Current declarations](01-current-schema-inventory.md#orders). **Profile:** E. **Target changes:** legal_entity_id REF, currency_code STR(3), channel STR(30), external_reference STR(150)?, quote_id REF?, quote_version bigint?, pricing_snapshot_hash STR(64), payment_status STR(30), fulfillment_status STR(30), return_status STR(30), customer_snapshot JSON, snapshot_schema_version INT default 1; E, IX(tenant_id,party_id,order_date,id).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Orders & Checkout.orders.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_no` | `Orders & Checkout.orders.order_no` | Retain; explicit overrides and profile apply |
| `type` | `Orders & Checkout.orders.type` | Retain; explicit overrides and profile apply |
| `party_id` | `Orders & Checkout.orders.party_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `order_date` | `Orders & Checkout.orders.order_date` | Retain; explicit overrides and profile apply |
| `total_amount` | `Orders & Checkout.orders.total_amount` | Retain; explicit overrides and profile apply |
| `tax_amount` | `Orders & Checkout.orders.tax_amount` | Retain; explicit overrides and profile apply |
| `discount_amount` | `Orders & Checkout.orders.discount_amount` | Retain; explicit overrides and profile apply |
| `coupon_code` | `Orders & Checkout.orders.coupon_code` | Retain; explicit overrides and profile apply |
| `applied_offer_id` | `Orders & Checkout.orders.applied_offer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `selected_offer_id` | `Orders & Checkout.orders.selected_offer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `net_amount` | `Orders & Checkout.orders.net_amount` | Retain; explicit overrides and profile apply |
| `wallet_amount_used` | `Orders & Checkout.orders.wallet_amount_used` | Retain; explicit overrides and profile apply |
| `cashback_earned` | `Orders & Checkout.orders.cashback_earned` | Retain; explicit overrides and profile apply |
| `status` | `Orders & Checkout.orders.status` | Retain; explicit overrides and profile apply |
| `future_order_date` | `Orders & Checkout.orders.future_order_date` | Retain; explicit overrides and profile apply |
| `scheduled_confirmation_date` | `Orders & Checkout.orders.scheduled_confirmation_date` | Retain; explicit overrides and profile apply |
| `confirmation_attempts` | `Orders & Checkout.orders.confirmation_attempts` | Retain; explicit overrides and profile apply |
| `pending_at` | `Orders.orders.pending_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `pending_by` | `Orders.orders.pending_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `pending_confirmation_at` | `Orders.orders.pending_confirmation_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `pending_confirmation_by` | `Orders.orders.pending_confirmation_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `future_order_at` | `Orders.orders.future_order_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `future_order_by` | `Orders.orders.future_order_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `confirmed_at` | `Orders.orders.confirmed_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `confirmed_by` | `Orders.orders.confirmed_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `processing_at` | `Orders.orders.processing_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `processing_by` | `Orders.orders.processing_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `ready_to_ship_at` | `Orders.orders.ready_to_ship_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `ready_to_ship_by` | `Orders.orders.ready_to_ship_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `dispatched_at` | `Orders.orders.dispatched_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `dispatched_by` | `Orders.orders.dispatched_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `shipped_at` | `Orders.orders.shipped_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `shipped_by` | `Orders.orders.shipped_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `delivered_at` | `Orders.orders.delivered_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `delivered_by` | `Orders.orders.delivered_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `cancelled_at` | `Orders.orders.cancelled_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `cancelled_by` | `Orders.orders.cancelled_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `returned_at` | `Orders.orders.returned_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `returned_by` | `Orders.orders.returned_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `return_requested_at` | `Orders.orders.return_requested_at` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `return_requested_by` | `Orders.orders.return_requested_by` | Retained compatibility milestone projection; timeline owns transitions, original value preserved |
| `warehouse_id` | `Orders & Checkout.orders.warehouse_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `shipping_address_id` | `Orders.order_address_snapshots.shipping_address_id` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_address_line_1` | `Orders.order_address_snapshots.shipping_address_line_1` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_address_line_2` | `Orders.order_address_snapshots.shipping_address_line_2` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_village_id` | `Orders.order_address_snapshots.shipping_village_id` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_village_name` | `Orders.order_address_snapshots.shipping_village_name` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_post_office` | `Orders.order_address_snapshots.shipping_post_office` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_taluka` | `Orders.order_address_snapshots.shipping_taluka` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_district` | `Orders.order_address_snapshots.shipping_district` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_city` | `Orders.order_address_snapshots.shipping_city` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_state` | `Orders.order_address_snapshots.shipping_state` | Move to immutable purpose-specific child; preserve both address reference and text |
| `shipping_pincode` | `Orders.order_address_snapshots.shipping_pincode` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_address_id` | `Orders.order_address_snapshots.billing_address_id` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_address_line_1` | `Orders.order_address_snapshots.billing_address_line_1` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_address_line_2` | `Orders.order_address_snapshots.billing_address_line_2` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_village_id` | `Orders.order_address_snapshots.billing_village_id` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_village_name` | `Orders.order_address_snapshots.billing_village_name` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_post_office` | `Orders.order_address_snapshots.billing_post_office` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_taluka` | `Orders.order_address_snapshots.billing_taluka` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_district` | `Orders.order_address_snapshots.billing_district` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_city` | `Orders.order_address_snapshots.billing_city` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_state` | `Orders.order_address_snapshots.billing_state` | Move to immutable purpose-specific child; preserve both address reference and text |
| `billing_pincode` | `Orders.order_address_snapshots.billing_pincode` | Move to immutable purpose-specific child; preserve both address reference and text |
| `created_by` | `Orders & Checkout.orders.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Orders & Checkout.orders.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Orders & Checkout.orders.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Orders & Checkout.orders.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Orders & Checkout.orders.deleted_at` | Retain; explicit overrides and profile apply |
| `office_id` | `Orders & Checkout.orders.office_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `state_team_id` | `Orders & Checkout.orders.state_team_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
### order_items → order_items

[Current declarations](01-current-schema-inventory.md#order_items). **Profile:** C. **Target changes:** line_no INT, variant_id REF, sku_snapshot STR(150), product_name_snapshot STR(512), variant_snapshot JSON?, uom_code STR(30), uom_conversion PRICE default 1, gross_unit_price PRICE, currency_code STR(3), tax_basis STR(30), rounding_policy STR(50), fulfilled_qty QTY default 0, cancelled_qty QTY default 0; UQ(tenant_id,order_id,line_no).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Orders & Checkout.order_items.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_id` | `Orders & Checkout.order_items.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `product_id` | `Orders & Checkout.order_items.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `product_variant_id` | `Orders & Checkout.order_items.product_variant_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `batch_number` | `Orders & Checkout.order_items.batch_number` | Retain; explicit overrides and profile apply |
| `quantity` | `Orders & Checkout.order_items.quantity` | Retain; explicit overrides and profile apply |
| `unit_price` | `Orders & Checkout.order_items.unit_price` | Retain; explicit overrides and profile apply |
| `tax_rate` | `Orders & Checkout.order_items.tax_rate` | Retain; explicit overrides and profile apply |
| `tax_amount` | `Orders & Checkout.order_items.tax_amount` | Retain; explicit overrides and profile apply |
| `discount_amount` | `Orders & Checkout.order_items.discount_amount` | Retain; explicit overrides and profile apply |
| `is_gift` | `Orders & Checkout.order_items.is_gift` | Retain; explicit overrides and profile apply |
| `gift_source` | `Orders & Checkout.order_items.gift_source` | Retain; explicit overrides and profile apply |
| `total_amount` | `Orders & Checkout.order_items.total_amount` | Retain; explicit overrides and profile apply |
| `created_at` | `Orders & Checkout.order_items.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Orders & Checkout.order_items.updated_at` | Retain; explicit overrides and profile apply |
### order_status_logs → order_status_logs

[Current declarations](01-current-schema-inventory.md#order_status_logs). **Profile:** H. **Target changes:** from_status STR(30)?, to_status STR(30), aggregate_version bigint, event_id ID, reason_code STR(80)?; H; UQ(tenant_id,order_id,aggregate_version); keep old status as to_status.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Orders & Checkout.order_status_logs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_id` | `Orders & Checkout.order_status_logs.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `status` | `Orders & Checkout.order_status_logs.status` | Retain; explicit overrides and profile apply |
| `notes` | `Orders & Checkout.order_status_logs.notes` | Retain; explicit overrides and profile apply |
| `changed_by` | `Orders & Checkout.order_status_logs.changed_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Orders & Checkout.order_status_logs.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Orders & Checkout.order_status_logs.updated_at` | Retain; explicit overrides and profile apply |
### order_verification_logs → order_verification_logs

[Current declarations](01-current-schema-inventory.md#order_verification_logs). **Profile:** H. **Target changes:** attempt_no INT, channel STR(30), idempotency_key STR(150), completed_at INSTANT?; UQ(tenant_id,order_id,attempt_no); notes/followup remain.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Orders & Checkout.order_verification_logs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_id` | `Orders & Checkout.order_verification_logs.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `outcome` | `Orders & Checkout.order_verification_logs.outcome` | Retain; explicit overrides and profile apply |
| `remark` | `Orders & Checkout.order_verification_logs.remark` | Retain; explicit overrides and profile apply |
| `follow_up_at` | `Orders & Checkout.order_verification_logs.follow_up_at` | Retain; explicit overrides and profile apply |
| `created_by` | `Orders & Checkout.order_verification_logs.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Orders & Checkout.order_verification_logs.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Orders & Checkout.order_verification_logs.updated_at` | Retain; explicit overrides and profile apply |
### storefront_checkouts → storefront_checkouts

[Current declarations](01-current-schema-inventory.md#storefront_checkouts). **Profile:** E. **Target changes:** checkout_id ID FK?, principal_id REF, request_hash STR(64), status STR(30), completed_at INSTANT?; preserve current request_key and one-order linkage, use a new checkout_sessions row for pending requests before an order exists.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Orders & Checkout.storefront_checkouts.id` | Remap ID through owner/source-table import map; retain old ID there |
| `request_key` | `Orders & Checkout.storefront_checkouts.request_key` | Retain; explicit overrides and profile apply |
| `customer_account_id` | `Orders & Checkout.storefront_checkouts.customer_account_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `order_id` | `Orders & Checkout.storefront_checkouts.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `contact_name` | `Orders & Checkout.storefront_checkouts.contact_name` | Retain; explicit overrides and profile apply |
| `contact_phone` | `Orders & Checkout.storefront_checkouts.contact_phone` | Retain; explicit overrides and profile apply |
| `created_at` | `Orders & Checkout.storefront_checkouts.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Orders & Checkout.storefront_checkouts.updated_at` | Retain; explicit overrides and profile apply |
### cancel_reasons → cancel_reasons

[Current declarations](01-current-schema-inventory.md#cancel_reasons). **Profile:** E. **Target changes:** code STR(80), sort_order INT default 0, retired_at INSTANT?; UQ(tenant_id,code); snapshots preserve old labels after retirement.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Orders & Checkout.cancel_reasons.id` | Remap ID through owner/source-table import map; retain old ID there |
| `reason` | `Orders & Checkout.cancel_reasons.reason` | Retain; explicit overrides and profile apply |
| `is_active` | `Orders & Checkout.cancel_reasons.is_active` | Retain; explicit overrides and profile apply |
| `created_by` | `Orders & Checkout.cancel_reasons.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Orders & Checkout.cancel_reasons.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Orders & Checkout.cancel_reasons.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Orders & Checkout.cancel_reasons.updated_at` | Retain; explicit overrides and profile apply |

## Finance

### invoices → invoices

[Current declarations](01-current-schema-inventory.md#invoices). **Profile:** E. **Target changes:** legal_entity_id REF, currency_code STR(3), series STR(40), fiscal_period STR(30), issued_at INSTANT?, voided_at INSTANT?, document_version bigint, issuer_snapshot JSON, customer_snapshot JSON, billing_address_snapshot JSON, tax_snapshot_schema INT, rounding_amount MONEY default 0, outstanding_amount MONEY projection; status separates document_state and settlement_state.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Finance.invoices.id` | Remap ID through owner/source-table import map; retain old ID there |
| `invoice_no` | `Finance.invoices.invoice_no` | Retain; explicit overrides and profile apply |
| `order_id` | `Finance.invoices.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `invoice_date` | `Finance.invoices.invoice_date` | Retain; explicit overrides and profile apply |
| `due_date` | `Finance.invoices.due_date` | Retain; explicit overrides and profile apply |
| `total_amount` | `Finance.invoices.total_amount` | Retain; explicit overrides and profile apply |
| `tax_amount` | `Finance.invoices.tax_amount` | Retain; explicit overrides and profile apply |
| `net_amount` | `Finance.invoices.net_amount` | Retain; explicit overrides and profile apply |
| `status` | `Finance.invoices.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Finance.invoices.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Finance.invoices.legacy_updated_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
| `deleted_at` | `Finance.invoices.legacy_deleted_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
### payments → payments

[Current declarations](01-current-schema-inventory.md#payments). **Profile:** E. **Target changes:** legal_entity_id REF, currency_code STR(3), provider_account_id ID?, payment_intent_id ID?, provider_transaction_id STR(150)?, idempotency_key STR(150), settled_at INSTANT?, reversal_payment_id ID?; immutable settled movement, corrections via reversal; UQ(tenant_id,idempotency_key).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Finance.payments.id` | Remap ID through owner/source-table import map; retain old ID there |
| `payment_no` | `Finance.payments.payment_no` | Retain; explicit overrides and profile apply |
| `invoice_id` | `Finance.payments.invoice_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `order_id` | `Finance.payments.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `amount` | `Finance.payments.amount` | Retain; explicit overrides and profile apply |
| `payment_method` | `Finance.payments.payment_method` | Retain; explicit overrides and profile apply |
| `transaction_id` | `Finance.payments.transaction_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `payment_date` | `Finance.payments.payment_date` | Retain; explicit overrides and profile apply |
| `status` | `Finance.payments.status` | Retain; explicit overrides and profile apply |
| `recorded_by` | `Finance.payments.recorded_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `recorded_at` | `Finance.payments.recorded_at` | Retain; explicit overrides and profile apply |
| `reverted_by` | `Finance.payments.reverted_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `reverted_at` | `Finance.payments.reverted_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Finance.payments.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Finance.payments.legacy_updated_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
| `deleted_at` | `Finance.payments.legacy_deleted_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
### refunds → refunds

[Current declarations](01-current-schema-inventory.md#refunds). **Profile:** E. **Target changes:** currency_code STR(3), original_payment_id ID?, settlement_entitlement_id ID FK, provider_refund_id STR(150)?, idempotency_key STR(150), failure_code STR(60)?; original_payment optional only for a credit-only settlement, cash refund requires it; preserve unique credit_note_id linkage.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Finance.refunds.id` | Remap ID through owner/source-table import map; retain old ID there |
| `refund_no` | `Finance.refunds.refund_no` | Retain; explicit overrides and profile apply |
| `order_id` | `Finance.refunds.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `invoice_id` | `Finance.refunds.invoice_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `order_return_id` | `Finance.refunds.order_return_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `amount` | `Finance.refunds.amount` | Retain; explicit overrides and profile apply |
| `payment_method` | `Finance.refunds.payment_method` | Retain; explicit overrides and profile apply |
| `transaction_id` | `Finance.refunds.transaction_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `status` | `Finance.refunds.status` | Retain; explicit overrides and profile apply |
| `notes` | `Finance.refunds.notes` | Retain; explicit overrides and profile apply |
| `processed_by` | `Finance.refunds.processed_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `processed_at` | `Finance.refunds.processed_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Finance.refunds.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Finance.refunds.updated_at` | Retain; explicit overrides and profile apply |
| `credit_note_id` | `Finance.refunds.credit_note_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
### credit_notes → credit_notes

[Current declarations](01-current-schema-inventory.md#credit_notes). **Profile:** E. **Target changes:** legal_entity_id REF, credit_note_no STR(100), currency_code STR(3), issued_at INSTANT?, reason_code STR(80), settlement_entitlement_id ID FK; balance_remaining is an allocation projection; UQ(tenant_id,legal_entity_id,credit_note_no).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Finance.credit_notes.id` | Remap ID through owner/source-table import map; retain old ID there |
| `customer_id` | `Finance.credit_notes.customer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `invoice_id` | `Finance.credit_notes.invoice_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `order_return_id` | `Finance.credit_notes.order_return_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `amount` | `Finance.credit_notes.amount` | Retain; explicit overrides and profile apply |
| `balance_remaining` | `Finance.credit_notes.balance_remaining` | Retain; explicit overrides and profile apply |
| `status` | `Finance.credit_notes.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Finance.credit_notes.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Finance.credit_notes.updated_at` | Retain; explicit overrides and profile apply |
### wallet_transactions → wallet_transactions

[Current declarations](01-current-schema-inventory.md#wallet_transactions). **Profile:** H. **Target changes:** wallet_account_id ID FK, journal_entry_id ID FK, operation_key STR(150), currency_code STR(3), reversal_of_id ID?; H; UQ(tenant_id,wallet_account_id,operation_key). Existing before/after balance retained as immutable evidence, never balance authority.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Finance.wallet_transactions.id` | Remap ID through owner/source-table import map; retain old ID there |
| `party_id` | `Finance.wallet_transactions.party_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `amount` | `Finance.wallet_transactions.amount` | Retain; explicit overrides and profile apply |
| `type` | `Finance.wallet_transactions.type` | Retain; explicit overrides and profile apply |
| `reference_type` | `Finance.wallet_transactions.reference_type` | Retain; explicit overrides and profile apply |
| `reference_id` | `Finance.wallet_transactions.reference_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `description` | `Finance.wallet_transactions.description` | Retain; explicit overrides and profile apply |
| `created_by` | `Finance.wallet_transactions.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `balance_before` | `Finance.wallet_transactions.balance_before` | Retain; explicit overrides and profile apply |
| `balance_after` | `Finance.wallet_transactions.balance_after` | Retain; explicit overrides and profile apply |
| `created_at` | `Finance.wallet_transactions.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Finance.wallet_transactions.legacy_updated_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
### purchase_order_payments → purchase_order_payments

[Current declarations](01-current-schema-inventory.md#purchase_order_payments). **Profile:** E. **Target changes:** supplier_id REF, legal_entity_id REF, currency_code STR(3), vendor_payment_id ID FK?, idempotency_key STR(150); retain current paid amounts/history in Finance; procurement consumes payment projections only.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Finance.purchase_order_payments.id` | Remap ID through owner/source-table import map; retain old ID there |
| `purchase_order_id` | `Finance.purchase_order_payments.purchase_order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `payment_reference` | `Finance.purchase_order_payments.payment_reference` | Retain; explicit overrides and profile apply |
| `amount` | `Finance.purchase_order_payments.amount` | Retain; explicit overrides and profile apply |
| `payment_date` | `Finance.purchase_order_payments.payment_date` | Retain; explicit overrides and profile apply |
| `payment_method` | `Finance.purchase_order_payments.payment_method` | Retain; explicit overrides and profile apply |
| `notes` | `Finance.purchase_order_payments.notes` | Retain; explicit overrides and profile apply |
| `recorded_by` | `Finance.purchase_order_payments.recorded_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Finance.purchase_order_payments.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Finance.purchase_order_payments.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Finance.purchase_order_payments.deleted_at` | Retain; explicit overrides and profile apply |

## Fulfillment & Shipping

### shipments → shipments

[Current declarations](01-current-schema-inventory.md#shipments). **Profile:** E. **Target changes:** fulfillment_order_id ID FK, carrier_account_id ID FK, legal_entity_id REF, warehouse_id REF, currency_code STR(3), booking_key STR(150), provider_booking_id STR(150)?, cancellation_requested_at INSTANT?; UQ(tenant_id,booking_key); payloads stay adapter-owned and versioned.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.shipments.id` | Remap ID through owner/source-table import map; retain old ID there |
| `shipment_no` | `Fulfillment & Shipping.shipments.shipment_no` | Retain; explicit overrides and profile apply |
| `order_id` | `Fulfillment & Shipping.shipments.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `carrier_name` | `Fulfillment & Shipping.shipments.carrier_name` | Retain; explicit overrides and profile apply |
| `service_provider_id` | `Fulfillment & Shipping.shipments.service_provider_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `tracking_no` | `Fulfillment & Shipping.shipments.tracking_no` | Retain; explicit overrides and profile apply |
| `status` | `Fulfillment & Shipping.shipments.status` | Retain; explicit overrides and profile apply |
| `shipped_at` | `Fulfillment & Shipping.shipments.shipped_at` | Retain; explicit overrides and profile apply |
| `delivered_at` | `Fulfillment & Shipping.shipments.delivered_at` | Retain; explicit overrides and profile apply |
| `delivered_by` | `Fulfillment & Shipping.shipments.delivered_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `delivery_attempts` | `Fulfillment & Shipping.shipments.delivery_attempts` | Retain; explicit overrides and profile apply |
| `next_followup_date` | `Fulfillment & Shipping.shipments.next_followup_date` | Retain; explicit overrides and profile apply |
| `reschedule_reason` | `Fulfillment & Shipping.shipments.reschedule_reason` | Retain; explicit overrides and profile apply |
| `actual_weight_g` | `Fulfillment & Shipping.shipments.actual_weight_g` | Retain; explicit overrides and profile apply |
| `length_cm` | `Fulfillment & Shipping.shipments.length_cm` | Retain; explicit overrides and profile apply |
| `width_cm` | `Fulfillment & Shipping.shipments.width_cm` | Retain; explicit overrides and profile apply |
| `height_cm` | `Fulfillment & Shipping.shipments.height_cm` | Retain; explicit overrides and profile apply |
| `article_type` | `Fulfillment & Shipping.shipments.article_type` | Retain; explicit overrides and profile apply |
| `shipping_cost` | `Fulfillment & Shipping.shipments.shipping_cost` | Retain; explicit overrides and profile apply |
| `provider_response` | `Fulfillment & Shipping.shipments.provider_response` | Retain; explicit overrides and profile apply |
| `tax_components` | `Fulfillment & Shipping.shipments.tax_components` | Retain; explicit overrides and profile apply |
| `booking_data` | `Fulfillment & Shipping.shipments.booking_data` | Retain; explicit overrides and profile apply |
| `estimated_delivery_date` | `Fulfillment & Shipping.shipments.estimated_delivery_date` | Retain; explicit overrides and profile apply |
| `created_at` | `Fulfillment & Shipping.shipments.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.shipments.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Fulfillment & Shipping.shipments.deleted_at` | Retain; explicit overrides and profile apply |
| `india_post_tracking_response` | `Fulfillment & Shipping.shipments.india_post_tracking_response` | Retain; explicit overrides and profile apply |
### shipment_tracking_events → shipment_tracking_events

[Current declarations](01-current-schema-inventory.md#shipment_tracking_events). **Profile:** H. **Target changes:** carrier_account_id ID FK, source_event_id STR(150)?, payload_schema_version INT, received_at INSTANT, normalized_status STR(30), sequence_no bigint?; H; preserve provider_event_key and add scoped provider dedupe for future accounts.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.shipment_tracking_events.id` | Remap ID through owner/source-table import map; retain old ID there |
| `shipment_id` | `Fulfillment & Shipping.shipment_tracking_events.shipment_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `event_name` | `Fulfillment & Shipping.shipment_tracking_events.event_name` | Retain; explicit overrides and profile apply |
| `location` | `Fulfillment & Shipping.shipment_tracking_events.location` | Retain; explicit overrides and profile apply |
| `description` | `Fulfillment & Shipping.shipment_tracking_events.description` | Retain; explicit overrides and profile apply |
| `reschedule_reason` | `Fulfillment & Shipping.shipment_tracking_events.reschedule_reason` | Retain; explicit overrides and profile apply |
| `occurred_at` | `Fulfillment & Shipping.shipment_tracking_events.occurred_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Fulfillment & Shipping.shipment_tracking_events.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.shipment_tracking_events.updated_at` | Retain; explicit overrides and profile apply |
| `provider` | `Fulfillment & Shipping.shipment_tracking_events.provider` | Retain; explicit overrides and profile apply |
| `provider_event_code` | `Fulfillment & Shipping.shipment_tracking_events.provider_event_code` | Retain; explicit overrides and profile apply |
| `provider_office_id` | `Fulfillment & Shipping.shipment_tracking_events.provider_office_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `provider_remarks` | `Fulfillment & Shipping.shipment_tracking_events.provider_remarks` | Retain; explicit overrides and profile apply |
| `provider_is_rts` | `Fulfillment & Shipping.shipment_tracking_events.provider_is_rts` | Retain; explicit overrides and profile apply |
| `provider_payload` | `Fulfillment & Shipping.shipment_tracking_events.provider_payload` | Retain; explicit overrides and profile apply |
| `provider_event_key` | `Fulfillment & Shipping.shipment_tracking_events.provider_event_key` | Retain; explicit overrides and profile apply |
### services → services

[Current declarations](01-current-schema-inventory.md#services). **Profile:** E. **Target changes:** service_type STR(30), provider_code STR(80)?, capabilities JSON?; this is carrier/serviceability catalog, not a registry of microservices.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.services.id` | Remap ID through owner/source-table import map; retain old ID there |
| `code` | `Fulfillment & Shipping.services.code` | Retain; explicit overrides and profile apply |
| `name` | `Fulfillment & Shipping.services.name` | Retain; explicit overrides and profile apply |
| `description` | `Fulfillment & Shipping.services.description` | Retain; explicit overrides and profile apply |
| `is_active` | `Fulfillment & Shipping.services.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Fulfillment & Shipping.services.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.services.updated_at` | Retain; explicit overrides and profile apply |
### village_service_mappings → village_service_mappings

[Current declarations](01-current-schema-inventory.md#village_service_mappings). **Profile:** E. **Target changes:** carrier_account_id ID?, delivery_mode STR(30), max_weight_g decimal(14,4)?, cutoff_local_time LOCAL_TIME?, timezone STR(64), revision bigint; date bounds ordered; uniqueness must include provider/mode if multiple overlapping offerings are allowed.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.village_service_mappings.id` | Remap ID through owner/source-table import map; retain old ID there |
| `village_id` | `Fulfillment & Shipping.village_service_mappings.village_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `service_id` | `Fulfillment & Shipping.village_service_mappings.service_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `is_available` | `Fulfillment & Shipping.village_service_mappings.is_available` | Retain; explicit overrides and profile apply |
| `serviceable_from_date` | `Fulfillment & Shipping.village_service_mappings.serviceable_from_date` | Retain; explicit overrides and profile apply |
| `serviceable_to_date` | `Fulfillment & Shipping.village_service_mappings.serviceable_to_date` | Retain; explicit overrides and profile apply |
| `remarks` | `Fulfillment & Shipping.village_service_mappings.remarks` | Retain; explicit overrides and profile apply |
| `priority` | `Fulfillment & Shipping.village_service_mappings.priority` | Retain; explicit overrides and profile apply |
| `created_at` | `Fulfillment & Shipping.village_service_mappings.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.village_service_mappings.updated_at` | Retain; explicit overrides and profile apply |
### service_provider_users → service_provider_users

[Current declarations](01-current-schema-inventory.md#service_provider_users). **Profile:** E. **Target changes:** principal_id REF, valid_from INSTANT, valid_to INSTANT?, role_code STR(60); provider identity is an external principal reference.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.service_provider_users.id` | Remap ID through owner/source-table import map; retain old ID there |
| `service_id` | `Fulfillment & Shipping.service_provider_users.service_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `user_id` | `Fulfillment & Shipping.service_provider_users.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `priority` | `Fulfillment & Shipping.service_provider_users.priority` | Retain; explicit overrides and profile apply |
| `created_at` | `Fulfillment & Shipping.service_provider_users.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.service_provider_users.updated_at` | Retain; explicit overrides and profile apply |
### india_post_barcode_ranges → india_post_barcode_ranges

[Current declarations](01-current-schema-inventory.md#india_post_barcode_ranges). **Profile:** E. **Target changes:** carrier_account_id ID FK, row_version VERSION, exhausted_at INSTANT?; check start_sequence <= current_sequence <= end_sequence+1, prevent overlapping active ranges within account/prefix through serialized allocation.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.india_post_barcode_ranges.id` | Remap ID through owner/source-table import map; retain old ID there |
| `office_id` | `Fulfillment & Shipping.india_post_barcode_ranges.office_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `prefix` | `Fulfillment & Shipping.india_post_barcode_ranges.prefix` | Retain; explicit overrides and profile apply |
| `start_sequence` | `Fulfillment & Shipping.india_post_barcode_ranges.start_sequence` | Retain; explicit overrides and profile apply |
| `end_sequence` | `Fulfillment & Shipping.india_post_barcode_ranges.end_sequence` | Retain; explicit overrides and profile apply |
| `current_sequence` | `Fulfillment & Shipping.india_post_barcode_ranges.current_sequence` | Retain; explicit overrides and profile apply |
| `status` | `Fulfillment & Shipping.india_post_barcode_ranges.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Fulfillment & Shipping.india_post_barcode_ranges.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.india_post_barcode_ranges.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Fulfillment & Shipping.india_post_barcode_ranges.deleted_at` | Retain; explicit overrides and profile apply |
### india_post_awb_trackings → india_post_awb_trackings

[Current declarations](01-current-schema-inventory.md#india_post_awb_trackings). **Profile:** E. **Target changes:** carrier_account_id ID FK, shipment_id ID?, allocated_at INSTANT, allocation_key STR(150); UQ(tenant_id,carrier_account_id,barcode), UQ(tenant_id,allocation_key); never recycle issued barcode on cancellation.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.india_post_awb_trackings.id` | Remap ID through owner/source-table import map; retain old ID there |
| `range_id` | `Fulfillment & Shipping.india_post_awb_trackings.range_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `office_id` | `Fulfillment & Shipping.india_post_awb_trackings.office_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `barcode` | `Fulfillment & Shipping.india_post_awb_trackings.barcode` | Retain; explicit overrides and profile apply |
| `order_id` | `Fulfillment & Shipping.india_post_awb_trackings.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `status` | `Fulfillment & Shipping.india_post_awb_trackings.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Fulfillment & Shipping.india_post_awb_trackings.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.india_post_awb_trackings.updated_at` | Retain; explicit overrides and profile apply |
### delivery_failure_reasons → delivery_failure_reasons

[Current declarations](01-current-schema-inventory.md#delivery_failure_reasons). **Profile:** E. **Target changes:** code STR(80), sort_order INT default 0, retired_at INSTANT?; UQ(tenant_id,code); snapshots preserve old labels after retirement.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.delivery_failure_reasons.id` | Remap ID through owner/source-table import map; retain old ID there |
| `reason` | `Fulfillment & Shipping.delivery_failure_reasons.reason` | Retain; explicit overrides and profile apply |
| `is_active` | `Fulfillment & Shipping.delivery_failure_reasons.is_active` | Retain; explicit overrides and profile apply |
| `created_by` | `Fulfillment & Shipping.delivery_failure_reasons.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Fulfillment & Shipping.delivery_failure_reasons.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Fulfillment & Shipping.delivery_failure_reasons.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.delivery_failure_reasons.updated_at` | Retain; explicit overrides and profile apply |
### reschedule_reasons → reschedule_reasons

[Current declarations](01-current-schema-inventory.md#reschedule_reasons). **Profile:** E. **Target changes:** code STR(80), sort_order INT default 0, retired_at INSTANT?; UQ(tenant_id,code); snapshots preserve old labels after retirement.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Fulfillment & Shipping.reschedule_reasons.id` | Remap ID through owner/source-table import map; retain old ID there |
| `reason` | `Fulfillment & Shipping.reschedule_reasons.reason` | Retain; explicit overrides and profile apply |
| `is_active` | `Fulfillment & Shipping.reschedule_reasons.is_active` | Retain; explicit overrides and profile apply |
| `created_by` | `Fulfillment & Shipping.reschedule_reasons.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Fulfillment & Shipping.reschedule_reasons.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Fulfillment & Shipping.reschedule_reasons.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Fulfillment & Shipping.reschedule_reasons.updated_at` | Retain; explicit overrides and profile apply |

## Returns

### order_returns → order_returns

[Current declarations](01-current-schema-inventory.md#order_returns). **Profile:** E. **Target changes:** customer_id REF, return_type STR(30), requested_at INSTANT, approved_at INSTANT?, approved_by REF?, currency_code STR(3), entitlement_request_id ID?, refund/credit totals are Finance projections; physical status remains Returns-owned.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Returns.order_returns.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_id` | `Returns.order_returns.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `return_no` | `Returns.order_returns.return_no` | Retain; explicit overrides and profile apply |
| `status` | `Returns.order_returns.status` | Retain; explicit overrides and profile apply |
| `financial_status` | `Returns.order_returns.financial_status` | Retain; explicit overrides and profile apply |
| `reason` | `Returns.order_returns.reason` | Retain; explicit overrides and profile apply |
| `notes` | `Returns.order_returns.notes` | Retain; explicit overrides and profile apply |
| `refund_amount` | `Returns.order_returns.refund_amount` | Retain; explicit overrides and profile apply |
| `credit_note_amount` | `Returns.order_returns.credit_note_amount` | Retain; explicit overrides and profile apply |
| `created_at` | `Returns.order_returns.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Returns.order_returns.updated_at` | Retain; explicit overrides and profile apply |
### order_return_items → order_return_items

[Current declarations](01-current-schema-inventory.md#order_return_items). **Profile:** C. **Target changes:** order_line_id REF, variant_id REF, line_no INT, unit_refund_snapshot PRICE, currency_code STR(3), reason_code STR(80), disposition STR(30), inspection_version bigint; UQ(tenant_id,order_return_id,line_no). Cumulative accepted quantity cannot exceed original fulfilled quantity after prior accepted returns.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Returns.order_return_items.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_return_id` | `Returns.order_return_items.order_return_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `product_id` | `Returns.order_return_items.product_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `requested_qty` | `Returns.order_return_items.requested_qty` | Retain; explicit overrides and profile apply |
| `received_qty` | `Returns.order_return_items.received_qty` | Retain; explicit overrides and profile apply |
| `restocked_qty` | `Returns.order_return_items.restocked_qty` | Retain; explicit overrides and profile apply |
| `damaged_qty` | `Returns.order_return_items.damaged_qty` | Retain; explicit overrides and profile apply |
| `qc_status` | `Returns.order_return_items.qc_status` | Retain; explicit overrides and profile apply |
| `qc_notes` | `Returns.order_return_items.qc_notes` | Retain; explicit overrides and profile apply |
| `created_at` | `Returns.order_return_items.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Returns.order_return_items.updated_at` | Retain; explicit overrides and profile apply |
### return_reasons → return_reasons

[Current declarations](01-current-schema-inventory.md#return_reasons). **Profile:** E. **Target changes:** code STR(80), sort_order INT default 0, retired_at INSTANT?; UQ(tenant_id,code); snapshots preserve old labels after retirement.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Returns.return_reasons.id` | Remap ID through owner/source-table import map; retain old ID there |
| `reason` | `Returns.return_reasons.reason` | Retain; explicit overrides and profile apply |
| `is_active` | `Returns.return_reasons.is_active` | Retain; explicit overrides and profile apply |
| `created_by` | `Returns.return_reasons.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Returns.return_reasons.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Returns.return_reasons.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Returns.return_reasons.updated_at` | Retain; explicit overrides and profile apply |

## Support & Engagement

### order_complaints → order_complaints

[Current declarations](01-current-schema-inventory.md#order_complaints). **Profile:** E. **Target changes:** case_type STR(30), sla_policy_id ID?, first_response_due_at INSTANT?, resolution_due_at INSTANT?, first_responded_at INSTANT?, closed_at INSTANT?; replace product_ids with case items tied to order lines.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Support & Engagement.order_complaints.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_id` | `Support & Engagement.order_complaints.order_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `customer_id` | `Support & Engagement.order_complaints.customer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `assigned_to` | `Support & Engagement.order_complaints.assigned_to` | Retain; explicit overrides and profile apply |
| `product_ids` | `Support & Engagement.order_complaints.product_ids` | Retain; explicit overrides and profile apply |
| `complaint_number` | `Support & Engagement.order_complaints.complaint_number` | Retain; explicit overrides and profile apply |
| `category` | `Support & Engagement.order_complaints.category` | Retain; explicit overrides and profile apply |
| `priority` | `Support & Engagement.order_complaints.priority` | Retain; explicit overrides and profile apply |
| `status` | `Support & Engagement.order_complaints.status` | Retain; explicit overrides and profile apply |
| `subject` | `Support & Engagement.order_complaints.subject` | Retain; explicit overrides and profile apply |
| `description` | `Support & Engagement.order_complaints.description` | Retain; explicit overrides and profile apply |
| `resolution_notes` | `Support & Engagement.order_complaints.resolution_notes` | Retain; explicit overrides and profile apply |
| `resolved_at` | `Support & Engagement.order_complaints.resolved_at` | Retain; explicit overrides and profile apply |
| `created_by` | `Support & Engagement.order_complaints.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `updated_by` | `Support & Engagement.order_complaints.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Support & Engagement.order_complaints.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Support & Engagement.order_complaints.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Support & Engagement.order_complaints.deleted_at` | Retain; explicit overrides and profile apply |
### order_complaint_status_logs → order_complaint_status_logs

[Current declarations](01-current-schema-inventory.md#order_complaint_status_logs). **Profile:** H. **Target changes:** from_status STR(30)?, to_status STR(30), event_id ID, case_version bigint; H; UQ(tenant_id,order_complaint_id,case_version).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Support & Engagement.order_complaint_status_logs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_complaint_id` | `Support & Engagement.order_complaint_status_logs.order_complaint_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `status` | `Support & Engagement.order_complaint_status_logs.status` | Retain; explicit overrides and profile apply |
| `notes` | `Support & Engagement.order_complaint_status_logs.notes` | Retain; explicit overrides and profile apply |
| `changed_by` | `Support & Engagement.order_complaint_status_logs.changed_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Support & Engagement.order_complaint_status_logs.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Support & Engagement.order_complaint_status_logs.updated_at` | Retain; explicit overrides and profile apply |
### order_complaint_replies → order_complaint_replies

[Current declarations](01-current-schema-inventory.md#order_complaint_replies). **Profile:** E. **Target changes:** author_principal_id REF, visibility STR(20), channel STR(30), sent_at INSTANT?, external_message_id STR(150)?; preserve prior message/user identity.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Support & Engagement.order_complaint_replies.id` | Remap ID through owner/source-table import map; retain old ID there |
| `order_complaint_id` | `Support & Engagement.order_complaint_replies.order_complaint_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `user_id` | `Support & Engagement.order_complaint_replies.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `message` | `Support & Engagement.order_complaint_replies.message` | Retain; explicit overrides and profile apply |
| `created_at` | `Support & Engagement.order_complaint_replies.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Support & Engagement.order_complaint_replies.updated_at` | Retain; explicit overrides and profile apply |
### call_logs → call_logs

[Current declarations](01-current-schema-inventory.md#call_logs). **Profile:** E. **Target changes:** provider_account_id ID?, external_call_id STR(150)?, started_at INSTANT?, answered_at INSTANT?, ended_at INSTANT?, recording_file_id REF?, correlation_id ID?; UQ(tenant_id,provider_account_id,external_call_id) when supplied.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Support & Engagement.call_logs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `call_sid` | `Support & Engagement.call_logs.call_sid` | Retain; explicit overrides and profile apply |
| `customer_id` | `Support & Engagement.call_logs.customer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `agent_id` | `Support & Engagement.call_logs.agent_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `tag_l1_id` | `Support & Engagement.call_logs.tag_l1_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `tag_l2_id` | `Support & Engagement.call_logs.tag_l2_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `tag_l3_id` | `Support & Engagement.call_logs.tag_l3_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `duration_seconds` | `Support & Engagement.call_logs.duration_seconds` | Retain; explicit overrides and profile apply |
| `direction` | `Support & Engagement.call_logs.direction` | Retain; explicit overrides and profile apply |
| `status` | `Support & Engagement.call_logs.status` | Retain; explicit overrides and profile apply |
| `recording_url` | `Support & Engagement.call_logs.recording_url` | Retain; explicit overrides and profile apply |
| `notes` | `Support & Engagement.call_logs.notes` | Retain; explicit overrides and profile apply |
| `created_at` | `Support & Engagement.call_logs.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Support & Engagement.call_logs.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Support & Engagement.call_logs.deleted_at` | Retain; explicit overrides and profile apply |
### call_log_metas → call_log_metas

[Current declarations](01-current-schema-inventory.md#call_log_metas). **Profile:** E. **Target changes:** field_definition_id ID?, value_type STR(30), value_json JSON?, schema_version bigint; preserve unrecognized original string verbatim, validate new typed entries.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Support & Engagement.call_log_metas.id` | Remap ID through owner/source-table import map; retain old ID there |
| `call_log_id` | `Support & Engagement.call_log_metas.call_log_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `key` | `Support & Engagement.call_log_metas.key` | Retain; explicit overrides and profile apply |
| `value` | `Support & Engagement.call_log_metas.value` | Retain; explicit overrides and profile apply |
| `created_at` | `Support & Engagement.call_log_metas.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Support & Engagement.call_log_metas.updated_at` | Retain; explicit overrides and profile apply |
### call_tags → call_tags

[Current declarations](01-current-schema-inventory.md#call_tags). **Profile:** E. **Target changes:** code STR(100), taxonomy_version bigint; retain hierarchical compatibility tags and remove fixed three-level limit through call_tag_assignments.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Support & Engagement.call_tags.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Support & Engagement.call_tags.name` | Retain; explicit overrides and profile apply |
| `description` | `Support & Engagement.call_tags.description` | Retain; explicit overrides and profile apply |
| `color` | `Support & Engagement.call_tags.color` | Retain; explicit overrides and profile apply |
| `parent_id` | `Support & Engagement.call_tags.parent_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `level` | `Support & Engagement.call_tags.level` | Retain; explicit overrides and profile apply |
| `sort_order` | `Support & Engagement.call_tags.sort_order` | Retain; explicit overrides and profile apply |
| `is_active` | `Support & Engagement.call_tags.is_active` | Retain; explicit overrides and profile apply |
| `created_at` | `Support & Engagement.call_tags.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Support & Engagement.call_tags.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Support & Engagement.call_tags.deleted_at` | Retain; explicit overrides and profile apply |
### call_tag_form_fields → call_tag_form_fields

[Current declarations](01-current-schema-inventory.md#call_tag_form_fields). **Profile:** E. **Target changes:** schema_version bigint, data_type STR(30), safe_validation_schema JSON?; do not execute arbitrary validation text as code; preserve original validation_rules as evidence.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Support & Engagement.call_tag_form_fields.id` | Remap ID through owner/source-table import map; retain old ID there |
| `call_tag_id` | `Support & Engagement.call_tag_form_fields.call_tag_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `name` | `Support & Engagement.call_tag_form_fields.name` | Retain; explicit overrides and profile apply |
| `label` | `Support & Engagement.call_tag_form_fields.label` | Retain; explicit overrides and profile apply |
| `type` | `Support & Engagement.call_tag_form_fields.type` | Retain; explicit overrides and profile apply |
| `options` | `Support & Engagement.call_tag_form_fields.options` | Retain; explicit overrides and profile apply |
| `placeholder` | `Support & Engagement.call_tag_form_fields.placeholder` | Retain; explicit overrides and profile apply |
| `validation_rules` | `Support & Engagement.call_tag_form_fields.validation_rules` | Retain; explicit overrides and profile apply |
| `is_required` | `Support & Engagement.call_tag_form_fields.is_required` | Retain; explicit overrides and profile apply |
| `sort_order` | `Support & Engagement.call_tag_form_fields.sort_order` | Retain; explicit overrides and profile apply |
| `created_at` | `Support & Engagement.call_tag_form_fields.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Support & Engagement.call_tag_form_fields.updated_at` | Retain; explicit overrides and profile apply |

## Messaging & Notifications

### chat_conversations → chat_conversations

[Current declarations](01-current-schema-inventory.md#chat_conversations). **Profile:** E. **Target changes:** last_message_id ID?, last_sequence bigint default 0, retention_policy_id REF?, conversation_version bigint; sequence allocated locally.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.chat_conversations.id` | Remap ID through owner/source-table import map; retain old ID there |
| `uuid` | `Messaging & Notifications.chat_conversations.uuid` | Retain; explicit overrides and profile apply |
| `type` | `Messaging & Notifications.chat_conversations.type` | Retain; explicit overrides and profile apply |
| `name` | `Messaging & Notifications.chat_conversations.name` | Retain; explicit overrides and profile apply |
| `description` | `Messaging & Notifications.chat_conversations.description` | Retain; explicit overrides and profile apply |
| `image_path` | `Messaging & Notifications.chat_conversations.image_path` | Retain; explicit overrides and profile apply |
| `privacy` | `Messaging & Notifications.chat_conversations.privacy` | Retain; explicit overrides and profile apply |
| `owner_id` | `Messaging & Notifications.chat_conversations.owner_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_by` | `Messaging & Notifications.chat_conversations.created_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `settings` | `Messaging & Notifications.chat_conversations.settings` | Retain; explicit overrides and profile apply |
| `created_at` | `Messaging & Notifications.chat_conversations.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.chat_conversations.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Messaging & Notifications.chat_conversations.deleted_at` | Retain; explicit overrides and profile apply |
### chat_members → chat_members

[Current declarations](01-current-schema-inventory.md#chat_members). **Profile:** E. **Target changes:** principal_id REF, last_read_sequence bigint default 0, last_delivered_sequence bigint default 0, membership_version bigint; cursors are monotonic and bounded by conversation sequence.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.chat_members.id` | Remap ID through owner/source-table import map; retain old ID there |
| `conversation_id` | `Messaging & Notifications.chat_members.conversation_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `user_id` | `Messaging & Notifications.chat_members.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `role` | `Messaging & Notifications.chat_members.role` | Retain; explicit overrides and profile apply |
| `status` | `Messaging & Notifications.chat_members.status` | Retain; explicit overrides and profile apply |
| `last_read_message_id` | `Messaging & Notifications.chat_members.last_read_message_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `muted_until` | `Messaging & Notifications.chat_members.muted_until` | Retain; explicit overrides and profile apply |
| `archived_at` | `Messaging & Notifications.chat_members.archived_at` | Retain; explicit overrides and profile apply |
| `pinned_at` | `Messaging & Notifications.chat_members.pinned_at` | Retain; explicit overrides and profile apply |
| `joined_at` | `Messaging & Notifications.chat_members.joined_at` | Retain; explicit overrides and profile apply |
| `left_at` | `Messaging & Notifications.chat_members.left_at` | Retain; explicit overrides and profile apply |
| `location_visibility` | `Messaging & Notifications.chat_members.location_visibility` | Retain; explicit overrides and profile apply |
| `notification_preferences` | `Messaging & Notifications.chat_members.notification_preferences` | Retain; explicit overrides and profile apply |
| `created_at` | `Messaging & Notifications.chat_members.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.chat_members.updated_at` | Retain; explicit overrides and profile apply |
### chat_messages → chat_messages

[Current declarations](01-current-schema-inventory.md#chat_messages). **Profile:** E. **Target changes:** client_message_id ID, conversation_sequence bigint, principal_id REF, content_schema_version INT, expires_at INSTANT?; UQ(tenant_id,conversation_id,conversation_sequence), UQ(tenant_id,conversation_id,principal_id,client_message_id).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.chat_messages.id` | Remap ID through owner/source-table import map; retain old ID there |
| `uuid` | `Messaging & Notifications.chat_messages.uuid` | Retain; explicit overrides and profile apply |
| `conversation_id` | `Messaging & Notifications.chat_messages.conversation_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `sender_id` | `Messaging & Notifications.chat_messages.sender_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `parent_id` | `Messaging & Notifications.chat_messages.parent_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `forwarded_from_id` | `Messaging & Notifications.chat_messages.forwarded_from_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `type` | `Messaging & Notifications.chat_messages.type` | Retain; explicit overrides and profile apply |
| `content` | `Messaging & Notifications.chat_messages.content` | Retain; explicit overrides and profile apply |
| `attachments` | `Messaging & Notifications.chat_messages.attachments` | Retain; explicit overrides and profile apply |
| `metadata` | `Messaging & Notifications.chat_messages.metadata` | Retain; explicit overrides and profile apply |
| `edited_at` | `Messaging & Notifications.chat_messages.edited_at` | Retain; explicit overrides and profile apply |
| `deleted_by` | `Messaging & Notifications.chat_messages.deleted_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Messaging & Notifications.chat_messages.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.chat_messages.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Messaging & Notifications.chat_messages.deleted_at` | Retain; explicit overrides and profile apply |
### chat_message_reads → chat_message_reads

[Current declarations](01-current-schema-inventory.md#chat_message_reads). **Profile:** H. **Target changes:** principal_id REF; H; optional explicit receipt evidence, otherwise compact to monotonic membership cursors without losing required historical evidence.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.chat_message_reads.id` | Remap ID through owner/source-table import map; retain old ID there |
| `message_id` | `Messaging & Notifications.chat_message_reads.message_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `user_id` | `Messaging & Notifications.chat_message_reads.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `read_at` | `Messaging & Notifications.chat_message_reads.read_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Messaging & Notifications.chat_message_reads.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.chat_message_reads.updated_at` | Retain; explicit overrides and profile apply |
### chat_message_deliveries → chat_message_deliveries

[Current declarations](01-current-schema-inventory.md#chat_message_deliveries). **Profile:** H. **Target changes:** principal_id REF, device_id REF?; explicit receipts only where required; device-aware delivery records coexist with aggregate member cursor.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.chat_message_deliveries.id` | Remap ID through owner/source-table import map; retain old ID there |
| `message_id` | `Messaging & Notifications.chat_message_deliveries.message_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `user_id` | `Messaging & Notifications.chat_message_deliveries.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `delivered_at` | `Messaging & Notifications.chat_message_deliveries.delivered_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Messaging & Notifications.chat_message_deliveries.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.chat_message_deliveries.updated_at` | Retain; explicit overrides and profile apply |
### chat_presence → chat_presence

[Current declarations](01-current-schema-inventory.md#chat_presence). **Profile:** E. **Target changes:** principal_id REF, device_id REF, expires_at INSTANT, last_sequence bigint; target expiring presence store keyed by tenant/principal/device; source durable fields copied only as last-known observation.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.chat_presence.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Messaging & Notifications.chat_presence.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `status` | `Messaging & Notifications.chat_presence.status` | Retain; explicit overrides and profile apply |
| `last_seen_at` | `Messaging & Notifications.chat_presence.last_seen_at` | Retain; explicit overrides and profile apply |
| `typing_conversation_id` | `Messaging & Notifications.chat_presence.typing_conversation_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `typing_expires_at` | `Messaging & Notifications.chat_presence.typing_expires_at` | Retain; explicit overrides and profile apply |
| `metadata` | `Messaging & Notifications.chat_presence.metadata` | Retain; explicit overrides and profile apply |
| `created_at` | `Messaging & Notifications.chat_presence.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.chat_presence.updated_at` | Retain; explicit overrides and profile apply |
### chat_notifications → chat_notifications

[Current declarations](01-current-schema-inventory.md#chat_notifications). **Profile:** E. **Target changes:** notification_id ID?, event_id ID, delivery_status STR(30); UQ(tenant_id,user_id,event_id,type); public user_id becomes principal reference.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.chat_notifications.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Messaging & Notifications.chat_notifications.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `conversation_id` | `Messaging & Notifications.chat_notifications.conversation_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `message_id` | `Messaging & Notifications.chat_notifications.message_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `type` | `Messaging & Notifications.chat_notifications.type` | Retain; explicit overrides and profile apply |
| `payload` | `Messaging & Notifications.chat_notifications.payload` | Retain; explicit overrides and profile apply |
| `read_at` | `Messaging & Notifications.chat_notifications.read_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Messaging & Notifications.chat_notifications.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.chat_notifications.updated_at` | Retain; explicit overrides and profile apply |
### chat_audit_logs → chat_audit_logs

[Current declarations](01-current-schema-inventory.md#chat_audit_logs). **Profile:** H. **Target changes:** event_id ID, schema_version INT, redaction_policy_version STR(30); H; preserve evidence when message/conversation is erased under policy.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.chat_audit_logs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `actor_id` | `Messaging & Notifications.chat_audit_logs.actor_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `conversation_id` | `Messaging & Notifications.chat_audit_logs.conversation_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `message_id` | `Messaging & Notifications.chat_audit_logs.message_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `action` | `Messaging & Notifications.chat_audit_logs.action` | Retain; explicit overrides and profile apply |
| `before` | `Messaging & Notifications.chat_audit_logs.before` | Retain; explicit overrides and profile apply |
| `after` | `Messaging & Notifications.chat_audit_logs.after` | Retain; explicit overrides and profile apply |
| `ip_address` | `Messaging & Notifications.chat_audit_logs.ip_address` | Retain; explicit overrides and profile apply |
| `user_agent` | `Messaging & Notifications.chat_audit_logs.user_agent` | Retain; explicit overrides and profile apply |
| `created_at` | `Messaging & Notifications.chat_audit_logs.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.chat_audit_logs.legacy_updated_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
### notifications → notifications

[Current declarations](01-current-schema-inventory.md#notifications). **Profile:** E. **Target changes:** recipient_principal_id REF, event_id ID, template_version bigint, dedupe_key STR(150), expires_at INSTANT?; UQ(tenant_id,dedupe_key); delivery attempts stored in child table.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Messaging & Notifications.notifications.id` | Remap ID through owner/source-table import map; retain old ID there |
| `type` | `Messaging & Notifications.notifications.type` | Retain; explicit overrides and profile apply |
| `notifiable_type` | `Messaging & Notifications.notifications.notifiable_type` | Retain; explicit overrides and profile apply |
| `notifiable_id` | `Messaging & Notifications.notifications.notifiable_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `data` | `Messaging & Notifications.notifications.data` | Retain; explicit overrides and profile apply |
| `read_at` | `Messaging & Notifications.notifications.read_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Messaging & Notifications.notifications.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Messaging & Notifications.notifications.updated_at` | Retain; explicit overrides and profile apply |

## Field Operations

### employee_trips → employee_trips

[Current declarations](01-current-schema-inventory.md#employee_trips). **Profile:** E. **Target changes:** employee_id REF, device_id REF?, timezone STR(64), consent_policy_version STR(40)?, submitted_version bigint?, finalized_distance_km decimal(14,4)?; preserve active-user uniqueness as an active-employee invariant; one active trip per employee enforced by local active-trip key.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Field Operations.employee_trips.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Field Operations.employee_trips.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `client_id` | `Field Operations.employee_trips.client_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `active_user_id` | `Field Operations.employee_trips.active_user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `status` | `Field Operations.employee_trips.status` | Retain; explicit overrides and profile apply |
| `purpose` | `Field Operations.employee_trips.purpose` | Retain; explicit overrides and profile apply |
| `started_at` | `Field Operations.employee_trips.started_at` | Retain; explicit overrides and profile apply |
| `ended_at` | `Field Operations.employee_trips.ended_at` | Retain; explicit overrides and profile apply |
| `start_odometer_km` | `Field Operations.employee_trips.start_odometer_km` | Retain; explicit overrides and profile apply |
| `end_odometer_km` | `Field Operations.employee_trips.end_odometer_km` | Retain; explicit overrides and profile apply |
| `notes` | `Field Operations.employee_trips.notes` | Retain; explicit overrides and profile apply |
| `created_at` | `Field Operations.employee_trips.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Field Operations.employee_trips.updated_at` | Retain; explicit overrides and profile apply |
| `purpose_id` | `Field Operations.employee_trips.purpose_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `vehicle_type_id` | `Field Operations.employee_trips.vehicle_type_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `vehicle_type_name` | `Field Operations.employee_trips.vehicle_type_name` | Retain; explicit overrides and profile apply |
| `vehicle_registration` | `Field Operations.employee_trips.vehicle_registration` | Retain; explicit overrides and profile apply |
| `approval_version` | `Field Operations.employee_trips.approval_version` | Retain; explicit overrides and profile apply |
| `approval_status` | `Field Operations.employee_trips.approval_status` | Retain; explicit overrides and profile apply |
| `submitted_at` | `Field Operations.employee_trips.submitted_at` | Retain; explicit overrides and profile apply |
| `reviewed_at` | `Field Operations.employee_trips.reviewed_at` | Retain; explicit overrides and profile apply |
| `reviewed_by` | `Field Operations.employee_trips.reviewed_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `review_note` | `Field Operations.employee_trips.review_note` | Retain; explicit overrides and profile apply |
### employee_trip_logs → employee_trip_logs

[Current declarations](01-current-schema-inventory.md#employee_trip_logs). **Profile:** H. **Target changes:** device_sequence bigint?, ingest_key STR(150), payload_schema_version INT, retention_until INSTANT?; H; keep original client_id and received_at; check latitude/longitude/battery/accuracy ranges.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Field Operations.employee_trip_logs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `trip_id` | `Field Operations.employee_trip_logs.trip_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `client_id` | `Field Operations.employee_trip_logs.client_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `recorded_at` | `Field Operations.employee_trip_logs.recorded_at` | Retain; explicit overrides and profile apply |
| `latitude` | `Field Operations.employee_trip_logs.latitude` | Retain; explicit overrides and profile apply |
| `longitude` | `Field Operations.employee_trip_logs.longitude` | Retain; explicit overrides and profile apply |
| `accuracy_m` | `Field Operations.employee_trip_logs.accuracy_m` | Retain; explicit overrides and profile apply |
| `speed_mps` | `Field Operations.employee_trip_logs.speed_mps` | Retain; explicit overrides and profile apply |
| `heading` | `Field Operations.employee_trip_logs.heading` | Retain; explicit overrides and profile apply |
| `altitude_m` | `Field Operations.employee_trip_logs.altitude_m` | Retain; explicit overrides and profile apply |
| `battery_percent` | `Field Operations.employee_trip_logs.battery_percent` | Retain; explicit overrides and profile apply |
| `is_charging` | `Field Operations.employee_trip_logs.is_charging` | Retain; explicit overrides and profile apply |
| `is_online` | `Field Operations.employee_trip_logs.is_online` | Retain; explicit overrides and profile apply |
| `gps_enabled` | `Field Operations.employee_trip_logs.gps_enabled` | Retain; explicit overrides and profile apply |
| `is_mock_location` | `Field Operations.employee_trip_logs.is_mock_location` | Retain; explicit overrides and profile apply |
| `network_type` | `Field Operations.employee_trip_logs.network_type` | Retain; explicit overrides and profile apply |
| `event` | `Field Operations.employee_trip_logs.event` | Retain; explicit overrides and profile apply |
| `device_id` | `Field Operations.employee_trip_logs.device_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `metadata` | `Field Operations.employee_trip_logs.metadata` | Retain; explicit overrides and profile apply |
| `received_at` | `Field Operations.employee_trip_logs.received_at` | Retain; explicit overrides and profile apply |
### employee_trip_photos → employee_trip_photos

[Current declarations](01-current-schema-inventory.md#employee_trip_photos). **Profile:** E. **Target changes:** file_id REF, upload_key STR(150), integrity_hash STR(64), captured_timezone STR(64)?; UQ(tenant_id,trip_id,upload_key); preserve source paths as evidence.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Field Operations.employee_trip_photos.id` | Remap ID through owner/source-table import map; retain old ID there |
| `trip_id` | `Field Operations.employee_trip_photos.trip_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `uploaded_by` | `Field Operations.employee_trip_photos.uploaded_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `kind` | `Field Operations.employee_trip_photos.kind` | Retain; explicit overrides and profile apply |
| `path` | `Field Operations.employee_trip_photos.path` | Retain; explicit overrides and profile apply |
| `odometer_km` | `Field Operations.employee_trip_photos.odometer_km` | Retain; explicit overrides and profile apply |
| `captured_at` | `Field Operations.employee_trip_photos.captured_at` | Retain; explicit overrides and profile apply |
| `caption` | `Field Operations.employee_trip_photos.caption` | Retain; explicit overrides and profile apply |
| `created_at` | `Field Operations.employee_trip_photos.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Field Operations.employee_trip_photos.updated_at` | Retain; explicit overrides and profile apply |
### employee_trip_options → employee_trip_options

[Current declarations](01-current-schema-inventory.md#employee_trip_options). **Profile:** E. **Target changes:** code STR(80), revision bigint; prevent purpose_id referring to vehicle option by typed validation or separate lookup tables.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Field Operations.employee_trip_options.id` | Remap ID through owner/source-table import map; retain old ID there |
| `kind` | `Field Operations.employee_trip_options.kind` | Retain; explicit overrides and profile apply |
| `name` | `Field Operations.employee_trip_options.name` | Retain; explicit overrides and profile apply |
| `description` | `Field Operations.employee_trip_options.description` | Retain; explicit overrides and profile apply |
| `is_active` | `Field Operations.employee_trip_options.is_active` | Retain; explicit overrides and profile apply |
| `sort_order` | `Field Operations.employee_trip_options.sort_order` | Retain; explicit overrides and profile apply |
| `created_at` | `Field Operations.employee_trip_options.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Field Operations.employee_trip_options.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Field Operations.employee_trip_options.deleted_at` | Retain; explicit overrides and profile apply |
### employee_trip_visits → employee_trip_visits

[Current declarations](01-current-schema-inventory.md#employee_trip_visits). **Profile:** E. **Target changes:** visit_key STR(150), sequence_no INT, arrived_at INSTANT?, departed_at INSTANT?, customer_snapshot JSON; widen name remains 512; allow repeat customer visits through UQ(tenant_id,trip_id,visit_key), rather than trip+party uniqueness.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Field Operations.employee_trip_visits.id` | Remap ID through owner/source-table import map; retain old ID there |
| `trip_id` | `Field Operations.employee_trip_visits.trip_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `party_id` | `Field Operations.employee_trip_visits.party_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `customer_name` | `Field Operations.employee_trip_visits.customer_name` | Retain; explicit overrides and profile apply |
| `business_name` | `Field Operations.employee_trip_visits.business_name` | Retain; explicit overrides and profile apply |
| `status` | `Field Operations.employee_trip_visits.status` | Retain; explicit overrides and profile apply |
| `visited_at` | `Field Operations.employee_trip_visits.visited_at` | Retain; explicit overrides and profile apply |
| `notes` | `Field Operations.employee_trip_visits.notes` | Retain; explicit overrides and profile apply |
| `created_at` | `Field Operations.employee_trip_visits.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Field Operations.employee_trip_visits.updated_at` | Retain; explicit overrides and profile apply |
### employee_trip_reviews → employee_trip_reviews

[Current declarations](01-current-schema-inventory.md#employee_trip_reviews). **Profile:** H. **Target changes:** reviewed_approval_version bigint, event_id ID; H; UQ(tenant_id,trip_id,reviewed_approval_version,action).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Field Operations.employee_trip_reviews.id` | Remap ID through owner/source-table import map; retain old ID there |
| `trip_id` | `Field Operations.employee_trip_reviews.trip_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `actor_id` | `Field Operations.employee_trip_reviews.actor_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `action` | `Field Operations.employee_trip_reviews.action` | Retain; explicit overrides and profile apply |
| `note` | `Field Operations.employee_trip_reviews.note` | Retain; explicit overrides and profile apply |
| `created_at` | `Field Operations.employee_trip_reviews.created_at` | Retain; explicit overrides and profile apply |
### employee_trip_map_settings → employee_trip_map_settings

[Current declarations](01-current-schema-inventory.md#employee_trip_map_settings). **Profile:** E. **Target changes:** tenant_id ID UQ, secret_reference STR(255)?, credential_version bigint; api_key/use_env_key preserved only as protected configuration migration evidence; client/server key restrictions decided by map integration.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Field Operations.employee_trip_map_settings.id` | Remap ID through owner/source-table import map; retain old ID there |
| `enabled` | `Field Operations.employee_trip_map_settings.enabled` | Retain; explicit overrides and profile apply |
| `use_env_key` | `Field Operations.employee_trip_map_settings.use_env_key` | Retain; explicit overrides and profile apply |
| `api_key` | `Field Operations.employee_trip_map_settings.api_key` | Retain; explicit overrides and profile apply |
| `map_id` | `Field Operations.employee_trip_map_settings.map_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `version` | `Field Operations.employee_trip_map_settings.version` | Retain; explicit overrides and profile apply |
| `updated_by` | `Field Operations.employee_trip_map_settings.updated_by` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Field Operations.employee_trip_map_settings.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Field Operations.employee_trip_map_settings.updated_at` | Retain; explicit overrides and profile apply |

## Audit

### audits → audits

[Current declarations](01-current-schema-inventory.md#audits). **Profile:** H. **Target changes:** event_id ID, source_service STR(80), entity_type STR(100), entity_id REF, schema_version INT, aggregate_version bigint?, redaction_version STR(30); H; PHP class names become stable public entity types with original type retained.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Audit.audits.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_type` | `Audit.audits.user_type` | Retain; explicit overrides and profile apply |
| `user_id` | `Audit.audits.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `event` | `Audit.audits.event` | Retain; explicit overrides and profile apply |
| `auditable_type` | `Audit.audits.auditable_type` | Retain; explicit overrides and profile apply |
| `auditable_id` | `Audit.audits.auditable_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `old_values` | `Audit.audits.old_values` | Retain; explicit overrides and profile apply |
| `new_values` | `Audit.audits.new_values` | Retain; explicit overrides and profile apply |
| `url` | `Audit.audits.url` | Retain; explicit overrides and profile apply |
| `ip_address` | `Audit.audits.ip_address` | Retain; explicit overrides and profile apply |
| `user_agent` | `Audit.audits.user_agent` | Retain; explicit overrides and profile apply |
| `tags` | `Audit.audits.tags` | Retain; explicit overrides and profile apply |
| `created_at` | `Audit.audits.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Audit.audits.legacy_updated_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |
### activity_log → activity_log

[Current declarations](01-current-schema-inventory.md#activity_log). **Profile:** E. **Target changes:** event_id ID, source_service STR(80), subject_type_code STR(100), actor_principal_id REF?, visibility_scope STR(100), projection_version bigint; activity feed is a rebuildable projection, audit evidence remains distinct.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Audit.activity_log.id` | Remap ID through owner/source-table import map; retain old ID there |
| `log_name` | `Audit.activity_log.log_name` | Retain; explicit overrides and profile apply |
| `description` | `Audit.activity_log.description` | Retain; explicit overrides and profile apply |
| `subject_type` | `Audit.activity_log.subject_type` | Retain; explicit overrides and profile apply |
| `subject_id` | `Audit.activity_log.subject_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `event` | `Audit.activity_log.event` | Retain; explicit overrides and profile apply |
| `causer_type` | `Audit.activity_log.causer_type` | Retain; explicit overrides and profile apply |
| `causer_id` | `Audit.activity_log.causer_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `properties` | `Audit.activity_log.properties` | Retain; explicit overrides and profile apply |
| `batch_uuid` | `Audit.activity_log.batch_uuid` | Retain; explicit overrides and profile apply |
| `created_at` | `Audit.activity_log.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Audit.activity_log.updated_at` | Retain; explicit overrides and profile apply |
### user_read_activities → user_read_activities

[Current declarations](01-current-schema-inventory.md#user_read_activities). **Profile:** C. **Target changes:** principal_id REF, read_at INSTANT; UQ(tenant_id,principal_id,activity_id); optional cursor model for high-volume feed.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Audit.user_read_activities.id` | Remap ID through owner/source-table import map; retain old ID there |
| `user_id` | `Audit.user_read_activities.user_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `activity_id` | `Audit.user_read_activities.activity_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `created_at` | `Audit.user_read_activities.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Audit.user_read_activities.updated_at` | Retain; explicit overrides and profile apply |

## Files

### system_files → system_files

[Current declarations](01-current-schema-inventory.md#system_files). **Profile:** E. **Target changes:** tenant_id ID, owner_service STR(80), owner_entity_type STR(100), owner_entity_id REF, storage_bucket STR(150), object_key STR(1024), checksum_sha256 STR(64), scan_status STR(30), encryption_key_ref STR(255)?, retention_until INSTANT?, deleted_at INSTANT?; unique object version; signed access URLs are generated, not canonical storage identity.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Files.system_files.id` | Remap ID through owner/source-table import map; retain old ID there |
| `original_name` | `Files.system_files.original_name` | Retain; explicit overrides and profile apply |
| `filename` | `Files.system_files.filename` | Retain; explicit overrides and profile apply |
| `mime_type` | `Files.system_files.mime_type` | Retain; explicit overrides and profile apply |
| `size` | `Files.system_files.size` | Retain; explicit overrides and profile apply |
| `path` | `Files.system_files.path` | Retain; explicit overrides and profile apply |
| `created_at` | `Files.system_files.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Files.system_files.updated_at` | Retain; explicit overrides and profile apply |

## Configuration

### system_settings → system_settings

[Current declarations](01-current-schema-inventory.md#system_settings). **Profile:** E. **Target changes:** tenant_id ID, scope_type STR(30), scope_key STR(100), namespace STR(100), value_type STR(30), schema_version INT, version bigint, secret_reference STR(255)?, updated_by REF?; UQ(tenant_id,scope_type,scope_key,namespace,key).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Configuration.system_settings.id` | Remap ID through owner/source-table import map; retain old ID there |
| `key` | `Configuration.system_settings.key` | Retain; explicit overrides and profile apply |
| `value` | `Configuration.system_settings.value` | Retain; explicit overrides and profile apply |
| `created_at` | `Configuration.system_settings.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Configuration.system_settings.updated_at` | Retain; explicit overrides and profile apply |

## Geography

### villages → villages

[Current declarations](01-current-schema-inventory.md#villages). **Profile:** G. **Target changes:** country_code STR(2), state_code STR(30)?, district_code STR(50)?, latitude decimal(10,7)?, longitude decimal(10,7)?, source_dataset STR(100), source_version STR(100), source_record_key STR(150); postal name is not a unique village identifier.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Geography.villages.id` | Remap ID through owner/source-table import map; retain old ID there |
| `village_name` | `Geography.villages.village_name` | Retain; explicit overrides and profile apply |
| `normalized_name` | `Geography.villages.normalized_name` | Retain; explicit overrides and profile apply |
| `pincode` | `Geography.villages.pincode` | Retain; explicit overrides and profile apply |
| `post_so_name` | `Geography.villages.post_so_name` | Retain; explicit overrides and profile apply |
| `taluka_name` | `Geography.villages.taluka_name` | Retain; explicit overrides and profile apply |
| `district_name` | `Geography.villages.district_name` | Retain; explicit overrides and profile apply |
| `state_name` | `Geography.villages.state_name` | Retain; explicit overrides and profile apply |
| `office_id` | `Geography.villages.office_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `office_type_code` | `Geography.villages.office_type_code` | Retain; explicit overrides and profile apply |
| `delivery_office_flag` | `Geography.villages.delivery_office_flag` | Retain; explicit overrides and profile apply |
| `is_rolled_out` | `Geography.villages.is_rolled_out` | Retain; explicit overrides and profile apply |
| `created_at` | `Geography.villages.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Geography.villages.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Geography.villages.deleted_at` | Retain; explicit overrides and profile apply |

## Reporting

### targets → targets

[Current declarations](01-current-schema-inventory.md#targets). **Profile:** E. **Target changes:** assignee_type STR(30), assignee_id REF, currency_code STR(3)?, unit_code STR(30), definition_version bigint, timezone STR(64), projection_checkpoint STR(150)?; achievements derived from source events with dedupe; avoid PHP polymorphic class contract.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Reporting.targets.id` | Remap ID through owner/source-table import map; retain old ID there |
| `targetable_type` | `Reporting.targets.targetable_type` | Retain; explicit overrides and profile apply |
| `targetable_id` | `Reporting.targets.targetable_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `metric_type` | `Reporting.targets.metric_type` | Retain; explicit overrides and profile apply |
| `period_type` | `Reporting.targets.period_type` | Retain; explicit overrides and profile apply |
| `start_date` | `Reporting.targets.start_date` | Retain; explicit overrides and profile apply |
| `end_date` | `Reporting.targets.end_date` | Retain; explicit overrides and profile apply |
| `target_amount` | `Reporting.targets.target_amount` | Retain; explicit overrides and profile apply |
| `achieved_amount` | `Reporting.targets.achieved_amount` | Retain; explicit overrides and profile apply |
| `status` | `Reporting.targets.status` | Retain; explicit overrides and profile apply |
| `created_at` | `Reporting.targets.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Reporting.targets.updated_at` | Retain; explicit overrides and profile apply |
| `deleted_at` | `Reporting.targets.deleted_at` | Retain; explicit overrides and profile apply |
### target_achievements → target_achievements

[Current declarations](01-current-schema-inventory.md#target_achievements). **Profile:** H. **Target changes:** source_service STR(80), source_event_id ID, reversal_of_id ID?, metric_definition_version bigint; H; UQ(tenant_id,target_id,source_event_id).

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Reporting.target_achievements.id` | Remap ID through owner/source-table import map; retain old ID there |
| `target_id` | `Reporting.target_achievements.target_id` | Retain identity; local owner FK or remote owner REF under boundary rules |
| `achieved_value` | `Reporting.target_achievements.achieved_value` | Retain; explicit overrides and profile apply |
| `achievement_date` | `Reporting.target_achievements.achievement_date` | Retain; explicit overrides and profile apply |
| `notes` | `Reporting.target_achievements.notes` | Retain; explicit overrides and profile apply |
| `created_at` | `Reporting.target_achievements.created_at` | Retain; explicit overrides and profile apply |
| `updated_at` | `Reporting.target_achievements.legacy_updated_at` | Legacy lifecycle evidence; posted/issued target history cannot be mutated or soft-deleted |

## Per-owner infrastructure

### business_sequences → business_sequences

[Current declarations](01-current-schema-inventory.md#business_sequences). **Profile:** native framework/internal. **Target changes:** tenant_id ID, legal_entity_id REF, document_type STR(60), series STR(40), fiscal_period STR(30), next_value bigint, row_version VERSION; PK(tenant_id,legal_entity_id,document_type,series,fiscal_period).

| Source field | Target field | Disposition |
|---|---|---|
| `name` | `Per-owner infrastructure.business_sequences.name` | Retain; explicit overrides and profile apply |
| `value` | `Per-owner infrastructure.business_sequences.value` | Retain; explicit overrides and profile apply |
### jobs → jobs

[Current declarations](01-current-schema-inventory.md#jobs). **Profile:** native framework/internal. **Target changes:** Keep framework schema per service/deployment; sensitive payload retention and encryption follow owner policy. Business events use outbox, not job rows as a public event contract.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Per-owner infrastructure.jobs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `queue` | `Per-owner infrastructure.jobs.queue` | Retain; explicit overrides and profile apply |
| `payload` | `Per-owner infrastructure.jobs.payload` | Retain; explicit overrides and profile apply |
| `attempts` | `Per-owner infrastructure.jobs.attempts` | Retain; explicit overrides and profile apply |
| `reserved_at` | `Per-owner infrastructure.jobs.reserved_at` | Retain; explicit overrides and profile apply |
| `available_at` | `Per-owner infrastructure.jobs.available_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Per-owner infrastructure.jobs.created_at` | Retain; explicit overrides and profile apply |
### job_batches → job_batches

[Current declarations](01-current-schema-inventory.md#job_batches). **Profile:** native framework/internal. **Target changes:** Keep framework schema private per deployment; never used as cross-service workflow transaction state.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Per-owner infrastructure.job_batches.id` | Remap ID through owner/source-table import map; retain old ID there |
| `name` | `Per-owner infrastructure.job_batches.name` | Retain; explicit overrides and profile apply |
| `total_jobs` | `Per-owner infrastructure.job_batches.total_jobs` | Retain; explicit overrides and profile apply |
| `pending_jobs` | `Per-owner infrastructure.job_batches.pending_jobs` | Retain; explicit overrides and profile apply |
| `failed_jobs` | `Per-owner infrastructure.job_batches.failed_jobs` | Retain; explicit overrides and profile apply |
| `failed_job_ids` | `Per-owner infrastructure.job_batches.failed_job_ids` | Retain; explicit overrides and profile apply |
| `options` | `Per-owner infrastructure.job_batches.options` | Retain; explicit overrides and profile apply |
| `cancelled_at` | `Per-owner infrastructure.job_batches.cancelled_at` | Retain; explicit overrides and profile apply |
| `created_at` | `Per-owner infrastructure.job_batches.created_at` | Retain; explicit overrides and profile apply |
| `finished_at` | `Per-owner infrastructure.job_batches.finished_at` | Retain; explicit overrides and profile apply |
### failed_jobs → failed_jobs

[Current declarations](01-current-schema-inventory.md#failed_jobs). **Profile:** native framework/internal. **Target changes:** Keep framework schema private; redact exceptions/payloads and expire under owner policy; replay idempotent business commands only.

| Source field | Target field | Disposition |
|---|---|---|
| `id` | `Per-owner infrastructure.failed_jobs.id` | Remap ID through owner/source-table import map; retain old ID there |
| `uuid` | `Per-owner infrastructure.failed_jobs.uuid` | Retain; explicit overrides and profile apply |
| `connection` | `Per-owner infrastructure.failed_jobs.connection` | Retain; explicit overrides and profile apply |
| `queue` | `Per-owner infrastructure.failed_jobs.queue` | Retain; explicit overrides and profile apply |
| `payload` | `Per-owner infrastructure.failed_jobs.payload` | Retain; explicit overrides and profile apply |
| `exception` | `Per-owner infrastructure.failed_jobs.exception` | Retain; explicit overrides and profile apply |
| `failed_at` | `Per-owner infrastructure.failed_jobs.failed_at` | Retain; explicit overrides and profile apply |
### cache → cache

[Current declarations](01-current-schema-inventory.md#cache). **Profile:** native framework/internal. **Target changes:** Use private namespace per service/tenant; expiry is mandatory. Cache is not authoritative stock/credit/wallet state.

| Source field | Target field | Disposition |
|---|---|---|
| `key` | `Per-owner infrastructure.cache.key` | Retain; explicit overrides and profile apply |
| `value` | `Per-owner infrastructure.cache.value` | Retain; explicit overrides and profile apply |
| `expiration` | `Per-owner infrastructure.cache.expiration` | Retain; explicit overrides and profile apply |
### cache_locks → cache_locks

[Current declarations](01-current-schema-inventory.md#cache_locks). **Profile:** native framework/internal. **Target changes:** Use private service namespace; cache lease is not a substitute for database uniqueness or durable operation records.

| Source field | Target field | Disposition |
|---|---|---|
| `key` | `Per-owner infrastructure.cache_locks.key` | Retain; explicit overrides and profile apply |
| `owner` | `Per-owner infrastructure.cache_locks.owner` | Retain; explicit overrides and profile apply |
| `expiration` | `Per-owner infrastructure.cache_locks.expiration` | Retain; explicit overrides and profile apply |
