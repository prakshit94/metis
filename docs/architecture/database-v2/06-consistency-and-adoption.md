# Consistency, integrity and adoption design

Version 2.0 · Planning only · No migrations or implementation supplied

## Ownership and transaction boundaries

The working project uses shared Laravel transactions across domains. A microservice architecture cannot retain those atomicity assumptions after databases are separated. Each service commits its state, inbox receipt, idempotency record and outgoing outbox events locally. The design uses at-least-once messaging and unique business operations; it does not promise exactly-once network delivery. The [outbox pattern](https://microservices.io/patterns/data/transactional-outbox.html) describes the local atomic write; [sagas](https://microservices.io/patterns/data/saga.html) coordinate the larger workflow.

| Business invariant | Authoritative owner | Local records that must commit together | Remote result |
|---|---|---|---|
| Inventory availability and reservation | Inventory | operation, reservation/allocation, bucket balances, movement history, outbox | ReservationGranted / ReservationRejected |
| Wallet spend and customer credit limit | Finance | account lock, wallet/credit hold, journal/posting if applicable, operation receipt, outbox | FundsReserved / FundsRejected |
| Refund/credit/wallet compensation cap | Finance | order and line entitlement locks, compensation reservation, refund/credit/wallet posting and outbox | CompensationReserved / Settled / Released |
| Coupon usage and referral reward entitlement | Pricing & Promotions | redemption or entitlement uniqueness, usage reservation, rule version, outbox | PromotionReserved / RewardIssued / RewardRevoked |
| Return quantity cap | Returns | source fulfilled-line projection, all active accepted return authorizations for line, inspection, outbox | ReturnAccepted / ReturnRejected |
| Physical receipt/restock once | Inventory | source-event inbox key, operation, lot/bucket balances, movements, outbox | ReceiptApplied / RestockApplied |
| Approval of a trip submission | Field Operations | immutable submission version, current approval version, review history, outbox | TripApproved / TripRejected |
| Provider payment effect once | Finance | provider event receipt, payment state transition, journal, allocation, outbox | PaymentSettled / PaymentReversed |

Remote identity references validate tenant scope and owner-issued identity through authenticated commands or projections. A local projection is permitted for descriptive reads. A stale projection cannot approve financial limits or physical stock; the authoritative owner performs the reservation.

## Proposed state domains

These domains add internal consistency state without discarding current business labels. Current `orders.status` values remain mapped as business lifecycle/projection values. Avoid forcing payment, fulfillment and returns into one enormous combined status enum.

| Aggregate | Proposed internal states | Transition guards |
|---|---|---|
| checkout_session | received, validating, reserving, awaiting_payment, completed, compensating, failed, expired | Completed requires one order, accepted quote, confirmed holds/payment policy; failed only after known rejection or completed compensation |
| inventory reservation | active, partially_consumed, consumed, released, expired | Quantity allocated >= consumed + released; owner serializes expiry against consume; preserve old used/cancelled labels as mappings |
| promotion redemption | reserved, committed, released, expired, reversed | One reservation identity; commit consumes same slot, cannot increment twice; reverse under policy |
| payment intent | created, authorizing, authorized, capturing, settled, failed, cancelled, unknown, partially_refunded, refunded | Unknown outcome requires provider reconciliation; no new capture with different operation key just because request timed out |
| compensation operation | reserved, submitting, pending_provider, settled, released, failed, unknown | Unknown/pending keeps reserved entitlement; release only after confirmed non-effect; settled outcome never re-spends entitlement |
| procurement receipt | draft, accepted_pending_inventory, applied, rejected, reversed | Accepted payload version immutable; Inventory acknowledgement required for applied state; reversal is a new operation |
| return authorization | requested, authorized, receiving, inspected, completed, rejected, cancelled | Quantity entitlement reserved before receipt; inspection controls stock disposition; financial status remains independent projection |
| outbox/inbox | pending, processing, published or processed, retry_wait, quarantined | Durable lease, bounded retries/backoff, redacted failure data; business transaction decides processed state |
| journal | draft (optional staging), posted, reversed by linked entry | Posted entry immutable; reversal is separate balanced entry; original entry remains posted evidence |

Do not map historical “cancelled” to a payment failure or “delivered” to fully paid. Store explicit source-to-target state translation per import version.

## Checkout/order workflow design

1. Orders records `checkout_sessions` and `idempotency_requests` using tenant, authenticated principal, command name and request key. The payload hash prevents a caller from reusing the key for another cart. There may be no order yet, so the existing `storefront_checkouts` cannot be the only pending-checkout table.
2. Pricing returns an expiring quote with line-level prices, inclusive input, tax components, currency, UOM, rule versions and snapshot hash. Checkout acceptance freezes that version; later catalog/price edits cannot rewrite it.
3. Orders creates a durable saga and requests Inventory reservations per order line. Inventory checks authoritative buckets and policy, records all accepted allocations and expires_at, and returns a reservation version. No stock is reserved by writing directly from Orders.
4. Finance reserves wallet/credit or authorizes payment according to payment method. Pricing separately reserves scarce coupon entitlement. These steps may run concurrently only if their compensations are independently safe. The saga persists each result before continuing.
5. Orders confirms the order only once all required owner results are known. It stores immutable customer/address/line snapshots and emits confirmation. Order confirmation does not mean cash settled unless the payment policy requires it.
6. Failure releases every confirmed reservation/hold by its original operation identity. If the response was lost, request status by that same identity before deciding to compensate. Persist compensation attempts until acknowledged.
7. Dispatch consumes a reservation once. Inventory expiry and dispatch race under the same reservation lock/version. Expired or released holds cannot be consumed; reacquisition requires a new explicit owner-approved operation.

Saga deadlines are reconciliation triggers, not proof that a remote effect did not occur. Payment providers may complete after a timeout; the Finance state remains unknown until verified. Shipment booking can have the same ambiguity and needs provider booking request keys and reconciliation.

## Inventory bucket model

Do not add all current counters into one total. Current names such as dispatched_qty, committed_qty and in_transit_qty need workflow-specific classification: a cumulative reporting counter and a physical current bucket are different quantities.

Proposed physical buckets are sellable, reserved, picked, damaged, quarantine and in_transit. A move between buckets is balanced for the same variant/location/lot except a documented boundary event such as receipt, delivery, damage write-off or transfer. Define warehouse ownership of in-transit stock explicitly. `inventory_balances` represents current bucket quantities; `stock_movements` is immutable operation evidence. `stocks` remains a warehouse summary projection, and historical dispatched counters may remain reporting counters.

For a model where sellable excludes reserved, available-to-promise is sellable minus any separately identified unavailable allocation; **do not subtract reserved twice**. If the chosen model uses on_hand that includes reserved, available = on_hand - reserved - picked - damaged - quarantine, with in-transit excluded until receipt. Choose one convention, document it and import with a signed mapping. Overselling creates an explicit backorder commitment rather than silently turning physically received stock negative.

Inventory uses a deterministic lock order: tenant, warehouse, variant, location, lot, then reservation. First-row creation uses a unique balance identity plus conflict retry; locking an absent row alone does not establish a portable uniqueness guarantee. One operation can have many movements, so uniqueness is `(operation_id, entry_no)`, not operation_id alone.

Supplier lot identity is not globally unique batch text. Preserve lot text and manufacturer/supplier context. Allocation follows a chosen FIFO/FEFO policy; expired/quarantined lots are excluded at owner command time. Repeated receiving events, restocks and transfer acknowledgements produce one operation each, not a second stock increment.

## Returns and monetary settlement

A return line references the exact original order line. Quantity entitlement derives from fulfilled quantity and subtracts quantities already authorized/accepted under policy, not merely from the product's current stock or order total. Multiple requests for the same source line are serialized by Returns. Returns consumes ordered fulfillment facts into a versioned local projection; duplicate facts have one effect. A correction reducing historical fulfillment below accepted returns creates an exception for reconciliation, not silent history rewriting.

Return inspection records received, restock, damaged and rejected quantities with actor/time and immutable version. Only the Inventory owner applies a restock operation, keyed to inspection/version. A repeated inspection event cannot replenish stock twice.

Finance stores both the order-level maximum compensation and applicable line/return caps. A compensation request reserves its amount under locks on those caps. Cash refund, credit note and wallet credit draw from the **same** entitlement. Moving a credit note into a cash settlement converts the existing obligation; it cannot create a second independent refund. Preserve current unique `refunds.credit_note_id` behavior unless an explicitly redesigned partial-settlement model replaces it with allocated settlement rows and caps.

Cash refunds also require original settled-payment lineage and remaining refundable cash, less pending/unknown/completed refund reservations. A provider timeout keeps that cash amount reserved. Reversal of a failed obligation requires confirmed failure; retry keeps the original operation key. The current FinancialService already enforces shared compensation caps with order locks; the target preserves this within Finance rather than splitting the cap across services.

Issued invoices and credit notes contain their own immutable lines/tax/customer/issuer data. They do not recalculate from today's Order or Product records. Posted payments/journal entries are corrected with linked reversals. Financial history is not soft-deleted to make totals look correct.

Wallet `posted_balance` must reconcile to immutable posting history. Active wallet holds are separate from posted debits: capture consumes the hold and posts the debit once in the same local transaction. Release drops a hold without crediting the account again. Referral issuance into a wallet uses the reward entitlement as the Finance operation key; revocation is a separate reversal/recovery operation.

## Events, ordering and replay

An event envelope includes event_id, tenant_id, source_service, aggregate_type/id, aggregate_version, event_sequence, event_type, schema_version, occurred_at, recorded_at, correlation_id and causation_id. Include only minimum necessary payload data; never secrets, raw tokens or unnecessary employee/GPS data. Domain business dates are explicit fields, not inferred from broker time.

Relay ordering is per aggregate, not a promise of global ordering. Consumers retain inbox deduplication and expected source version. Old versions are ignored only where semantically safe; gaps trigger buffering/reconciliation or a canonical owner snapshot fetch. Additive event evolution is preferred; incompatible changes use a new event schema version with a clear compatibility window.

Outbox payload retention may differ from operational delivery state. Do not purge a consumer's dedupe evidence earlier than the supported replay window. Long-lived financial/stock operation keys protect business effects even after command response cache/inbox history expires. Dead-letter replay uses the original event ID and command identity, not freshly invented IDs that bypass deduplication.

## Adoption sequence for the separate project

This is a design sequence, not work authorized or performed by this documentation task.

| Stage | Required design/output later | Exit condition |
|---|---|---|
| 1. Freeze source baseline | Migration hashes from document 01, actual database schema export when authorized, sanitized data profile | Source vs deployed differences explicitly listed; no unknown schema assumption hidden |
| 2. Choose target scope | Tenant mode, legal entities, currencies/UOM, included service domains, engine/version and retention policies | Product/data/security owners approve concrete choices |
| 3. Establish target contracts | Owner-issued identifiers, stable entity types, event schemas, state maps, invariants and indexes | Every remote reference has an owner and validation/reconciliation route |
| 4. Build fresh service baselines later | Independent per-service migration histories, not copied old Laravel ledger entries | Fresh disposable databases can represent the approved schema |
| 5. Import reference and identity data | Tenant/legal entity/geography/UOM; Identity protected imports; HR/CRM; owner/source-table ID maps | All source fields accounted for; secrets protected; ambiguous rows quarantined |
| 6. Import commercial/stock evidence | Catalog/variants, quotes/prices, line snapshots, open orders, stock lots/balances, Finance opening balances | Quantity and monetary reconciliation within documented rounding tolerance |
| 7. Validate mirrored read models | Snapshots/projections from owner events | Owner totals and projections reconcile; revision lag visible |
| 8. Prove workflow behavior | Representative concurrent/failure/replay scenarios in isolated environment | No overspend, overrefund, duplicate receipt/dispatch/reward or cross-tenant relation |
| 9. Adopt new application | Controlled client/data cutover if needed; owner-specific reconciliation and recovery plan | One authoritative writer per business record; rollback does not resurrect already completed external effects |

Do not run destructive fresh migrations on the working project. Do not replay both historical transition SQL and current source as competing baselines. For this separate architecture, clean baselines are new versioned artifacts generated later after design approval. An installed application's migration history stays intact.

## Legacy ambiguities that require explicit mapping

| Source situation | Preservation and decision |
|---|---|
| Return item refers to product repeated on several order lines | Retain source row and evidence; require documented allocation or mark legacy unresolved. A guessed exact line reference is not historical fact |
| product_variant_id exists but no variant master in reviewed migrations | Preserve raw ID; create default variant for known SKU separately; unresolved legacy variant references remain flagged |
| Supplier and parties supplier-type records may describe same organization | Do not merge by equal bigint ID or similar name; use verified external identifiers and reviewed match map |
| Nullable UUID or shared/unverified contact | Assign target ID through import mapping; phone/email similarity is a candidate match, not identity proof |
| Duplicate attendance rows or local check-out earlier than check-in | Preserve all observations; resolve work-date/timezone/overnight rule before deriving summary |
| Balance columns differ from history | Carry reconciled opening posting plus explicit discrepancy record; do not silently overwrite source balances |
| Historical user_warehouse rows have no assignments | Keep row provenance, but do not infer warehouse permission from an empty row |
| Legacy credit account_type_id has no reviewed master | Retain as a legacy code; map only when authoritative reference is found |
| Consolidated migration source differs from ledger | Record source/ledger/schema difference; repair/adoption requires separate authorized implementation, not changing source files here |

## Database design acceptance checks for future implementation

These are specification criteria; they were not executed in this documentation task.

| Area | Scenario and expected result |
|---|---|
| Tenant isolation | Parent in tenant A cannot be referenced by child in tenant B; same natural code may exist in distinct tenant scopes; global grants use explicit scope |
| Idempotency | Repeat checkout, stock receipt, payment callback, refund, reward and offline trip upload with same key produces one business effect; same key with changed payload is rejected |
| Concurrency | Two orders competing for final quantity cannot both reserve it; wallet/credit limits and refund caps remain enforced under simultaneous requests |
| Failure recovery | Crash after local commit/before publish replays from outbox; crash after provider effect/before response reconciles without duplicate external payment/booking |
| Monetary parity | GST-inclusive inputs, eight-decimal taxable unit price, fractional quantities, discounts, gifts, cashback, rounding and partial returns match approved golden examples |
| History | Retiring product/customer/employee does not erase issued invoices, original line snapshots, movement history, journal or policy-required audit evidence |
| Partial fulfillment | One order line split across lots/parcels/warehouses ships and returns exact quantities and prices; gifts keep separate zero-price/entitlement semantics |
| Procurement | Duplicate GRN delivery applies stock once; accepted+rejected never exceeds received; PO revision invalidates stale approval |
| Time and offline data | Overnight attendance, business timezone changes, out-of-order trip capture/arrival, duplicate device messages and stale approval versions preserve evidence |
| Reconciliation | Warehouse bucket sums and movements, wallet postings/holds, journal debits/credits, invoice allocations and refund entitlement use agree or produce explicit exceptions |
| Performance | Representative tenant-skewed data supports critical list/lookup/expiry queries with documented plans; no claimed scale without measured workload |
| Migration safety | Source row/field counts and fingerprints reconcile to imported + quarantined data; no untracked loss of fields, IDs, secrets or deletion markers |

## Review evidence produced in this task

The documentation includes a migration coverage ledger, static field inventory and exhaustive table/field destination catalog. Documentation checks verify file coverage, expected later fields, per-table recommendations, internal links and documentation-only git changes. No runtime tests were necessary for this source/documentation change, and no runtime behavior is claimed verified.
