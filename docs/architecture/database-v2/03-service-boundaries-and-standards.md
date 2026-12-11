# Service boundaries and database standards

Version 2.0 · Proposed target, not a representation of existing deployment

## Logical service ownership

Each row is a bounded context with its own authoritative writes. These are logical boundaries, not a requirement to operate 17 deployments immediately. Read models may copy data from owners but must identify their source version and freshness. Private schemas with distinct credentials can be a first physical layout; a shared server does not authorize cross-owner access. This follows [Database per Service](https://microservices.io/patterns/data/database-per-service.html).

| Owner | Authoritative data and current tables | Main remote IDs / exchanges |
|---|---|---|
| Identity | principals migrated from users/customer_accounts; credentials, roles, permissions, grants, sessions, tokens, login/2FA records | HR employee ID and CRM customer ID are bindings, not shared user rows; emits PrincipalDisabled / GrantChanged |
| Organization | tenants/legal entities (new), teams/state units, offices, organization_events | Office IDs referenced by HR, Orders and Inventory; publishes organization revisions |
| HR | employee data split from users; departments, designations, employment_types, attendances, leaves, leave_balances, holidays, employee_rosters, roster_events, attendance_corrections | principal_id, office_id; publishes employee assignment / roster revisions |
| Customer/CRM | parties, party_addresses, crops, land_units, irrigation_types, lead_sources; customer profile/consent/relationships | principal bindings from Identity; Finance supplies balance projections; publishes CustomerChanged |
| Catalog | categories, brands, units_of_measure, products (descriptive subset), product_attributes, product_attribute_values, product_attribute_mapping | External tax classification ID; price and availability projections; emits ProductPublished / VariantRetired |
| Pricing & Promotions | product selling-price subset, coupons, offers, referral programs/milestones/rewards, promotion_locks | Catalog variant IDs, CRM customer IDs; owns quote/redemption/entitlement rules; requests Finance wallet posting |
| Tax Reference | tax_rates, hsn_codes and new effective-dated tax rules | Returns immutable tax calculation snapshots to commercial owners; can be a Pricing module initially |
| Inventory | warehouses, stocks, stock_batches, stock_movements, stock_reservations, stock_transfers/items, inventory_adjustments/items, warehouse access replacing empty user_warehouse | variant_id, order/order-line IDs, receipt-acknowledgement IDs; owns physical receiving and stock event application |
| Procurement | suppliers, purchase_orders/items, goods_receipts/items (commercial acknowledgements), supplier product offers | Inventory applies accepted receipt once; Finance owns vendor liabilities/payments; publishes ReceiptAccepted |
| Orders & Checkout | orders/items, order_status_logs, order_verification_logs, storefront_checkouts; new carts/checkouts | quote/stock-hold/Finance authorization IDs, CRM snapshot, office snapshot; coordinates order lifecycle |
| Finance | invoices, payments, refunds, credit_notes, wallet_transactions, purchase_order_payments; new billing lines, balanced journal, wallet accounts, credit accounts and settlement entitlements | order/return/supplier IDs as external references; publishes PaymentSettled / CompensationReserved / InvoiceIssued |
| Fulfillment & Shipping | shipments, shipment_tracking_events, India Post ranges/AWB records, services/service_provider_users/village_service_mappings, delivery_failure_reasons, reschedule_reasons | Inventory allocation IDs, order lines, provider-account IDs, geography IDs; emits ShipmentDispatched / Delivered |
| Returns | order_returns/items, return_reasons | Original order line and Finance entitlement; Inventory inspection/restock acknowledgement; emits ReturnAccepted |
| Support & Engagement | order_complaints/replies/status_logs, call_logs/metas/tags/tag_form_fields | CRM customer and order IDs; owns support assignment/SLA/telephony interactions |
| Messaging & Notifications | chat_* and notifications | principal_id, file_id; separate durable messaging from transient delivery/presence; can split later by workload |
| Field Operations | employee_trip_* | HR employee ID, CRM customer snapshot and file IDs; retains offline-upload and review semantics |
| Platform modules | geography villages; Files system_files; typed configuration system_settings; audit/activity/user_read_activities; reporting targets/target_achievements | These are separate logical owners, not one central database everyone writes. Audit/reporting consume events; geography distributes revisions |

`cancel_reasons` belongs to Orders. `business_sequences` becomes a per-owner helper; jobs/cache tables are per-deployment infrastructure. No business service directly reads another service's session, queue, permission pivot or settings table.

## Target assumptions and type vocabulary

Baseline recommendation: relational OLTP for authoritative commerce, stock and money records; use the organization's supported PostgreSQL or MySQL deployment. This proposal does not require an engine migration. PostgreSQL-specific partial indexes/RLS/exclusion constraints are options only; MySQL equivalents need explicit generated keys/locking strategies and version checks.

| Notation | Proposed physical/logical type and rule |
|---|---|
| ID | Owner-generated UUID, preferably time-ordered UUIDv7 where the chosen stack supports it; UUID native in PostgreSQL or a consistently encoded binary(16) in MySQL. Never mix binary byte order conventions |
| REF | Same ID representation; remote owner reference, no database FK across service stores |
| STR(n) | UTF-8 bounded varchar; codes use an explicit case-normalization policy |
| TEXT / JSON | Free text / versioned structured object; JSON is not a substitute for core relationships |
| QTY | decimal(20,6), UOM required; never binary floating point for stock or money |
| PRICE | decimal(21,8), allows current taxable unit-price precision |
| MONEY | decimal(20,4) with currency code; final payable amounts rounded to the currency minor unit under a stored rounding policy |
| RATE | decimal(9,6), documented as percent (0–100), not an ambiguous fraction |
| INSTANT | UTC timestamp with microseconds; native timezone-aware timestamp where supported |
| DATE / LOCAL_TIME | Local business date / time; pair schedules with IANA timezone and work-date rules |
| VERSION | bigint, starts at 1; compare-and-swap aggregate mutation token |
| BOOL / INT | Boolean / bounded integer, with explicit check or domain validation |

In the new-table catalog `?` means nullable; no `?` means required unless an extension says otherwise. PK means primary key; UQ means unique key; IX means index. Fields listed together with one type share that type. Enum labels in parentheses are closed logical domains, implemented by reference code + constraints or explicit code validation. Mutable business vocabularies should not require database enum DDL for every new value.

Current-field types/defaults/nullability remain as captured in the inventory unless this document or the redesign explicitly changes them. Existing bigint IDs map through import mappings into target IDs. Widen money/quantity types without changing historical values; monetary precision changes require before/after arithmetic comparison. A nullable identity UUID in current source must be assigned on import; it is not automatically trustworthy or equal to a target ID.

## Shared column profiles

These profiles are additive schema definitions, applied by the table catalogs. They are not blindly added to every infrastructure row.

| Profile | Columns | Applies to |
|---|---|---|
| E: mutable business entity | id ID PK, tenant_id ID, created_at INSTANT, updated_at INSTANT, row_version VERSION default 1, created_by REF?, updated_by REF? | Master data and mutable aggregates; existing id becomes target ID, not a second id |
| H: immutable history / event | id ID PK, tenant_id ID, occurred_at INSTANT, recorded_at INSTANT, actor_id REF?, correlation_id ID?, causation_id ID? | Stock/journal/workflow/audit history; created_at retained where already present; no generic updated_at or deleted_at requirement |
| C: child row | id ID PK, tenant_id ID, parent ID FK, created_at INSTANT | Parent is the named aggregate FK, not a literal column named parent; row version comes from aggregate root unless independently mutable |
| R: tenant reference data | E + code STR(100), status STR(30) | Local controlled vocabularies; do not add duplicate code/status if existing field has that meaning |
| G: global reference | id ID PK, code STR(100), revision bigint, updated_at INSTANT | Shared geography/UOM reference datasets only; global rows do not acquire a pretend tenant |

Choose tenant mode once. For single-tenant deployments `tenant_id` can be one provisioned constant. For dedicated tenant databases, keep the tenant envelope on exported events and imports; physical column omission is a reviewed variant. Never use nullable tenant ID to imply global data. References within a pooled tenant service use `(tenant_id, id)` candidate keys and matching composite FKs so a valid parent ID in another tenant cannot be linked accidentally. Remote tenant/ID validation occurs through authenticated commands and owner projections, with fail-closed behavior on mismatch.

Legal entity is distinct from tenant: issued invoices, journal entries, warehouses and purchase orders include `legal_entity_id REF` and currency where relevant. Office/state/team is an organization dimension, not a security substitute for tenant scope.

## Preservation and ownership rules

Every current field has a destination in document 04. “Retain” means keep its semantic value, default and nullability unless an explicit override applies. “Snapshot” means historical immutable copy; it must not be refreshed from a mutable master after issue. “Projection” means retained for compatibility/search but rebuilt from the declared owner. “Legacy evidence” means a named field in a versioned import record when no trustworthy normalized value can be established. This is an explicit destination, not permission to drop it.

Passwords/2FA secrets/tokens are copied only inside Identity's protected migration path or deliberately invalidated with a controlled re-enrollment decision. Do not place them in generic import JSON. Current legacy IDs, timestamps and deletion markers belong in import maps/evidence even when target history becomes immutable. Matching equal integer IDs from different tables/services is never a join rule.

Tenant-local natural keys normally use `(tenant_id, code)`. Documents add legal entity, series and fiscal period where numbering rules require it. Stock identities and SKU identities stay reserved after retirement. If another natural key is reusable, use an explicit live-key mechanism supported by the chosen engine; do not rely on nullable `deleted_at` uniqueness.

Core local relationships remain FKs. Delete policies: restrict deletion of issued/completed commercial records and referenced masters; cascade only disposable drafts and strictly owned non-evidentiary child rows. Append reversal/cancellation/retirement events for completed operations. Audit retention/pseudonymization is separate from deleting financial evidence.

## Indexes, precision and history

Use predictable pagination indexes such as `(tenant_id, customer_id, order_date, id)`, `(tenant_id, status, created_at, id)` and `(tenant_id, warehouse_id, variant_id)`. Do not copy every single-column index mechanically; derive indexes from endpoint queries. FK indexes and unique indexes may already cover some access paths. Include source revision/processed_at on projections and avoid using stale report projections to approve credit or stock.

Row-local constraints can enforce positive quantity, bounded percentage, ordered dates and valid coordinate ranges. Sum-of-lines, double-entry balance, accumulated refund limits and overlapping allocations require transactions, locks, deferred database mechanisms or controlled posting procedures, not a simple row CHECK. [Constraint documentation](https://www.postgresql.org/docs/18/ddl-constraints.html) explains why cross-row checks need different mechanisms.

Snapshots include currency, UOM conversion and rounding policy, gross/taxable/tax amounts, immutable tax labels/rates, customer and issuer identity, and product/variant labels. Store native input gross price as well as calculated taxable unit price. Commercial totals must have a documented formula; wallet use and payment settlement do not silently reduce sales tax bases.

## Privacy and optional advanced modules

Classify employee health/birth/contact data, customer identifiers, call recordings and trip GPS as restricted. Minimize replication; store secret references and encryption key versions; redact audit before/after payloads. Keep file access rights attached to domain ownership. Set retention by documented business need and applicable policy; no invented universal period is proposed.

Enterprise SSO, passkeys, richer purchasing approvals, supplier invoice matching, batch recall, field geofences, multilingual catalog and advanced SLA calendars are optional extensions. Their tables are specified as optional in document 05. Start with the core invariants and add capabilities the next product actually needs.
