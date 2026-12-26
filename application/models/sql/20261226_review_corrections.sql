-- Follow-up to the independent review and the user's confirmations.
-- Adult Cotton and Teen remain separate, with their existing prices/copy.
-- Stock remains 100 TOTAL per Teen product, not 100 per size.

-- This supplied portrait is Grey, not Wine. Remove only the wrong gallery
-- associations; keep the original files and every product/order identity.
-- Grey already has this portrait as 1792566790_31_3.jpg (and its Teen copy),
-- so do not add a second copy to either Grey gallery.
DELETE FROM tbl_product_images
WHERE (product_id = 37 AND image = 'dx-wa-20261226-cotton-wine-portrait.jpg')
   OR (image = 'dx-teen-wine-dx-wa-20261226-cotton-wine-portrait.jpg'
       AND product_id IN (SELECT id FROM tbl_products WHERE url_slug = 'teen-period-panty-wine'));

-- The filename is historical; the actual photograph is a front view.
UPDATE tbl_product_images SET img_tag = 'DEXTE Cotton Period Panty - Grey front view'
WHERE product_id = 31 AND image = 'dx-wa-20261226-cotton-grey-rear-angle.jpg';

UPDATE tbl_product_images SET img_tag = 'DEXTE Cotton Teen Period Panty - Grey front view'
WHERE image = 'dx-teen-grey-dx-wa-20261226-cotton-grey-rear-angle.jpg'
  AND product_id IN (SELECT id FROM tbl_products WHERE url_slug = 'teen-period-panty-grey');

-- The circled duplicate is product 28, not either of the sheet's two Sports
-- products (6 and 7). Hide it reversibly, retaining gallery and order history.
UPDATE tbl_products SET status = '0', is_featured = 'no'
WHERE id = 28 AND url_slug = 'dexte-period-shorts-black-2';

-- Remove only our unavailable Navy draft. Do not guess whether the Bamboo
-- photographs show Navy or Black, and do not relabel the existing Bamboo item.
UPDATE tbl_products SET status = '0', is_featured = 'no', delete_flag = '1'
WHERE url_slug = 'teen-period-panty-navy-blue' AND product_code = 'dexte-teen-colours-20261226';
