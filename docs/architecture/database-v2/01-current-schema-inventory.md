# Current migration inventory — source baseline

Version 1.0 · 11 December 2026 · Static source review only

Recursively reviewed **132 PHP migration files**, including four under `trips/`. This inventory resolves configured package table names from `config/permission.php`, the default `audits` name and `activity_log`. No application boot, migration execution or production database inspection was performed. The Laravel migration repository table is framework-managed and is not a create-table migration in this folder.

Declarations below are grouped chronologically by table. Later `change()` calls override earlier types. Conditional branches, dynamic match-arm additions and runtime config are not a verified live schema. Fields are navigation aids; the linked migration and its full conditional logic are authoritative. `timestamps()` means created_at/updated_at, `softDeletes()` means deleted_at; morphs expands to type/id. Role team branches are conditional (teams is currently true).

## Table directory (126 logical tables)

| Table | Declared field names (includes later changes) |
|---|---|
| [activity_log](#activity_log) | `id`, `log_name`, `description`, `subject_type`, `subject_id`, `event`, `causer_type`, `causer_id`, `properties`, `batch_uuid`, `created_at`, `updated_at` |
| [attendance_corrections](#attendance_corrections) | `id`, `user_id`, `attendance_id`, `date`, `check_in_time`, `check_out_time`, `attendance_status`, `notes`, `reason`, `original_values`, `status`, `reviewed_by`, `reviewed_at`, `reviewer_comment`, `created_at`, `updated_at` |
| [attendances](#attendances) | `id`, `user_id`, `date`, `check_in`, `check_out`, `status`, `notes`, `created_at`, `updated_at`, `deleted_at` |
| [audits](#audits) | `id`, `user_type`, `user_id`, `event`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `url`, `ip_address`, `user_agent`, `tags`, `created_at`, `updated_at` |
| [brands](#brands) | `id`, `name`, `slug`, `image`, `logo`, `status`, `is_active`, `created_at`, `updated_at`, `deleted_at` |
| [business_sequences](#business_sequences) | `name`, `value` |
| [cache](#cache) | `key`, `value`, `expiration` |
| [cache_locks](#cache_locks) | `key`, `owner`, `expiration` |
| [call_log_metas](#call_log_metas) | `id`, `call_log_id`, `key`, `value`, `created_at`, `updated_at` |
| [call_logs](#call_logs) | `id`, `call_sid`, `customer_id`, `agent_id`, `tag_l1_id`, `tag_l2_id`, `tag_l3_id`, `duration_seconds`, `direction`, `status`, `recording_url`, `notes`, `created_at`, `updated_at`, `deleted_at` |
| [call_tag_form_fields](#call_tag_form_fields) | `id`, `call_tag_id`, `name`, `label`, `type`, `options`, `placeholder`, `validation_rules`, `is_required`, `sort_order`, `created_at`, `updated_at` |
| [call_tags](#call_tags) | `id`, `name`, `description`, `color`, `parent_id`, `level`, `sort_order`, `is_active`, `created_at`, `updated_at`, `deleted_at` |
| [cancel_reasons](#cancel_reasons) | `id`, `reason`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at` |
| [categories](#categories) | `id`, `parent_id`, `name`, `slug`, `image`, `status`, `is_active`, `created_at`, `updated_at`, `deleted_at` |
| [chat_audit_logs](#chat_audit_logs) | `id`, `actor_id`, `conversation_id`, `message_id`, `action`, `before`, `after`, `ip_address`, `user_agent`, `created_at`, `updated_at` |
| [chat_conversations](#chat_conversations) | `id`, `uuid`, `type`, `name`, `description`, `image_path`, `privacy`, `owner_id`, `created_by`, `settings`, `created_at`, `updated_at`, `deleted_at` |
| [chat_members](#chat_members) | `id`, `conversation_id`, `user_id`, `role`, `status`, `last_read_message_id`, `muted_until`, `archived_at`, `pinned_at`, `joined_at`, `left_at`, `location_visibility`, `notification_preferences`, `created_at`, `updated_at` |
| [chat_message_deliveries](#chat_message_deliveries) | `id`, `message_id`, `user_id`, `delivered_at`, `created_at`, `updated_at` |
| [chat_message_reads](#chat_message_reads) | `id`, `message_id`, `user_id`, `read_at`, `created_at`, `updated_at` |
| [chat_messages](#chat_messages) | `id`, `uuid`, `conversation_id`, `sender_id`, `parent_id`, `forwarded_from_id`, `type`, `content`, `attachments`, `metadata`, `edited_at`, `deleted_by`, `created_at`, `updated_at`, `deleted_at` |
| [chat_notifications](#chat_notifications) | `id`, `user_id`, `conversation_id`, `message_id`, `type`, `payload`, `read_at`, `created_at`, `updated_at` |
| [chat_presence](#chat_presence) | `id`, `user_id`, `status`, `last_seen_at`, `typing_conversation_id`, `typing_expires_at`, `metadata`, `created_at`, `updated_at` |
| [coupons](#coupons) | `id`, `code`, `type`, `value`, `cashback_percent`, `cashback_fixed`, `min_spend`, `max_discount`, `applicable_categories`, `applicable_products`, `excluded_categories`, `excluded_products`, `free_product_id`, `free_qty`, `expiry_date`, `usage_limit`, `used_count`, `status`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at`, `recipient_party_id` |
| [credit_notes](#credit_notes) | `id`, `customer_id`, `invoice_id`, `order_return_id`, `amount`, `balance_remaining`, `status`, `created_at`, `updated_at` |
| [crops](#crops) | `id`, `name`, `is_active`, `created_at`, `updated_at` |
| [customer_accounts](#customer_accounts) | `id`, `customer_id`, `email`, `password`, `email_verified_at`, `login_enabled`, `ordering_enabled`, `remember_token`, `created_at`, `updated_at` |
| [delivery_failure_reasons](#delivery_failure_reasons) | `id`, `reason`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at` |
| [departments](#departments) | `id`, `name`, `code`, `manager_id`, `parent_id`, `description`, `is_active`, `created_at`, `updated_at`, `deleted_at` |
| [designations](#designations) | `id`, `name`, `is_active`, `created_at`, `updated_at`, `deleted_at` |
| [employee_rosters](#employee_rosters) | `id`, `user_id`, `date`, `day_type`, `co_status`, `co_reason`, `co_requested_at`, `reviewed_by`, `reviewed_at`, `review_comment`, `created_at`, `updated_at`, `shift_start`, `shift_end` |
| [employee_trip_logs](#employee_trip_logs) | `id`, `trip_id`, `client_id`, `recorded_at`, `latitude`, `longitude`, `accuracy_m`, `speed_mps`, `heading`, `altitude_m`, `battery_percent`, `is_charging`, `is_online`, `gps_enabled`, `is_mock_location`, `network_type`, `event`, `device_id`, `metadata`, `received_at` |
| [employee_trip_map_settings](#employee_trip_map_settings) | `id`, `enabled`, `use_env_key`, `api_key`, `map_id`, `version`, `updated_by`, `created_at`, `updated_at` |
| [employee_trip_options](#employee_trip_options) | `id`, `kind`, `name`, `description`, `is_active`, `sort_order`, `created_at`, `updated_at`, `deleted_at` |
| [employee_trip_photos](#employee_trip_photos) | `id`, `trip_id`, `uploaded_by`, `kind`, `path`, `odometer_km`, `captured_at`, `caption`, `created_at`, `updated_at` |
| [employee_trip_reviews](#employee_trip_reviews) | `id`, `trip_id`, `actor_id`, `action`, `note`, `created_at` |
| [employee_trip_visits](#employee_trip_visits) | `id`, `trip_id`, `party_id`, `customer_name`, `business_name`, `status`, `visited_at`, `notes`, `created_at`, `updated_at` |
| [employee_trips](#employee_trips) | `id`, `user_id`, `client_id`, `active_user_id`, `status`, `purpose`, `started_at`, `ended_at`, `start_odometer_km`, `end_odometer_km`, `notes`, `created_at`, `updated_at`, `purpose_id`, `vehicle_type_id`, `vehicle_type_name`, `vehicle_registration`, `approval_version`, `approval_status`, `submitted_at`, `reviewed_at`, `reviewed_by`, `review_note` |
| [employment_types](#employment_types) | `id`, `name`, `is_active`, `created_at`, `updated_at`, `deleted_at` |
| [failed_jobs](#failed_jobs) | `id`, `uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at` |
| [goods_receipt_items](#goods_receipt_items) | `id`, `goods_receipt_id`, `purchase_order_item_id`, `product_id`, `batch_number`, `manufacturing_date`, `expiry_date`, `received_qty`, `accepted_qty`, `rejected_qty`, `notes`, `created_at`, `updated_at` |
| [goods_receipts](#goods_receipts) | `id`, `grn_number`, `purchase_order_id`, `warehouse_id`, `received_date`, `status`, `notes`, `created_by`, `created_at`, `updated_at`, `deleted_at` |
| [holidays](#holidays) | `id`, `name`, `date`, `type`, `created_at`, `updated_at` |
| [hsn_codes](#hsn_codes) | `id`, `code`, `description`, `rate`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [india_post_awb_trackings](#india_post_awb_trackings) | `id`, `range_id`, `office_id`, `barcode`, `order_id`, `status`, `created_at`, `updated_at` |
| [india_post_barcode_ranges](#india_post_barcode_ranges) | `id`, `office_id`, `prefix`, `start_sequence`, `end_sequence`, `current_sequence`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [inventory_adjustment_items](#inventory_adjustment_items) | `id`, `adjustment_id`, `product_id`, `current_qty`, `new_qty`, `difference`, `created_at`, `updated_at` |
| [inventory_adjustments](#inventory_adjustments) | `id`, `reference_no`, `warehouse_id`, `adjusted_by`, `reason`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [invoices](#invoices) | `id`, `invoice_no`, `order_id`, `invoice_date`, `due_date`, `total_amount`, `tax_amount`, `net_amount`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [irrigation_types](#irrigation_types) | `id`, `name`, `is_active`, `created_at`, `updated_at` |
| [job_batches](#job_batches) | `id`, `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids`, `options`, `cancelled_at`, `created_at`, `finished_at` |
| [jobs](#jobs) | `id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` |
| [land_units](#land_units) | `id`, `name`, `is_active`, `created_at`, `updated_at` |
| [lead_sources](#lead_sources) | `id`, `name`, `is_active`, `created_at`, `updated_at` |
| [leave_balances](#leave_balances) | `id`, `user_id`, `leave_type`, `total_leaves`, `used_leaves`, `balance`, `is_active`, `created_at`, `updated_at` |
| [leaves](#leaves) | `id`, `user_id`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `approved_by`, `approved_at`, `applied_by`, `created_at`, `updated_at` |
| [login_histories](#login_histories) | `id`, `user_id`, `email_attempted`, `ip_address`, `user_agent`, `device_type`, `status`, `failure_reason`, `attempted_at` |
| [model_has_permissions](#model_has_permissions) | `permission_id`, `model_type`, `model_id`, `team_id` |
| [model_has_roles](#model_has_roles) | `role_id`, `model_type`, `model_id`, `team_id` |
| [notifications](#notifications) | `id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at` |
| [offers](#offers) | `id`, `name`, `type`, `discount_type`, `value`, `cashback_percent`, `cashback_fixed`, `min_spend`, `max_discount`, `applicable_categories`, `applicable_products`, `excluded_categories`, `excluded_products`, `product_id`, `buy_qty`, `get_qty`, `starts_at`, `ends_at`, `priority`, `is_active`, `used_count`, `created_by`, `updated_by`, `created_at`, `updated_at` |
| [offices](#offices) | `id`, `team_id`, `name`, `code`, `address`, `city`, `pincode`, `description`, `is_active`, `created_at`, `updated_at`, `address_line_1`, `address_line_2`, `village_id`, `village_name`, `post_office`, `taluka`, `district`, `state` |
| [order_complaint_replies](#order_complaint_replies) | `id`, `order_complaint_id`, `user_id`, `message`, `created_at`, `updated_at` |
| [order_complaint_status_logs](#order_complaint_status_logs) | `id`, `order_complaint_id`, `status`, `notes`, `changed_by`, `created_at`, `updated_at` |
| [order_complaints](#order_complaints) | `id`, `order_id`, `customer_id`, `assigned_to`, `product_ids`, `complaint_number`, `category`, `priority`, `status`, `subject`, `description`, `resolution_notes`, `resolved_at`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at` |
| [order_items](#order_items) | `id`, `order_id`, `product_id`, `product_variant_id`, `batch_number`, `quantity`, `unit_price`, `tax_rate`, `tax_amount`, `discount_amount`, `is_gift`, `gift_source`, `total_amount`, `created_at`, `updated_at` |
| [order_return_items](#order_return_items) | `id`, `order_return_id`, `product_id`, `requested_qty`, `received_qty`, `restocked_qty`, `damaged_qty`, `qc_status`, `qc_notes`, `created_at`, `updated_at` |
| [order_returns](#order_returns) | `id`, `order_id`, `return_no`, `status`, `financial_status`, `reason`, `notes`, `refund_amount`, `credit_note_amount`, `created_at`, `updated_at` |
| [order_status_logs](#order_status_logs) | `id`, `order_id`, `status`, `notes`, `changed_by`, `created_at`, `updated_at` |
| [order_verification_logs](#order_verification_logs) | `id`, `order_id`, `outcome`, `remark`, `follow_up_at`, `created_by`, `created_at`, `updated_at` |
| [orders](#orders) | `id`, `order_no`, `type`, `party_id`, `order_date`, `total_amount`, `tax_amount`, `discount_amount`, `coupon_code`, `applied_offer_id`, `selected_offer_id`, `net_amount`, `wallet_amount_used`, `cashback_earned`, `status`, `future_order_date`, `scheduled_confirmation_date`, `confirmation_attempts`, `pending_at`, `pending_by`, `pending_confirmation_at`, `pending_confirmation_by`, `future_order_at`, `future_order_by`, `confirmed_at`, `confirmed_by`, `processing_at`, `processing_by`, `ready_to_ship_at`, `ready_to_ship_by`, `dispatched_at`, `dispatched_by`, `shipped_at`, `shipped_by`, `delivered_at`, `delivered_by`, `cancelled_at`, `cancelled_by`, `returned_at`, `returned_by`, `return_requested_at`, `return_requested_by`, `warehouse_id`, `shipping_address_id`, `shipping_address_line_1`, `shipping_address_line_2`, `shipping_village_id`, `shipping_village_name`, `shipping_post_office`, `shipping_taluka`, `shipping_district`, `shipping_city`, `shipping_state`, `shipping_pincode`, `billing_address_id`, `billing_address_line_1`, `billing_address_line_2`, `billing_village_id`, `billing_village_name`, `billing_post_office`, `billing_taluka`, `billing_district`, `billing_city`, `billing_state`, `billing_pincode`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at`, `office_id`, `state_team_id` |
| [organization_events](#organization_events) | `id`, `actor_id`, `entity_type`, `entity_id`, `event`, `before`, `after`, `created_at` |
| [parties](#parties) | `id`, `uuid`, `party_code`, `referral_code`, `referred_by`, `type`, `firstname`, `middlename`, `lastname`, `avatar`, `email`, `phone`, `alternatemobile`, `relative_name`, `relative_phone`, `source`, `category`, `company_name`, `gst_no`, `pan_no`, `tax_no`, `land_area`, `land_unit`, `crops`, `irrigation_type`, `credit_limit`, `credit_days`, `outstanding_balance`, `wallet_balance`, `credit_valid_till`, `aadhaar_last4`, `kyc_completed`, `kyc_verified_at`, `first_purchase_at`, `last_purchase_at`, `orders_count`, `status`, `is_active`, `is_blacklisted`, `internal_notes`, `tags`, `account_type_id`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at` |
| [party_addresses](#party_addresses) | `id`, `party_id`, `label`, `address_line_1`, `address_line_2`, `village_id`, `village_name`, `post_office`, `taluka`, `district`, `city`, `state`, `pincode`, `status`, `is_default`, `created_at`, `updated_at`, `deleted_at` |
| [password_reset_tokens](#password_reset_tokens) | `email`, `token`, `created_at` |
| [payments](#payments) | `id`, `payment_no`, `invoice_id`, `order_id`, `amount`, `payment_method`, `transaction_id`, `payment_date`, `status`, `recorded_by`, `recorded_at`, `reverted_by`, `reverted_at`, `created_at`, `updated_at`, `deleted_at` |
| [permissions](#permissions) | `id`, `name`, `guard_name`, `created_at`, `updated_at`, `deleted_at` |
| [personal_access_tokens](#personal_access_tokens) | `id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at` |
| [product_attribute_mapping](#product_attribute_mapping) | `id`, `product_id`, `attribute_value_id`, `created_at`, `updated_at` |
| [product_attribute_values](#product_attribute_values) | `id`, `product_attribute_id`, `value`, `color_code`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [product_attributes](#product_attributes) | `id`, `name`, `type`, `is_filterable`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [products](#products) | `id`, `name`, `sku`, `slug`, `category_id`, `brand_id`, `supplier_id`, `tax_rate_id`, `hsn_code_id`, `uom_id`, `default_warehouse_id`, `barcode`, `image_path`, `weight_g`, `length_cm`, `width_cm`, `height_cm`, `purchase_price`, `mrp`, `selling_price`, `default_discount`, `default_discount_type`, `min_stock_level`, `batch_tracking`, `expiry_tracking`, `allow_overselling`, `overselling_qty`, `manage_stock`, `is_sku_enabled`, `is_active`, `application_instructions`, `status`, `grade`, `description`, `created_at`, `updated_at`, `deleted_at`, `storefront_visible`, `is_featured`, `min_order_qty`, `max_order_qty`, `selling_price_including_tax`, `gallery_image_paths` |
| [promotion_locks](#promotion_locks) | `name` |
| [purchase_order_items](#purchase_order_items) | `id`, `purchase_order_id`, `product_id`, `quantity`, `received_qty`, `unit_price`, `tax_rate`, `tax_amount`, `discount_amount`, `total_price`, `net_amount`, `created_at`, `updated_at` |
| [purchase_order_payments](#purchase_order_payments) | `id`, `purchase_order_id`, `payment_reference`, `amount`, `payment_date`, `payment_method`, `notes`, `recorded_by`, `created_at`, `updated_at`, `deleted_at` |
| [purchase_orders](#purchase_orders) | `id`, `po_number`, `supplier_id`, `warehouse_id`, `status`, `approved_by`, `approved_at`, `rejection_reason`, `expected_delivery_date`, `total_amount`, `tax_amount`, `discount_amount`, `net_amount`, `paid_amount`, `payment_status`, `notes`, `invoice_path`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at` |
| [referral_program_milestones](#referral_program_milestones) | `id`, `referral_program_id`, `required_referrals`, `reward_type`, `reward_value`, `created_at`, `updated_at`, `retired_at` |
| [referral_programs](#referral_programs) | `id`, `name`, `description`, `start_date`, `end_date`, `is_active`, `created_at`, `updated_at` |
| [referral_rewards](#referral_rewards) | `id`, `referrer_id`, `referred_id`, `order_id`, `referral_program_id`, `milestone_id`, `reward_type`, `reward_value`, `coupon_code`, `reward_amount`, `status`, `created_at`, `updated_at`, `referral_threshold`, `entitlement_key`, `recovery_due` |
| [refunds](#refunds) | `id`, `refund_no`, `order_id`, `invoice_id`, `order_return_id`, `amount`, `payment_method`, `transaction_id`, `status`, `notes`, `processed_by`, `processed_at`, `created_at`, `updated_at`, `credit_note_id` |
| [reschedule_reasons](#reschedule_reasons) | `id`, `reason`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at` |
| [return_reasons](#return_reasons) | `id`, `reason`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at` |
| [role_has_permissions](#role_has_permissions) | `permission_id`, `role_id` |
| [roles](#roles) | `id`, `team_id`, `name`, `guard_name`, `created_at`, `updated_at`, `deleted_at` |
| [roster_events](#roster_events) | `id`, `roster_id`, `actor_id`, `action`, `details`, `created_at` |
| [security_mail_settings](#security_mail_settings) | `id`, `encrypted_payload`, `updated_by`, `updated_at` |
| [service_provider_users](#service_provider_users) | `id`, `service_id`, `user_id`, `priority`, `created_at`, `updated_at` |
| [services](#services) | `id`, `code`, `name`, `description`, `is_active`, `created_at`, `updated_at` |
| [sessions](#sessions) | `id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity` |
| [shipment_tracking_events](#shipment_tracking_events) | `id`, `shipment_id`, `event_name`, `location`, `description`, `reschedule_reason`, `occurred_at`, `created_at`, `updated_at`, `provider`, `provider_event_code`, `provider_office_id`, `provider_remarks`, `provider_is_rts`, `provider_payload`, `provider_event_key` |
| [shipments](#shipments) | `id`, `shipment_no`, `order_id`, `carrier_name`, `service_provider_id`, `tracking_no`, `status`, `shipped_at`, `delivered_at`, `delivered_by`, `delivery_attempts`, `next_followup_date`, `reschedule_reason`, `actual_weight_g`, `length_cm`, `width_cm`, `height_cm`, `article_type`, `shipping_cost`, `provider_response`, `tax_components`, `booking_data`, `estimated_delivery_date`, `created_at`, `updated_at`, `deleted_at`, `india_post_tracking_response` |
| [stock_batches](#stock_batches) | `id`, `product_id`, `warehouse_id`, `batch_number`, `quantity`, `manufacturing_date`, `expiry_date`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [stock_movements](#stock_movements) | `id`, `product_id`, `batch_number`, `warehouse_id`, `reference_type`, `reference_id`, `quantity`, `type`, `status`, `performed_by`, `created_at`, `updated_at`, `deleted_at` |
| [stock_reservations](#stock_reservations) | `id`, `product_id`, `warehouse_id`, `order_id`, `batch_number`, `quantity`, `expires_at`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [stock_transfer_items](#stock_transfer_items) | `id`, `stock_transfer_id`, `product_id`, `batch_number`, `quantity`, `created_at`, `updated_at` |
| [stock_transfers](#stock_transfers) | `id`, `transfer_no`, `from_warehouse_id`, `to_warehouse_id`, `status`, `sent_at`, `received_at`, `created_at`, `updated_at`, `deleted_at` |
| [stocks](#stocks) | `id`, `product_id`, `warehouse_id`, `quantity`, `reserved_qty`, `dispatched_qty`, `committed_qty`, `in_transit_qty`, `damaged_qty`, `allow_overselling`, `overselling_qty`, `status`, `is_sku_enabled`, `created_at`, `updated_at`, `deleted_at` |
| [storefront_checkouts](#storefront_checkouts) | `id`, `request_key`, `customer_account_id`, `order_id`, `contact_name`, `contact_phone`, `created_at`, `updated_at` |
| [suppliers](#suppliers) | `id`, `uuid`, `party_code`, `firstname`, `lastname`, `email`, `phone`, `company_name`, `gst_no`, `pan_no`, `credit_limit`, `credit_days`, `status`, `is_active`, `internal_notes`, `address_line_1`, `address_line_2`, `village_id`, `village_name`, `post_office`, `taluka`, `district`, `city`, `state`, `pincode`, `created_at`, `updated_at`, `deleted_at` |
| [system_files](#system_files) | `id`, `original_name`, `filename`, `mime_type`, `size`, `path`, `created_at`, `updated_at` |
| [system_settings](#system_settings) | `id`, `key`, `value`, `created_at`, `updated_at` |
| [target_achievements](#target_achievements) | `id`, `target_id`, `achieved_value`, `achievement_date`, `notes`, `created_at`, `updated_at` |
| [targets](#targets) | `id`, `targetable_type`, `targetable_id`, `metric_type`, `period_type`, `start_date`, `end_date`, `target_amount`, `achieved_amount`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [tax_rates](#tax_rates) | `id`, `name`, `rate`, `status`, `is_active`, `created_at`, `updated_at`, `deleted_at` |
| [teams](#teams) | `id`, `name`, `code`, `state_name`, `description`, `is_active`, `created_at`, `updated_at` |
| [two_factor_email_codes](#two_factor_email_codes) | `id`, `user_id`, `purpose`, `email_address`, `code_hash`, `attempts`, `expires_at`, `sent_at` |
| [two_factor_login_challenges](#two_factor_login_challenges) | `id`, `user_id`, `credential_fingerprint`, `version`, `channel`, `remember`, `attempts`, `expires_at`, `purpose` |
| [two_factor_security_events](#two_factor_security_events) | `id`, `user_id`, `event`, `ip_address`, `created_at` |
| [units_of_measure](#units_of_measure) | `id`, `name`, `short_name`, `slug`, `code`, `is_base_unit`, `status`, `created_at`, `updated_at`, `deleted_at` |
| [user_read_activities](#user_read_activities) | `id`, `user_id`, `activity_id`, `created_at`, `updated_at` |
| [user_two_factor_settings](#user_two_factor_settings) | `user_id`, `secret`, `pending_secret`, `pending_expires_at`, `confirmed_at`, `recovery_hashes`, `last_used_step`, `version`, `method`, `email_address`, `pending_method`, `pending_email` |
| [user_warehouse](#user_warehouse) | `id`, `created_at`, `updated_at` |
| [users](#users) | `id`, `name`, `first_name`, `middle_name`, `last_name`, `email`, `employee_id`, `photo`, `joining_date`, `phone`, `department_id`, `manager_id`, `employment_type`, `date_of_birth`, `gender`, `blood_group`, `designation`, `designation_id`, `employment_type_id`, `address_line_1`, `address_line_2`, `village_id`, `village_name`, `post_office`, `taluka`, `district`, `city`, `state`, `pincode`, `emergency_contact_name`, `emergency_contact_phone`, `email_verified_at`, `password`, `is_active`, `password_changed_at`, `suspended_until`, `remember_token`, `created_at`, `updated_at`, `deleted_at`, `two_factor_required`, `office_id` |
| [village_service_mappings](#village_service_mappings) | `id`, `village_id`, `service_id`, `is_available`, `serviceable_from_date`, `serviceable_to_date`, `remarks`, `priority`, `created_at`, `updated_at` |
| [villages](#villages) | `id`, `village_name`, `normalized_name`, `pincode`, `post_so_name`, `taluka_name`, `district_name`, `state_name`, `office_id`, `office_type_code`, `delivery_office_flag`, `is_rolled_out`, `created_at`, `updated_at`, `deleted_at` |
| [wallet_transactions](#wallet_transactions) | `id`, `party_id`, `amount`, `type`, `reference_type`, `reference_id`, `description`, `created_by`, `balance_before`, `balance_after`, `created_at`, `updated_at` |
| [warehouses](#warehouses) | `id`, `name`, `company_name`, `gstin`, `phone`, `email`, `reference_no`, `seed_lic_no`, `pesti_lic_no`, `ebiller_id`, `code`, `address`, `address_line_1`, `address_line_2`, `village_id`, `village_name`, `post_office`, `taluka`, `city`, `state`, `pincode`, `status`, `is_default`, `is_active`, `created_at`, `updated_at`, `deleted_at` |

## activity_log

create — [2026_07_20_223745_create_activity_log_table.php](../../../database/migrations/2026_07_20_223745_create_activity_log_table.php#L11)

```php
$table->bigIncrements('id');
$table->string('log_name')->nullable();
$table->text('description');
$table->nullableMorphs('subject', 'subject');
$table->string('event')->nullable();
$table->nullableMorphs('causer', 'causer');
$table->json('properties')->nullable();
$table->uuid('batch_uuid')->nullable();
$table->timestamps();
$table->index('log_name');
```


## attendance_corrections

create — [2026_10_17_180000_create_attendance_corrections_table.php](../../../database/migrations/2026_10_17_180000_create_attendance_corrections_table.php#L10)

```php
$table->id();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
$table->date('date');
$table->dateTime('check_in_time')->nullable();
$table->dateTime('check_out_time')->nullable();
$table->string('attendance_status', 20);
$table->text('notes')->nullable();
$table->text('reason');
$table->json('original_values')->nullable();
$table->string('status', 20)->default('Pending');
$table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('reviewed_at')->nullable();
$table->text('reviewer_comment')->nullable();
$table->timestamps();
$table->index(['user_id', 'status', 'date']);
$table->index(['attendance_id', 'status']);
```


## attendances

create — [2026_08_14_212444_create_attendances_table.php](../../../database/migrations/2026_08_14_212444_create_attendances_table.php#L14)

```php
$table->id();
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
$table->date('date');
$table->time('check_in')->nullable();
$table->time('check_out')->nullable();
$table->enum('status', ['Present', 'Absent', 'Half-Day', 'Late'])->default('Present');
$table->text('notes')->nullable();
$table->timestamps();
$table->softDeletes();
```


## audits

Actor morph prefix defaults to user; connection/table/prefix can be configured.

create — [2026_07_20_223744_create_audits_table.php](../../../database/migrations/2026_07_20_223744_create_audits_table.php#L17)

```php
$table->bigIncrements('id');
$table->string($morphPrefix.'_type')->nullable();
$table->unsignedBigInteger($morphPrefix.'_id')->nullable();
$table->string('event');
$table->morphs('auditable');
$table->text('old_values')->nullable();
$table->text('new_values')->nullable();
$table->text('url')->nullable();
$table->ipAddress('ip_address')->nullable();
$table->string('user_agent', 1023)->nullable();
$table->string('tags')->nullable();
$table->timestamps();
$table->index([$morphPrefix.'_id', $morphPrefix.'_type']);
```


## brands

create — [2026_07_07_000002_create_brands_table.php](../../../database/migrations/2026_07_07_000002_create_brands_table.php#L11)

```php
$table->id();
$table->string('name')->index();
$table->string('slug')->unique();
$table->string('image')->nullable();
$table->string('logo')->nullable();
$table->string('status')->default('active')->index();
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## business_sequences

create — [2026_10_27_110000_create_business_sequences_table.php](../../../database/migrations/2026_10_27_110000_create_business_sequences_table.php#L11)

```php
$table->string('name', 191)->primary();
$table->unsignedBigInteger('value')->nullable();
```


## cache

create — [0001_01_01_000001_create_cache_table.php](../../../database/migrations/0001_01_01_000001_create_cache_table.php#L13)

```php
$table->string('key')->primary();
$table->mediumText('value');
$table->integer('expiration');
```


## cache_locks

create — [0001_01_01_000001a_create_cache_locks_table.php](../../../database/migrations/0001_01_01_000001a_create_cache_locks_table.php#L13)

```php
$table->string('key')->primary();
$table->string('owner');
$table->integer('expiration');
```


## call_log_metas

create — [2026_07_25_142036_create_call_log_metas_table.php](../../../database/migrations/2026_07_25_142036_create_call_log_metas_table.php#L11)

```php
$table->id();
$table->foreignId('call_log_id')->constrained()->onDelete('cascade');
$table->string('key')->index();
$table->longText('value')->nullable();
$table->timestamps();
$table->unique(['call_log_id', 'key']);
```


## call_logs

create — [2026_07_25_142035_create_call_logs_table.php](../../../database/migrations/2026_07_25_142035_create_call_logs_table.php#L11)

```php
$table->id();
$table->string('call_sid')->nullable()->index();
$table->foreignId('customer_id')->nullable()->constrained('parties')->nullOnDelete();
$table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('tag_l1_id')->nullable()->constrained('call_tags')->onDelete('set null');
$table->foreignId('tag_l2_id')->nullable()->constrained('call_tags')->onDelete('set null');
$table->foreignId('tag_l3_id')->nullable()->constrained('call_tags')->onDelete('set null');
$table->integer('duration_seconds')->default(0);
$table->string('direction', 20)->default('inbound')->index();
$table->string('status', 30)->default('completed')->index();
$table->string('recording_url')->nullable();
$table->text('notes')->nullable();
$table->timestamps();
$table->softDeletes();
$table->index(['agent_id', 'direction', 'created_at'], 'call_logs_productivity_idx');
```


## call_tag_form_fields

create — [2026_07_25_142034_create_call_tag_form_fields_table.php](../../../database/migrations/2026_07_25_142034_create_call_tag_form_fields_table.php#L11)

```php
$table->id();
$table->foreignId('call_tag_id')->constrained()->onDelete('cascade');
$table->string('name');
$table->string('label');
$table->string('type')->default('text')->index();
$table->json('options')->nullable();
$table->string('placeholder')->nullable();
$table->string('validation_rules')->nullable();
$table->boolean('is_required')->default(false);
$table->integer('sort_order')->default(0);
$table->timestamps();
```


## call_tags

create — [2026_07_25_142033_create_call_tags_table.php](../../../database/migrations/2026_07_25_142033_create_call_tags_table.php#L11)

```php
$table->id();
$table->string('name');
$table->string('description')->nullable();
$table->string('color', 20)->nullable();
$table->unsignedBigInteger('parent_id')->nullable();
$table->integer('level')->default(1)->index();
$table->integer('sort_order')->default(0);
$table->boolean('is_active')->default(true)->index();
$table->timestamps();
$table->softDeletes();
$table->foreign('parent_id')->references('id')->on('call_tags')->onDelete('cascade');
```


## cancel_reasons

create — [2026_07_26_215014_create_cancel_reasons_table.php](../../../database/migrations/2026_07_26_215014_create_cancel_reasons_table.php#L14)

```php
$table->id();
$table->string('reason');
$table->boolean('is_active')->default(true);
$table->foreignId('created_by')->nullable()->constrained('users');
$table->foreignId('updated_by')->nullable()->constrained('users');
$table->timestamps();
```


## categories

create — [2026_07_07_000001_create_categories_table.php](../../../database/migrations/2026_07_07_000001_create_categories_table.php#L11)

```php
$table->id();
$table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
$table->string('name')->index();
$table->string('slug')->unique();
$table->string('image')->nullable();
$table->string('status')->default('active')->index();
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
$table->index(['parent_id', 'status']);
```


## chat_audit_logs

create — [2026_06_01_000100g_create_chat_audit_logs_table.php](../../../database/migrations/2026_06_01_000100g_create_chat_audit_logs_table.php#L11)

```php
$table->id();
$table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('conversation_id')->nullable()->constrained('chat_conversations')->cascadeOnDelete();
$table->foreignId('message_id')->nullable()->constrained('chat_messages')->cascadeOnDelete();
$table->string('action', 80)->index();
$table->json('before')->nullable();
$table->json('after')->nullable();
$table->string('ip_address', 45)->nullable();
$table->string('user_agent')->nullable();
$table->timestamps();
$table->index(['conversation_id', 'created_at']);
$table->index(['actor_id', 'created_at']);
```


## chat_conversations

create — [2026_06_01_000100_create_chat_conversations_table.php](../../../database/migrations/2026_06_01_000100_create_chat_conversations_table.php#L11)

```php
$table->id();
$table->uuid('uuid')->unique();
$table->string('type', 20)->index();
$table->string('name')->nullable();
$table->text('description')->nullable();
$table->string('image_path')->nullable();
$table->string('privacy', 20)->default('private')->index();
$table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
$table->json('settings')->nullable();
$table->timestamps();
$table->softDeletes()->index();
$table->index(['type', 'updated_at']);
$table->index(['privacy', 'updated_at']);
```


## chat_members

create — [2026_06_01_000100a_create_chat_members_table.php](../../../database/migrations/2026_06_01_000100a_create_chat_members_table.php#L11)

```php
$table->id();
$table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->string('role', 20)->default('member')->index();
$table->string('status', 20)->default('active')->index();
$table->unsignedBigInteger('last_read_message_id')->nullable()->index();
$table->timestamp('muted_until')->nullable();
$table->timestamp('archived_at')->nullable()->index();
$table->timestamp('pinned_at')->nullable()->index();
$table->timestamp('joined_at')->nullable();
$table->timestamp('left_at')->nullable();
$table->string('location_visibility', 30)->default('contacts_only');
$table->json('notification_preferences')->nullable();
$table->timestamps();
$table->unique(['conversation_id', 'user_id']);
$table->index(['user_id', 'status', 'updated_at']);
```


## chat_message_deliveries

create — [2026_06_01_000100d_create_chat_message_deliveries_table.php](../../../database/migrations/2026_06_01_000100d_create_chat_message_deliveries_table.php#L11)

```php
$table->id();
$table->foreignId('message_id')->constrained('chat_messages')->cascadeOnDelete();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->timestamp('delivered_at')->nullable()->index();
$table->timestamps();
$table->unique(['message_id', 'user_id']);
```


## chat_message_reads

create — [2026_06_01_000100c_create_chat_message_reads_table.php](../../../database/migrations/2026_06_01_000100c_create_chat_message_reads_table.php#L11)

```php
$table->id();
$table->foreignId('message_id')->constrained('chat_messages')->cascadeOnDelete();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->timestamp('read_at')->nullable()->index();
$table->timestamps();
$table->unique(['message_id', 'user_id']);
$table->index(['user_id', 'read_at']);
```


## chat_messages

create — [2026_06_01_000100b_create_chat_messages_table.php](../../../database/migrations/2026_06_01_000100b_create_chat_messages_table.php#L12)

```php
$table->id();
$table->uuid('uuid')->unique();
$table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
$table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
$table->foreignId('parent_id')->nullable()->constrained('chat_messages')->nullOnDelete();
$table->foreignId('forwarded_from_id')->nullable()->constrained('chat_messages')->nullOnDelete();
$table->string('type', 30)->default('text')->index();
$table->longText('content')->nullable();
$table->json('attachments')->nullable();
$table->json('metadata')->nullable();
$table->timestamp('edited_at')->nullable();
$table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->softDeletes()->index();
$table->index(['conversation_id', 'created_at']);
$table->index(['sender_id', 'created_at']);
$table->fullText('content');
```


## chat_notifications

create — [2026_06_01_000100f_create_chat_notifications_table.php](../../../database/migrations/2026_06_01_000100f_create_chat_notifications_table.php#L11)

```php
$table->id();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->foreignId('conversation_id')->nullable()->constrained('chat_conversations')->cascadeOnDelete();
$table->foreignId('message_id')->nullable()->constrained('chat_messages')->cascadeOnDelete();
$table->string('type', 60)->index();
$table->json('payload');
$table->timestamp('read_at')->nullable()->index();
$table->timestamps();
$table->index(['user_id', 'read_at', 'created_at']);
```


## chat_presence

create — [2026_06_01_000100e_create_chat_presence_table.php](../../../database/migrations/2026_06_01_000100e_create_chat_presence_table.php#L11)

```php
$table->id();
$table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
$table->string('status', 20)->default('offline')->index();
$table->timestamp('last_seen_at')->nullable()->index();
$table->foreignId('typing_conversation_id')->nullable()->constrained('chat_conversations')->nullOnDelete();
$table->timestamp('typing_expires_at')->nullable();
$table->json('metadata')->nullable();
$table->timestamps();
```


## coupons

create — [2026_07_07_000016a1_create_coupons_table.php](../../../database/migrations/2026_07_07_000016a1_create_coupons_table.php#L11)

```php
$table->id();
$table->string('code')->unique();
$table->enum('type', ['fixed', 'percentage', 'free_shipping', 'free_product'])->default('fixed');
$table->decimal('value', 15, 2)->default(0);
$table->decimal('cashback_percent', 5, 2)->nullable();
$table->decimal('cashback_fixed', 15, 2)->nullable();
$table->decimal('min_spend', 15, 2)->default(0);
$table->decimal('max_discount', 15, 2)->nullable();
$table->json('applicable_categories')->nullable();
$table->json('applicable_products')->nullable();
$table->json('excluded_categories')->nullable();
$table->json('excluded_products')->nullable();
$table->foreignId('free_product_id')->nullable()->constrained('products')->nullOnDelete();
$table->unsignedInteger('free_qty')->default(0);
$table->date('expiry_date')->nullable();
$table->integer('usage_limit')->nullable();
$table->integer('used_count')->default(0);
$table->string('status')->default('active')->index();
$table->boolean('is_active')->default(true);
$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
```

table — [2026_11_01_000001_harden_promotion_rewards.php](../../../database/migrations/2026_11_01_000001_harden_promotion_rewards.php#L33)

```php
$table->unsignedBigInteger('recipient_party_id')->nullable());
```

table — [2026_11_01_000001_harden_promotion_rewards.php](../../../database/migrations/2026_11_01_000001_harden_promotion_rewards.php#L38)

```php
$table->foreign('recipient_party_id')->references('id')->on('parties')->cascadeOnDelete());
```


## credit_notes

create — [2026_07_16_142455_create_credit_notes_table.php](../../../database/migrations/2026_07_16_142455_create_credit_notes_table.php#L11)

```php
$table->id();
$table->foreignId('customer_id')->constrained('parties')->cascadeOnDelete();
$table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
$table->foreignId('order_return_id')->nullable()->constrained()->nullOnDelete();
$table->decimal('amount', 15, 2);
$table->decimal('balance_remaining', 15, 2);
$table->string('status')->default('active')->index();
$table->timestamps();
$table->index('created_at');
```


## crops

create — [2026_07_26_133645_create_crops_table.php](../../../database/migrations/2026_07_26_133645_create_crops_table.php#L14)

```php
$table->id();
$table->string('name')->unique();
$table->boolean('is_active')->default(true);
$table->timestamps();
```


## customer_accounts

create — [2026_10_28_180000_add_storefront_customer_access.php](../../../database/migrations/2026_10_28_180000_add_storefront_customer_access.php#L13)

```php
$table->id();
$table->foreignId('customer_id')->unique()->constrained('parties')->restrictOnDelete();
$table->string('email')->unique();
$table->string('password')->nullable();
$table->timestamp('email_verified_at')->nullable();
$table->boolean('login_enabled')->default(false);
$table->boolean('ordering_enabled')->default(false);
$table->rememberToken();
$table->timestamps();
```


## delivery_failure_reasons

create — [2026_07_24_185207_create_delivery_failure_reasons_table.php](../../../database/migrations/2026_07_24_185207_create_delivery_failure_reasons_table.php#L15)

```php
$table->id();
$table->string('reason');
$table->boolean('is_active')->default(true);
$table->foreignId('created_by')->nullable()->constrained('users');
$table->foreignId('updated_by')->nullable()->constrained('users');
$table->timestamps();
```


## departments

create — [0001_01_01_000000_create_departments_table.php](../../../database/migrations/0001_01_01_000000_create_departments_table.php#L14)

```php
$table->id();
$table->string('name')->unique();
$table->string('code')->unique()->nullable();
$table->unsignedBigInteger('manager_id')->nullable();
$table->foreignId('parent_id')->nullable()->constrained('departments')->nullOnDelete();
$table->text('description')->nullable();
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->softDeletes();
```

table — [0001_01_01_000000a_create_users_table.php](../../../database/migrations/0001_01_01_000000a_create_users_table.php#L59)

```php
$table->foreign('manager_id')->references('id')->on('users')->nullOnDelete();
```


## designations

create — [0001_01_01_000000_create_designations_table.php](../../../database/migrations/0001_01_01_000000_create_designations_table.php#L14)

```php
$table->id();
$table->string('name')->unique();
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->softDeletes();
```


## employee_rosters

create — [2026_10_17_210000_create_employee_rosters_table.php](../../../database/migrations/2026_10_17_210000_create_employee_rosters_table.php#L11)

```php
$table->id();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->date('date');
$table->string('day_type', 20);
$table->string('co_status', 20)->nullable();
$table->text('co_reason')->nullable();
$table->timestamp('co_requested_at')->nullable();
$table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('reviewed_at')->nullable();
$table->text('review_comment')->nullable();
$table->timestamps();
$table->unique(['user_id', 'date']);
```

table — [2026_11_02_220000_add_shift_times_to_employee_rosters.php](../../../database/migrations/2026_11_02_220000_add_shift_times_to_employee_rosters.php#L11)

```php
$table->time('shift_start')->nullable();
$table->time('shift_end')->nullable();
```


## employee_trip_logs

create — [2026_12_07_000001_create_employee_trip_tables.php](../../../database/migrations/trips/2026_12_07_000001_create_employee_trip_tables.php#L27)

```php
$t->id();
$t->foreignId('trip_id')->constrained('employee_trips')->cascadeOnDelete();
$t->uuid('client_id');
$t->timestamp('recorded_at');
$t->decimal('latitude', 10, 7)->nullable();
$t->decimal('longitude', 10, 7)->nullable();
$t->float('accuracy_m')->nullable();
$t->float('speed_mps')->nullable();
$t->float('heading')->nullable();
$t->float('altitude_m')->nullable();
$t->unsignedTinyInteger('battery_percent')->nullable();
$t->boolean('is_charging')->nullable();
$t->boolean('is_online')->nullable();
$t->boolean('gps_enabled')->nullable();
$t->boolean('is_mock_location')->nullable();
$t->string('network_type', 30)->nullable();
$t->string('event', 30)->default('location');
$t->string('device_id', 100)->nullable();
$t->json('metadata')->nullable();
$t->timestamp('received_at');
$t->unique(['trip_id', 'client_id']);
$t->index(['trip_id', 'recorded_at', 'id']);
```


## employee_trip_map_settings

create — [2026_12_07_000004_create_trip_map_settings.php](../../../database/migrations/trips/2026_12_07_000004_create_trip_map_settings.php#L11)

```php
$t->unsignedTinyInteger('id')->primary();
$t->boolean('enabled')->default(true);
$t->boolean('use_env_key')->default(true);
$t->text('api_key')->nullable();
$t->string('map_id', 128)->nullable();
$t->unsignedInteger('version')->default(0);
$t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
$t->timestamps();
```


## employee_trip_options

create — [2026_12_07_000002_add_trip_catalog_visits_and_reviews.php](../../../database/migrations/trips/2026_12_07_000002_add_trip_catalog_visits_and_reviews.php#L12)

```php
$t->id();
$t->string('kind', 20);
$t->string('name', 100);
$t->string('description', 255)->nullable();
$t->boolean('is_active')->default(true);
$t->unsignedInteger('sort_order')->default(0);
$t->timestamps();
$t->softDeletes();
$t->unique(['kind', 'name']);
```


## employee_trip_photos

create — [2026_12_07_000001_create_employee_trip_tables.php](../../../database/migrations/trips/2026_12_07_000001_create_employee_trip_tables.php#L51)

```php
$t->id();
$t->foreignId('trip_id')->constrained('employee_trips')->cascadeOnDelete();
$t->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
$t->string('kind', 20);
$t->string('path');
$t->decimal('odometer_km', 12, 2)->nullable();
$t->timestamp('captured_at')->nullable();
$t->string('caption', 255)->nullable();
$t->timestamps();
```


## employee_trip_reviews

create — [2026_12_07_000002_add_trip_catalog_visits_and_reviews.php](../../../database/migrations/trips/2026_12_07_000002_add_trip_catalog_visits_and_reviews.php#L53)

```php
$t->id();
$t->foreignId('trip_id')->constrained('employee_trips')->cascadeOnDelete();
$t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
$t->string('action', 20);
$t->text('note')->nullable();
$t->timestamp('created_at');
```


## employee_trip_visits

create — [2026_12_07_000002_add_trip_catalog_visits_and_reviews.php](../../../database/migrations/trips/2026_12_07_000002_add_trip_catalog_visits_and_reviews.php#L41)

```php
$t->id();
$t->foreignId('trip_id')->constrained('employee_trips')->cascadeOnDelete();
$t->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
$t->string('customer_name', 255);
$t->string('business_name', 255)->nullable();
$t->string('status', 20)->default('planned');
$t->timestamp('visited_at')->nullable();
$t->text('notes')->nullable();
$t->timestamps();
$t->unique(['trip_id', 'party_id']);
```

table — [2026_12_07_000003_preserve_full_customer_names_in_trip_visits.php](../../../database/migrations/trips/2026_12_07_000003_preserve_full_customer_names_in_trip_visits.php#L12)

```php
$t->string('customer_name', 512)->change());
```


## employee_trips

create — [2026_12_07_000001_create_employee_trip_tables.php](../../../database/migrations/trips/2026_12_07_000001_create_employee_trip_tables.php#L11)

```php
$t->id();
$t->foreignId('user_id')->constrained('users')->restrictOnDelete();
$t->uuid('client_id');
$t->unsignedBigInteger('active_user_id')->nullable()->unique();
$t->string('status', 20)->default('active');
$t->string('purpose', 255)->nullable();
$t->timestamp('started_at');
$t->timestamp('ended_at')->nullable();
$t->decimal('start_odometer_km', 12, 2)->nullable();
$t->decimal('end_odometer_km', 12, 2)->nullable();
$t->text('notes')->nullable();
$t->timestamps();
$t->unique(['user_id', 'client_id']);
$t->index(['user_id', 'started_at']);
```

table — [2026_12_07_000002_add_trip_catalog_visits_and_reviews.php](../../../database/migrations/trips/2026_12_07_000002_add_trip_catalog_visits_and_reviews.php#L29)

```php
$t->foreignId('purpose_id')->nullable()->constrained('employee_trip_options')->nullOnDelete();
$t->foreignId('vehicle_type_id')->nullable()->constrained('employee_trip_options')->nullOnDelete();
$t->string('vehicle_type_name', 100)->nullable();
$t->string('vehicle_registration', 30)->nullable();
$t->unsignedInteger('approval_version')->default(0);
$t->string('approval_status', 20)->default('draft')->index();
$t->timestamp('submitted_at')->nullable();
$t->timestamp('reviewed_at')->nullable();
$t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
$t->text('review_note')->nullable();
```


## employment_types

create — [0001_01_01_000000_create_employment_types_table.php](../../../database/migrations/0001_01_01_000000_create_employment_types_table.php#L14)

```php
$table->id();
$table->string('name')->unique();
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->softDeletes();
```


## failed_jobs

create — [0001_01_01_000002b_create_failed_jobs_table.php](../../../database/migrations/0001_01_01_000002b_create_failed_jobs_table.php#L13)

```php
$table->id();
$table->string('uuid')->unique();
$table->text('connection');
$table->text('queue');
$table->longText('payload');
$table->longText('exception');
$table->timestamp('failed_at')->useCurrent();
```


## goods_receipt_items

create — [2026_07_29_170741_create_goods_receipt_items_table.php](../../../database/migrations/2026_07_29_170741_create_goods_receipt_items_table.php#L14)

```php
$table->id();
$table->foreignId('goods_receipt_id')->constrained('goods_receipts')->cascadeOnDelete();
$table->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->onDelete('restrict');
$table->foreignId('product_id')->constrained('products')->onDelete('restrict');
$table->string('batch_number')->nullable();
$table->date('manufacturing_date')->nullable();
$table->date('expiry_date')->nullable();
$table->decimal('received_qty', 10, 2);
$table->decimal('accepted_qty', 10, 2)->default(0);
$table->decimal('rejected_qty', 10, 2)->default(0);
$table->text('notes')->nullable();
$table->timestamps();
```


## goods_receipts

create — [2026_07_29_170730_create_goods_receipts_table.php](../../../database/migrations/2026_07_29_170730_create_goods_receipts_table.php#L14)

```php
$table->id();
$table->string('grn_number')->unique();
$table->foreignId('purchase_order_id')->constrained('purchase_orders')->onDelete('restrict');
$table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('restrict');
$table->date('received_date');
$table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending')->index();
$table->text('notes')->nullable();
$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->softDeletes();
```


## holidays

create — [2026_08_15_184131_create_holidays_table.php](../../../database/migrations/2026_08_15_184131_create_holidays_table.php#L14)

```php
$table->id();
$table->string('name');
$table->date('date');
$table->string('type')->default('National')->index();
$table->timestamps();
```


## hsn_codes

create — [2026_07_07_000005_create_hsn_codes_table.php](../../../database/migrations/2026_07_07_000005_create_hsn_codes_table.php#L11)

```php
$table->id();
$table->string('code')->unique();
$table->string('description')->nullable();
$table->decimal('rate', 8, 2)->default(0);
$table->string('status')->default('active')->index();
$table->timestamps();
$table->softDeletes();
```


## india_post_awb_trackings

create — [2026_09_10_112540_create_india_post_awb_trackings_table.php](../../../database/migrations/2026_09_10_112540_create_india_post_awb_trackings_table.php#L14)

```php
$table->id();
$table->foreignId('range_id')->nullable()->constrained('india_post_barcode_ranges')->nullOnDelete();
$table->string('office_id')->index();
$table->string('barcode')->unique();
$table->unsignedBigInteger('order_id')->nullable()->index();
$table->string('status')->default('used');
$table->timestamps();
```


## india_post_barcode_ranges

create — [2026_09_10_112538_create_india_post_barcode_ranges_table.php](../../../database/migrations/2026_09_10_112538_create_india_post_barcode_ranges_table.php#L14)

```php
$table->id();
$table->string('office_id')->index();
$table->string('prefix', 10);
$table->bigInteger('start_sequence');
$table->bigInteger('end_sequence');
$table->bigInteger('current_sequence');
$table->enum('status', ['active', 'queued', 'exhausted', 'archived'])->default('queued');
$table->timestamps();
$table->softDeletes();
```


## inventory_adjustment_items

create — [2026_07_07_000021_create_inventory_adjustment_items_table.php](../../../database/migrations/2026_07_07_000021_create_inventory_adjustment_items_table.php#L11)

```php
$table->id();
$table->foreignId('adjustment_id')->constrained('inventory_adjustments')->cascadeOnDelete();
$table->foreignId('product_id')->constrained()->cascadeOnDelete();
$table->decimal('current_qty', 15, 4);
$table->decimal('new_qty', 15, 4);
$table->decimal('difference', 15, 4);
$table->timestamps();
```


## inventory_adjustments

create — [2026_07_07_000020_create_inventory_adjustments_table.php](../../../database/migrations/2026_07_07_000020_create_inventory_adjustments_table.php#L11)

```php
$table->id();
$table->string('reference_no')->unique();
$table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
$table->foreignId('adjusted_by')->constrained('users')->cascadeOnDelete();
$table->string('reason')->nullable();
$table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## invoices

create — [2026_07_09_000003_create_invoices_table.php](../../../database/migrations/2026_07_09_000003_create_invoices_table.php#L11)

```php
$table->id();
$table->string('invoice_no')->unique();
$table->foreignId('order_id')->constrained()->cascadeOnDelete();
$table->dateTime('invoice_date');
$table->dateTime('due_date')->nullable();
$table->decimal('total_amount', 15, 2);
$table->decimal('tax_amount', 15, 2);
$table->decimal('net_amount', 15, 2);
$table->enum('status', ['unpaid', 'partially_paid', 'paid', 'cancelled'])->default('unpaid')->index();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
$table->index(['status', 'invoice_date'], 'invoices_target_amount_idx');
```


## irrigation_types

create — [2026_07_26_133646_create_irrigation_types_table.php](../../../database/migrations/2026_07_26_133646_create_irrigation_types_table.php#L14)

```php
$table->id();
$table->string('name')->unique();
$table->boolean('is_active')->default(true);
$table->timestamps();
```


## job_batches

create — [0001_01_01_000002a_create_job_batches_table.php](../../../database/migrations/0001_01_01_000002a_create_job_batches_table.php#L13)

```php
$table->string('id')->primary();
$table->string('name');
$table->integer('total_jobs');
$table->integer('pending_jobs');
$table->integer('failed_jobs');
$table->longText('failed_job_ids');
$table->mediumText('options')->nullable();
$table->integer('cancelled_at')->nullable();
$table->integer('created_at');
$table->integer('finished_at')->nullable();
```


## jobs

create — [0001_01_01_000002_create_jobs_table.php](../../../database/migrations/0001_01_01_000002_create_jobs_table.php#L13)

```php
$table->id();
$table->string('queue')->index();
$table->longText('payload');
$table->unsignedTinyInteger('attempts');
$table->unsignedInteger('reserved_at')->nullable();
$table->unsignedInteger('available_at');
$table->unsignedInteger('created_at');
```


## land_units

create — [2026_07_26_133646_create_land_units_table.php](../../../database/migrations/2026_07_26_133646_create_land_units_table.php#L14)

```php
$table->id();
$table->string('name')->unique();
$table->boolean('is_active')->default(true);
$table->timestamps();
```


## lead_sources

create — [2026_07_26_133645_create_lead_sources_table.php](../../../database/migrations/2026_07_26_133645_create_lead_sources_table.php#L14)

```php
$table->id();
$table->string('name')->unique();
$table->boolean('is_active')->default(true);
$table->timestamps();
```


## leave_balances

create — [2026_08_15_184131_create_leave_balances_table.php](../../../database/migrations/2026_08_15_184131_create_leave_balances_table.php#L14)

```php
$table->id();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->string('leave_type');
$table->decimal('total_leaves', 8, 2)->default(0);
$table->decimal('used_leaves', 8, 2)->default(0);
$table->decimal('balance', 8, 2)->storedAs('total_leaves - used_leaves');
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->unique(['user_id', 'leave_type']);
```


## leaves

create — [2026_08_14_212449_create_leaves_table.php](../../../database/migrations/2026_08_14_212449_create_leaves_table.php#L14)

```php
$table->id();
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
$table->string('leave_type');
$table->date('start_date');
$table->date('end_date');
$table->text('reason')->nullable();
$table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending');
$table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('approved_at')->nullable();
$table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
```


## login_histories

create — [2025_01_01_000003_create_login_histories_table.php](../../../database/migrations/2025_01_01_000003_create_login_histories_table.php#L13)

```php
$table->id();
$table->foreignId('user_id') ->nullable() ->constrained('users') ->nullOnDelete();
$table->string('email_attempted');
$table->string('ip_address', 45);
$table->text('user_agent')->nullable();
$table->enum('device_type', ['web', 'mobile'])->default('web');
$table->enum('status', ['success', 'failed'])->default('failed');
$table->string('failure_reason')->nullable() ->comment('invalid_credentials | account_suspended | account_inactive | throttled');
$table->timestamp('attempted_at')->useCurrent();
$table->index(['email_attempted', 'ip_address']);
$table->index('attempted_at');
$table->index(['user_id', 'status']);
```


## model_has_permissions

create — [2025_01_01_000002b_create_model_has_permissions_table.php](../../../database/migrations/2025_01_01_000002b_create_model_has_permissions_table.php#L20)

```php
$table->unsignedBigInteger($pivotPermission);
$table->string('model_type');
$table->unsignedBigInteger($columnNames['model_morph_key']);
$table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_permissions_model_id_model_type_index');
$table->foreign($pivotPermission) ->references('id') $tableNames['permissions']) ->cascadeOnDelete();
$table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
$table->index($columnNames['team_foreign_key'], 'model_has_permissions_team_foreign_key_index');
$table->unique([$columnNames['team_foreign_key'], $pivotPermission, $columnNames['model_morph_key'], 'model_type'], 'model_has_permissions_permission_model_type_unique');
$table->primary([$pivotPermission, $columnNames['model_morph_key'], 'model_type'], 'model_has_permissions_permission_model_type_primary');
```


## model_has_roles

create — [2025_01_01_000002c_create_model_has_roles_table.php](../../../database/migrations/2025_01_01_000002c_create_model_has_roles_table.php#L20)

```php
$table->unsignedBigInteger($pivotRole);
$table->string('model_type');
$table->unsignedBigInteger($columnNames['model_morph_key']);
$table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_roles_model_id_model_type_index');
$table->foreign($pivotRole) ->references('id') $tableNames['roles']) ->cascadeOnDelete();
$table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
$table->index($columnNames['team_foreign_key'], 'model_has_roles_team_foreign_key_index');
$table->unique([$columnNames['team_foreign_key'], $pivotRole, $columnNames['model_morph_key'], 'model_type'], 'model_has_roles_role_model_type_unique');
$table->primary([$pivotRole, $columnNames['model_morph_key'], 'model_type'], 'model_has_roles_role_model_type_primary');
```


## notifications

create — [2026_07_20_224124_create_notifications_table.php](../../../database/migrations/2026_07_20_224124_create_notifications_table.php#L14)

```php
$table->uuid('id')->primary();
$table->string('type')->index();
$table->morphs('notifiable');
$table->text('data');
$table->timestamp('read_at')->nullable();
$table->timestamps();
```


## offers

create — [2026_07_07_000016a2_create_offers_table.php](../../../database/migrations/2026_07_07_000016a2_create_offers_table.php#L11)

```php
$table->id();
$table->string('name');
$table->enum('type', ['order_discount', 'bogo', 'category_discount', 'free_product']);
$table->enum('discount_type', ['fixed', 'percentage'])->nullable();
$table->decimal('value', 15, 2)->default(0);
$table->decimal('cashback_percent', 5, 2)->nullable();
$table->decimal('cashback_fixed', 15, 2)->nullable();
$table->decimal('min_spend', 15, 2)->default(0);
$table->decimal('max_discount', 15, 2)->nullable();
$table->json('applicable_categories')->nullable();
$table->json('applicable_products')->nullable();
$table->json('excluded_categories')->nullable();
$table->json('excluded_products')->nullable();
$table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
$table->unsignedInteger('buy_qty')->default(1);
$table->unsignedInteger('get_qty')->default(1);
$table->timestamp('starts_at')->nullable();
$table->timestamp('ends_at')->nullable();
$table->integer('priority')->default(0);
$table->boolean('is_active')->default(true);
$table->unsignedInteger('used_count')->default(0);
$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->index(['type', 'is_active', 'priority']);
```


## offices

create — [2026_10_28_160000_add_state_offices.php](../../../database/migrations/2026_10_28_160000_add_state_offices.php#L16)

```php
$table->id();
$table->foreignId('team_id')->constrained('teams')->restrictOnDelete();
$table->string('name', 150);
$table->string('code', 30);
$table->string('address')->nullable();
$table->string('city', 100)->nullable();
$table->string('pincode', 20)->nullable();
$table->text('description')->nullable();
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->unique(['team_id', 'code']);
$table->unique(['team_id', 'name']);
```

table — [2026_10_28_170000_add_office_address_details.php](../../../database/migrations/2026_10_28_170000_add_office_address_details.php#L11)

```php
$table->string('address_line_1')->nullable();
$table->string('address_line_2')->nullable();
$table->unsignedBigInteger('village_id')->nullable();
$table->string('village_name')->nullable();
$table->string('post_office')->nullable();
$table->string('taluka')->nullable();
$table->string('district')->nullable();
$table->string('state')->nullable();
```


## order_complaint_replies

create — [2026_08_26_232856_create_order_complaint_replies_table.php](../../../database/migrations/2026_08_26_232856_create_order_complaint_replies_table.php#L14)

```php
$table->id();
$table->foreignId('order_complaint_id')->constrained('order_complaints')->cascadeOnDelete();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->text('message');
$table->timestamps();
```


## order_complaint_status_logs

create — [2026_08_26_214805_create_order_complaint_status_logs_table.php](../../../database/migrations/2026_08_26_214805_create_order_complaint_status_logs_table.php#L14)

```php
$table->id();
$table->foreignId('order_complaint_id')->constrained()->onDelete('cascade');
$table->string('status');
$table->text('notes')->nullable();
$table->foreignId('changed_by')->nullable()->constrained('users')->onDelete('set null');
$table->timestamps();
```


## order_complaints

create — [2026_08_26_152316_create_order_complaints_table.php](../../../database/migrations/2026_08_26_152316_create_order_complaints_table.php#L14)

```php
$table->id();
$table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
$table->foreignId('customer_id')->nullable()->constrained('parties')->nullOnDelete();
$table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
$table->json('product_ids')->nullable();
$table->string('complaint_number')->unique();
$table->string('category')->index();
$table->string('priority')->default('medium')->index();
$table->string('status')->default('open')->index();
$table->string('subject');
$table->text('description');
$table->text('resolution_notes')->nullable();
$table->timestamp('resolved_at')->nullable();
$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->softDeletes();
$table->index(['customer_id', 'status']);
```


## order_items

create — [2026_07_07_000016ba_create_order_items_table.php](../../../database/migrations/2026_07_07_000016ba_create_order_items_table.php#L11)

```php
$table->id();
$table->foreignId('order_id')->constrained()->cascadeOnDelete();
$table->foreignId('product_id')->constrained()->cascadeOnDelete();
$table->unsignedBigInteger('product_variant_id')->nullable();
$table->string('batch_number')->nullable();
$table->decimal('quantity', 15, 4);
$table->decimal('unit_price', 15, 2);
$table->decimal('tax_rate', 5, 2)->default(0);
$table->decimal('tax_amount', 15, 2)->default(0);
$table->decimal('discount_amount', 15, 2)->default(0);
$table->boolean('is_gift')->nullable();
$table->string('gift_source')->nullable();
$table->decimal('total_amount', 15, 2);
$table->timestamps();
$table->index(['order_id', 'product_id'], 'idx_order_items_lookup');
```

table — [2026_10_29_010000_preserve_gst_inclusive_product_prices.php](../../../database/migrations/2026_10_29_010000_preserve_gst_inclusive_product_prices.php#L14)

```php
$table->decimal('unit_price', 21, 8)->change();
```


## order_return_items

create — [2026_07_16_142453_create_order_return_items_table.php](../../../database/migrations/2026_07_16_142453_create_order_return_items_table.php#L11)

```php
$table->id();
$table->foreignId('order_return_id')->constrained()->cascadeOnDelete();
$table->foreignId('product_id')->constrained()->cascadeOnDelete();
$table->decimal('requested_qty', 15, 4)->default(0);
$table->decimal('received_qty', 15, 4)->default(0);
$table->decimal('restocked_qty', 15, 4)->default(0);
$table->decimal('damaged_qty', 15, 4)->default(0);
$table->string('qc_status')->default('pending');
$table->text('qc_notes')->nullable();
$table->timestamps();
```


## order_returns

create — [2026_07_16_142452_create_order_returns_table.php](../../../database/migrations/2026_07_16_142452_create_order_returns_table.php#L11)

```php
$table->id();
$table->foreignId('order_id')->constrained()->cascadeOnDelete();
$table->string('return_no')->unique();
$table->string('status')->default('pending')->index();
$table->string('financial_status')->default('pending');
$table->string('reason')->nullable();
$table->text('notes')->nullable();
$table->decimal('refund_amount', 15, 2)->default(0);
$table->decimal('credit_note_amount', 15, 2)->default(0);
$table->timestamps();
$table->index('created_at');
```


## order_status_logs

create — [2026_07_07_000016bb_create_order_status_logs_table.php](../../../database/migrations/2026_07_07_000016bb_create_order_status_logs_table.php#L11)

```php
$table->id();
$table->foreignId('order_id')->constrained()->cascadeOnDelete();
$table->string('status')->index();
$table->text('notes')->nullable();
$table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
```


## order_verification_logs

create — [2026_07_15_092902_create_order_verification_logs_table.php](../../../database/migrations/2026_07_15_092902_create_order_verification_logs_table.php#L14)

```php
$table->id();
$table->foreignId('order_id')->constrained()->onDelete('cascade');
$table->string('outcome');
$table->text('remark')->nullable();
$table->dateTime('follow_up_at')->nullable();
$table->foreignId('created_by')->constrained('users')->onDelete('cascade');
$table->timestamps();
```


## orders

create — [2026_07_07_000016b_create_orders_table.php](../../../database/migrations/2026_07_07_000016b_create_orders_table.php#L11)

```php
$table->id();
$table->string('order_no')->unique();
$table->enum('type', ['sale', 'purchase'])->index();
$table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
$table->dateTime('order_date');
$table->decimal('total_amount', 15, 2)->default(0);
$table->decimal('tax_amount', 15, 2)->default(0);
$table->decimal('discount_amount', 15, 2)->default(0);
$table->string('coupon_code')->nullable();
$table->foreignId('applied_offer_id')->nullable()->constrained('offers')->nullOnDelete();
$table->foreignId('selected_offer_id')->nullable()->constrained('offers')->nullOnDelete();
$table->decimal('net_amount', 15, 2)->default(0);
$table->decimal('wallet_amount_used', 15, 2)->default(0);
$table->decimal('cashback_earned', 15, 2)->default(0);
$table->enum('status', ['future_order', 'pending', 'pending_confirmation', 'confirmed', 'processing', 'ready_to_ship', 'dispatched', 'delivered', 'cancelled', 'returned', 'return_requested'])->default('pending')->index();
$table->date('future_order_date')->nullable();
$table->dateTime('scheduled_confirmation_date')->nullable();
$table->integer('confirmation_attempts')->default(0);
$table->dateTime('pending_at')->nullable();
$table->foreignId('pending_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('pending_confirmation_at')->nullable();
$table->unsignedBigInteger('pending_confirmation_by')->nullable();
$table->timestamp('future_order_at')->nullable();
$table->unsignedBigInteger('future_order_by')->nullable();
$table->dateTime('confirmed_at')->nullable();
$table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
$table->dateTime('processing_at')->nullable();
$table->foreignId('processing_by')->nullable()->constrained('users')->nullOnDelete();
$table->dateTime('ready_to_ship_at')->nullable();
$table->foreignId('ready_to_ship_by')->nullable()->constrained('users')->nullOnDelete();
$table->dateTime('dispatched_at')->nullable();
$table->foreignId('dispatched_by')->nullable()->constrained('users')->nullOnDelete();
$table->dateTime('shipped_at')->nullable();
$table->foreignId('shipped_by')->nullable()->constrained('users')->nullOnDelete();
$table->dateTime('delivered_at')->nullable();
$table->foreignId('delivered_by')->nullable()->constrained('users')->nullOnDelete();
$table->dateTime('cancelled_at')->nullable();
$table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
$table->dateTime('returned_at')->nullable();
$table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
$table->dateTime('return_requested_at')->nullable();
$table->foreignId('return_requested_by')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
$table->foreignId('shipping_address_id')->nullable()->constrained('party_addresses')->nullOnDelete();
$table->string('shipping_address_line_1')->nullable();
$table->string('shipping_address_line_2')->nullable();
$table->foreignId('shipping_village_id')->nullable()->constrained('villages')->nullOnDelete();
$table->string('shipping_village_name')->nullable();
$table->string('shipping_post_office')->nullable();
$table->string('shipping_taluka')->nullable();
$table->string('shipping_district')->nullable();
$table->string('shipping_city')->nullable();
$table->string('shipping_state')->nullable();
$table->string('shipping_pincode')->nullable();
$table->foreignId('billing_address_id')->nullable()->constrained('party_addresses')->nullOnDelete();
$table->string('billing_address_line_1')->nullable();
$table->string('billing_address_line_2')->nullable();
$table->foreignId('billing_village_id')->nullable()->constrained('villages')->nullOnDelete();
$table->string('billing_village_name')->nullable();
$table->string('billing_post_office')->nullable();
$table->string('billing_taluka')->nullable();
$table->string('billing_district')->nullable();
$table->string('billing_city')->nullable();
$table->string('billing_state')->nullable();
$table->string('billing_pincode')->nullable();
$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
$table->index(['party_id', 'created_at']);
$table->index('order_date');
$table->index('shipping_state');
$table->index(['warehouse_id', 'status']);
$table->index(['shipping_district', 'shipping_village_name'], 'idx_order_geo');
```

table — [2026_10_24_120000_add_order_target_lookup_index.php](../../../database/migrations/2026_10_24_120000_add_order_target_lookup_index.php#L11)

```php
$table->index(['created_by', 'order_date', 'deleted_at'], 'orders_creator_date_deleted_idx');
```

table — [2026_10_28_160000_add_state_offices.php](../../../database/migrations/2026_10_28_160000_add_state_offices.php#L31)

```php
$table->foreignId('office_id')->nullable()->constrained('offices')->restrictOnDelete();
$table->foreignId('state_team_id')->nullable()->constrained('teams')->restrictOnDelete();
```


## organization_events

create — [2026_10_28_160000_add_state_offices.php](../../../database/migrations/2026_10_28_160000_add_state_offices.php#L35)

```php
$table->id();
$table->unsignedBigInteger('actor_id')->nullable()->index();
$table->string('entity_type', 20);
$table->unsignedBigInteger('entity_id');
$table->string('event', 30);
$table->json('before')->nullable();
$table->json('after')->nullable();
$table->timestamp('created_at');
$table->index(['entity_type', 'entity_id', 'created_at']);
```


## parties

create — [2026_07_07_000016a3_create_parties_table.php](../../../database/migrations/2026_07_07_000016a3_create_parties_table.php#L11)

```php
$table->id();
$table->uuid('uuid')->nullable()->unique();
$table->string('party_code')->nullable()->unique();
$table->string('referral_code')->nullable()->unique();
$table->unsignedBigInteger('referred_by')->nullable();
$table->string('type')->index();
$table->string('firstname')->nullable()->index();
$table->string('middlename')->nullable();
$table->string('lastname')->nullable()->index();
$table->string('avatar')->nullable();
$table->string('email')->nullable()->index();
$table->string('phone')->nullable()->index();
$table->string('alternatemobile')->nullable();
$table->string('relative_name')->nullable()->default(null);
$table->string('relative_phone', 20)->nullable()->default(null);
$table->json('source')->nullable();
$table->string('category')->nullable();
$table->string('company_name')->nullable();
$table->string('gst_no')->nullable()->index();
$table->string('pan_no')->nullable()->index();
$table->string('tax_no')->nullable();
$table->decimal('land_area', 10, 2)->nullable();
$table->string('land_unit')->default('acre');
$table->json('crops')->nullable();
$table->json('irrigation_type')->nullable();
$table->decimal('credit_limit', 15, 2)->default(0);
$table->integer('credit_days')->default(0);
$table->decimal('outstanding_balance', 15, 2)->default(0);
$table->decimal('wallet_balance', 15, 2)->default(0);
$table->date('credit_valid_till')->nullable();
$table->string('aadhaar_last4')->nullable();
$table->boolean('kyc_completed')->default(false);
$table->timestamp('kyc_verified_at')->nullable();
$table->date('first_purchase_at')->nullable();
$table->date('last_purchase_at')->nullable();
$table->unsignedInteger('orders_count')->default(0);
$table->string('status')->default('active')->index();
$table->boolean('is_active')->default(true);
$table->boolean('is_blacklisted')->default(false);
$table->text('internal_notes')->nullable();
$table->json('tags')->nullable();
$table->unsignedBigInteger('account_type_id')->nullable();
$table->foreignId('created_by') ->nullable() ->constrained('users') ->nullOnDelete();
$table->foreignId('updated_by') ->nullable() ->constrained('users') ->nullOnDelete();
$table->timestamps();
$table->softDeletes()->index();
$table->foreign('referred_by')->references('id')->on('parties')->nullOnDelete();
$table->index('created_at');
$table->index(['status', 'created_at']);
$table->index(['type', 'is_active']);
$table->index(['firstname', 'lastname']);
$table->index(['party_code']);
$table->index(['company_name']);
$table->index(['phone', 'is_active']);
$table->index(['email', 'is_active']);
$table->fullText(['firstname', 'lastname', 'company_name', 'email', 'phone'], 'ft_party_search');
```


## party_addresses

create — [2026_07_07_000016a4_create_party_addresses_table.php](../../../database/migrations/2026_07_07_000016a4_create_party_addresses_table.php#L11)

```php
$table->id();
$table->foreignId('party_id')->constrained('parties')->cascadeOnDelete();
$table->string('label')->default('Primary');
$table->string('address_line_1')->nullable();
$table->string('address_line_2')->nullable();
$table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
$table->string('village_name')->nullable();
$table->string('post_office')->nullable();
$table->string('taluka')->nullable();
$table->string('district')->nullable();
$table->string('city')->nullable();
$table->string('state')->nullable();
$table->string('pincode')->nullable()->index();
$table->string('status')->default('active')->index();
$table->boolean('is_default')->default(false);
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## password_reset_tokens

create — [0001_01_01_000000b_create_password_reset_tokens_table.php](../../../database/migrations/0001_01_01_000000b_create_password_reset_tokens_table.php#L13)

```php
$table->string('email')->primary();
$table->string('token');
$table->timestamp('created_at')->nullable();
```


## payments

create — [2026_07_09_000005_create_payments_table.php](../../../database/migrations/2026_07_09_000005_create_payments_table.php#L11)

```php
$table->id();
$table->string('payment_no')->unique();
$table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
$table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
$table->decimal('amount', 15, 2);
$table->string('payment_method')->nullable();
$table->string('transaction_id')->nullable()->index();
$table->dateTime('payment_date');
$table->enum('status', ['pending', 'authorized', 'completed', 'failed', 'refunded'])->default('pending')->index();
$table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('recorded_at')->nullable();
$table->foreignId('reverted_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('reverted_at')->nullable();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
$table->index(['status', 'payment_date'], 'payments_target_collection_idx');
```


## permissions

create — [2025_01_01_000002_create_permissions_table.php](../../../database/migrations/2025_01_01_000002_create_permissions_table.php#L20)

```php
$table->id();
$table->string('name');
$table->string('guard_name');
$table->timestamps();
$table->softDeletes();
$table->unique(['name', 'guard_name']);
```


## personal_access_tokens

create — [2025_01_01_000001_create_personal_access_tokens_table.php](../../../database/migrations/2025_01_01_000001_create_personal_access_tokens_table.php#L13)

```php
$table->id();
$table->morphs('tokenable');
$table->string('name');
$table->string('token', 64)->unique();
$table->text('abilities')->nullable();
$table->timestamp('last_used_at')->nullable();
$table->timestamp('expires_at')->nullable();
$table->timestamps();
```


## product_attribute_mapping

create — [2026_07_07_000010a_create_product_attribute_mapping_table.php](../../../database/migrations/2026_07_07_000010a_create_product_attribute_mapping_table.php#L11)

```php
$table->id();
$table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
$table->foreignId('attribute_value_id')->constrained('product_attribute_values')->cascadeOnDelete();
$table->timestamps();
$table->unique(['product_id', 'attribute_value_id']);
$table->index('product_id');
```


## product_attribute_values

create — [2026_07_07_000008_create_product_attribute_values_table.php](../../../database/migrations/2026_07_07_000008_create_product_attribute_values_table.php#L11)

```php
$table->id();
$table->foreignId('product_attribute_id')->constrained('product_attributes')->cascadeOnDelete();
$table->string('value')->index();
$table->string('color_code')->nullable();
$table->string('status')->default('active')->index();
$table->timestamps();
$table->softDeletes();
$table->unique(['product_attribute_id', 'value']);
```


## product_attributes

create — [2026_07_07_000007_create_product_attributes_table.php](../../../database/migrations/2026_07_07_000007_create_product_attributes_table.php#L11)

```php
$table->id();
$table->string('name')->index();
$table->string('type')->default('text')->index();
$table->boolean('is_filterable')->default(false)->index();
$table->string('status')->default('active')->index();
$table->timestamps();
$table->softDeletes();
```


## products

create — [2026_07_07_000010_create_products_table.php](../../../database/migrations/2026_07_07_000010_create_products_table.php#L11)

```php
$table->id();
$table->string('name')->index();
$table->string('sku')->unique();
$table->string('slug')->unique();
$table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
$table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
$table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
$table->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
$table->foreignId('hsn_code_id')->nullable()->constrained('hsn_codes')->nullOnDelete();
$table->foreignId('uom_id')->nullable()->constrained('units_of_measure')->nullOnDelete();
$table->foreignId('default_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
$table->string('barcode')->nullable()->index();
$table->string('image_path')->nullable();
$table->decimal('weight_g', 8, 2)->nullable();
$table->decimal('length_cm', 8, 2)->nullable();
$table->decimal('width_cm', 8, 2)->nullable();
$table->decimal('height_cm', 8, 2)->nullable();
$table->decimal('purchase_price', 15, 2)->default(0);
$table->decimal('mrp', 15, 2)->default(0);
$table->decimal('selling_price', 15, 2)->default(0);
$table->decimal('default_discount', 5, 2)->default(0);
$table->string('default_discount_type')->default('percent');
$table->integer('min_stock_level')->default(0);
$table->boolean('batch_tracking')->default(false);
$table->boolean('expiry_tracking')->default(false);
$table->boolean('allow_overselling')->default(false);
$table->integer('overselling_qty')->default(0);
$table->boolean('manage_stock')->default(true);
$table->boolean('is_sku_enabled')->default(true);
$table->boolean('is_active')->default(true);
$table->text('application_instructions')->nullable();
$table->string('status')->default('published')->index();
$table->string('grade', 10)->nullable()->index();
$table->text('description')->nullable();
$table->timestamps();
$table->softDeletes();
$table->index(['status', 'created_at']);
$table->index(['category_id', 'status']);
```

table — [2026_10_28_180000_add_storefront_customer_access.php](../../../database/migrations/2026_10_28_180000_add_storefront_customer_access.php#L24)

```php
$table->boolean('storefront_visible')->default(false);
$table->boolean('is_featured')->default(false);
$table->unsignedSmallInteger('min_order_qty')->default(1);
$table->unsignedSmallInteger('max_order_qty')->default(1000);
$table->index(['storefront_visible', 'is_active', 'status', 'id'], 'products_storefront_catalog');
```

table — [2026_10_29_010000_preserve_gst_inclusive_product_prices.php](../../../database/migrations/2026_10_29_010000_preserve_gst_inclusive_product_prices.php#L10)

```php
$table->decimal('selling_price_including_tax', 15, 2)->nullable()->after('selling_price');
```

table — [2026_11_02_160000_add_gallery_image_paths_to_products_table.php](../../../database/migrations/2026_11_02_160000_add_gallery_image_paths_to_products_table.php#L12)

```php
$table->json('gallery_image_paths')->nullable()->after('image_path');
```


## promotion_locks

create — [2026_11_01_000001_harden_promotion_rewards.php](../../../database/migrations/2026_11_01_000001_harden_promotion_rewards.php#L59)

```php
$table->string('name')->primary());
```


## purchase_order_items

create — [2026_07_29_170729_create_purchase_order_items_table.php](../../../database/migrations/2026_07_29_170729_create_purchase_order_items_table.php#L14)

```php
$table->id();
$table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
$table->foreignId('product_id')->constrained('products')->onDelete('restrict');
$table->decimal('quantity', 10, 2);
$table->decimal('received_qty', 10, 2)->default(0);
$table->decimal('unit_price', 15, 2);
$table->decimal('tax_rate', 5, 2)->default(0);
$table->decimal('tax_amount', 15, 2)->default(0);
$table->decimal('discount_amount', 15, 2)->default(0);
$table->decimal('total_price', 15, 2);
$table->decimal('net_amount', 15, 2)->default(0);
$table->timestamps();
```


## purchase_order_payments

create — [2026_09_30_170117_create_purchase_order_payments_table.php](../../../database/migrations/2026_09_30_170117_create_purchase_order_payments_table.php#L14)

```php
$table->id();
$table->foreignId('purchase_order_id')->constrained('purchase_orders')->onDelete('cascade');
$table->string('payment_reference')->nullable()->index();
$table->decimal('amount', 15, 2);
$table->date('payment_date');
$table->string('payment_method');
$table->text('notes')->nullable();
$table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->softDeletes();
```


## purchase_orders

create — [2026_07_29_170728_create_purchase_orders_table.php](../../../database/migrations/2026_07_29_170728_create_purchase_orders_table.php#L14)

```php
$table->id();
$table->string('po_number')->unique();
$table->foreignId('supplier_id')->constrained('suppliers')->onDelete('restrict');
$table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('restrict');
$table->enum('status', ['pending', 'approved', 'rejected', 'partially_received', 'received'])->default('pending')->index();
$table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('approved_at')->nullable();
$table->text('rejection_reason')->nullable();
$table->date('expected_delivery_date')->nullable();
$table->decimal('total_amount', 15, 2)->default(0);
$table->decimal('tax_amount', 15, 2)->default(0);
$table->decimal('discount_amount', 15, 2)->default(0);
$table->decimal('net_amount', 15, 2)->default(0);
$table->decimal('paid_amount', 15, 2)->default(0);
$table->enum('payment_status', ['unpaid', 'advanced', 'partial', 'paid'])->default('unpaid')->index();
$table->text('notes')->nullable();
$table->string('invoice_path')->nullable();
$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
$table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->softDeletes();
```


## referral_program_milestones

create — [2026_07_26_224149_create_referral_program_milestones_table.php](../../../database/migrations/2026_07_26_224149_create_referral_program_milestones_table.php#L14)

```php
$table->id();
$table->foreignId('referral_program_id')->constrained()->cascadeOnDelete();
$table->integer('required_referrals');
$table->string('reward_type');
$table->string('reward_value');
$table->timestamps();
```

table — [2026_11_01_000001_harden_promotion_rewards.php](../../../database/migrations/2026_11_01_000001_harden_promotion_rewards.php#L43)

```php
$table->timestamp('retired_at')->nullable());
```


## referral_programs

create — [2026_07_26_224148_create_referral_programs_table.php](../../../database/migrations/2026_07_26_224148_create_referral_programs_table.php#L14)

```php
$table->id();
$table->string('name');
$table->text('description')->nullable();
$table->date('start_date')->nullable();
$table->date('end_date')->nullable();
$table->boolean('is_active')->default(false);
$table->timestamps();
```


## referral_rewards

The November hardening migration also adds nullable `referral_threshold` unsigned integer, nullable unique `entitlement_key` string(100), and `recovery_due` decimal(10,2) default 0 via a dynamic match expression.

create — [2026_07_26_224151_create_referral_rewards_table.php](../../../database/migrations/2026_07_26_224151_create_referral_rewards_table.php#L14)

```php
$table->id();
$table->unsignedBigInteger('referrer_id')->index();
$table->unsignedBigInteger('referred_id')->index();
$table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
$table->unsignedBigInteger('referral_program_id')->nullable();
$table->unsignedBigInteger('milestone_id')->nullable();
$table->string('reward_type')->default('wallet');
$table->string('reward_value')->nullable();
$table->string('coupon_code')->nullable()->index();
$table->decimal('reward_amount', 10, 2)->default(0);
$table->string('status')->default('completed')->index();
$table->timestamps();
$table->foreign('referrer_id')->references('id')->on('parties')->cascadeOnDelete();
$table->foreign('referred_id')->references('id')->on('parties')->cascadeOnDelete();
$table->foreign('referral_program_id')->references('id')->on('referral_programs')->nullOnDelete();
$table->foreign('milestone_id')->references('id')->on('referral_program_milestones')->nullOnDelete();
```

table — [2026_11_01_000001_harden_promotion_rewards.php](../../../database/migrations/2026_11_01_000001_harden_promotion_rewards.php#L47)

```php
$table->unsignedInteger($column)->nullable(), 'entitlement_key' => $table->string($column, 100)->nullable(), 'recovery_due' => $table->decimal($column, 10, 2)->default(0), };
```

table — [2026_11_01_000001_harden_promotion_rewards.php](../../../database/migrations/2026_11_01_000001_harden_promotion_rewards.php#L56)

```php
$table->unique('entitlement_key'));
```


## refunds

create — [2026_07_16_142454_create_refunds_table.php](../../../database/migrations/2026_07_16_142454_create_refunds_table.php#L11)

```php
$table->id();
$table->string('refund_no')->unique();
$table->foreignId('order_id')->constrained()->cascadeOnDelete();
$table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
$table->foreignId('order_return_id')->nullable()->constrained()->nullOnDelete();
$table->decimal('amount', 15, 2);
$table->string('payment_method')->nullable();
$table->string('transaction_id')->nullable();
$table->string('status')->default('pending')->index();
$table->text('notes')->nullable();
$table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('processed_at')->nullable();
$table->timestamps();
$table->index('created_at');
$table->index(['status', 'amount']);
```

table — [2026_10_27_100000_link_refund_credit_settlements.php](../../../database/migrations/2026_10_27_100000_link_refund_credit_settlements.php#L11)

```php
$table->foreignId('credit_note_id')->nullable()->unique()->constrained('credit_notes')->restrictOnDelete();
```


## reschedule_reasons

create — [2026_07_24_184920_create_reschedule_reasons_table.php](../../../database/migrations/2026_07_24_184920_create_reschedule_reasons_table.php#L15)

```php
$table->id();
$table->string('reason');
$table->boolean('is_active')->default(true);
$table->foreignId('created_by')->nullable()->constrained('users');
$table->foreignId('updated_by')->nullable()->constrained('users');
$table->timestamps();
```


## return_reasons

create — [2026_07_24_184607_create_return_reasons_table.php](../../../database/migrations/2026_07_24_184607_create_return_reasons_table.php#L15)

```php
$table->id();
$table->string('reason');
$table->boolean('is_active')->default(true);
$table->foreignId('created_by')->nullable()->constrained('users');
$table->foreignId('updated_by')->nullable()->constrained('users');
$table->timestamps();
```


## role_has_permissions

create — [2025_01_01_000002d_create_role_has_permissions_table.php](../../../database/migrations/2025_01_01_000002d_create_role_has_permissions_table.php#L20)

```php
$table->unsignedBigInteger($pivotPermission);
$table->unsignedBigInteger($pivotRole);
$table->foreign($pivotPermission) ->references('id') $tableNames['permissions']) ->cascadeOnDelete();
$table->foreign($pivotRole) ->references('id') $tableNames['roles']) ->cascadeOnDelete();
$table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
```


## roles

create — [2025_01_01_000002a_create_roles_table.php](../../../database/migrations/2025_01_01_000002a_create_roles_table.php#L20)

```php
$table->id();
$table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
$table->index($columnNames['team_foreign_key'], 'roles_team_foreign_key_index');
$table->string('name');
$table->string('guard_name');
$table->timestamps();
$table->softDeletes();
$table->unique([$columnNames['team_foreign_key'], 'name', 'guard_name']);
$table->unique(['name', 'guard_name']);
```


## roster_events

create — [2026_10_17_210000_create_employee_rosters_table.php](../../../database/migrations/2026_10_17_210000_create_employee_rosters_table.php#L25)

```php
$table->id();
$table->foreignId('roster_id')->constrained('employee_rosters')->cascadeOnDelete();
$table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
$table->string('action', 30);
$table->json('details');
$table->timestamp('created_at');
```


## security_mail_settings

create — [2026_10_28_120000_create_security_mail_settings.php](../../../database/migrations/2026_10_28_120000_create_security_mail_settings.php#L11)

```php
$table->unsignedTinyInteger('id')->primary();
$table->text('encrypted_payload');
$table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamp('updated_at');
```


## service_provider_users

create — [2026_07_18_000001_create_service_provider_users_table.php](../../../database/migrations/2026_07_18_000001_create_service_provider_users_table.php#L13)

```php
$table->id();
$table->foreignId('service_id')->constrained()->cascadeOnDelete();
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
$table->integer('priority')->default(1);
$table->timestamps();
$table->unique(['service_id', 'user_id']);
```


## services

create — [2026_07_07_000005b_create_services_table.php](../../../database/migrations/2026_07_07_000005b_create_services_table.php#L11)

```php
$table->id();
$table->string('code', 100)->unique();
$table->string('name');
$table->text('description')->nullable();
$table->boolean('is_active')->default(true)->index();
$table->timestamps();
```


## sessions

create — [0001_01_01_000000c_create_sessions_table.php](../../../database/migrations/0001_01_01_000000c_create_sessions_table.php#L13)

```php
$table->string('id')->primary();
$table->foreignId('user_id')->nullable()->index();
$table->string('ip_address', 45)->nullable();
$table->text('user_agent')->nullable();
$table->longText('payload');
$table->integer('last_activity')->index();
```


## shipment_tracking_events

create — [2026_07_09_000006_create_shipment_tracking_events_table.php](../../../database/migrations/2026_07_09_000006_create_shipment_tracking_events_table.php#L11)

```php
$table->id();
$table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
$table->string('event_name');
$table->string('location')->nullable();
$table->text('description')->nullable();
$table->string('reschedule_reason')->nullable();
$table->dateTime('occurred_at');
$table->timestamps();
$table->string('provider')->nullable()->index();
$table->string('provider_event_code')->nullable()->index();
$table->string('provider_office_id')->nullable();
$table->text('provider_remarks')->nullable();
$table->boolean('provider_is_rts')->nullable();
$table->json('provider_payload')->nullable();
```

table — [2026_10_27_120000_add_provider_event_deduplication.php](../../../database/migrations/2026_10_27_120000_add_provider_event_deduplication.php#L11)

```php
$table->string('provider_event_key', 64)->nullable()->unique());
```


## shipments

create — [2026_07_09_000004_create_shipments_table.php](../../../database/migrations/2026_07_09_000004_create_shipments_table.php#L11)

```php
$table->id();
$table->string('shipment_no')->unique();
$table->foreignId('order_id')->constrained()->cascadeOnDelete();
$table->string('carrier_name')->nullable()->index();
$table->foreignId('service_provider_id')->nullable()->constrained('users')->nullOnDelete();
$table->string('tracking_no')->nullable()->index();
$table->enum('status', ['pending', 'in_transit', 'delivered', 'failed', 'returned', 'cancelled'])->default('pending')->index();
$table->dateTime('shipped_at')->nullable();
$table->dateTime('delivered_at')->nullable();
$table->string('delivered_by')->nullable();
$table->integer('delivery_attempts')->default(0);
$table->timestamp('next_followup_date')->nullable();
$table->string('reschedule_reason')->nullable();
$table->decimal('actual_weight_g', 8, 2)->nullable();
$table->decimal('length_cm', 8, 2)->nullable();
$table->decimal('width_cm', 8, 2)->nullable();
$table->decimal('height_cm', 8, 2)->nullable();
$table->string('article_type')->nullable();
$table->decimal('shipping_cost', 10, 2)->nullable();
$table->json('provider_response')->nullable();
$table->json('tax_components')->nullable();
$table->json('booking_data')->nullable();
$table->date('estimated_delivery_date')->nullable();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
$table->json('india_post_tracking_response')->nullable();
```


## stock_batches

create — [2026_07_07_000015_create_stock_batches_table.php](../../../database/migrations/2026_07_07_000015_create_stock_batches_table.php#L11)

```php
$table->id();
$table->foreignId('product_id')->constrained()->cascadeOnDelete();
$table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
$table->string('batch_number')->index();
$table->decimal('quantity', 15, 4)->default(0);
$table->date('manufacturing_date')->nullable();
$table->date('expiry_date')->nullable();
$table->string('status')->default('active')->index();
$table->timestamps();
$table->softDeletes()->index();
$table->index(['product_id', 'batch_number']);
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## stock_movements

create — [2026_07_07_000016_create_stock_movements_table.php](../../../database/migrations/2026_07_07_000016_create_stock_movements_table.php#L11)

```php
$table->id();
$table->foreignId('product_id')->constrained()->cascadeOnDelete();
$table->string('batch_number')->nullable();
$table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
$table->string('reference_type')->nullable();
$table->unsignedBigInteger('reference_id')->nullable();
$table->decimal('quantity', 15, 4);
$table->enum('type', ['in', 'out', 'adjustment', 'adjustment_in', 'adjustment_out', 'transfer', 'transfer_in', 'transfer_out', 'reserve', 'release', 'damage', 'damage_in', 'damage_out'])->index();
$table->string('status')->default('active')->index();
$table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
$table->timestamps();
$table->softDeletes()->index();
$table->index(['product_id', 'warehouse_id']);
$table->index(['reference_type', 'reference_id']);
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## stock_reservations

create — [2026_07_07_000017_create_stock_reservations_table.php](../../../database/migrations/2026_07_07_000017_create_stock_reservations_table.php#L11)

```php
$table->id();
$table->foreignId('product_id')->constrained()->cascadeOnDelete();
$table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
$table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
$table->string('batch_number')->nullable();
$table->decimal('quantity', 15, 4);
$table->dateTime('expires_at')->nullable();
$table->enum('status', ['active', 'used', 'expired', 'cancelled'])->default('active')->index();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
$table->index(['product_id', 'warehouse_id', 'status'], 'stock_res_search_idx');
```


## stock_transfer_items

create — [2026_07_07_000019_create_stock_transfer_items_table.php](../../../database/migrations/2026_07_07_000019_create_stock_transfer_items_table.php#L11)

```php
$table->id();
$table->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete();
$table->foreignId('product_id')->constrained()->cascadeOnDelete();
$table->string('batch_number')->nullable();
$table->decimal('quantity', 15, 4);
$table->timestamps();
```


## stock_transfers

create — [2026_07_07_000018_create_stock_transfers_table.php](../../../database/migrations/2026_07_07_000018_create_stock_transfers_table.php#L11)

```php
$table->id();
$table->string('transfer_no')->unique();
$table->foreignId('from_warehouse_id')->constrained('warehouses')->cascadeOnDelete();
$table->foreignId('to_warehouse_id')->constrained('warehouses')->cascadeOnDelete();
$table->enum('status', ['draft', 'sent', 'received', 'cancelled'])->default('draft')->index();
$table->dateTime('sent_at')->nullable();
$table->dateTime('received_at')->nullable();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## stocks

create — [2026_07_07_000014_create_stocks_table.php](../../../database/migrations/2026_07_07_000014_create_stocks_table.php#L11)

```php
$table->id();
$table->foreignId('product_id')->constrained()->cascadeOnDelete();
$table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
$table->decimal('quantity', 15, 4)->default(0);
$table->decimal('reserved_qty', 15, 4)->default(0);
$table->decimal('dispatched_qty', 15, 4)->default(0);
$table->decimal('committed_qty', 15, 4)->default(0);
$table->decimal('in_transit_qty', 15, 4)->default(0);
$table->decimal('damaged_qty', 15, 4)->default(0);
$table->boolean('allow_overselling')->nullable();
$table->integer('overselling_qty')->nullable();
$table->string('status')->default('active')->index();
$table->boolean('is_sku_enabled')->nullable();
$table->timestamps();
$table->softDeletes()->index();
$table->unique(['product_id', 'warehouse_id'], 'stocks_product_warehouse_unique');
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## storefront_checkouts

create — [2026_10_28_180000_add_storefront_customer_access.php](../../../database/migrations/2026_10_28_180000_add_storefront_customer_access.php#L32)

```php
$table->id();
$table->uuid('request_key')->unique();
$table->foreignId('customer_account_id')->constrained('customer_accounts')->restrictOnDelete();
$table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
$table->string('contact_name', 150);
$table->string('contact_phone', 20);
$table->timestamps();
```


## suppliers

create — [2026_07_07_000009_create_suppliers_table.php](../../../database/migrations/2026_07_07_000009_create_suppliers_table.php#L11)

```php
$table->id();
$table->uuid('uuid')->nullable()->unique();
$table->string('party_code')->nullable()->unique();
$table->string('firstname')->nullable()->index();
$table->string('lastname')->nullable()->index();
$table->string('email')->nullable()->index();
$table->string('phone')->nullable()->index();
$table->string('company_name')->nullable();
$table->string('gst_no')->nullable()->index();
$table->string('pan_no')->nullable()->index();
$table->decimal('credit_limit', 15, 2)->default(0);
$table->integer('credit_days')->default(0);
$table->string('status')->default('active')->index();
$table->boolean('is_active')->default(true);
$table->text('internal_notes')->nullable();
$table->string('address_line_1')->nullable();
$table->string('address_line_2')->nullable();
$table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
$table->string('village_name')->nullable();
$table->string('post_office')->nullable();
$table->string('taluka')->nullable();
$table->string('district')->nullable();
$table->string('city')->nullable();
$table->string('state')->nullable();
$table->string('pincode')->nullable();
$table->timestamps();
$table->softDeletes()->index();
```


## system_files

create — [2026_08_27_151038_create_system_files_table.php](../../../database/migrations/2026_08_27_151038_create_system_files_table.php#L14)

```php
$table->id();
$table->string('original_name');
$table->string('filename')->unique();
$table->string('mime_type')->nullable();
$table->unsignedBigInteger('size')->default(0);
$table->string('path');
$table->timestamps();
```


## system_settings

create — [2026_08_27_143304_create_system_settings_table.php](../../../database/migrations/2026_08_27_143304_create_system_settings_table.php#L14)

```php
$table->id();
$table->string('key')->unique();
$table->text('value')->nullable();
$table->timestamps();
```


## target_achievements

create — [2026_09_09_182622_create_target_achievements_table.php](../../../database/migrations/2026_09_09_182622_create_target_achievements_table.php#L14)

```php
$table->id();
$table->foreignId('target_id')->constrained()->cascadeOnDelete();
$table->decimal('achieved_value', 15, 2);
$table->date('achievement_date');
$table->text('notes')->nullable();
$table->timestamps();
```


## targets

create — [2026_09_09_182621_create_targets_table.php](../../../database/migrations/2026_09_09_182621_create_targets_table.php#L14)

```php
$table->id();
$table->morphs('targetable');
$table->string('metric_type')->index();
$table->string('period_type')->index();
$table->date('start_date');
$table->date('end_date');
$table->decimal('target_amount', 15, 2);
$table->decimal('achieved_amount', 15, 2)->default(0);
$table->string('status')->default('active')->index();
$table->timestamps();
$table->softDeletes();
$table->unique(['targetable_type', 'targetable_id', 'metric_type', 'period_type', 'start_date'], 'targets_unique_composite');
$table->index( ['targetable_type', 'targetable_id', 'period_type', 'start_date'], 'targets_assignee_period_start_idx' );
```


## tax_rates

create — [2026_07_07_000004_create_tax_rates_table.php](../../../database/migrations/2026_07_07_000004_create_tax_rates_table.php#L11)

```php
$table->id();
$table->string('name')->index();
$table->decimal('rate', 5, 2)->default(0);
$table->string('status')->default('active')->index();
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## teams

create — [2026_09_03_160313_create_teams_table.php](../../../database/migrations/2026_09_03_160313_create_teams_table.php#L15)

```php
$table->id();
$table->string('name')->unique();
$table->string('code')->nullable();
$table->string('state_name')->nullable();
$table->text('description')->nullable();
$table->boolean('is_active')->default(true);
$table->timestamps();
```

table — [2026_10_28_160000_add_state_offices.php](../../../database/migrations/2026_10_28_160000_add_state_offices.php#L15)

```php
$table->unique('code', 'teams_code_unique'));
```


## two_factor_email_codes

create — [2026_10_28_110000_add_email_two_factor_authentication.php](../../../database/migrations/2026_10_28_110000_add_email_two_factor_authentication.php#L17)

```php
$table->string('id', 64)->primary();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->string('purpose', 20);
$table->string('email_address');
$table->string('code_hash', 64);
$table->unsignedTinyInteger('attempts')->default(0);
$table->timestamp('expires_at')->index();
$table->timestamp('sent_at');
$table->index(['user_id', 'purpose']);
```


## two_factor_login_challenges

create — [2026_10_28_100000_create_two_factor_security_tables.php](../../../database/migrations/2026_10_28_100000_create_two_factor_security_tables.php#L21)

```php
$table->string('id', 64)->primary();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->string('credential_fingerprint', 64);
$table->string('version', 64);
$table->string('channel', 10);
$table->boolean('remember')->default(false);
$table->unsignedTinyInteger('attempts')->default(0);
$table->timestamp('expires_at')->index();
```

table — [2026_10_28_130000_add_user_two_factor_requirement.php](../../../database/migrations/2026_10_28_130000_add_user_two_factor_requirement.php#L11)

```php
$table->string('purpose', 20)->default('login'));
```


## two_factor_security_events

create — [2026_10_28_100000_create_two_factor_security_tables.php](../../../database/migrations/2026_10_28_100000_create_two_factor_security_tables.php#L31)

```php
$table->id();
$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
$table->string('event', 64);
$table->string('ip_address', 45)->nullable();
$table->timestamp('created_at');
$table->index(['user_id', 'created_at']);
```


## units_of_measure

create — [2026_07_07_000003_create_units_of_measure_table.php](../../../database/migrations/2026_07_07_000003_create_units_of_measure_table.php#L11)

```php
$table->id();
$table->string('name')->index();
$table->string('short_name')->nullable();
$table->string('slug')->unique();
$table->string('code')->nullable()->unique();
$table->boolean('is_base_unit')->default(false);
$table->string('status')->default('active')->index();
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
```


## user_read_activities

create — [2026_07_20_225002_create_user_read_activities_table.php](../../../database/migrations/2026_07_20_225002_create_user_read_activities_table.php#L11)

```php
$table->id();
$table->foreignId('user_id')->constrained()->cascadeOnDelete();
$table->foreignId('activity_id')->constrained('activity_log')->cascadeOnDelete();
$table->timestamps();
$table->unique(['user_id', 'activity_id']);
```


## user_two_factor_settings

create — [2026_10_28_100000_create_two_factor_security_tables.php](../../../database/migrations/2026_10_28_100000_create_two_factor_security_tables.php#L11)

```php
$table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
$table->text('secret')->nullable();
$table->text('pending_secret')->nullable();
$table->timestamp('pending_expires_at')->nullable();
$table->timestamp('confirmed_at')->nullable();
$table->text('recovery_hashes')->nullable();
$table->bigInteger('last_used_step')->default(-1);
$table->string('version', 64);
```

table — [2026_10_28_110000_add_email_two_factor_authentication.php](../../../database/migrations/2026_10_28_110000_add_email_two_factor_authentication.php#L11)

```php
$table->string('method', 20)->default('authenticator');
$table->string('email_address')->nullable();
$table->string('pending_method', 20)->nullable();
$table->string('pending_email')->nullable();
```


## user_warehouse

create — [2026_07_28_141155_create_user_warehouse_table.php](../../../database/migrations/2026_07_28_141155_create_user_warehouse_table.php#L14)

```php
$table->id();
$table->timestamps();
```


## users

create — [0001_01_01_000000a_create_users_table.php](../../../database/migrations/0001_01_01_000000a_create_users_table.php#L13)

```php
$table->id();
$table->string('name');
$table->string('first_name')->nullable();
$table->string('middle_name')->nullable();
$table->string('last_name')->nullable();
$table->string('email')->unique();
$table->string('employee_id')->nullable()->unique();
$table->string('photo')->nullable();
$table->date('joining_date')->nullable();
$table->string('phone', 30)->nullable();
$table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
$table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
$table->enum('employment_type', ['Full-time', 'Part-time', 'Contract', 'Intern'])->default('Full-time');
$table->date('date_of_birth')->nullable();
$table->enum('gender', ['Male', 'Female', 'Other', 'Prefer not to say'])->nullable();
$table->string('blood_group', 10)->nullable();
$table->string('designation')->nullable();
$table->foreignId('designation_id')->nullable()->constrained('designations')->nullOnDelete();
$table->foreignId('employment_type_id')->nullable()->constrained('employment_types')->nullOnDelete();
$table->string('address_line_1')->nullable();
$table->string('address_line_2')->nullable();
$table->unsignedBigInteger('village_id')->nullable();
$table->string('village_name')->nullable();
$table->string('post_office')->nullable();
$table->string('taluka')->nullable();
$table->string('district')->nullable();
$table->string('city')->nullable();
$table->string('state')->nullable();
$table->string('pincode', 20)->nullable();
$table->string('emergency_contact_name')->nullable();
$table->string('emergency_contact_phone')->nullable();
$table->timestamp('email_verified_at')->nullable();
$table->string('password');
$table->boolean('is_active')->default(true);
$table->timestamp('password_changed_at')->nullable();
$table->timestamp('suspended_until')->nullable();
$table->rememberToken();
$table->timestamps();
$table->softDeletes();
```

table — [2026_07_07_000005a_create_villages_table.php](../../../database/migrations/2026_07_07_000005a_create_villages_table.php#L34)

```php
$table->foreign('village_id')->references('id')->on('villages')->nullOnDelete();
```

table — [2026_10_28_130000_add_user_two_factor_requirement.php](../../../database/migrations/2026_10_28_130000_add_user_two_factor_requirement.php#L10)

```php
$table->boolean('two_factor_required')->default(false));
```

table — [2026_10_28_160000_add_state_offices.php](../../../database/migrations/2026_10_28_160000_add_state_offices.php#L30)

```php
$table->foreignId('office_id')->nullable()->constrained('offices')->restrictOnDelete());
```


## village_service_mappings

create — [2026_07_07_000005c_create_village_service_mappings_table.php](../../../database/migrations/2026_07_07_000005c_create_village_service_mappings_table.php#L11)

```php
$table->id();
$table->foreignId('village_id')->constrained()->cascadeOnDelete();
$table->foreignId('service_id')->constrained()->cascadeOnDelete();
$table->boolean('is_available')->default(true)->index();
$table->date('serviceable_from_date')->nullable();
$table->date('serviceable_to_date')->nullable();
$table->string('remarks', 500)->nullable();
$table->integer('priority')->unsigned()->nullable();
$table->timestamps();
$table->unique(['village_id', 'service_id'], 'unique_village_service');
$table->index(['service_id', 'is_available'], 'idx_service_availability');
$table->index(['village_id', 'is_available'], 'idx_village_availability');
$table->index(['service_id', 'village_id'], 'idx_service_village_lookup');
$table->index(['service_id', 'priority'], 'idx_service_priority');
```


## villages

create — [2026_07_07_000005a_create_villages_table.php](../../../database/migrations/2026_07_07_000005a_create_villages_table.php#L11)

```php
$table->id();
$table->string('village_name');
$table->string('normalized_name')->index();
$table->string('pincode', 10)->index();
$table->string('post_so_name')->nullable();
$table->string('taluka_name')->nullable();
$table->string('district_name')->nullable()->index();
$table->string('state_name')->nullable();
$table->string('office_id')->nullable();
$table->string('office_type_code')->nullable();
$table->boolean('delivery_office_flag')->default(false);
$table->boolean('is_rolled_out')->default(false);
$table->timestamps();
$table->softDeletes();
$table->index(['pincode', 'normalized_name'], 'idx_pincode_village');
$table->index(['district_name', 'state_name'], 'idx_district_state');
$table->charset = 'utf8mb4';
$table->collation = 'utf8mb4_unicode_ci';
```


## wallet_transactions

create — [2026_08_17_121206_create_wallet_transactions_table.php](../../../database/migrations/2026_08_17_121206_create_wallet_transactions_table.php#L14)

```php
$table->id();
$table->foreignId('party_id')->constrained('parties')->cascadeOnDelete();
$table->decimal('amount', 15, 2);
$table->enum('type', ['credit', 'debit']);
$table->string('reference_type')->nullable();
$table->unsignedBigInteger('reference_id')->nullable();
$table->string('description')->nullable();
$table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
$table->decimal('balance_before', 15, 2)->default(0);
$table->decimal('balance_after', 15, 2)->default(0);
$table->timestamps();
$table->index(['reference_type', 'reference_id'], 'idx_wallet_reference');
$table->index('type', 'idx_wallet_type');
```


## warehouses

create — [2026_07_07_000006_create_warehouses_table.php](../../../database/migrations/2026_07_07_000006_create_warehouses_table.php#L11)

```php
$table->id();
$table->string('name');
$table->string('company_name')->nullable();
$table->string('gstin')->nullable();
$table->string('phone')->nullable();
$table->string('email')->nullable();
$table->string('reference_no')->nullable();
$table->string('seed_lic_no')->nullable();
$table->string('pesti_lic_no')->nullable();
$table->string('ebiller_id')->nullable();
$table->string('code')->nullable()->unique();
$table->string('address')->nullable();
$table->string('address_line_1')->nullable();
$table->string('address_line_2')->nullable();
$table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
$table->string('village_name')->nullable();
$table->string('post_office')->nullable();
$table->string('taluka')->nullable();
$table->string('city')->nullable();
$table->string('state')->nullable();
$table->string('pincode')->nullable();
$table->string('status')->default('active')->index();
$table->boolean('is_default')->default(false);
$table->boolean('is_active')->default(true);
$table->timestamps();
$table->softDeletes()->index();
$table->index('created_at');
$table->index(['status', 'created_at']);
```

## Migration coverage ledger

All files are included, including permission-only changes. A SHA-256 fingerprint makes the reviewed source snapshot identifiable. Rollback behavior remains in the linked source; this document does not recommend executing it.

| Migration | Lines | SHA-256 |
|---|---:|---|
| [0001_01_01_000000_create_departments_table.php](../../../database/migrations/0001_01_01_000000_create_departments_table.php) | 35 | `66779936a76c43aab6d0688519f3739796c0af00f4ef17265c2af66e4bf46050` |
| [0001_01_01_000000_create_designations_table.php](../../../database/migrations/0001_01_01_000000_create_designations_table.php) | 30 | `02dc5d8ec6ac784c45ae2767d4c6d0f3a82c75b418af56c308c21fe9231ff811` |
| [0001_01_01_000000_create_employment_types_table.php](../../../database/migrations/0001_01_01_000000_create_employment_types_table.php) | 30 | `3b898303d2983f0732ed055a4d1db0b82132c44d4b159ded2f8509dfccf1a282` |
| [0001_01_01_000000a_create_users_table.php](../../../database/migrations/0001_01_01_000000a_create_users_table.php) | 72 | `17e2f5e730e34e10c151d1b2274f3028176dab6346286773fc731d669e8e9174` |
| [0001_01_01_000000b_create_password_reset_tokens_table.php](../../../database/migrations/0001_01_01_000000b_create_password_reset_tokens_table.php) | 24 | `5626fbbf4786695f0f39a1d9782dfaa6cc929961252624e5164be3116102e421` |
| [0001_01_01_000000c_create_sessions_table.php](../../../database/migrations/0001_01_01_000000c_create_sessions_table.php) | 27 | `527f8282518417a32a706b8f0df001fede796625e8b319cd9ca14532f35fa4b5` |
| [0001_01_01_000001_create_cache_table.php](../../../database/migrations/0001_01_01_000001_create_cache_table.php) | 24 | `7a869384ac171149b2dd93d6fdfe3546bfa636e2d21c93995fbcbda19da2a871` |
| [0001_01_01_000001a_create_cache_locks_table.php](../../../database/migrations/0001_01_01_000001a_create_cache_locks_table.php) | 24 | `9a939cff8a38a78de40397048574d15a3a44efa52c376cebdd6c0c158199013e` |
| [0001_01_01_000002_create_jobs_table.php](../../../database/migrations/0001_01_01_000002_create_jobs_table.php) | 28 | `c90b41f134032f94bf1863783020660ab7755725127c31dfd2d2b74559e0a7d7` |
| [0001_01_01_000002a_create_job_batches_table.php](../../../database/migrations/0001_01_01_000002a_create_job_batches_table.php) | 31 | `aefa00945a7112e714f5dfb1d77e390919d3352afdbdb0f1d71ed0a929621a58` |
| [0001_01_01_000002b_create_failed_jobs_table.php](../../../database/migrations/0001_01_01_000002b_create_failed_jobs_table.php) | 28 | `4f4e4692e4ef2beb75a8420869f1a63185c967e5c8f8f790429465c6ea9fd155` |
| [2025_01_01_000001_create_personal_access_tokens_table.php](../../../database/migrations/2025_01_01_000001_create_personal_access_tokens_table.php) | 29 | `2227a68e399b09233d75a4d539930442bc9b5aefca5c4dd50b4c6d92220ffe7c` |
| [2025_01_01_000002_create_permissions_table.php](../../../database/migrations/2025_01_01_000002_create_permissions_table.php) | 38 | `7c3fb4f70ee36097889af07ed53e89b0523f2cfd6cf1686bfa00ffca201c66f5` |
| [2025_01_01_000002a_create_roles_table.php](../../../database/migrations/2025_01_01_000002a_create_roles_table.php) | 45 | `1ac149dca33866125606b560c3e93a429050e09497a84c7e93f6837ee721507a` |
| [2025_01_01_000002b_create_model_has_permissions_table.php](../../../database/migrations/2025_01_01_000002b_create_model_has_permissions_table.php) | 51 | `523d92049fcfe528978a2fd3f81a7f30a45a77e24371602963b3c0fb62f9623e` |
| [2025_01_01_000002c_create_model_has_roles_table.php](../../../database/migrations/2025_01_01_000002c_create_model_has_roles_table.php) | 51 | `6ecb15381bda29c679095b6f0a887923eb2d2d6f44e67da2759434d84fb525a4` |
| [2025_01_01_000002d_create_role_has_permissions_table.php](../../../database/migrations/2025_01_01_000002d_create_role_has_permissions_table.php) | 49 | `22172915f27b211186b8cf216eac2ed155df564a8debcdf8153bddbc0d66328e` |
| [2025_01_01_000003_create_login_histories_table.php](../../../database/migrations/2025_01_01_000003_create_login_histories_table.php) | 38 | `ffa60cde9bddca85b748a4c77834deab98c3617270931f6d9972c09358921b29` |
| [2026_06_01_000100_create_chat_conversations_table.php](../../../database/migrations/2026_06_01_000100_create_chat_conversations_table.php) | 34 | `3c77b8507870aaf9184b1f4acdb4bc6e30425e86601aba24b69fed14e53e8cb2` |
| [2026_06_01_000100a_create_chat_members_table.php](../../../database/migrations/2026_06_01_000100a_create_chat_members_table.php) | 36 | `62308495a78bdce89acf5497ec86ced0d8a5c975a603777b4fefaf8bc86d681c` |
| [2026_06_01_000100b_create_chat_messages_table.php](../../../database/migrations/2026_06_01_000100b_create_chat_messages_table.php) | 40 | `0d406717a74cb65d35adbef471ca67539a19caa54e92c2cbcbad09e0510375ea` |
| [2026_06_01_000100c_create_chat_message_reads_table.php](../../../database/migrations/2026_06_01_000100c_create_chat_message_reads_table.php) | 27 | `d9b3af3d18655cab20bb5a1bfb2e3b3ab425b0e583611ab393434f9a503d2cbb` |
| [2026_06_01_000100d_create_chat_message_deliveries_table.php](../../../database/migrations/2026_06_01_000100d_create_chat_message_deliveries_table.php) | 26 | `801961e803fea8fd3b080abdd9c1d24475f54379c9aa984cd2c8c3499f8e7b4f` |
| [2026_06_01_000100e_create_chat_presence_table.php](../../../database/migrations/2026_06_01_000100e_create_chat_presence_table.php) | 27 | `a2a84f04dc6ba154069a16ad6fecc101159e04007dc0beaf2e41c02f36ff72b2` |
| [2026_06_01_000100f_create_chat_notifications_table.php](../../../database/migrations/2026_06_01_000100f_create_chat_notifications_table.php) | 29 | `f606a9977c5407c0fe2b753c33d30eefa5c23fd443570c3c9739bfa41ca1b516` |
| [2026_06_01_000100g_create_chat_audit_logs_table.php](../../../database/migrations/2026_06_01_000100g_create_chat_audit_logs_table.php) | 32 | `582653f3bd816af9456e6d57ff7dd45de0f3c38c132c16dbb79ba33dac863776` |
| [2026_07_07_000001_create_categories_table.php](../../../database/migrations/2026_07_07_000001_create_categories_table.php) | 34 | `d2e5b29f0dc86eba2bd6ac5c474cb4bfb77b5b401c165d93825c260b549758d5` |
| [2026_07_07_000002_create_brands_table.php](../../../database/migrations/2026_07_07_000002_create_brands_table.php) | 32 | `c564109294b69629b9d5d68af5eb004d7c92f798eba1d2ca98f475826e3f2ce0` |
| [2026_07_07_000003_create_units_of_measure_table.php](../../../database/migrations/2026_07_07_000003_create_units_of_measure_table.php) | 32 | `0d65b3c5b4cb86f9bc0d0a296343eb8feebe75023e78060d18dfb07a02ce027d` |
| [2026_07_07_000004_create_tax_rates_table.php](../../../database/migrations/2026_07_07_000004_create_tax_rates_table.php) | 30 | `b93340a98da5993349c4c700710822f4dbb689bbc8050eb5f134eafdfe5be7dd` |
| [2026_07_07_000005_create_hsn_codes_table.php](../../../database/migrations/2026_07_07_000005_create_hsn_codes_table.php) | 26 | `10f7ad746fda5329df7e861a8e04cfa1c17f4f5645e2ad38ddbc1434216a1cf0` |
| [2026_07_07_000005a_create_villages_table.php](../../../database/migrations/2026_07_07_000005a_create_villages_table.php) | 47 | `73801da50c9f45f8f74e0e7d1fbc81c32efa2ed5869fc72bfab0785487d8d561` |
| [2026_07_07_000005b_create_services_table.php](../../../database/migrations/2026_07_07_000005b_create_services_table.php) | 25 | `fa666291b84a6259d4c190aa1dd7671963dbdc212d9e2996dff08e92f3ef5796` |
| [2026_07_07_000005c_create_village_service_mappings_table.php](../../../database/migrations/2026_07_07_000005c_create_village_service_mappings_table.php) | 34 | `216b10ab3bcab218753e1b4f61d09425f1f8d52b9777c79c7eded4d6865cc413` |
| [2026_07_07_000006_create_warehouses_table.php](../../../database/migrations/2026_07_07_000006_create_warehouses_table.php) | 49 | `315ceeaf853cba1473559b147b7a4031cff783cb6e754d8b1ba5f6fe6756a0a7` |
| [2026_07_07_000007_create_product_attributes_table.php](../../../database/migrations/2026_07_07_000007_create_product_attributes_table.php) | 26 | `92668e5b035c52db4e95e9e1b1c9a85b576ec5bc1f8a7390a520ba8c890741f3` |
| [2026_07_07_000008_create_product_attribute_values_table.php](../../../database/migrations/2026_07_07_000008_create_product_attribute_values_table.php) | 28 | `e8d0f18aa3726d8a311b6f2d5d682371d80cd4bbe60daf2a6fcc6509756b6228` |
| [2026_07_07_000009_create_suppliers_table.php](../../../database/migrations/2026_07_07_000009_create_suppliers_table.php) | 59 | `1c3a173cb858c8b3bdde1a02d0eb9dac7ccdbf906e85bf4969dd5fde5052fc2a` |
| [2026_07_07_000010_create_products_table.php](../../../database/migrations/2026_07_07_000010_create_products_table.php) | 58 | `14529de80bcf85b95b217bb024b4877ae69f7d3211b42bc036c1e32892cd0de6` |
| [2026_07_07_000010a_create_product_attribute_mapping_table.php](../../../database/migrations/2026_07_07_000010a_create_product_attribute_mapping_table.php) | 26 | `8cb43749b4c8354e7fbdc2e43b842e6bdf63df7281800ce8c5cb1fc6429d7efb` |
| [2026_07_07_000014_create_stocks_table.php](../../../database/migrations/2026_07_07_000014_create_stocks_table.php) | 41 | `2ce9d8c03cc7fae572c02a7b7b1cce019e1b4696dd90f6c955c388a06798d684` |
| [2026_07_07_000015_create_stock_batches_table.php](../../../database/migrations/2026_07_07_000015_create_stock_batches_table.php) | 34 | `128054a16cae390859e0c859eb5f4403e48cd263490c8c9f9d07918b7cffd85a` |
| [2026_07_07_000016_create_stock_movements_table.php](../../../database/migrations/2026_07_07_000016_create_stock_movements_table.php) | 37 | `f1b5d0020be51265f4d0bd6dfabb9f762845d8d3272e133d276532960792cfa3` |
| [2026_07_07_000016a1_create_coupons_table.php](../../../database/migrations/2026_07_07_000016a1_create_coupons_table.php) | 50 | `573b3906b44744b85de0756302231a7c41fded65d42a3c9d093a84db3dc5500a` |
| [2026_07_07_000016a2_create_offers_table.php](../../../database/migrations/2026_07_07_000016a2_create_offers_table.php) | 48 | `a8472558f519f79d26dd24e280d2b6b83da166c651692417cdd0219c8ac301e6` |
| [2026_07_07_000016a3_create_parties_table.php](../../../database/migrations/2026_07_07_000016a3_create_parties_table.php) | 110 | `b3e5c60cef1bdd04d7a06ee547b312a0f0027be5e7e2c95c67d6e94c88a670b5` |
| [2026_07_07_000016a4_create_party_addresses_table.php](../../../database/migrations/2026_07_07_000016a4_create_party_addresses_table.php) | 40 | `eff954b7c923f56e79162091873205694928316769d548f8f4b13107b93f99ca` |
| [2026_07_07_000016b_create_orders_table.php](../../../database/migrations/2026_07_07_000016b_create_orders_table.php) | 103 | `dd2d3a8098eac73c2d7d18c81f9551fc1e1f08981dae8ad285b870a79db9681b` |
| [2026_07_07_000016ba_create_order_items_table.php](../../../database/migrations/2026_07_07_000016ba_create_order_items_table.php) | 35 | `afa32588ed13cd85498f7cad033dab7bbbf040f8736b7aa8029dd79018c1dabb` |
| [2026_07_07_000016bb_create_order_status_logs_table.php](../../../database/migrations/2026_07_07_000016bb_create_order_status_logs_table.php) | 25 | `7f5923012c940b239e64a08214664b55a44bd3b4fdee75f1ea9d4e10e893d982` |
| [2026_07_07_000017_create_stock_reservations_table.php](../../../database/migrations/2026_07_07_000017_create_stock_reservations_table.php) | 35 | `0c417325f5caa1fce129b0d43e171e1a0cc1b96231d4ffde0d0ceda6f16b66f0` |
| [2026_07_07_000018_create_stock_transfers_table.php](../../../database/migrations/2026_07_07_000018_create_stock_transfers_table.php) | 32 | `323089f06a21f781d5604459cad08d172142e122e447932ea7e78e9c9f0a414b` |
| [2026_07_07_000019_create_stock_transfer_items_table.php](../../../database/migrations/2026_07_07_000019_create_stock_transfer_items_table.php) | 25 | `1c6b3fcf1744f2977aa06d96da58eb01f1216df60d1124705d2eace7ea9f2abe` |
| [2026_07_07_000020_create_inventory_adjustments_table.php](../../../database/migrations/2026_07_07_000020_create_inventory_adjustments_table.php) | 31 | `7bc2db2b8fda72ab23d425b4c8f180009e110ed4c0748b8d37b7672d0731cb32` |
| [2026_07_07_000021_create_inventory_adjustment_items_table.php](../../../database/migrations/2026_07_07_000021_create_inventory_adjustment_items_table.php) | 26 | `9683c1567782728fddddcc27322a3d927fc6304f30add58588261d33db19dd78` |
| [2026_07_09_000003_create_invoices_table.php](../../../database/migrations/2026_07_09_000003_create_invoices_table.php) | 34 | `9b2f882fb1c123bc902dad5663cd82f064b293cd8e5f3972cf14924abbe23f4d` |
| [2026_07_09_000004_create_shipments_table.php](../../../database/migrations/2026_07_09_000004_create_shipments_table.php) | 48 | `0d27d86d1d42272b92a9d7bf6ac82c431b99066e1fccfbe37b440cf5895d9760` |
| [2026_07_09_000005_create_payments_table.php](../../../database/migrations/2026_07_09_000005_create_payments_table.php) | 41 | `624cfde2228907c9a403a9d3b64aadff3e40f42be3abc60b2173468e1e48b813` |
| [2026_07_09_000006_create_shipment_tracking_events_table.php](../../../database/migrations/2026_07_09_000006_create_shipment_tracking_events_table.php) | 33 | `9515aac27839855b03d3558a3ceea00b5b817e4636c103061a6b138bce6f8bf2` |
| [2026_07_15_092902_create_order_verification_logs_table.php](../../../database/migrations/2026_07_15_092902_create_order_verification_logs_table.php) | 32 | `3030c5f4db2a95fdc1a59ddf17d97c779d8d53902519cf77a12478bff9f1f159` |
| [2026_07_16_142452_create_order_returns_table.php](../../../database/migrations/2026_07_16_142452_create_order_returns_table.php) | 32 | `5985b27c8cf7181ee95627ef89f86bdf3e4fba66cf63d3ab0830cdfdd74d1ac2` |
| [2026_07_16_142453_create_order_return_items_table.php](../../../database/migrations/2026_07_16_142453_create_order_return_items_table.php) | 29 | `4f1ac59ad4c36036cbcf2c80fe7525985e08996d183864293fcbfaaf7684903e` |
| [2026_07_16_142454_create_refunds_table.php](../../../database/migrations/2026_07_16_142454_create_refunds_table.php) | 36 | `03c2c803f4ee6d963ba0e33fcf69acf312f76b44b39cb0d52c8629f550c3b1d8` |
| [2026_07_16_142455_create_credit_notes_table.php](../../../database/migrations/2026_07_16_142455_create_credit_notes_table.php) | 30 | `6b37402d9d2a72c0882378075f4f3e0f6146d897bedd0f6a77fba3544c4a61eb` |
| [2026_07_18_000001_create_service_provider_users_table.php](../../../database/migrations/2026_07_18_000001_create_service_provider_users_table.php) | 28 | `49a348c2a6a32f5e7d0ed380f72a835a4b9ab705a570762fc1e3b54079bb408e` |
| [2026_07_20_223744_create_audits_table.php](../../../database/migrations/2026_07_20_223744_create_audits_table.php) | 48 | `a1de801cffcb9fe9d5ff99cc0e56172a5ef070a214e32b5723d39e0c85256822` |
| [2026_07_20_223745_create_activity_log_table.php](../../../database/migrations/2026_07_20_223745_create_activity_log_table.php) | 29 | `50ed25b0fb94f0d8adcd847029bdc20063771be72b6d705806f8bc499badf7d9` |
| [2026_07_20_224124_create_notifications_table.php](../../../database/migrations/2026_07_20_224124_create_notifications_table.php) | 31 | `cb80a8cf924b6e7f9f60802eb6d30522a598dba0a1d7942757fe8b534da79faf` |
| [2026_07_20_225002_create_user_read_activities_table.php](../../../database/migrations/2026_07_20_225002_create_user_read_activities_table.php) | 25 | `3d41bdc190519b2f78e586e9fbceb8588c26f315e81d313fad7b70fe87658de2` |
| [2026_07_24_184607_create_return_reasons_table.php](../../../database/migrations/2026_07_24_184607_create_return_reasons_table.php) | 41 | `2a17601a0bad228fbefb00fa487de2124ffc51be97ee2892b4a6659f1a7a868f` |
| [2026_07_24_184920_create_reschedule_reasons_table.php](../../../database/migrations/2026_07_24_184920_create_reschedule_reasons_table.php) | 41 | `f68653d51255cd85e614cd1b3a7b88374a0b06a603129b475a554c3a83337e69` |
| [2026_07_24_185207_create_delivery_failure_reasons_table.php](../../../database/migrations/2026_07_24_185207_create_delivery_failure_reasons_table.php) | 42 | `53712724af7cc12f12a6d202319f1a33f68f0217d1a18b7cc03b27f3fd51c3b0` |
| [2026_07_25_142033_create_call_tags_table.php](../../../database/migrations/2026_07_25_142033_create_call_tags_table.php) | 31 | `6ae0ec9bc4c66674074f21d720b10e63aaa5780cf8736c19185d238465cbb274` |
| [2026_07_25_142034_create_call_tag_form_fields_table.php](../../../database/migrations/2026_07_25_142034_create_call_tag_form_fields_table.php) | 30 | `75bc1b2b9710770092b4a17688de13c8597fa6ec2f0aba646174ff28e95a299a` |
| [2026_07_25_142035_create_call_logs_table.php](../../../database/migrations/2026_07_25_142035_create_call_logs_table.php) | 35 | `d2009786d37f9aac0bc63db6c713e98cc795453d5a1cf1e5dedd7bc778903f96` |
| [2026_07_25_142036_create_call_log_metas_table.php](../../../database/migrations/2026_07_25_142036_create_call_log_metas_table.php) | 26 | `dbe5eac6f637b283855bf1c215dff360c1a2053458ecc88f86cfe3891ef83750` |
| [2026_07_26_133645_create_crops_table.php](../../../database/migrations/2026_07_26_133645_create_crops_table.php) | 29 | `3ef591ff472fc4528eac621d350dadf9dca345fc210c458e7fb3d461f1326993` |
| [2026_07_26_133645_create_lead_sources_table.php](../../../database/migrations/2026_07_26_133645_create_lead_sources_table.php) | 29 | `cb26e82bfbe25af59b5e577e18d82dd2a5a6c20e5188d653448ebdcc378fa8de` |
| [2026_07_26_133646_create_irrigation_types_table.php](../../../database/migrations/2026_07_26_133646_create_irrigation_types_table.php) | 29 | `053fc4fe8c837c382be09d236da65622c27dc33f7dfb8a1b37b63fcb8b04c09c` |
| [2026_07_26_133646_create_land_units_table.php](../../../database/migrations/2026_07_26_133646_create_land_units_table.php) | 29 | `c9388981eeff64e039a3beee19144670b4ed486dcf78da5c9e004c74faf691ae` |
| [2026_07_26_215014_create_cancel_reasons_table.php](../../../database/migrations/2026_07_26_215014_create_cancel_reasons_table.php) | 41 | `7dc0ba8b939c023b5585879948d64c68ac02830b4abf5ddf01da6d214aab0afe` |
| [2026_07_26_224148_create_referral_programs_table.php](../../../database/migrations/2026_07_26_224148_create_referral_programs_table.php) | 32 | `9941dc3bb18a469da53c6e857be2a9443a4782697d01eb59666b08d63bc8df56` |
| [2026_07_26_224149_create_referral_program_milestones_table.php](../../../database/migrations/2026_07_26_224149_create_referral_program_milestones_table.php) | 31 | `ce8969983ccae9832d802bd3a2a10b5008bc5d214e48cb6a5db0902d1062a2cb` |
| [2026_07_26_224151_create_referral_rewards_table.php](../../../database/migrations/2026_07_26_224151_create_referral_rewards_table.php) | 42 | `aff44c7f1a89e1cf9bba7d52ef52920e571cf4749a0dfa3704d539155a7a9543` |
| [2026_07_28_141155_create_user_warehouse_table.php](../../../database/migrations/2026_07_28_141155_create_user_warehouse_table.php) | 27 | `b6c955cbc691037cd14a0f9da54c1a6021a09716558a2a0ab35807fb74214294` |
| [2026_07_29_170728_create_purchase_orders_table.php](../../../database/migrations/2026_07_29_170728_create_purchase_orders_table.php) | 46 | `a25093972c1f10969811d047c4dba1f7f338ba770c8559b0861acc414942b107` |
| [2026_07_29_170729_create_purchase_order_items_table.php](../../../database/migrations/2026_07_29_170729_create_purchase_order_items_table.php) | 37 | `a8677dee5a4414baabda5ec43301138f71b42c8b1695c3e6947bd8efd56edb53` |
| [2026_07_29_170730_create_goods_receipts_table.php](../../../database/migrations/2026_07_29_170730_create_goods_receipts_table.php) | 35 | `82e5acdbaee973e69ea108f18f9ed81398ed9ce3d71f5ec5f35903b74beff8ac` |
| [2026_07_29_170741_create_goods_receipt_items_table.php](../../../database/migrations/2026_07_29_170741_create_goods_receipt_items_table.php) | 37 | `a2e9a195fefee1c2a69a9545f3496dc74ab888a0b1628eafeec008705f1f8e06` |
| [2026_08_14_212444_create_attendances_table.php](../../../database/migrations/2026_08_14_212444_create_attendances_table.php) | 34 | `046b43eb9e785e6e78576d18c603e296f7eb9326a00022f1c4fe0a20e51b5cad` |
| [2026_08_14_212449_create_leaves_table.php](../../../database/migrations/2026_08_14_212449_create_leaves_table.php) | 36 | `628e71fa74a759da30bda0fef2290fad9e66a477b0165c044fd57684e5efca2b` |
| [2026_08_15_184131_create_holidays_table.php](../../../database/migrations/2026_08_15_184131_create_holidays_table.php) | 30 | `0c07a2310ad5e5a6f73b82e8ccc81bd4387fec86edc6e783a82e74976988456c` |
| [2026_08_15_184131_create_leave_balances_table.php](../../../database/migrations/2026_08_15_184131_create_leave_balances_table.php) | 35 | `980f8364ac61ee58efe0f3694e7c200e05154b9cf5a703bd247a736c6035c76b` |
| [2026_08_17_121206_create_wallet_transactions_table.php](../../../database/migrations/2026_08_17_121206_create_wallet_transactions_table.php) | 39 | `d4e53fc79b0bf55326823474c806c99bdd5c62ca59a0d10710ddfcda929af5ee` |
| [2026_08_26_152316_create_order_complaints_table.php](../../../database/migrations/2026_08_26_152316_create_order_complaints_table.php) | 44 | `144e06633498ed9e1c5fe522039a940f40b0c34ad2c22211ccf8abcd9d4d3e12` |
| [2026_08_26_214805_create_order_complaint_status_logs_table.php](../../../database/migrations/2026_08_26_214805_create_order_complaint_status_logs_table.php) | 31 | `4d8a04cc28d66f8c3f5b329f1981d46023cf290f794197f1735d8f74e7c9dc89` |
| [2026_08_26_232856_create_order_complaint_replies_table.php](../../../database/migrations/2026_08_26_232856_create_order_complaint_replies_table.php) | 30 | `224c4fefc24a21648c79d7681970f677e388b2512466f151e21aea766adb50ca` |
| [2026_08_27_143304_create_system_settings_table.php](../../../database/migrations/2026_08_27_143304_create_system_settings_table.php) | 29 | `63ab4892d690fa553b65d2f08546bfca9f1c7a8b59eca87ffce62c7272a1bee4` |
| [2026_08_27_151038_create_system_files_table.php](../../../database/migrations/2026_08_27_151038_create_system_files_table.php) | 32 | `f602b08d9bc01973ebf7b63f7154f0c9ad1670cc6089388d20e3d15f1105fd48` |
| [2026_09_03_160313_create_teams_table.php](../../../database/migrations/2026_09_03_160313_create_teams_table.php) | 48 | `44607e112c79a334666c0190873b50cb2ae85e6652a3d12c28b4f1d5923cc9d3` |
| [2026_09_09_182621_create_targets_table.php](../../../database/migrations/2026_09_09_182621_create_targets_table.php) | 42 | `4dcafbecd086920f94f3827a3818665dad96caf04e4cff8f624a4a7ca34826be` |
| [2026_09_09_182622_create_target_achievements_table.php](../../../database/migrations/2026_09_09_182622_create_target_achievements_table.php) | 31 | `33bc8b508d015df7a1d3207948bc53d890ad814498e779a15a5774de87acae84` |
| [2026_09_10_112538_create_india_post_barcode_ranges_table.php](../../../database/migrations/2026_09_10_112538_create_india_post_barcode_ranges_table.php) | 34 | `ccdc824a15708607a89ae38aa4eff1cfb816bd639a2e6f9d4dda9c5ef9812004` |
| [2026_09_10_112540_create_india_post_awb_trackings_table.php](../../../database/migrations/2026_09_10_112540_create_india_post_awb_trackings_table.php) | 32 | `5c86d9c488d3c2b4ae2278c0128dd72209eebe520800944429f640a773c5c4fb` |
| [2026_09_30_170117_create_purchase_order_payments_table.php](../../../database/migrations/2026_09_30_170117_create_purchase_order_payments_table.php) | 35 | `12af5450ad705773c49d6468db4e542dba442b8dbfad95180dede3096d708ae5` |
| [2026_10_17_180000_create_attendance_corrections_table.php](../../../database/migrations/2026_10_17_180000_create_attendance_corrections_table.php) | 35 | `025f168dc8a32599a3e43810d234678a191a58e660b492c1eb9b64264a9567d1` |
| [2026_10_17_210000_create_employee_rosters_table.php](../../../database/migrations/2026_10_17_210000_create_employee_rosters_table.php) | 40 | `b03a2d95086739b43886bc956f0242fb38bb83a01e3ba7003fb7fdd19698cbac` |
| [2026_10_20_150000_ensure_purchase_order_approval_permission.php](../../../database/migrations/2026_10_20_150000_ensure_purchase_order_approval_permission.php) | 19 | `b709444cf0c314a74227125013bd39cfe9026deffd0b9e9ef76d9db4e736085d` |
| [2026_10_20_160000_add_hr_action_permissions.php](../../../database/migrations/2026_10_20_160000_add_hr_action_permissions.php) | 47 | `6a4c07b30569ace8a57293e1e5e762b625dc51a6456926440f2afe6ed24065a9` |
| [2026_10_24_120000_add_order_target_lookup_index.php](../../../database/migrations/2026_10_24_120000_add_order_target_lookup_index.php) | 26 | `47c9a47377aba6faedf671bc6054ecc8d77b5c319dc62f8e22c52d2ad4dd11dd` |
| [2026_10_24_140000_add_activity_feed_indexes.php](../../../database/migrations/2026_10_24_140000_add_activity_feed_indexes.php) | 26 | `728d452b854b7a206cbfa731321b19ec3ced9d05732063ab2bb6703a7d406fb4` |
| [2026_10_24_150000_add_audit_history_feed_indexes.php](../../../database/migrations/2026_10_24_150000_add_audit_history_feed_indexes.php) | 27 | `8e72e944784550d6a23744632178cd4874cd6e73eb87b385492bb9d12325fe64` |
| [2026_10_27_100000_link_refund_credit_settlements.php](../../../database/migrations/2026_10_27_100000_link_refund_credit_settlements.php) | 22 | `2197440a4bf640d4aa30cbfcbad3740a460a9d3b18b29dc030e494f52ae2652a` |
| [2026_10_27_110000_create_business_sequences_table.php](../../../database/migrations/2026_10_27_110000_create_business_sequences_table.php) | 21 | `e7c7b65b22e03dde8053da3ed7d6e654555487760bac2fb7e13b08cf11dbba80` |
| [2026_10_27_120000_add_provider_event_deduplication.php](../../../database/migrations/2026_10_27_120000_add_provider_event_deduplication.php) | 21 | `1b38212785e6a5c0b16c6bb08b380245c18766000585535f2cbfbd6d76f6af0a` |
| [2026_10_28_100000_create_two_factor_security_tables.php](../../../database/migrations/2026_10_28_100000_create_two_factor_security_tables.php) | 47 | `e353ae79d27244dd74eeafb5a681b9494a2684c9aed907decf0202d5ebbea5ed` |
| [2026_10_28_110000_add_email_two_factor_authentication.php](../../../database/migrations/2026_10_28_110000_add_email_two_factor_authentication.php) | 37 | `d865e220672d33dbc77a0fa81e7cae6c5749ab3f53074aff103fe306d9cce169` |
| [2026_10_28_120000_create_security_mail_settings.php](../../../database/migrations/2026_10_28_120000_create_security_mail_settings.php) | 23 | `36f42d5fdbfc350946459bae751ad3822a4965922be17e91720efae54afe15ac` |
| [2026_10_28_130000_add_user_two_factor_requirement.php](../../../database/migrations/2026_10_28_130000_add_user_two_factor_requirement.php) | 19 | `5eb850a73184e0ee1bd9932e969d7ba6849b02eea8b1f054ce949676401734dd` |
| [2026_10_28_140000_complete_feature_permissions.php](../../../database/migrations/2026_10_28_140000_complete_feature_permissions.php) | 17 | `b5bec54fa9db29f1f94b498590522a2f4c090a3833a77f3b86d344c1db84c0b7` |
| [2026_10_28_160000_add_state_offices.php](../../../database/migrations/2026_10_28_160000_add_state_offices.php) | 63 | `38e14307e1649f8ca2513d19c483d7dd85288b92b0149ba32d74c6d25330331e` |
| [2026_10_28_160100_add_office_permissions.php](../../../database/migrations/2026_10_28_160100_add_office_permissions.php) | 9 | `d8565b19195a53183e845eac5ca7f090f5d220924588556cc710fc4056243d20` |
| [2026_10_28_170000_add_office_address_details.php](../../../database/migrations/2026_10_28_170000_add_office_address_details.php) | 29 | `ddc002b0782958835a260db090dd2905c114a80a7015e13fdc8340d8d593e07e` |
| [2026_10_28_180000_add_storefront_customer_access.php](../../../database/migrations/2026_10_28_180000_add_storefront_customer_access.php) | 55 | `10a42c1cb1730fac8dc9ba2c9152631d766e6915d37fb06296b723e7d07ae429` |
| [2026_10_29_010000_preserve_gst_inclusive_product_prices.php](../../../database/migrations/2026_10_29_010000_preserve_gst_inclusive_product_prices.php) | 29 | `0605090e97049242b6f38d6de0bdacdae75bb265260f891c6ff9e161e009c547` |
| [2026_11_01_000001_harden_promotion_rewards.php](../../../database/migrations/2026_11_01_000001_harden_promotion_rewards.php) | 172 | `f026074a2fa2e8f8083e03476b12b287185992febd954de1a603f787076ec423` |
| [2026_11_02_160000_add_gallery_image_paths_to_products_table.php](../../../database/migrations/2026_11_02_160000_add_gallery_image_paths_to_products_table.php) | 26 | `8a27210f3a9ddb4dd043e068c2e12775430e7dd664732ed3c638273ad3dc498c` |
| [2026_11_02_220000_add_shift_times_to_employee_rosters.php](../../../database/migrations/2026_11_02_220000_add_shift_times_to_employee_rosters.php) | 21 | `92ce63b4f6d79ee6b81ce275ac0f092a4e4152b2f34dba52f7efa103282d9373` |
| [trips/2026_12_07_000001_create_employee_trip_tables.php](../../../database/migrations/trips/2026_12_07_000001_create_employee_trip_tables.php) | 70 | `5ceb2879b5763a6c489a582e4383cf1b1c7ef02476d715659ae3b9c2ece6bf77` |
| [trips/2026_12_07_000002_add_trip_catalog_visits_and_reviews.php](../../../database/migrations/trips/2026_12_07_000002_add_trip_catalog_visits_and_reviews.php) | 75 | `c40f0122ea72f33c63785b51059f57d4603ed4af5a5107de6046608ae15b7af1` |
| [trips/2026_12_07_000003_preserve_full_customer_names_in_trip_visits.php](../../../database/migrations/trips/2026_12_07_000003_preserve_full_customer_names_in_trip_visits.php) | 19 | `a743566e94f038ae483c43dc2bad25e1d274e4077ea91e573d004b62b7cfa774` |
| [trips/2026_12_07_000004_create_trip_map_settings.php](../../../database/migrations/trips/2026_12_07_000004_create_trip_map_settings.php) | 27 | `a7bdcb900576af9a55f6483a67b444afbfe0d875b6171b7bb37b3d22e99b89e8` |
