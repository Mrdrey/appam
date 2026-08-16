# Truck Queuing System — Database Schema Design

Schema for managing the queue of trucks arriving at a warehouse: who the driver is (trucker data capture), which truck they arrived in, whether they had an appointment, their position and status in the queue, which dock they were sent to, and a full audit trail of every status change.

The schema is defined as Laravel migrations in `database/migrations/` (one atomic, reversible migration per table). A `users` table (warehouse staff) is assumed to exist from Laravel's default scaffolding; `created_by` / `assigned_by` / `triggered_by` columns reference it.

## Entity-Relationship Diagram

```mermaid
erDiagram
    WAREHOUSES ||--o{ DOCKS : has
    WAREHOUSES ||--o{ APPOINTMENTS : hosts
    WAREHOUSES ||--o{ QUEUE_ENTRIES : queues
    CARRIERS ||--o{ TRUCKERS : employs
    CARRIERS ||--o{ TRUCKS : owns
    CARRIERS ||--o{ APPOINTMENTS : books
    TRUCKERS ||--o{ APPOINTMENTS : "assigned to"
    TRUCKERS ||--o{ QUEUE_ENTRIES : "checks in"
    TRUCKS ||--o{ QUEUE_ENTRIES : "arrives as"
    APPOINTMENTS |o--o{ QUEUE_ENTRIES : "fulfilled by"
    QUEUE_ENTRIES ||--o{ DOCK_ASSIGNMENTS : "sent to"
    DOCKS ||--o{ DOCK_ASSIGNMENTS : receives
    QUEUE_ENTRIES ||--o{ QUEUE_ENTRY_EVENTS : "audited by"

    TRUCKERS {
        bigint id PK
        bigint carrier_id FK "nullable (owner-operators)"
        string first_name
        string last_name
        string phone UK "gate lookup key"
        string email
        string license_number UK
        string license_class
        date license_expires_at
        string id_document_type
        string id_document_number
        string photo_path
        boolean is_blacklisted
        timestamp safety_induction_at
    }
    QUEUE_ENTRIES {
        bigint id PK
        bigint warehouse_id FK
        bigint appointment_id FK "nullable (walk-ins)"
        bigint trucker_id FK
        bigint truck_id FK
        date queue_date
        int sequence
        string ticket_number "unique per warehouse+day"
        string purpose
        smallint priority
        string status
        timestamp checked_in_at
        timestamp called_at
        timestamp docked_at
        timestamp started_at
        timestamp completed_at
        timestamp exited_at
    }
```

## Tables

| Table | Purpose |
|---|---|
| `warehouses` | Sites operating a queue. Timezone drives daily ticket reset; `yard_capacity` lets the queue engine throttle check-ins. |
| `docks` | Dock doors per warehouse, typed inbound/outbound/both with a live status. |
| `carriers` | Trucking companies, with regulatory identifiers (DOT/MC) and a contact. |
| `truckers` | **Driver data capture**: identity, phone (unique gate lookup key), license number/class/expiry, government ID presented at the gate, photo, emergency contact, blacklist flag and safety-induction timestamp. Soft-deleted so queue history survives removal. |
| `trucks` | Vehicles: plate (unique), trailer plate, type, capacity. Carrier nullable for owner-operators. |
| `appointments` | Pre-booked dock slots (purpose, PO/SO reference, scheduled window). Driver/truck nullable at booking time. |
| `queue_entries` | The queue itself — one row per truck visit. Links trucker + truck, optionally an appointment (null = walk-in), and carries the daily ticket number, priority, status, and one timestamp per lifecycle stage. |
| `dock_assignments` | Which dock a queue entry was sent to. A separate table (not a column) so reassignments keep history; `released_at IS NULL` means the dock is occupied. |
| `queue_entry_events` | Append-only audit trail of every status transition, with the staff user (or null for automated transitions) and optional notes. |

## Queue lifecycle

```mermaid
stateDiagram-v2
    [*] --> waiting: check-in at gate/kiosk (checked_in_at)
    waiting --> called: dispatcher calls truck (called_at)
    called --> at_dock: truck arrives at dock (docked_at)
    called --> no_show: timeout, truck never showed
    at_dock --> in_progress: loading/unloading starts (started_at)
    in_progress --> completed: done (completed_at, then exited_at at gate-out)
    waiting --> cancelled: trucker/staff cancels
    called --> cancelled
```

Appointments follow: `scheduled → confirmed → checked_in → completed`, with `cancelled` and `no_show` as terminal branches. Checking in against an appointment creates a `queue_entry` and moves the appointment to `checked_in`.

## Enum values

Status/type columns are stored as short strings and should be backed by PHP 8.1+ enums in the application layer (`app/Enums/`), cast via `casts()` on each model:

- `DockType`: `inbound`, `outbound`, `both` — `DockStatus`: `available`, `occupied`, `out_of_service`
- `TruckType`: `box`, `flatbed`, `reefer`, `tanker`, `container`, `van`
- `AppointmentPurpose` / `QueuePurpose`: `delivery`, `pickup`
- `AppointmentStatus`: `scheduled`, `confirmed`, `checked_in`, `completed`, `cancelled`, `no_show`
- `QueueStatus`: `waiting`, `called`, `at_dock`, `in_progress`, `completed`, `cancelled`, `no_show`
- `CheckInSource`: `gate`, `kiosk`, `mobile`, `staff`

## Key design decisions

- **Ticket numbering.** `queue_entries` stores `queue_date` + `sequence` + rendered `ticket_number`, unique per `(warehouse_id, queue_date, ticket_number)`. Sequences reset daily per warehouse; generate them inside a `DB::transaction()` with a row lock to avoid duplicates under concurrent check-ins.
- **Queue ordering.** The live board query is `WHERE warehouse_id = ? AND status = 'waiting' ORDER BY priority DESC, sequence ASC`, served by the composite index `(warehouse_id, status, priority, sequence)`.
- **Walk-ins vs. appointments.** `queue_entries.appointment_id` is nullable, so unscheduled arrivals join the same queue and are reportable separately.
- **Lifecycle timestamps on the row, audit in `queue_entry_events`.** Denormalized stage timestamps make wait-time / turnaround KPIs a single-table aggregate; the events table remains the authoritative who-did-what history.
- **Delete behavior is explicit everywhere.** Children of a warehouse cascade; `truckers`/`trucks` referenced by queue history are `restrictOnDelete` (truckers additionally soft-delete); optional references (`carrier_id`, `appointment_id`, user FKs) null on delete.
- **Money-free, but measured.** `capacity_kg` uses `decimal`, never float, per house rules.
- **Multi-warehouse ready.** Every operational table is scoped and indexed by `warehouse_id`. If the system becomes multi-tenant later, add a `tenant_id` to `warehouses`, `carriers`, `truckers`, and `trucks` in a new migration.

## KPI queries this schema supports directly

- Average gate-to-dock wait: `AVG(docked_at - checked_in_at)` grouped by warehouse/day.
- Dock turnaround: `AVG(completed_at - docked_at)`.
- No-show rate per carrier: join `queue_entries` → `truckers` → `carriers`, filter `status = 'no_show'`.
- Current dock occupancy: `dock_assignments WHERE released_at IS NULL`.
