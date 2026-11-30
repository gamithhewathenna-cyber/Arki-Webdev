<?php
/**
 * Projects module: projects, project categories, project ↔ product links,
 * newsletter sign-ups, demo content and the "Projects" menu link.
 * Applied once by app/Migrations.php; the same SQL is in database-update-projects.sql.
 * Every statement is safe to run again.
 */
return <<<'SQL'
CREATE TABLE IF NOT EXISTS `project_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(140) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_cat_slug` (`slug`),
  KEY `idx_project_cat_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `projects` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `eyebrow` varchar(150) DEFAULT NULL,
  `location` varchar(150) DEFAULT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `image_alt` varchar(255) DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'published',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_slug` (`slug`),
  KEY `idx_project_list` (`status`,`category_id`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_products` (
  `project_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`project_id`,`product_id`),
  KEY `idx_project_products_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `source` varchar(60) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newsletter_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starting categories
INSERT IGNORE INTO `project_categories` (`name`, `slug`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
('Workplace', 'workplace', 1, 1, NOW(), NOW()),
('Education', 'education', 2, 1, NOW(), NOW()),
('Hospitality', 'hospitality', 3, 1, NOW(), NOW()),
('Healthcare', 'healthcare', 4, 1, NOW(), NOW());

-- Demo projects (only when there are no projects yet – replace them in CMS → Projects)
INSERT INTO `projects` (`name`, `slug`, `eyebrow`, `location`, `category_id`, `image`, `image_alt`, `summary`, `status`, `sort_order`, `created_at`, `updated_at`)
SELECT d.`name`, d.`slug`, d.`eyebrow`, d.`location`, c.`id`, d.`image`, d.`image_alt`, NULL, 'published', d.`n`, NOW(), NOW()
FROM (
          SELECT 1 AS n, 'XYZ Headquarters' AS name, 'xyz-headquarters' AS slug, 'Corporate Fit-Out' AS eyebrow, 'Melbourne, VIC' AS location, 'workplace' AS cat, 'uploads/demo/proj-1.jpg' AS image, 'Lounge with leather sofa beside tall windows' AS image_alt
    UNION ALL SELECT 2, 'Harbour Studio', 'harbour-studio', 'Creative Agency', 'Sydney, NSW', 'workplace', 'uploads/demo/proj-2.jpg', 'Bright stairwell with a lounge chair'
    UNION ALL SELECT 3, 'Riverside Offices', 'riverside-offices', 'Head Office', 'Brisbane, QLD', 'workplace', 'uploads/demo/proj-3.jpg', 'Double-height lounge with large windows'
    UNION ALL SELECT 4, 'Northside Grammar', 'northside-grammar', 'Learning Commons', 'Brisbane, QLD', 'education', 'uploads/demo/gal-1.jpg', 'Lounge area with sofa and ottomans'
    UNION ALL SELECT 5, 'Collective Hub', 'collective-hub', 'Co-Working Space', 'Melbourne, VIC', 'workplace', 'uploads/demo/gal-2.jpg', 'Collaborative breakout space'
    UNION ALL SELECT 6, 'Laneway Café', 'laneway-cafe', 'Hospitality', 'Sydney, NSW', 'hospitality', 'uploads/demo/gal-4.jpg', 'Sofa and coffee table'
    UNION ALL SELECT 7, 'Westfield Campus', 'westfield-campus', 'University', 'Perth, WA', 'education', 'uploads/demo/gal-3.jpg', 'Students working at shared desks'
    UNION ALL SELECT 8, 'Wellness Clinic', 'wellness-clinic', 'Patient Lounge', 'Adelaide, SA', 'healthcare', 'uploads/demo/gal-5.jpg', 'Lounge chair in a quiet corner'
    UNION ALL SELECT 9, 'Bayview Boutique Hotel', 'bayview-boutique-hotel', 'Lobby & Suites', 'Gold Coast, QLD', 'hospitality', 'uploads/demo/insp-2.jpg', 'Curved lounge chair in a dark room'
) d
LEFT JOIN `project_categories` c ON c.`slug` = d.`cat`
WHERE NOT EXISTS (SELECT 1 FROM `projects`);

-- Link a few demo products to the demo projects (only projects that have no products yet)
INSERT IGNORE INTO `project_products` (`project_id`, `product_id`, `sort_order`)
SELECT pr.`id`, p.`id`, p.`id`
FROM `projects` pr
JOIN (SELECT `id` FROM `products` WHERE `status` = 'published' ORDER BY `id` LIMIT 6) p
WHERE pr.`slug` IN ('xyz-headquarters', 'harbour-studio', 'riverside-offices', 'northside-grammar', 'collective-hub', 'laneway-cafe', 'westfield-campus', 'wellness-clinic', 'bayview-boutique-hotel')
  AND NOT EXISTS (SELECT 1 FROM `project_products` x WHERE x.`project_id` = pr.`id`);

-- "Projects" in the header menu and the footer → the new page (only links that are still empty or "#")
UPDATE `section_items` i
JOIN `sections` s ON s.`id` = i.`section_id` AND s.`page` = 'global' AND s.`section_key` IN ('navigation', 'footer_links')
SET i.`data` = JSON_SET(i.`data`, '$.url', 'projects/'), i.`updated_at` = NOW()
WHERE JSON_UNQUOTE(JSON_EXTRACT(i.`data`, '$.label')) IN ('Projects', 'Project', 'Our Projects')
  AND COALESCE(JSON_UNQUOTE(JSON_EXTRACT(i.`data`, '$.url')), '') IN ('', '#');
SQL;
