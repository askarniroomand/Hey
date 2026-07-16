-- Migration 003: Stored procedures
USE askarn_lmstara;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_dashboard_user$$
CREATE PROCEDURE sp_dashboard_user(IN p_user_id BIGINT UNSIGNED, IN p_tz VARCHAR(50))
BEGIN
  DECLARE v_now DATETIME;
  SET v_now = UTC_TIMESTAMP();

  -- Today (approx using due_at UTC; client maps TZ)
  SELECT 'today' AS bucket, COUNT(*) AS cnt FROM reminders
  WHERE user_id = p_user_id AND deleted_at IS NULL AND status IN ('pending','snoozed')
    AND DATE(due_at) = DATE(v_now);

  SELECT 'tomorrow' AS bucket, COUNT(*) AS cnt FROM reminders
  WHERE user_id = p_user_id AND deleted_at IS NULL AND status IN ('pending','snoozed')
    AND DATE(due_at) = DATE(DATE_ADD(v_now, INTERVAL 1 DAY));

  SELECT 'week' AS bucket, COUNT(*) AS cnt FROM reminders
  WHERE user_id = p_user_id AND deleted_at IS NULL AND status IN ('pending','snoozed')
    AND due_at BETWEEN v_now AND DATE_ADD(v_now, INTERVAL 7 DAY);

  SELECT 'overdue' AS bucket, COUNT(*) AS cnt FROM reminders
  WHERE user_id = p_user_id AND deleted_at IS NULL AND status IN ('pending','snoozed','missed')
    AND due_at < v_now;
END$$

DROP PROCEDURE IF EXISTS sp_admin_kpi$$
CREATE PROCEDURE sp_admin_kpi()
BEGIN
  SELECT
    (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS total_users,
    (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)) AS online_users,
    (SELECT COUNT(*) FROM reminders WHERE deleted_at IS NULL) AS total_reminders,
    (SELECT COUNT(*) FROM notification_logs WHERE status = 'sent' AND sent_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)) AS notif_sent_24h,
    (SELECT COALESCE(SUM(click_count),0) FROM ads) AS ad_clicks_total;
END$$

DROP PROCEDURE IF EXISTS sp_purge_expired_sessions$$
CREATE PROCEDURE sp_purge_expired_sessions()
BEGIN
  DELETE FROM user_sessions WHERE expires_at < UTC_TIMESTAMP() OR revoked_at IS NOT NULL;
  DELETE FROM admin_sessions WHERE expires_at < UTC_TIMESTAMP();
  DELETE FROM rate_limits WHERE expires_at < UTC_TIMESTAMP();
END$$

DELIMITER ;
