-- Reference SQL for MySQL 8.4.
-- Laravel migrations are the normal installation entry point.
-- Use this only in an empty, isolated schema when demonstrating the routine.
-- Does not replace an existing routine.
DELIMITER $$
CREATE PROCEDURE sp_dashboard_summary(IN active_after BIGINT)
SELECT
    (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS total_users,
    (SELECT COUNT(*) FROM people WHERE deleted_at IS NULL) AS total_people,
    (SELECT COUNT(*) FROM users WHERE locked_at IS NOT NULL AND deleted_at IS NULL) AS locked_users,
    (SELECT COUNT(*) FROM sessions s INNER JOIN users u ON u.id = s.user_id
        WHERE s.last_activity >= active_after AND u.active_session_hash = SHA2(s.id, 256)
        AND u.deleted_at IS NULL AND u.locked_at IS NULL) AS active_sessions,
    (SELECT COUNT(*) FROM audit_events WHERE event = 'auth.login.succeeded') AS total_sessions,
    (SELECT COUNT(*) FROM audit_events WHERE event = 'auth.login.failed') AS failed_login_attempts
$$
DELIMITER ;

-- Example cutoff must match the configured session lifetime.
-- CALL sp_dashboard_summary(UNIX_TIMESTAMP() - 120 * 60);
