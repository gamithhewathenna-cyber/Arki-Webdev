<?php
/**
 * Project detail pages (/project/?p=…): hero, intro, facts, FAQs and gallery,
 * plus starting content for the demo projects.
 * Applied once by app/Migrations.php; the same SQL is in database-update-project-details.sql.
 * Every statement is safe to run again.
 */
return <<<'SQL'
CREATE TABLE IF NOT EXISTS `project_details` (
  `project_id` int(10) unsigned NOT NULL,
  `hero_image` varchar(255) DEFAULT NULL,
  `hero_title` varchar(255) DEFAULT NULL,
  `hero_text` text DEFAULT NULL,
  `intro` text DEFAULT NULL,
  `facts` text DEFAULT NULL,
  `faqs` mediumtext DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` int(10) unsigned NOT NULL,
  `path` varchar(255) NOT NULL,
  `alt` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_project_images` (`project_id`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starting page content for the demo projects (only projects that have none yet)
INSERT IGNORE INTO `project_details` (`project_id`, `hero_image`, `hero_title`, `hero_text`, `intro`, `facts`, `faqs`, `updated_at`)
SELECT p.`id`, p.`image`,
       CONCAT(p.`name`, '\n', 'A Space Built Around Its People.'),
       'From the first conversation to the final chair, we planned, furnished and installed a space that works as hard as the team inside it.',
       'The brief was simple: create an environment that supports focused work, easy collaboration and a genuine sense of welcome - without losing the character of the building.',
       CONCAT('Client | ', COALESCE(p.`eyebrow`, p.`name`), '\nLocation | ', COALESCE(p.`location`, 'Australia'),
              '\nSector | ', COALESCE((SELECT c.`name` FROM `project_categories` c WHERE c.`id` = p.`category_id`), 'Workplace'),
              '\nScope | Space planning; Furniture specification; Delivery & installation; After-care',
              '\nCompleted | 2025'),
       '[{"q":"How long did the project take?","a":"From the first workshop to handover the project took around twelve weeks, with installation completed over two weekends so the team could keep working."},{"q":"Which furniture brands were used?","a":"The fit-out combines Steelcase seating and desking with selected pieces from our local and international partners."},{"q":"Can a similar space be created for our organisation?","a":"Yes. Every project starts with understanding how your people work - get in touch and we will arrange a consultation."},{"q":"Do you look after the furniture after installation?","a":"We stay involved after handover with warranty support, care advice and help adding new pieces as your team grows."}]',
       NOW()
FROM `projects` p;

-- Description text for demo projects that don't have one yet
UPDATE `projects`
SET `summary` = 'We began with workshops to understand how the team spends its day - where people focus, where they meet and where they need to recharge. That shaped a layout with a clear mix of settings, from quiet focus zones to open collaboration areas.\n\nFurniture was selected for comfort, durability and flexibility, so the space can change as the organisation grows. Our team managed delivery and installation end to end, handing over a ready-to-use environment on time and on budget.',
    `updated_at` = NOW()
WHERE (`summary` IS NULL OR `summary` = '')
  AND `slug` IN ('xyz-headquarters', 'harbour-studio', 'riverside-offices', 'northside-grammar', 'collective-hub', 'laneway-cafe', 'westfield-campus', 'wellness-clinic', 'bayview-boutique-hotel');

-- Four gallery photos for each demo project (only projects without photos yet)
INSERT INTO `project_images` (`project_id`, `path`, `alt`, `sort_order`)
SELECT p.`id`, g.`path`, g.`alt`, g.`n`
FROM `projects` p
JOIN (
          SELECT 1 AS n, 'uploads/demo/proj-1.jpg' AS path, 'Lounge with leather sofa beside tall windows' AS alt
    UNION ALL SELECT 2, 'uploads/demo/gal-1.jpg', 'Lounge area with sofa and ottomans'
    UNION ALL SELECT 3, 'uploads/demo/gal-4.jpg', 'Sofa and coffee table'
    UNION ALL SELECT 4, 'uploads/demo/gal-5.jpg', 'Lounge chair in a quiet corner'
) g
WHERE p.`slug` IN ('xyz-headquarters', 'harbour-studio', 'riverside-offices', 'northside-grammar', 'collective-hub', 'laneway-cafe', 'westfield-campus', 'wellness-clinic', 'bayview-boutique-hotel')
  AND NOT EXISTS (SELECT 1 FROM `project_images` x WHERE x.`project_id` = p.`id`);

-- Project cards now open the project page: "View Products" → "View Project" (only if not changed yet)
UPDATE `sections`
SET `data` = JSON_SET(`data`, '$.button_label', 'View Project'), `updated_at` = NOW()
WHERE `page` = 'projects' AND `section_key` = 'project_grid'
  AND JSON_UNQUOTE(JSON_EXTRACT(`data`, '$.button_label')) = 'View Products';
-- Labels used on every project page (only added where missing – edit them in CMS → Projects → Projects Page Texts)
UPDATE `sections`
SET `data` = JSON_INSERT(`data`,
        '$.detail_faq_tagline', 'FAQs',
        '$.detail_faq_heading', 'Frequently Asked Questions',
        '$.detail_products_label', 'View Products Used',
        '$.detail_back_label', 'Back to all projects'),
    `updated_at` = NOW()
WHERE `page` = 'projects' AND `section_key` = 'project_grid';
SQL;
