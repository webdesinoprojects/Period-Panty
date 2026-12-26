-- Client's circled cards include Bamboo Cotton and Cotton Teen, plus the Cotton
-- collection. Change the display rating only, never ml capacity, prices or stock.
UPDATE tbl_products
SET absorbency_rate = 4
WHERE id IN (30,31,32,35,36,37,38,39,40)
  AND status = '1' AND delete_flag = '0';

-- Replace only the old default/bare category links; preserve later custom CMS links.
UPDATE tbl_slider SET button_link = 'teen.html'
WHERE type = 'Footer' AND title = 'Teenagers'
  AND TRIM(COALESCE(button_link,'')) IN ('','shop','/shop','teen','teen.html');

UPDATE tbl_slider SET button_link = 'cotton.html'
WHERE type = 'Footer' AND title IN ('Working Women','Post Delivery','Urine Incontinence')
  AND TRIM(COALESCE(button_link,'')) IN ('','shop','/shop','cotton','cotton.html');

UPDATE tbl_slider SET button_link = 'seamless.html'
WHERE type = 'Footer' AND title = 'Spotting'
  AND TRIM(COALESCE(button_link,'')) IN ('','shop','/shop','seamless','seamless.html');

UPDATE tbl_slider SET button_link = 'bamboo.html'
WHERE type = 'Footer' AND title = 'Menopause'
  AND TRIM(COALESCE(button_link,'')) IN ('','shop','/shop','bamboo','bamboo.html');

UPDATE tbl_slider SET button_link = 'sports.html'
WHERE type = 'Footer' AND title = 'Sports & Activities'
  AND TRIM(COALESCE(button_link,'')) IN ('','shop','/shop','sports','sports.html');
