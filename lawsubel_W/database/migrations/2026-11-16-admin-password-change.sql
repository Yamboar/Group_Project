-- Migration: force a password change on first admin login
-- Run this once against an existing Lawsubel database.
-- Fresh installs already include this column through database/schema.sql.

ALTER TABLE `admins`
  ADD COLUMN `must_change_password` TINYINT(1) NOT NULL DEFAULT 1 AFTER `full_name`;

-- Reset the built-in account to the documented temporary password and require a change.
UPDATE `admins`
SET `password_hash` = '$2y$12$1XsT1pFyS.BQBPc29uxSceRtCxwOj1iAuxB2RPDl7Ou9oYaek5FMy',
    `must_change_password` = 1
WHERE `username` = 'admin';

-- Keep the hero buttons working after the path fix.
UPDATE `site_settings` SET `setting_value` = '/services.php' WHERE `setting_key` = 'hero_cta_primary_url' AND `setting_value` = '/services';
UPDATE `site_settings` SET `setting_value` = '/products.php' WHERE `setting_key` = 'hero_cta_secondary_url' AND `setting_value` = '/products';

-- Do not notify a placeholder address; the administrator must set a real inbox.
UPDATE `site_settings`
SET `setting_value` = ''
WHERE `setting_key` = 'admin_email' AND `setting_value` = 'admin@lawsubel.com';

-- Optional sender address for outbound mail (must belong to the site's domain).
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_group`, `label`, `input_type`)
VALUES ('mail_from_email', '', 'email', 'From Email Address (on your domain)', 'email')
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`), `input_type` = VALUES(`input_type`);
