-- Seed data for Hey / DevDasht
USE askarn_lmstara;
SET NAMES utf8mb4;

-- Roles
INSERT INTO roles (id, name, slug, description, is_system) VALUES
(1, 'مدیر کل', 'super_admin', 'دسترسی کامل سیستم', 1),
(2, 'اپراتور', 'operator', 'مدیریت اعلان و تبلیغات', 1),
(3, 'پشتیبانی', 'support', 'مشاهده کاربران و لاگ', 1)
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Permissions
INSERT INTO permissions (name, slug, module, description) VALUES
('مشاهده داشبورد', 'dashboard.view', 'dashboard', NULL),
('مدیریت کاربران', 'users.manage', 'users', NULL),
('مشاهده کاربران', 'users.view', 'users', NULL),
('مدیریت هشدارها', 'reminders.manage', 'reminders', NULL),
('مدیریت تبلیغات', 'ads.manage', 'ads', NULL),
('مدیریت اعلان', 'notifications.manage', 'notifications', NULL),
('مدیریت نسخه', 'versions.manage', 'versions', NULL),
('مدیریت تنظیمات', 'settings.manage', 'settings', NULL),
('مدیریت API', 'api.manage', 'api', NULL),
('مرکز هوش مصنوعی', 'ai.manage', 'ai', NULL),
('گزارش‌ها', 'reports.view', 'reports', NULL),
('لاگ‌ها', 'logs.view', 'logs', NULL),
('بکاپ', 'backups.manage', 'backups', NULL),
('فایل‌ها', 'files.manage', 'files', NULL),
('نقش‌ها', 'roles.manage', 'roles', NULL),
('دسترسی‌ها', 'permissions.manage', 'permissions', NULL)
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Super admin gets all permissions
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Operator subset
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 2, id FROM permissions WHERE slug IN (
  'dashboard.view','ads.manage','notifications.manage','reports.view','ai.manage'
);

-- Support subset
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 3, id FROM permissions WHERE slug IN (
  'dashboard.view','users.view','logs.view','reports.view'
);

-- Default admin: username admin / password Admin@123456
-- Hash generated with password_hash('Admin@123456', PASSWORD_BCRYPT)
INSERT INTO admin_users (role_id, username, email, password_hash, full_name, is_active)
VALUES (
  1,
  'admin',
  'admin@devdasht.ir',
  '$2y$12$EDQIp.J0Dx1u5W6LIF2Ni.JVSEmN.EXK7C2DyU4qFxIewZF7fUIB2',
  'مدیر سیستم',
  1
) ON DUPLICATE KEY UPDATE full_name=VALUES(full_name);
-- Password: Admin@123456 — change immediately after install

-- System default categories (user_id NULL)
INSERT INTO categories (user_id, name, color, icon, is_default, sort_order) VALUES
(NULL, 'عمومی', '#7C4DFF', 'category', 1, 1),
(NULL, 'کار', '#2196F3', 'work', 1, 2),
(NULL, 'شخصی', '#E91E63', 'person', 1, 3),
(NULL, 'سلامتی', '#4CAF50', 'health', 1, 4),
(NULL, 'تحصیل', '#FF9800', 'school', 1, 5),
(NULL, 'مالی', '#009688', 'money', 1, 6)
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Settings
INSERT INTO settings (key_name, value, type, group_name, is_public) VALUES
('app_name', 'Hey', 'string', 'general', 1),
('brand_name', 'DevDasht', 'string', 'general', 1),
('assistant_name', 'دشتی', 'string', 'ai', 1),
('ai_model_default', 'gpt-4.1-nano', 'string', 'ai', 0),
('ai_model_advanced', 'gpt-4.1-mini', 'string', 'ai', 0),
('ai_daily_limit_user', '50', 'int', 'ai', 0),
('ai_enabled', '1', 'bool', 'ai', 1),
('maintenance_mode', '0', 'bool', 'general', 1),
('min_android_version_code', '1', 'int', 'app', 1),
('ads_enabled', '1', 'bool', 'ads', 1),
('default_theme_color', 'purple', 'string', 'ui', 1),
('support_email', 'support@devdasht.ir', 'string', 'general', 1),
('rate_limit_api', '120', 'int', 'security', 0),
('rate_limit_ai', '20', 'int', 'security', 0),
('jwt_access_ttl', '900', 'int', 'security', 0),
('jwt_refresh_ttl', '2592000', 'int', 'security', 0),
('support_telegram', 'MRROBOT_DT', 'string', 'general', 1),
('support_telegram_url', 'https://t.me/MRROBOT_DT', 'string', 'general', 1)
ON DUPLICATE KEY UPDATE value=VALUES(value);

-- Sample app version
INSERT INTO app_versions (platform, version_name, version_code, force_update, min_supported_code, changelog, is_active)
VALUES ('android', '1.0.0', 1, 0, 1, 'نسخه اولیه Hey — دستیار هوشمند DevDasht', 1)
ON DUPLICATE KEY UPDATE version_name=VALUES(version_name);
