-- Root-cause fix for "manager cannot see item categories in item create form".
-- Problem observed in dump:
-- 1) users.branch_id (manager) = 1
-- 2) default_access.default_id (same manager) = 1
-- 3) item_categories.branch_id = 3 for all categories
--
-- So manager queries branch 1 categories, but categories exist in branch 3.
--
-- Run diagnostics first, then choose ONE option below.

-- =====================
-- Diagnostics
-- =====================
SELECT u.id, u.name, u.email, u.branch_id AS user_branch_id, da.default_id AS default_access_branch_id, u.deleted_at
FROM users u
LEFT JOIN default_access da ON da.user_id = u.id AND da.name = 'branch_id'
ORDER BY u.id;

SELECT branch_id, COUNT(*) AS categories_count
FROM item_categories
GROUP BY branch_id
ORDER BY branch_id;

-- =====================
-- OPTION A (Recommended if manager should manage branch 3):
-- Move manager account to branch 3.
-- =====================
START TRANSACTION;

-- Update active manager by email (adjust email if needed).
UPDATE users
SET branch_id = 3, updated_at = NOW()
WHERE email = 'monchaicafe.a2z@gmail.in'
  AND deleted_at IS NULL;

-- Keep default_access aligned with user branch.
UPDATE default_access
SET default_id = 3, updated_at = NOW()
WHERE user_id = (
    SELECT id FROM users
    WHERE email = 'monchaicafe.a2z@gmail.in'
      AND deleted_at IS NULL
    LIMIT 1
) AND name = 'branch_id';

INSERT INTO default_access (name, user_id, default_id, created_at, updated_at)
SELECT 'branch_id', u.id, 3, NOW(), NOW()
FROM users u
WHERE u.email = 'monchaicafe.a2z@gmail.in'
  AND u.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1
      FROM default_access da
      WHERE da.user_id = u.id AND da.name = 'branch_id'
  )
LIMIT 1;

COMMIT;

-- Optional: ensure branch manager has "settings" permission (permission_id=56, role_id=5).
INSERT INTO role_has_permissions (permission_id, role_id)
SELECT 56, 5
WHERE NOT EXISTS (
    SELECT 1
    FROM role_has_permissions
    WHERE permission_id = 56 AND role_id = 5
);

-- =====================
-- OPTION B (Use if manager must stay in branch 1):
-- Duplicate branch 3 categories into branch 1.
-- =====================
-- START TRANSACTION;
--
-- INSERT INTO item_categories (
--     branch_id, name, slug, description, status, sort,
--     creator_type, creator_id, editor_type, editor_id, created_at, updated_at
-- )
-- SELECT
--     1 AS branch_id,
--     c.name,
--     c.slug,
--     c.description,
--     c.status,
--     c.sort,
--     c.creator_type,
--     c.creator_id,
--     c.editor_type,
--     c.editor_id,
--     NOW(),
--     NOW()
-- FROM item_categories c
-- WHERE c.branch_id = 3
--   AND NOT EXISTS (
--       SELECT 1
--       FROM item_categories x
--       WHERE x.branch_id = 1
--         AND x.name = c.name
--   );
--
-- COMMIT;
