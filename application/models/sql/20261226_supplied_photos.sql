-- Supplied WhatsApp photo archive, 26 Dec 2026. Photo identity checked against each product gallery.

-- Existing product IDs, categories, prices, sizes and stock stay unchanged.

-- Add only missing views; keep existing gallery rows and positions.

-- The two updates replace low-resolution sheet extracts with the same supplied rear-view photos.

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-cotton-grey-rear-angle.jpg','dx-wa-20261226-cotton-grey-rear-angle.jpg','DEXTE cotton grey rear angle',7 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-cotton-grey-rear-angle.jpg' WHERE p.id = 31 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-teen-red-back.jpg','dx-wa-20261226-teen-red-back.jpg','DEXTE teen red back',5 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-teen-red-back.jpg' WHERE p.id = 35 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-teen-red-angle.jpg','dx-wa-20261226-teen-red-angle.jpg','DEXTE teen red angle',6 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-teen-red-angle.jpg' WHERE p.id = 35 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-teen-red-standing.jpg','dx-wa-20261226-teen-red-standing.jpg','DEXTE teen red standing',7 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-teen-red-standing.jpg' WHERE p.id = 35 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-cotton-wine-portrait.jpg','dx-wa-20261226-cotton-wine-portrait.jpg','DEXTE cotton wine portrait',6 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-cotton-wine-portrait.jpg' WHERE p.id = 37 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-cotton-wine-side.jpg','dx-wa-20261226-cotton-wine-side.jpg','DEXTE cotton wine side',7 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-cotton-wine-side.jpg' WHERE p.id = 37 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-bamboo-cream-standing.jpg','dx-wa-20261226-bamboo-cream-standing.jpg','DEXTE bamboo cream standing',2 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-bamboo-cream-standing.jpg' WHERE p.id = 38 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-bamboo-cream-back.jpg','dx-wa-20261226-bamboo-cream-back.jpg','DEXTE bamboo cream back',3 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-bamboo-cream-back.jpg' WHERE p.id = 38 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-bamboo-cream-angle.jpg','dx-wa-20261226-bamboo-cream-angle.jpg','DEXTE bamboo cream angle',4 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-bamboo-cream-angle.jpg' WHERE p.id = 38 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-bamboo-black-portrait.jpg','dx-wa-20261226-bamboo-black-portrait.jpg','DEXTE bamboo black portrait',2 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-bamboo-black-portrait.jpg' WHERE p.id = 39 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-bamboo-black-angle.jpg','dx-wa-20261226-bamboo-black-angle.jpg','DEXTE bamboo black angle',3 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-bamboo-black-angle.jpg' WHERE p.id = 39 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-bamboo-black-back-detail.jpg','dx-wa-20261226-bamboo-black-back-detail.jpg','DEXTE bamboo black back detail',4 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-bamboo-black-back-detail.jpg' WHERE p.id = 39 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-bamboo-black-standing.jpg','dx-wa-20261226-bamboo-black-standing.jpg','DEXTE bamboo black standing',5 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-bamboo-black-standing.jpg' WHERE p.id = 39 AND i.id IS NULL;

INSERT INTO tbl_product_images (product_id,image,thumb_image,img_tag,position) SELECT p.id,'dx-wa-20261226-bamboo-black-back.jpg','dx-wa-20261226-bamboo-black-back.jpg','DEXTE bamboo black back',6 FROM tbl_products p LEFT JOIN tbl_product_images i ON i.product_id = p.id AND i.image = 'dx-wa-20261226-bamboo-black-back.jpg' WHERE p.id = 39 AND i.id IS NULL;

UPDATE tbl_product_images SET image = 'dx-wa-20261226-cotton-grey-back.jpg', thumb_image = 'dx-wa-20261226-cotton-grey-back.jpg' WHERE product_id = 31 AND image = 'dx-sheet-cotton-grey-back-v1.jpg';

UPDATE tbl_product_images SET image = 'dx-wa-20261226-cotton-wine-back.jpg', thumb_image = 'dx-wa-20261226-cotton-wine-back.jpg' WHERE product_id = 37 AND image = 'dx-sheet-cotton-wine-back-v1.jpg';
