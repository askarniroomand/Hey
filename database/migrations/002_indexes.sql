-- Migration 002: Additional composite indexes for production queries
USE askarn_lmstara;

ALTER TABLE reminders
  ADD INDEX idx_rem_user_status_due (user_id, status, due_at),
  ADD INDEX idx_rem_source (source);

ALTER TABLE notification_logs
  ADD INDEX idx_nlog_status (status);

ALTER TABLE activity_logs
  ADD INDEX idx_alog_action (action);

ALTER TABLE ad_impressions
  ADD INDEX idx_ad_imp_event (ad_id, event, created_at);
