# Metis database architecture v2 — documentation proposal

Version 2.0 · 11 December 2026 · Status: proposed; not implemented

This package audits the current Laravel migration source and proposes a reusable enterprise database design for a separate microservice application. It does not change the working application, migration history, database, configuration or business services. The existing repository stores architecture/audit documents as Markdown; this package follows that format.

Start with the audit, then read the service boundaries and table catalog together. The target design is defined as **all mapped current fields + explicit type/ownership changes + new fields/tables**. Existing fields are not silently discarded.

| Document | Purpose |
|---|---|
| [Current schema inventory](01-current-schema-inventory.md) | All 132 migration files, 126 logical table names, original column declarations, later alterations, constraints/indexes and source fingerprints |
| [Deep audit](02-deep-audit.md) | Evidence, strengths, risks, missing domain structures and priorities |
| [Service boundaries and database standards](03-service-boundaries-and-standards.md) | Data owners, tenant model, identifiers, types, relationships and service database rules |
| [Existing table redesign catalog](04-existing-table-redesign.md) | Every existing table assigned an owner, every discovered field mapped, and per-table improvements |
| [New table catalog](05-new-table-catalog.md) | Proposed missing tables with typed fields, keys, indexes and invariants |
| [Consistency and adoption design](06-consistency-and-adoption.md) | Transaction boundaries, durable workflow tables, failure handling, reconciliation and design acceptance checks |

## Scope and confidence

The baseline is the source at review time: 128 root migrations and four nested trip migrations, 4,833 source lines. Trip migrations are registered by `app/Providers/TripServiceProvider.php`. Configurable Spatie permission names and team scoping were inspected, as were selected models/services that clarify money, stock, authorization and migration consolidation. This is a deep database design audit, not an exhaustive security or application-code audit.

No configured database was queried. No migrations, seeds, repair commands or runtime regression tests were executed. Therefore “current” means migration-declared schema, not proof that a deployed database matches it. Fresh-install source and an older installed database may differ after migration consolidation; the repository already contains a repair command acknowledging that history.

## Recommended design direction

Use business capability ownership, private relational stores, local transactions and durable event delivery. Separate identity from HR, catalog from price/stock ownership, customer profiles from balances, and physical returns from their financial settlement. Keep Billing, Payments, Wallet and accounting in one **Finance** service initially so refund caps and money movement remain locally enforceable.

Treat the service list as logical ownership boundaries. Do not deploy one service per table. Closely related boundaries can remain in one deployment with distinct modules until team ownership, throughput or release independence justifies extraction. Multi-tenancy is an explicit proposal for reuse, not a claim that current `teams` are tenants. Farm-specific records and India Post adapters are optional domain modules.

Priority order: preserve fields and provenance; decide tenant/legal entity scope; establish line-level commercial snapshots; make stock/money operations replay-safe; then add richer catalog, CRM, HR and analytics features. “Advanced” means clear invariants and safe ownership, not simply a larger table count.
