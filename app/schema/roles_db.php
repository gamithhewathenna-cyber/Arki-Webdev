<?php
/**
 * CMS user roles: admin_users.role (admin / editor / uploader).
 * Existing users become Administrators.
 * Used for database-update-user-roles.sql (phpMyAdmin). The automatic migration
 * does the same check in PHP (app/Migrations.php). Safe to run again.
 */
return <<<'SQL'
SET @has_role := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'role');
SET @sql_role := IF(@has_role = 0, 'ALTER TABLE `admin_users` ADD COLUMN `role` varchar(20) NOT NULL DEFAULT ''admin'' AFTER `display_name`', 'SELECT 1');
PREPARE add_role FROM @sql_role;
EXECUTE add_role;
DEALLOCATE PREPARE add_role;
UPDATE `admin_users` SET `role` = 'admin' WHERE `role` IS NULL OR `role` NOT IN ('admin', 'editor', 'uploader');
SQL;
