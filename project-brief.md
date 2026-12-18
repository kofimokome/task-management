# Advanced Todo App — Proposed Database Schema

A production-ready relational database schema (designed for PostgreSQL/MySQL) for an advanced todo app. It supports **workspaces/teams**, **nested subtasks**, **recurring rules**, **tags**, **attachments**, **reminders**, **dependencies**, **comments**, and **custom ordering** without requiring expensive full-table updates on drag-and-drop.

---

## 1. Core Users & Workspaces

Even if you launch as a personal app, separating `users` from `workspaces` makes adding shared lists or team collaboration painless later.

```sql
CREATE TABLE users (
    id              UUID PRIMARY KEY,
    email           VARCHAR(255) UNIQUE NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(150) NOT NULL,
    timezone        VARCHAR(64) DEFAULT 'UTC', -- Critical for accurate reminders & recurring tasks
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE workspaces (
    id              UUID PRIMARY KEY,
    owner_id        UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name            VARCHAR(150) NOT NULL,
    is_personal     BOOLEAN DEFAULT TRUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE workspace_members (
    workspace_id    UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
    user_id         UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    role            VARCHAR(32) DEFAULT 'member', -- 'owner', 'admin', 'member', 'viewer'
    joined_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (workspace_id, user_id)
);
```

---

## 2. Projects & Sections (Grouping)

Projects hold tasks (like "Work" or "Groceries"), and sections let users organize a project into boards (Kanban columns) or collapsible lists.

```sql
CREATE TABLE projects (
    id              UUID PRIMARY KEY,
    workspace_id    UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
    name            VARCHAR(150) NOT NULL,
    color_hex       CHAR(7) DEFAULT '#3B82F6',
    view_mode       VARCHAR(20) DEFAULT 'list', -- 'list', 'board', 'calendar'
    is_archived     BOOLEAN DEFAULT FALSE,
    sort_order      DOUBLE PRECISION NOT NULL DEFAULT 1000.0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE sections (
    id              UUID PRIMARY KEY,
    project_id      UUID NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    name            VARCHAR(150) NOT NULL,
    sort_order      DOUBLE PRECISION NOT NULL DEFAULT 1000.0
);
```

---

## 3. Tasks (The Core Table)

* **Self-referencing `parent_task_id`:** Enables infinite nested subtasks.
* **Fractional `sort_order`:** Using `DOUBLE PRECISION` (or LexoRank strings) lets you insert a task between order `1000` and `2000` at `1500` by updating a single row instead of re-indexing the whole list.
* **Recurrence via `rrule`:** Storing an iCalendar `RRULE` string (e.g., `FREQ=WEEKLY;BYDAY=MO,WE,FR`) handles complex repeating schedules cleanly.

```sql
CREATE TABLE tasks (
    id                  UUID PRIMARY KEY,
    workspace_id        UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
    project_id          UUID REFERENCES projects(id) ON DELETE SET NULL, -- NULL = Inbox
    section_id          UUID REFERENCES sections(id) ON DELETE SET NULL,
    parent_task_id      UUID REFERENCES tasks(id) ON DELETE CASCADE,   -- Nested subtasks
    creator_id          UUID NOT NULL REFERENCES users(id),
    assignee_id         UUID REFERENCES users(id) ON DELETE SET NULL,

    title               VARCHAR(500) NOT NULL,
    description         TEXT,
    status              VARCHAR(20) DEFAULT 'todo', -- 'todo', 'in_progress', 'completed', 'cancelled'
    priority            SMALLINT DEFAULT 0,         -- 0=None, 1=Low, 2=Medium, 3=High, 4=Urgent

    start_at            TIMESTAMP NULL,             -- Optional start time for time-blocking
    due_at              TIMESTAMP NULL,             -- Specific due date/time
    is_all_day          BOOLEAN DEFAULT TRUE,
    completed_at        TIMESTAMP NULL,

    rrule               VARCHAR(255) NULL,          -- e.g., 'FREQ=DAILY;INTERVAL=2'
    recurrence_parent_id UUID NULL REFERENCES tasks(id) ON DELETE SET NULL,

    sort_order          DOUBLE PRECISION NOT NULL DEFAULT 1000.0,
    estimated_minutes   INT NULL,                   -- For time tracking / planning
    deleted_at          TIMESTAMP NULL,             -- Soft delete for "Undo" / trash bin
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## 4. Tags (Many-to-Many)

Tags cut across projects (e.g., `@phone`, `@errand`, `@waiting`).

```sql
CREATE TABLE tags (
    id              UUID PRIMARY KEY,
    workspace_id    UUID NOT NULL REFERENCES workspaces(id) ON DELETE CASCADE,
    name            VARCHAR(64) NOT NULL,
    color_hex       CHAR(7) DEFAULT '#6B7280',
    UNIQUE (workspace_id, name)
);

CREATE TABLE task_tags (
    task_id         UUID NOT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    tag_id          UUID NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
    PRIMARY KEY (task_id, tag_id)
);
```

---

## 5. Reminders, Dependencies & Collaboration

Advanced apps go beyond simple due dates by supporting multiple reminders per task, task blockers, comments, and file attachments.

```sql
-- Multiple reminders per task (e.g., 1 day before + 15 mins before)
CREATE TABLE task_reminders (
    id              UUID PRIMARY KEY,
    task_id         UUID NOT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    user_id         UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    remind_at       TIMESTAMP NOT NULL,
    channel         VARCHAR(20) DEFAULT 'push', -- 'push', 'email', 'sms'
    sent_at         TIMESTAMP NULL
);

-- Task dependencies (Task A blocks Task B)
CREATE TABLE task_dependencies (
    task_id             UUID NOT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    depends_on_task_id  UUID NOT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    PRIMARY KEY (task_id, depends_on_task_id),
    CHECK (task_id <> depends_on_task_id)
);

CREATE TABLE task_comments (
    id              UUID PRIMARY KEY,
    task_id         UUID NOT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    user_id         UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body            TEXT NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE task_attachments (
    id              UUID PRIMARY KEY,
    task_id         UUID NOT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    uploader_id     UUID NOT NULL REFERENCES users(id),
    file_name       VARCHAR(255) NOT NULL,
    file_url        TEXT NOT NULL,
    mime_type       VARCHAR(100),
    size_bytes      BIGINT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## 6. Recommended Indexes & Key Design Decisions

To keep queries fast as the table grows:

* **Task list views:** Add a composite index on `(workspace_id, project_id, status, due_at)` for fast Inbox, Today, and Upcoming queries.
* **Subtask loading:** Index `(parent_task_id)` to fetch nested children quickly.
* **Reminder worker:** Add a partial index on `task_reminders (remind_at) WHERE sent_at IS NULL` so background cron/queue jobs only scan unsent notifications.
* **Audit trail:** If you want an "Undo" history or activity feed, add an `activity_logs` table (`id`, `task_id`, `user_id`, `action`, `old_value` JSON, `new_value` JSON, `created_at`).
* **Offline-first sync (optional):** If building a mobile app with local caching (e.g., SQLite/Drift/Isar), add a `version` integer or rely on `updated_at` + `deleted_at` tombstones on every synced table so clients can fetch deltas cleanly.