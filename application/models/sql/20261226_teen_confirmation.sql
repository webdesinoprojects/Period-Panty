-- Client message + voice notes, 26 Dec 2026: Teen singles Rs.550; stock 100;
-- Bamboo shows Black only. Further Teen colour mapping is kept separate.
-- Stock is 100 TOTAL per Teen product, allocated over XS/S/M/L/XL (20 each).
-- Keep variation IDs for order history; no combo prices or stock are changed.
UPDATE tbl_products
SET price = 550.00, special_price = 0.00, discount = 0, qty = 100
WHERE id = 35 AND status = '1' AND delete_flag = '0';

UPDATE tbl_product_variation
SET price = NULL, qty = CASE WHEN UPPER(size) IN ('XS','S','M','L','XL') THEN 20 ELSE 0 END
WHERE product_id = 35;

INSERT INTO tbl_product_variation (product_id,size,sku,qty,price)
SELECT product.id,sizes.size,CONCAT('TEEN-',product.id,'-',sizes.size),20,NULL
FROM tbl_products product
JOIN (SELECT 'XS' AS size UNION ALL SELECT 'S' UNION ALL SELECT 'M' UNION ALL SELECT 'L' UNION ALL SELECT 'XL') sizes
LEFT JOIN tbl_product_variation existing ON existing.product_id = product.id AND UPPER(existing.size) = sizes.size
WHERE product.id = 35 AND existing.id IS NULL;

-- Reversible: remove Cream from public sale, without deleting its images,
-- variations, product identity or order references. Do not invent a new Teen
-- identity for it until the client's Cream/Grey clarification is received.
UPDATE tbl_products
SET status = '0', is_featured = 'no'
WHERE id = 38 AND cat_id = (SELECT id FROM tbl_categories WHERE url_slug = 'bamboo' LIMIT 1);
