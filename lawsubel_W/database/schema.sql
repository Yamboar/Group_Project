-- Lawsubel Enterprise Database Schema
-- Version 1.0

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table: admins
-- --------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(80) NOT NULL,
  `email` VARCHAR(180) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `must_change_password` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: categories
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(130) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_slug` (`slug`),
  KEY `fk_category_parent` (`parent_id`),
  CONSTRAINT `fk_category_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: products
-- --------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `short_description` VARCHAR(500) DEFAULT NULL,
  `price` DECIMAL(12,2) DEFAULT NULL,
  `sale_price` DECIMAL(12,2) DEFAULT NULL,
  `unit` VARCHAR(80) DEFAULT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'GHS',
  `availability` ENUM('in_stock','out_of_stock','on_order') NOT NULL DEFAULT 'in_stock',
  `image_path` VARCHAR(300) DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_slug` (`slug`),
  KEY `fk_product_category` (`category_id`),
  KEY `idx_product_active` (`is_active`),
  KEY `idx_product_featured` (`is_featured`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: product_images
-- --------------------------------------------------------
DROP TABLE IF EXISTS `product_images`;
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(300) NOT NULL,
  `alt_text` VARCHAR(200) DEFAULT NULL,
  `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_pimage_product` (`product_id`),
  CONSTRAINT `fk_pimage_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: services
-- --------------------------------------------------------
DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `short_description` VARCHAR(500) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `price_info` VARCHAR(300) DEFAULT NULL,
  `image_path` VARCHAR(300) DEFAULT NULL,
  `icon_class` VARCHAR(80) DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `cta_text` VARCHAR(100) DEFAULT 'Request This Service',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_service_slug` (`slug`),
  KEY `idx_service_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: gallery
-- --------------------------------------------------------
DROP TABLE IF EXISTS `gallery`;
CREATE TABLE `gallery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) DEFAULT NULL,
  `caption` TEXT DEFAULT NULL,
  `image_path` VARCHAR(300) NOT NULL,
  `category` VARCHAR(80) DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: contact_messages
-- --------------------------------------------------------
DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(180) DEFAULT NULL,
  `subject` VARCHAR(300) NOT NULL,
  `message` TEXT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `status` ENUM('unread','read','replied','spam') NOT NULL DEFAULT 'unread',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: faqs
-- --------------------------------------------------------
DROP TABLE IF EXISTS `faqs`;
CREATE TABLE `faqs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question` VARCHAR(500) NOT NULL,
  `answer` TEXT NOT NULL,
  `category` VARCHAR(80) DEFAULT 'General',
  `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_faq_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: site_settings
-- --------------------------------------------------------
DROP TABLE IF EXISTS `site_settings`;
CREATE TABLE `site_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `setting_group` VARCHAR(60) NOT NULL DEFAULT 'general',
  `label` VARCHAR(150) DEFAULT NULL,
  `input_type` VARCHAR(30) NOT NULL DEFAULT 'text',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: login_attempts
-- --------------------------------------------------------
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_ip` (`ip_address`),
  KEY `idx_login_time` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- Seed Data
-- --------------------------------------------------------

-- Default admin — temporary password: Lawsubel@2026
-- The CMS forces a password change on first login before any other admin page opens.
INSERT INTO `admins` (`username`, `email`, `password_hash`, `full_name`, `must_change_password`) VALUES
('admin', 'admin@lawsubel.com', '$2y$12$1XsT1pFyS.BQBPc29uxSceRtCxwOj1iAuxB2RPDl7Ou9oYaek5FMy', 'Site Administrator', 1);

-- Categories (top level)
INSERT INTO `categories` (`name`, `slug`, `description`, `display_order`, `is_active`) VALUES
('Borehole Equipment', 'borehole-equipment', 'Borehole pipes, pumps, accessories, and all borehole-related equipment and supplies.', 1, 1),
('Provisions & Beverages', 'provisions-beverages', 'Everyday foodstuffs, drinks, wine and spirits, and household essentials at competitive retail and wholesale prices.', 2, 1);

-- Provisions store subcategories (children of Provisions & Beverages)
-- Use a variable because MySQL does not allow selecting from the table being inserted into.
SET @provisions_category_id = (SELECT `id` FROM `categories` WHERE `slug` = 'provisions-beverages' LIMIT 1);

INSERT INTO `categories` (`name`, `slug`, `description`, `parent_id`, `display_order`, `is_active`) VALUES
('Foodstuff & Groceries', 'foodstuff-groceries', 'Rice, cooking oil, tinned tomatoes, milk, spaghetti, canned foods and everyday groceries.', @provisions_category_id, 1, 1),
('Beverages & Drinks', 'beverages-drinks', 'Soft drinks, bottled water, fruit juices, malt drinks and other non-alcoholic beverages.', @provisions_category_id, 2, 1),
('Wine & Spirits', 'wine-spirits', 'Wine, whiskey, beer and other alcoholic beverages available for retail and events.', @provisions_category_id, 3, 1),
('Household & Personal Care', 'household-care', 'Soap, washing powder, detergents, toilet rolls and household essentials.', @provisions_category_id, 4, 1);

-- Services
INSERT INTO `services` (`name`, `slug`, `short_description`, `description`, `price_info`, `icon_class`, `is_featured`, `display_order`, `cta_text`) VALUES
('Borehole Drilling', 'borehole-drilling', 'Professional borehole drilling for homes, schools, farms, churches, and businesses across the Bono Region.', 'Lawsubel Enterprise provides professional borehole drilling services using modern equipment and experienced technicians. We serve individual households, farms, schools, churches, NGOs, businesses, and government institutions across Sampa, the Bono Region, and surrounding areas including Côte d\'Ivoire. Our drilling team handles site assessment, drilling, casing, and testing to deliver a reliable water source tailored to your needs. Contact us for a site assessment and quotation.', 'Contact us for a quotation', 'fas fa-tint', 1, 1, 'Request Borehole Drilling'),
('Pump Installation', 'pump-installation', 'Supply and installation of submersible and hand pumps for boreholes of all sizes.', 'We supply and install high-quality submersible pumps, hand pumps, and solar-powered pumps suitable for different borehole depths and usage requirements. Whether you need a pump for a small household borehole or a large institutional installation, our team will recommend and install the right pump for your needs. We also supply the necessary electrical connections, rising pipes, and control panels.', 'Contact us for pricing', 'fas fa-pump-soap', 1, 2, 'Request Pump Installation'),
('Polytank Stand Construction', 'polytank-stand-construction', 'Construction and mounting of durable polytank stands following borehole drilling or for standalone water storage.', 'After borehole drilling, many clients require a sturdy polytank stand to elevate their water storage tank for gravity-fed distribution. Lawsubel Enterprise designs and constructs durable polytank stands using quality materials appropriate for the size and weight of your tank. We handle both construction from scratch and mounting of pre-fabricated stands.', 'Contact us for pricing', 'fas fa-warehouse', 1, 3, 'Request Stand Construction'),
('Borehole Equipment Supply', 'borehole-equipment-supply', 'Sale of borehole pipes, casings, pumps, fittings, and all borehole accessories.', 'We stock and sell a wide range of borehole pipes, casings, rising mains, pump fittings, control valves, electrical cables, and other accessories needed for borehole installation and maintenance. Our products are competitively priced and available for purchase separately or as part of a complete drilling and installation package. We supply contractors, households, NGOs, and institutions throughout the region.', 'See our products page for pricing', 'fas fa-tools', 1, 4, 'View Borehole Equipment');

-- Sample products — Borehole Equipment
INSERT INTO `products` (`category_id`, `name`, `slug`, `short_description`, `description`, `price`, `availability`, `is_featured`, `display_order`) VALUES
(1, 'Submersible Borehole Pump', 'submersible-borehole-pump', 'High-efficiency submersible pump suitable for boreholes up to 100m deep.', 'A reliable submersible pump designed for clean water extraction from deep boreholes. Available in various capacities from 0.37kW to 2.2kW. Suitable for households, farms, schools, and commercial installations. Contact us for the exact model and capacity that suits your borehole depth and water demand.', NULL, 'in_stock', 1, 1),
(1, 'PVC Borehole Casing Pipe', 'pvc-borehole-casing-pipe', 'High-strength PVC casing pipes for borehole lining. Available in multiple diameters.', 'Premium quality PVC borehole casing pipes used to line the borehole and prevent collapse. Available in 4-inch, 6-inch, and 8-inch diameters, sold in standard lengths. These pipes are resistant to corrosion and chemicals and have a long service life suitable for the Ghanaian soil and water conditions.', NULL, 'in_stock', 1, 2),
(1, 'Hand Pump (Afridev Model)', 'hand-pump-afridev', 'Manual hand pump suitable for community boreholes and areas without electricity.', 'The Afridev hand pump is widely used across West Africa and is well-suited for community boreholes, rural households, schools, and farms without reliable electricity supply. It is durable, maintainable using locally available parts, and can be installed on boreholes up to 45 metres deep. Contact us for supply and installation.', NULL, 'in_stock', 1, 3),
(1, 'Rising Main Pipe (GI)', 'rising-main-pipe-gi', 'Galvanized iron rising main pipes for connecting the pump to the surface.', 'Galvanized iron rising main pipes used to connect a submersible pump to the surface delivery point. Available in standard thread sizes and lengths. We stock a range of connectors, couplings, and fittings to complete your borehole installation.', NULL, 'in_stock', 0, 4);

-- Sample products — Provisions store (prices are starter values, editable in the admin panel)
INSERT INTO `products` (`category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `unit`, `availability`, `is_featured`, `display_order`) VALUES
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries'), 'Frytol Cooking Oil (5L)', 'frytol-cooking-oil-5l', 'Quality vegetable cooking oil in a 5-litre bottle.', 'Frytol vegetable cooking oil in a family-size 5-litre bottle. Suitable for everyday cooking, frying and baking. Available for retail and bulk purchase.', 165.00, NULL, '5 L bottle', 'in_stock', 1, 1),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries'), 'Jasmine Rice (25kg)', 'jasmine-rice-25kg', 'Premium long-grain Jasmine rice in a 25kg bag.', 'Premium long-grain Jasmine rice supplied in a 25kg bag. A popular choice for households, restaurants, schools and events. Bulk pricing available.', 420.00, NULL, '25 kg bag', 'in_stock', 1, 2),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries'), 'Local Rice (5kg)', 'local-rice-5kg', 'Locally grown rice in a convenient 5kg bag.', 'Quality locally grown Ghanaian rice supplied in a 5kg bag. A practical size for small households and a good way to support local farmers.', 75.00, NULL, '5 kg bag', 'in_stock', 1, 3),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries'), 'Gino Tinned Tomatoes (400g)', 'gino-tinned-tomatoes-400g', 'Gino chopped tomatoes in a 400g tin.', 'Gino chopped tomatoes in a 400g tin, ideal for stews, sauces, rice dishes and soups. Sold individually or by the carton.', 12.00, NULL, '400 g tin', 'in_stock', 0, 4),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries'), 'Gino Tomato Paste (70g)', 'gino-tomato-paste-70g', 'Concentrated tomato paste sachet, 70g.', 'Gino concentrated tomato paste in a 70g sachet. Adds colour and rich tomato flavour to stews, soups and sauces.', 5.00, NULL, '70 g sachet', 'in_stock', 0, 5),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries'), 'Titus Sardines (125g)', 'titus-sardines-125g', 'Titus sardines in vegetable oil, 125g tin.', 'Titus sardines in vegetable oil, supplied in a 125g tin. A convenient protein for breakfast, rice dishes and stews. Available individually and by the carton.', 15.00, NULL, '125 g tin', 'in_stock', 0, 6),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries'), 'Ideal Milk (48g Tin)', 'ideal-milk-48g', 'Ideal evaporated milk, 48g tin.', 'Ideal evaporated milk in a 48g tin. A handy store-cupboard ingredient for tea, coffee, porridge and desserts.', 8.00, NULL, '48 g tin', 'in_stock', 0, 7),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries'), 'Spaghetti (500g Pack)', 'spaghetti-500g', 'Durum wheat spaghetti in a 500g pack.', 'Quality durum wheat spaghetti in a 500g pack. A quick and filling meal for the family. Available in single packs or bulk cartons.', 10.00, NULL, '500 g pack', 'in_stock', 0, 8),
((SELECT `id` FROM `categories` WHERE `slug` = 'beverages-drinks'), 'Coca-Cola Soft Drink (Carton of 24)', 'coca-cola-carton-24', 'Chilled Coca-Cola in 350ml cans, carton of 24.', 'A full carton of 24 Coca-Cola cans (350ml each). Ideal for shops, events, offices and family gatherings. Other soft drink brands are also available.', 180.00, NULL, 'carton of 24 x 350 ml', 'in_stock', 1, 1),
((SELECT `id` FROM `categories` WHERE `slug` = 'beverages-drinks'), 'Voltic Bottled Water (Pack of 12)', 'voltic-water-1-5l-pack-12', 'Voltic drinking water, 1.5L bottles, pack of 12.', 'Voltic natural drinking water in 1.5-litre bottles. Supplied as a pack of 12. Ideal for homes, offices, shops and events.', 60.00, NULL, 'pack of 12 x 1.5 L', 'in_stock', 1, 2),
((SELECT `id` FROM `categories` WHERE `slug` = 'beverages-drinks'), 'Fruit Juice (1L)', 'fruit-juice-1l', 'Assorted fruit juice in a 1-litre bottle.', 'Assorted fruit juice in a 1-litre bottle. Ask us about the flavours currently in stock, including orange, pineapple and mixed fruit.', 25.00, NULL, '1 L bottle', 'in_stock', 0, 3),
((SELECT `id` FROM `categories` WHERE `slug` = 'beverages-drinks'), 'Malt Drink (330ml)', 'malt-drink-330ml', 'Non-alcoholic malt drink in a 330ml bottle.', 'A refreshing non-alcoholic malt drink supplied in a 330ml bottle. Available individually, in packs or by the crate.', 12.00, NULL, '330 ml bottle', 'in_stock', 0, 4),
((SELECT `id` FROM `categories` WHERE `slug` = 'wine-spirits'), 'Red Wine (750ml)', 'red-wine-750ml', 'Smooth red table wine in a 750ml bottle.', 'A smooth, medium-bodied red wine supplied in a 750ml bottle. A good choice for dinners, celebrations and gifts. Ask us about current labels and larger orders.', 120.00, NULL, '750 ml bottle', 'in_stock', 0, 1),
((SELECT `id` FROM `categories` WHERE `slug` = 'wine-spirits'), 'Whiskey (750ml)', 'whiskey-750ml', 'Blended whiskey in a 750ml bottle.', 'Blended whiskey supplied in a 750ml bottle. Available for retail, gifts and events. Please ask us about the brands currently in stock.', 350.00, NULL, '750 ml bottle', 'in_stock', 1, 2),
((SELECT `id` FROM `categories` WHERE `slug` = 'wine-spirits'), 'Beer (330ml Bottle)', 'beer-330ml', 'Chilled lager beer in a 330ml bottle.', 'A cold lager beer in a 330ml bottle. Available individually, in packs or by the crate for events and shops.', 15.00, NULL, '330 ml bottle', 'in_stock', 0, 3),
((SELECT `id` FROM `categories` WHERE `slug` = 'household-care'), 'Key Soap (Bar)', 'key-soap-bar', 'Original Key Soap bar for bathing and general washing.', 'Original Key Soap in a single bar. A trusted household soap for bathing and general washing. Available individually or in bulk cartons.', 8.00, NULL, '1 bar', 'in_stock', 0, 1),
((SELECT `id` FROM `categories` WHERE `slug` = 'household-care'), 'Omo Washing Powder (1kg)', 'omo-washing-powder-1kg', 'Omo hand-wash and machine-wash powder, 1kg.', 'Omo washing powder in a 1kg pack for hand-washing and machine-washing. Tough on stains and gentle on fabrics.', 30.00, NULL, '1 kg pack', 'in_stock', 1, 2),
((SELECT `id` FROM `categories` WHERE `slug` = 'household-care'), 'Liquid Detergent (1L)', 'liquid-detergent-1l', 'Multi-purpose liquid detergent, 1 litre.', 'Multi-purpose liquid detergent in a 1-litre bottle for laundry and general household cleaning.', 28.00, NULL, '1 L bottle', 'in_stock', 0, 3),
((SELECT `id` FROM `categories` WHERE `slug` = 'household-care'), 'Toilet Roll (Pack of 10)', 'toilet-roll-pack-10', 'Soft toilet tissue, pack of 10 rolls.', 'Soft, absorbent toilet tissue supplied as a pack of 10 rolls. Available for homes, offices, schools and institutions.', 35.00, NULL, 'pack of 10 rolls', 'in_stock', 0, 4);

-- FAQs
INSERT INTO `faqs` (`question`, `answer`, `category`, `display_order`, `is_active`) VALUES
('What areas does Lawsubel Enterprise serve for borehole drilling?', 'Lawsubel Enterprise is based in Sampa in the Bono Region of Ghana. We provide borehole drilling and related services throughout the Bono Region, including surrounding areas, as well as customers in Côte d\'Ivoire. Contact us to confirm coverage in your specific location.', 'Borehole Services', 1, 1),
('How do I request a borehole drilling service?', 'You can contact us directly by calling our business phone number, sending a WhatsApp message, or filling in the contact form on this website. We will arrange a site assessment and provide you with a detailed quotation based on your location, water requirements, and site conditions.', 'Borehole Services', 2, 1),
('What is included in your borehole drilling service?', 'Our borehole drilling service includes site assessment, drilling to the required depth, borehole casing installation, development, and basic testing. Pump installation, polytank stand construction, and other accessories can be included as separate items in your quotation. Contact us to discuss a package that meets your exact needs.', 'Borehole Services', 3, 1),
('Do you sell borehole equipment separately without drilling?', 'Yes. Lawsubel Enterprise sells borehole pipes, pumps, casings, rising mains, fittings, and other borehole accessories separately. You can purchase the equipment you need even if you are not using our drilling service. Visit our Products page or contact us for pricing and availability.', 'Borehole Products', 4, 1),
('Can I buy provisions in bulk or wholesale quantities?', 'Yes. We supply provisions and beverages at both retail and wholesale prices. We supply households, businesses, schools, churches, hotels, and other institutions. Contact us via WhatsApp, phone, or email to discuss bulk orders and pricing for the items you need.', 'Provisions', 5, 1),
('How can I check current prices for products?', 'Product prices change with market conditions. The most current prices are always available directly from us. Contact us by WhatsApp, phone, or email and we will provide current pricing for any product or service. We are committed to offering the most competitive prices in the region.', 'General', 6, 1),
('Is Lawsubel Enterprise a registered business?', 'Lawsubel Enterprise is a legitimate business based in Sampa, Bono Region, Ghana. For specific registration and documentation queries, please contact us directly.', 'General', 7, 1),
('What payment methods do you accept?', 'We accept cash and mobile money payments. Contact us directly to confirm available payment arrangements for large orders or service contracts.', 'General', 8, 1);

-- Site Settings
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_group`, `label`, `input_type`) VALUES
('site_name', 'Lawsubel Enterprise', 'general', 'Site / Business Name', 'text'),
('site_tagline', 'Your Trusted Partner for Borehole Services & Quality Provisions', 'general', 'Site Tagline', 'text'),
('site_description', 'Lawsubel Enterprise provides professional borehole drilling, borehole equipment supply, pump installation, and polytank stand construction services, as well as quality provisions and beverages throughout the Bono Region of Ghana and Côte d\'Ivoire.', 'general', 'Site Description (for SEO)', 'textarea'),
('logo_path', '', 'general', 'Logo Image Path', 'text'),
('favicon_path', '', 'general', 'Favicon Path', 'text'),
('business_phone', '', 'contact', 'Business Phone Number', 'text'),
('business_whatsapp', '', 'contact', 'WhatsApp Number (with country code, e.g. 233XXXXXXXXX)', 'text'),
('business_email', '', 'contact', 'Business Email Address', 'email'),
('business_address', 'Sampa, Bono Region, Ghana', 'contact', 'Physical Address', 'text'),
('service_area', 'Sampa and throughout the Bono Region of Ghana, surrounding regions, and Côte d\'Ivoire', 'contact', 'Service Area Description', 'textarea'),
('hero_heading', 'Borehole Drilling & Quality Provisions', 'homepage', 'Hero Section Heading', 'text'),
('hero_subheading', 'Professional borehole drilling, pumps, and equipment — plus a wide range of provisions and beverages. Based in Sampa, serving the Bono Region and beyond.', 'homepage', 'Hero Section Subheading', 'textarea'),
('hero_cta_primary_text', 'Request a Service', 'homepage', 'Hero Primary Button Text', 'text'),
('hero_cta_primary_url', '/services.php', 'homepage', 'Hero Primary Button URL', 'text'),
('hero_cta_secondary_text', 'Visit Provisions Store', 'homepage', 'Hero Secondary Button Text', 'text'),
('hero_cta_secondary_url', '/provisions.php', 'homepage', 'Hero Secondary Button URL', 'text'),
('about_intro', 'Lawsubel Enterprise is a Sampa-based company serving households, businesses, farms, schools, churches, NGOs, and institutions across the Bono Region of Ghana and Côte d\'Ivoire. We specialize in professional borehole drilling, borehole equipment supply, and the sale of quality provisions and beverages. Our commitment to low prices, quality service, and fast delivery has built the trust of our customers throughout the region.', 'about', 'Company Introduction', 'textarea'),
('about_history', 'Lawsubel Enterprise was established to bring professional, affordable borehole and water solutions to communities across the Bono Region, alongside a convenient supply of quality household provisions. We have grown through word-of-mouth and a consistent track record of satisfied customers.', 'about', 'Company History', 'textarea'),
('about_mission', 'To provide reliable, affordable borehole drilling, water solutions, and quality provisions to households, businesses, and institutions across the Bono Region and beyond — delivered with professionalism, speed, and care.', 'about', 'Mission Statement', 'textarea'),
('about_vision', 'To be the most trusted provider of borehole services and provisions in the Bono Region, known for fair prices, quality work, and excellent customer service.', 'about', 'Vision Statement', 'textarea'),
('about_values', 'Integrity — we are honest and transparent in all our dealings.\nAffordability — we offer the most competitive prices in the region.\nQuality — we do not compromise on the quality of our work or products.\nReliability — we show up and deliver as promised.\nCommunity — we are invested in the development of the communities we serve.', 'about', 'Company Values', 'textarea'),
('facebook_url', '', 'social', 'Facebook Page URL', 'url'),
('instagram_url', '', 'social', 'Instagram Profile URL', 'url'),
('twitter_url', '', 'social', 'Twitter/X Profile URL', 'url'),
('youtube_url', '', 'social', 'YouTube Channel URL', 'url'),
('admin_email', '', 'email', 'Admin Notification Email', 'email'),
('mail_from_email', '', 'email', 'From Email Address (on your domain)', 'email'),
('mail_from_name', 'Lawsubel Enterprise Website', 'email', 'Mail From Name', 'text'),
('contact_form_enabled', '1', 'email', 'Enable Contact Form', 'checkbox');
