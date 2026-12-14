-- ============================================================
-- Lawsubel Enterprise — Provisions Store upgrade
-- Adds per-unit pricing, provision subcategories and a starter
-- catalogue that the admin can edit from the dashboard.
-- Safe to run once on an existing installation.
-- ============================================================

-- 1. Unit / pack size shown next to the price (e.g. "5 kg bag").
ALTER TABLE `products`
    ADD COLUMN `unit` VARCHAR(80) DEFAULT NULL AFTER `sale_price`;

-- 2. Provision subcategories under the existing Provisions & Beverages category.
SET @prov := (SELECT `id` FROM `categories` WHERE `slug` = 'provisions-beverages' LIMIT 1);

INSERT INTO `categories` (`name`, `slug`, `description`, `parent_id`, `display_order`, `is_active`) VALUES
('Foodstuff & Groceries', 'foodstuff-groceries', 'Rice, cooking oil, tinned tomatoes, milk, spaghetti, canned foods and everyday groceries.', @prov, 1, 1),
('Beverages & Drinks', 'beverages-drinks', 'Soft drinks, bottled water, fruit juices, malt drinks and other non-alcoholic beverages.', @prov, 2, 1),
('Wine & Spirits', 'wine-spirits', 'Wine, whiskey, beer and other alcoholic beverages available for retail and events.', @prov, 3, 1),
('Household & Personal Care', 'household-care', 'Soap, washing powder, detergents, toilet rolls and household essentials.', @prov, 4, 1)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `description` = VALUES(`description`),
    `parent_id` = VALUES(`parent_id`),
    `display_order` = VALUES(`display_order`),
    `is_active` = VALUES(`is_active`);

-- 3. Turn the original broad provision entries into concrete, priced products.
UPDATE `products` SET
    `category_id` = (SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries' LIMIT 1),
    `name` = 'Frytol Cooking Oil (5L)',
    `slug` = 'frytol-cooking-oil-5l',
    `short_description` = 'Quality vegetable cooking oil in a 5-litre bottle.',
    `description` = 'Frytol vegetable cooking oil in a family-size 5-litre bottle. Suitable for everyday cooking, frying and baking. Available for retail and bulk purchase.',
    `price` = 165.00, `sale_price` = NULL, `unit` = '5 L bottle', `is_featured` = 1, `display_order` = 1
WHERE `slug` = 'cooking-oil';

UPDATE `products` SET
    `category_id` = (SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries' LIMIT 1),
    `name` = 'Jasmine Rice (25kg)',
    `slug` = 'jasmine-rice-25kg',
    `short_description` = 'Premium long-grain Jasmine rice in a 25kg bag.',
    `description` = 'Premium long-grain Jasmine rice supplied in a 25kg bag. A popular choice for households, restaurants, schools and events. Bulk pricing available.',
    `price` = 420.00, `sale_price` = NULL, `unit` = '25 kg bag', `is_featured` = 1, `display_order` = 2
WHERE `slug` = 'rice';

UPDATE `products` SET
    `category_id` = (SELECT `id` FROM `categories` WHERE `slug` = 'beverages-drinks' LIMIT 1),
    `name` = 'Coca-Cola Soft Drink (Carton of 24)',
    `slug` = 'coca-cola-carton-24',
    `short_description` = 'Chilled Coca-Cola in 350ml cans, carton of 24.',
    `description` = 'A full carton of 24 Coca-Cola cans (350ml each). Ideal for shops, events, offices and family gatherings. Other soft drink brands are also available.',
    `price` = 180.00, `sale_price` = NULL, `unit` = 'carton of 24 x 350 ml', `is_featured` = 1, `display_order` = 1
WHERE `slug` = 'assorted-beverages';

UPDATE `products` SET
    `category_id` = (SELECT `id` FROM `categories` WHERE `slug` = 'wine-spirits' LIMIT 1),
    `name` = 'Red Wine (750ml)',
    `slug` = 'red-wine-750ml',
    `short_description` = 'Smooth red table wine in a 750ml bottle.',
    `description` = 'A smooth, medium-bodied red wine supplied in a 750ml bottle. A good choice for dinners, celebrations and gifts. Ask us about current labels and larger orders.',
    `price` = 120.00, `sale_price` = NULL, `unit` = '750 ml bottle', `is_featured` = 0, `display_order` = 1
WHERE `slug` = 'wine-alcoholic-beverages';

UPDATE `products` SET
    `category_id` = (SELECT `id` FROM `categories` WHERE `slug` = 'household-care' LIMIT 1),
    `name` = 'Key Soap (Bar)',
    `slug` = 'key-soap-bar',
    `short_description` = 'Original Key Soap bar for bathing and general washing.',
    `description` = 'Original Key Soap in a single bar. A trusted household soap for bathing and general washing. Available individually or in bulk cartons.',
    `price` = 8.00, `sale_price` = NULL, `unit` = '1 bar', `is_featured` = 0, `display_order` = 1
WHERE `slug` = 'soap-detergents';

UPDATE `products` SET
    `category_id` = (SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries' LIMIT 1),
    `name` = 'Titus Sardines (125g)',
    `slug` = 'titus-sardines-125g',
    `short_description` = 'Titus sardines in vegetable oil, 125g tin.',
    `description` = 'Titus sardines in vegetable oil, supplied in a 125g tin. A convenient protein for breakfast, rice dishes and stews. Available individually and by the carton.',
    `price` = 15.00, `sale_price` = NULL, `unit` = '125 g tin', `is_featured` = 0, `display_order` = 6
WHERE `slug` = 'sardines-canned-foods';

-- 4. Additional starter products. All prices and units can be edited in the admin panel.
INSERT INTO `products`
(`category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `unit`, `currency`, `availability`, `is_featured`, `is_active`, `display_order`) VALUES
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries' LIMIT 1),
 'Local Rice (5kg)', 'local-rice-5kg',
 'Locally grown rice in a convenient 5kg bag.',
 'Quality locally grown Ghanaian rice supplied in a 5kg bag. A practical size for small households and a good way to support local farmers.',
 75.00, NULL, '5 kg bag', 'GHS', 'in_stock', 1, 1, 3),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries' LIMIT 1),
 'Gino Tinned Tomatoes (400g)', 'gino-tinned-tomatoes-400g',
 'Gino chopped tomatoes in a 400g tin.',
 'Gino chopped tomatoes in a 400g tin, ideal for stews, sauces, rice dishes and soups. Sold individually or by the carton.',
 12.00, NULL, '400 g tin', 'GHS', 'in_stock', 0, 1, 4),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries' LIMIT 1),
 'Gino Tomato Paste (70g)', 'gino-tomato-paste-70g',
 'Concentrated tomato paste sachet, 70g.',
 'Gino concentrated tomato paste in a 70g sachet. Adds colour and rich tomato flavour to stews, soups and sauces.',
 5.00, NULL, '70 g sachet', 'GHS', 'in_stock', 0, 1, 5),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries' LIMIT 1),
 'Ideal Milk (48g Tin)', 'ideal-milk-48g',
 'Ideal evaporated milk, 48g tin.',
 'Ideal evaporated milk in a 48g tin. A handy store-cupboard ingredient for tea, coffee, porridge and desserts.',
 8.00, NULL, '48 g tin', 'GHS', 'in_stock', 0, 1, 7),
((SELECT `id` FROM `categories` WHERE `slug` = 'foodstuff-groceries' LIMIT 1),
 'Spaghetti (500g Pack)', 'spaghetti-500g',
 'Durum wheat spaghetti in a 500g pack.',
 'Quality durum wheat spaghetti in a 500g pack. A quick and filling meal for the family. Available in single packs or bulk cartons.',
 10.00, NULL, '500 g pack', 'GHS', 'in_stock', 0, 1, 8),
((SELECT `id` FROM `categories` WHERE `slug` = 'beverages-drinks' LIMIT 1),
 'Voltic Bottled Water (Pack of 12)', 'voltic-water-1-5l-pack-12',
 'Voltic drinking water, 1.5L bottles, pack of 12.',
 'Voltic natural drinking water in 1.5-litre bottles. Supplied as a pack of 12. Ideal for homes, offices, shops and events.',
 60.00, NULL, 'pack of 12 x 1.5 L', 'GHS', 'in_stock', 1, 1, 2),
((SELECT `id` FROM `categories` WHERE `slug` = 'beverages-drinks' LIMIT 1),
 'Fruit Juice (1L)', 'fruit-juice-1l',
 'Assorted fruit juice in a 1-litre bottle.',
 'Assorted fruit juice in a 1-litre bottle. Ask us about the flavours currently in stock, including orange, pineapple and mixed fruit.',
 25.00, NULL, '1 L bottle', 'GHS', 'in_stock', 0, 1, 3),
((SELECT `id` FROM `categories` WHERE `slug` = 'beverages-drinks' LIMIT 1),
 'Malt Drink (330ml)', 'malt-drink-330ml',
 'Non-alcoholic malt drink in a 330ml bottle.',
 'A refreshing non-alcoholic malt drink supplied in a 330ml bottle. Available individually, in packs or by the crate.',
 12.00, NULL, '330 ml bottle', 'GHS', 'in_stock', 0, 1, 4),
((SELECT `id` FROM `categories` WHERE `slug` = 'wine-spirits' LIMIT 1),
 'Whiskey (750ml)', 'whiskey-750ml',
 'Blended whiskey in a 750ml bottle.',
 'Blended whiskey supplied in a 750ml bottle. Available for retail, gifts and events. Please ask us about the brands currently in stock.',
 350.00, NULL, '750 ml bottle', 'GHS', 'in_stock', 1, 1, 2),
((SELECT `id` FROM `categories` WHERE `slug` = 'wine-spirits' LIMIT 1),
 'Beer (330ml Bottle)', 'beer-330ml',
 'Chilled lager beer in a 330ml bottle.',
 'A cold lager beer in a 330ml bottle. Available individually, in packs or by the crate for events and shops.',
 15.00, NULL, '330 ml bottle', 'GHS', 'in_stock', 0, 1, 3),
((SELECT `id` FROM `categories` WHERE `slug` = 'household-care' LIMIT 1),
 'Omo Washing Powder (1kg)', 'omo-washing-powder-1kg',
 'Omo hand-wash and machine-wash powder, 1kg.',
 'Omo washing powder in a 1kg pack for hand-washing and machine-washing. Tough on stains and gentle on fabrics.',
 30.00, NULL, '1 kg pack', 'GHS', 'in_stock', 1, 1, 2),
((SELECT `id` FROM `categories` WHERE `slug` = 'household-care' LIMIT 1),
 'Liquid Detergent (1L)', 'liquid-detergent-1l',
 'Multi-purpose liquid detergent, 1 litre.',
 'Multi-purpose liquid detergent in a 1-litre bottle for laundry and general household cleaning.',
 28.00, NULL, '1 L bottle', 'GHS', 'in_stock', 0, 1, 3),
((SELECT `id` FROM `categories` WHERE `slug` = 'household-care' LIMIT 1),
 'Toilet Roll (Pack of 10)', 'toilet-roll-pack-10',
 'Soft toilet tissue, pack of 10 rolls.',
 'Soft, absorbent toilet tissue supplied as a pack of 10 rolls. Available for homes, offices, schools and institutions.',
 35.00, NULL, 'pack of 10 rolls', 'GHS', 'in_stock', 0, 1, 4)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `short_description` = VALUES(`short_description`),
    `description` = VALUES(`description`),
    `price` = VALUES(`price`),
    `unit` = VALUES(`unit`),
    `availability` = VALUES(`availability`),
    `is_active` = VALUES(`is_active`);

-- 5. Keep the store category description current.
UPDATE `categories`
SET `description` = 'Everyday foodstuffs, drinks, wine and spirits, and household essentials at competitive retail and wholesale prices.'
WHERE `slug` = 'provisions-beverages';
