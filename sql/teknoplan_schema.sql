-- =============================================================================
-- TEKNOPLAN — Skema DDL Shared Database (19 Tabel Ber-prefix teknoplan_*)
-- Kompatibel dengan PostgreSQL / Supabase (Shared DB dengan portal Teknogames)
-- PENTING: Skrip ini HANYA membuat tabel teknoplan_* dan TIDAK menyentuh tabel games.
-- =============================================================================

-- 1. teknoplan_users
CREATE TABLE IF NOT EXISTS teknoplan_users (
    id BIGSERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    avatar_url VARCHAR(255) NULL,
    avatar_color VARCHAR(16) NOT NULL DEFAULT '#ce7c8a',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 2. teknoplan_workspaces
CREATE TABLE IF NOT EXISTS teknoplan_workspaces (
    id BIGSERIAL PRIMARY KEY,
    owner_id BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_tp_workspaces_owner ON teknoplan_workspaces(owner_id);

-- 3. teknoplan_workspace_members
CREATE TABLE IF NOT EXISTS teknoplan_workspace_members (
    workspace_id BIGINT NOT NULL REFERENCES teknoplan_workspaces(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    joined_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (workspace_id, user_id)
);
CREATE INDEX IF NOT EXISTS idx_tp_ws_members_user ON teknoplan_workspace_members(user_id);

-- 4. teknoplan_boards
CREATE TABLE IF NOT EXISTS teknoplan_boards (
    id BIGSERIAL PRIMARY KEY,
    workspace_id BIGINT NOT NULL REFERENCES teknoplan_workspaces(id) ON DELETE CASCADE,
    created_by BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    title VARCHAR(160) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT NULL,
    visibility VARCHAR(20) NOT NULL DEFAULT 'workspace',
    bg_type VARCHAR(20) NOT NULL DEFAULT 'gradient',
    bg_value VARCHAR(255) NOT NULL DEFAULT 'rose-slate',
    is_template BOOLEAN NOT NULL DEFAULT FALSE,
    is_closed BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_tp_boards_workspace ON teknoplan_boards(workspace_id);
CREATE INDEX IF NOT EXISTS idx_tp_boards_closed ON teknoplan_boards(is_closed);

-- 5. teknoplan_board_members
CREATE TABLE IF NOT EXISTS teknoplan_board_members (
    board_id BIGINT NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    is_starred BOOLEAN NOT NULL DEFAULT FALSE,
    last_viewed_at TIMESTAMPTZ NULL,
    PRIMARY KEY (board_id, user_id)
);
CREATE INDEX IF NOT EXISTS idx_tp_board_members_user ON teknoplan_board_members(user_id);
CREATE INDEX IF NOT EXISTS idx_tp_board_members_starred ON teknoplan_board_members(user_id, is_starred);

-- 6. teknoplan_lists
CREATE TABLE IF NOT EXISTS teknoplan_lists (
    id BIGSERIAL PRIMARY KEY,
    board_id BIGINT NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    title VARCHAR(140) NOT NULL,
    position DOUBLE PRECISION NOT NULL DEFAULT 1000.0,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_tp_lists_board_pos ON teknoplan_lists(board_id, position);

-- 7. teknoplan_cards
CREATE TABLE IF NOT EXISTS teknoplan_cards (
    id BIGSERIAL PRIMARY KEY,
    board_id BIGINT NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    list_id BIGINT NOT NULL REFERENCES teknoplan_lists(id) ON DELETE CASCADE,
    created_by BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    position DOUBLE PRECISION NOT NULL DEFAULT 1000.0,
    cover_type VARCHAR(20) NULL,
    cover_value VARCHAR(255) NULL,
    cover_size VARCHAR(10) NOT NULL DEFAULT 'header',
    start_date TIMESTAMPTZ NULL,
    due_date TIMESTAMPTZ NULL,
    is_completed BOOLEAN NOT NULL DEFAULT FALSE,
    is_template BOOLEAN NOT NULL DEFAULT FALSE,
    is_archived BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_tp_cards_board ON teknoplan_cards(board_id);
CREATE INDEX IF NOT EXISTS idx_tp_cards_list_pos ON teknoplan_cards(list_id, position);
CREATE INDEX IF NOT EXISTS idx_tp_cards_due_date ON teknoplan_cards(due_date);

-- 8. teknoplan_board_labels
CREATE TABLE IF NOT EXISTS teknoplan_board_labels (
    id BIGSERIAL PRIMARY KEY,
    board_id BIGINT NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    name VARCHAR(60) NOT NULL DEFAULT '',
    color_hex VARCHAR(16) NOT NULL,
    pattern_type VARCHAR(20) NULL
);
CREATE INDEX IF NOT EXISTS idx_tp_board_labels_board ON teknoplan_board_labels(board_id);

-- 9. teknoplan_card_labels
CREATE TABLE IF NOT EXISTS teknoplan_card_labels (
    card_id BIGINT NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    label_id BIGINT NOT NULL REFERENCES teknoplan_board_labels(id) ON DELETE CASCADE,
    PRIMARY KEY (card_id, label_id)
);

-- 10. teknoplan_card_members
CREATE TABLE IF NOT EXISTS teknoplan_card_members (
    card_id BIGINT NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    assigned_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (card_id, user_id)
);

-- 11. teknoplan_card_watchers
CREATE TABLE IF NOT EXISTS teknoplan_card_watchers (
    card_id BIGINT NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    PRIMARY KEY (card_id, user_id)
);

-- 12. teknoplan_checklists
CREATE TABLE IF NOT EXISTS teknoplan_checklists (
    id BIGSERIAL PRIMARY KEY,
    card_id BIGINT NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    title VARCHAR(120) NOT NULL,
    position DOUBLE PRECISION NOT NULL DEFAULT 1000.0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_tp_checklists_card ON teknoplan_checklists(card_id);

-- 13. teknoplan_checklist_items
CREATE TABLE IF NOT EXISTS teknoplan_checklist_items (
    id BIGSERIAL PRIMARY KEY,
    checklist_id BIGINT NOT NULL REFERENCES teknoplan_checklists(id) ON DELETE CASCADE,
    content VARCHAR(255) NOT NULL,
    is_checked BOOLEAN NOT NULL DEFAULT FALSE,
    position DOUBLE PRECISION NOT NULL DEFAULT 1000.0,
    due_date TIMESTAMPTZ NULL,
    assigned_user_id BIGINT NULL REFERENCES teknoplan_users(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_tp_checklist_items_cl ON teknoplan_checklist_items(checklist_id, position);

-- 14. teknoplan_attachments
CREATE TABLE IF NOT EXISTS teknoplan_attachments (
    id BIGSERIAL PRIMARY KEY,
    card_id BIGINT NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    uploaded_by BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    type VARCHAR(16) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path_or_url TEXT NOT NULL,
    mime_type VARCHAR(100) NULL,
    file_size_bytes BIGINT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_tp_attachments_card ON teknoplan_attachments(card_id);

-- 15. teknoplan_comments_activities
CREATE TABLE IF NOT EXISTS teknoplan_comments_activities (
    id BIGSERIAL PRIMARY KEY,
    board_id BIGINT NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    card_id BIGINT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    entry_type VARCHAR(20) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NULL
);
CREATE INDEX IF NOT EXISTS idx_tp_comments_board ON teknoplan_comments_activities(board_id, created_at);
CREATE INDEX IF NOT EXISTS idx_tp_comments_card ON teknoplan_comments_activities(card_id, created_at);

-- 16. teknoplan_custom_fields
CREATE TABLE IF NOT EXISTS teknoplan_custom_fields (
    id BIGSERIAL PRIMARY KEY,
    board_id BIGINT NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    name VARCHAR(80) NOT NULL,
    field_type VARCHAR(20) NOT NULL,
    options_json TEXT NULL,
    position DOUBLE PRECISION NOT NULL DEFAULT 1000.0
);
CREATE INDEX IF NOT EXISTS idx_tp_custom_fields_board ON teknoplan_custom_fields(board_id, position);

-- 17. teknoplan_custom_field_values
CREATE TABLE IF NOT EXISTS teknoplan_custom_field_values (
    card_id BIGINT NOT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    field_id BIGINT NOT NULL REFERENCES teknoplan_custom_fields(id) ON DELETE CASCADE,
    value_text TEXT NULL,
    PRIMARY KEY (card_id, field_id)
);

-- 18. teknoplan_automation_rules
CREATE TABLE IF NOT EXISTS teknoplan_automation_rules (
    id BIGSERIAL PRIMARY KEY,
    board_id BIGINT NOT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    name VARCHAR(120) NOT NULL,
    trigger_type VARCHAR(40) NOT NULL,
    trigger_config_json TEXT NOT NULL,
    action_type VARCHAR(40) NOT NULL,
    action_config_json TEXT NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE INDEX IF NOT EXISTS idx_tp_automation_board ON teknoplan_automation_rules(board_id, is_active);

-- 19. teknoplan_notifications
CREATE TABLE IF NOT EXISTS teknoplan_notifications (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    actor_id BIGINT NOT NULL REFERENCES teknoplan_users(id) ON DELETE CASCADE,
    board_id BIGINT NULL REFERENCES teknoplan_boards(id) ON DELETE CASCADE,
    card_id BIGINT NULL REFERENCES teknoplan_cards(id) ON DELETE CASCADE,
    notif_type VARCHAR(30) NOT NULL,
    message VARCHAR(255) NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_tp_notifications_user ON teknoplan_notifications(user_id, is_read, created_at);
