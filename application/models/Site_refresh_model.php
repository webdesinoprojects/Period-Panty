<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Site_refresh_model extends CI_Model
{
    private $update_warning = NULL;

    // One-time content migration. Subsequent CMS edits are never overwritten.
    public function initialize()
    {
        $this->update_warning = NULL;
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        try {
            return $this->apply_updates();
        } catch (Throwable $error) {
            $this->record_failure('catalogue_update', $error->getMessage());
            return FALSE;
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public function get_update_warning()
    {
        return $this->update_warning;
    }

    private function record_failure($key, $detail)
    {
        $this->update_warning = array('migration' => $key, 'time' => date('Y-m-d H:i:s'));
        $message = 'DEXTE catalogue update failed [' . $key . ']: ' . str_replace(array("\r", "\n"), ' ', $detail);
        log_message('error', $message);
        // config.log_threshold is 0 on this installation. Always record these
        // failures in PHP/Apache's server error log as well (docker logs).
        // Detailed errors never enter customer pages or payment responses.
        @error_log($message);
    }

    private function apply_updates()
    {
        $migrations = array(
            '20261028_collections_contact_v1' => '20261028_collections_contact.sql',
            '20261028_needs_lifestyle_v1' => '20261028_needs_lifestyle.sql',
            '20261028_combo_gallery_teen_copy_v1' => '20261028_combo_gallery_teen_copy.sql',
            '20261028_teen_combo_approved_v1' => '20261028_teen_combo_approved.sql',
            '20261029_seamless_range_v1' => '20261029_seamless_range.sql',
            '20261029_sheet_copy_v1' => '20261029_sheet_copy.sql',
            '20261030_sheet_catalogue_v1' => '20261030_sheet_catalogue.sql',
            '20261031_featured_mix_v1' => '20261031_featured_mix.sql',
            '20261031_shorts_identity_v1' => '20261031_shorts_identity.sql',
            '20261031_sports_split_v1' => '20261031_sports_split.sql',
            '20261031_cotton_youth_sizes_v1' => '20261031_cotton_youth_sizes.sql',
            '20261101_razorpay_columns_v1' => '20261101_razorpay_columns.sql',
            '20261106_cotton_black_gallery_v1' => '20261106_cotton_black_gallery.sql',
            '20261106_cotton_absorbency_v1' => '20261106_cotton_absorbency.sql',
            '20261106_sports_sheet_pair_v1' => '20261106_sports_sheet_pair.sql',
            '20261106_sports_period_shorts_second_v1' => '20261106_sports_period_shorts_second.sql',
        );
        foreach ($migrations as $key => $filename) {
            if (!$this->apply($key, $filename)) { return FALSE; }
        }
        // These changes depend on one another. Commit their pending SQL and
        // markers together so Cream cannot disappear if the Teen step fails.
        return $this->apply_catalogue_batch(array(
            '20261226_cotton_links_v1' => '20261226_cotton_links.sql',
            '20261226_supplied_photos_v1' => '20261226_supplied_photos.sql',
            '20261226_teen_confirmation_v1' => '20261226_teen_confirmation.sql',
            '20261226_teen_colours_v1' => '20261226_teen_colours.sql',
            '20261226_review_corrections_v1' => '20261226_review_corrections.sql',
        ));
    }

    private function apply_catalogue_batch($migrations)
    {
        $this->update_warning = NULL;
        $table = 'tbl_site_refresh_migrations';
        $pending = array();
        foreach ($migrations as $key => $filename) {
            if (!$this->db->table_exists($table) || !$this->db->where('migration', $key)->count_all_results($table)) {
                $pending[$key] = $filename;
            }
        }
        if (!$pending) { return TRUE; }
        $current_key = key($pending);
        $lock = 'dx_site_refresh_' . sha1($this->db->database);
        $query = $this->db->query('SELECT GET_LOCK(?, 10) AS acquired', array($lock));
        $result = $query ? $query->row() : NULL;
        if (!$result || (int) $result->acquired !== 1) {
            $this->record_failure($current_key, 'Could not acquire the catalogue update lock.');
            return FALSE;
        }
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        try {
            if (!$this->db->query('CREATE TABLE IF NOT EXISTS ' . $table . ' (migration VARCHAR(100) PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB') || !$this->db->trans_begin()) {
                throw new RuntimeException('Cannot begin catalogue update.');
            }
            foreach ($pending as $key => $filename) {
                $current_key = $key;
                // Recheck after acquiring the lock; another request may have finished.
                if (!$this->db->where('migration', $key)->count_all_results($table)) {
                    $this->run_content_sql($key, $filename);
                }
            }
            if (!$this->db->trans_status() || !$this->db->trans_commit()) {
                throw new RuntimeException('Cannot commit catalogue update.');
            }
            return TRUE;
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            $this->record_failure($current_key, $error->getMessage());
            return FALSE;
        } finally {
            $this->db->db_debug = $debug;
            $this->db->query('SELECT RELEASE_LOCK(?)', array($lock));
        }
    }

    private function run_content_sql($key, $filename)
    {
        $sql = @file_get_contents(__DIR__ . '/sql/' . $filename);
        if ($sql === FALSE) { throw new RuntimeException('Missing site content migration.'); }
        $this->check_targets($key);
        foreach (preg_split('/;\s*(?:\r?\n|$)/', trim($sql)) as $statement) {
            if (trim($statement) !== '' && !$this->db->query($statement)) {
                throw new RuntimeException('Site content migration failed: ' . $key);
            }
        }
        $this->check_result($key);
        if (!$this->db->insert('tbl_site_refresh_migrations', array('migration' => $key, 'applied_at' => date('Y-m-d H:i:s'))) || !$this->db->trans_status()) {
            throw new RuntimeException('Cannot record site content migration: ' . $key);
        }
    }

    private function apply($key, $filename)
    {
        static $done = array();
        if (isset($done[$key])) { return TRUE; }
        $table = 'tbl_site_refresh_migrations';
        if ($this->db->table_exists($table) && $this->db->where('migration', $key)->count_all_results($table)) {
            $done[$key] = TRUE; return TRUE;
        }
        $lock = 'dx_site_refresh_' . sha1($this->db->database);
        $query = $this->db->query('SELECT GET_LOCK(?, 10) AS acquired', array($lock));
        $result = $query ? $query->row() : NULL;
        if (!$result || (int) $result->acquired !== 1) {
            $this->record_failure($key, 'Could not acquire the catalogue update lock.');
            return FALSE;
        }
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        try {
            if (!$this->db->query('CREATE TABLE IF NOT EXISTS ' . $table . ' (migration VARCHAR(100) PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB')) {
                throw new RuntimeException('Cannot initialize site content migration.');
            }
            if ($this->db->where('migration', $key)->count_all_results($table)) { $done[$key] = TRUE; return TRUE; }
            if ($key === '20261101_razorpay_columns_v1') {
                $this->load->dbforge();
                $columns = array(
                    'razorpay_order_id' => array('type' => 'VARCHAR', 'constraint' => 64, 'default' => ''),
                    'razorpay_payment_id' => array('type' => 'VARCHAR', 'constraint' => 64, 'default' => ''),
                    'amount_paise' => array('type' => 'INT', 'constraint' => 11, 'default' => 0),
                    'payment_verified_at' => array('type' => 'DATETIME', 'null' => TRUE),
                );
                foreach ($columns as $name => $definition) {
                    if (!$this->db->field_exists($name, 'tbl_order')
                        && !$this->dbforge->add_column('tbl_order', array($name => $definition))) {
                        throw new RuntimeException('Cannot add ' . $name . ' to tbl_order.');
                    }
                }
                // The callback finds the order by this column on every payment.
                $this->db->query('CREATE INDEX dx_order_razorpay ON tbl_order (razorpay_order_id)');
            }
            if ($key === '20261028_collections_contact_v1' && !$this->db->field_exists('email_secondary', 'tbl_setting')) {
                $this->load->dbforge();
                if (!$this->dbforge->add_column('tbl_setting', array('email_secondary' => array('type' => 'VARCHAR', 'constraint' => 254, 'default' => '')))) {
                    throw new RuntimeException('Cannot add secondary contact email.');
                }
            }
            $sql = @file_get_contents(__DIR__ . '/sql/' . $filename);
            if ($sql === FALSE) { throw new RuntimeException('Missing site content migration.'); }
            if (!$this->db->trans_begin()) {
                throw new RuntimeException('Cannot begin site content migration.');
            }
            $this->check_targets($key);
            foreach (preg_split('/;\s*(?:\r?\n|$)/', trim($sql)) as $statement) {
                if (trim($statement) !== '' && !$this->db->query($statement)) {
                    throw new RuntimeException('Site content migration failed.');
                }
            }
            $this->check_result($key);
            if (!$this->db->insert($table, array('migration' => $key, 'applied_at' => date('Y-m-d H:i:s'))) || !$this->db->trans_status()) {
                throw new RuntimeException('Cannot record site content migration.');
            }
            if (!$this->db->trans_commit()) {
                throw new RuntimeException('Cannot commit site content migration.');
            }
            $done[$key] = TRUE;
            return TRUE;
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            $this->record_failure($key, $error->getMessage());
            return FALSE;
        } finally {
            $this->db->db_debug = $debug;
            $this->db->query('SELECT RELEASE_LOCK(?)', array($lock));
        }
    }

    private function require_count($sql, $expected, $key)
    {
        $query = $this->db->query($sql);
        $row = $query ? $query->row() : NULL;
        if (!$row || (int) $row->total !== $expected) {
            throw new RuntimeException('Site content migration target check failed: ' . $key
                . '; expected ' . $expected . ', matched ' . ($row ? (int) $row->total : 'query failed'));
        }
    }

    private function check_targets($key)
    {
        // Check target existence, not affected_rows(): an already-correct value
        // legitimately changes zero rows. Missing targets must roll back/retry.
        $checks = array(
            '20261226_review_corrections_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (6,7,28,31,37)", 5),
                array("SELECT COUNT(DISTINCT url_slug) AS total FROM tbl_products WHERE url_slug IN ('teen-period-panty-grey','teen-period-panty-wine') AND delete_flag = '0'", 2),
            ),
            '20261226_teen_colours_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_categories WHERE url_slug = 'teen' AND status = '1'", 1),
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (30,31,35,36,37,38,39) AND delete_flag = '0'", 7),
                array("SELECT COUNT(DISTINCT product_id) AS total FROM tbl_product_images WHERE (product_id = 30 AND image IN ('1792566790_30_2.jpg','1792566790_30_1.jpg','1792566790_30_3.jpg','dx-sheet-cotton-black-logo-v1.jpg','dx-sheet-cotton-black-angle-v1.jpg','dx-sheet-cotton-black-side-v1.jpg')) OR (product_id = 36 AND image IN ('1792566790_36_1.jpg','1792566790_36_2.jpg','1792566790_36_3.jpg','1792566790_36_4.jpg','1792566790_36_5.jpg','dx-sheet-cotton-maroon-standing-v1.jpg')) OR (product_id = 37 AND image IN ('1792566790_37_1.jpg','1792566790_37_2.jpg','1792566790_37_3.jpg','1792566790_37_4.jpg','dx-wa-20261226-cotton-wine-back.jpg','dx-wa-20261226-cotton-wine-portrait.jpg','dx-wa-20261226-cotton-wine-side.jpg')) OR (product_id = 31 AND image IN ('1792566790_31_1.jpg','1792566790_31_2.jpg','1792566790_31_3.jpg','1792566790_31_4.jpg','dx-wa-20261226-cotton-grey-back.jpg','dx-sheet-cotton-grey-cutout-v1.png','dx-wa-20261226-cotton-grey-rear-angle.jpg'))", 4),
            ),
            '20261226_teen_confirmation_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE p.id = 35 AND c.url_slug = 'teen' AND p.delete_flag = '0'", 1),
                array("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE p.id = 39 AND c.url_slug = 'bamboo' AND p.delete_flag = '0'", 1),
            ),
            '20261226_supplied_photos_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (31,35,37,38,39) AND delete_flag = '0'", 5),
                array("SELECT COUNT(*) AS total FROM tbl_product_images WHERE (product_id = 31 AND image IN ('dx-sheet-cotton-grey-back-v1.jpg','dx-wa-20261226-cotton-grey-back.jpg')) OR (product_id = 37 AND image IN ('dx-sheet-cotton-wine-back-v1.jpg','dx-wa-20261226-cotton-wine-back.jpg'))", 2),
            ),
            '20261226_cotton_links_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (30,31,32,35,36,37,38,39,40) AND delete_flag = '0'", 9),
                array("SELECT COUNT(DISTINCT url_slug) AS total FROM tbl_categories WHERE url_slug IN ('bamboo','cotton','seamless','teen','sports') AND status = '1'", 5),
            ),
            '20261028_collections_contact_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_setting WHERE id = 1", 1),
                array("SELECT COUNT(DISTINCT url_slug) AS total FROM tbl_categories WHERE url_slug IN ('bamboo','cotton','combo','teen')", 4),
                array("SELECT COUNT(*) AS total FROM tbl_slider WHERE id IN (4,5) AND type = 'Middle'", 2),
            ),
            '20261028_needs_lifestyle_v1' => array(
                array("SELECT COUNT(DISTINCT title) AS total FROM tbl_slider WHERE type = 'Footer' AND title IN ('Teenagers','Working Women','Post Delivery','Spotting','Menopause','Urine Incontinence','Sports & Activities')", 7),
            ),
            '20261028_combo_gallery_teen_copy_v1' => array(
                array("SELECT COUNT(DISTINCT url_slug) AS total FROM tbl_products WHERE url_slug IN ('cotton-period-panty-pack-of-2','seamless-period-panty-pack-of-2','teen-period-panty-red','teen-period-panty-wine')", 4),
            ),
            '20261028_teen_combo_approved_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE url_slug = 'teen-period-panty-wine'", 1),
                array("SELECT COUNT(*) AS total FROM tbl_categories WHERE url_slug = 'combo'", 1),
            ),
            '20261029_seamless_range_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (1,6,7,8,9,10,11,14,15,16,17,18,19,20,21,28) AND delete_flag = '0'", 16),
                array("SELECT COUNT(*) AS total FROM tbl_categories WHERE url_slug = 'seamless'", 1),
            ),
            '20261029_sheet_copy_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (6,7) AND url_slug IN ('seamless-period-shorts-black','dexte-period-shorts-black','seamless-period-panty-black-lace','dexte-compression-period-shorts-black')", 2),
            ),
            '20261030_sheet_catalogue_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (6,7,30,31,34,36,37) AND delete_flag = '0'", 7),
                array("SELECT COUNT(*) AS total FROM tbl_categories WHERE url_slug = 'cotton'", 1),
            ),
            '20261031_featured_mix_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (1,6,8,20,32,35,37,38) AND status = '1' AND delete_flag = '0'", 8),
            ),
            '20261031_shorts_identity_v1' => array(
                // 9 is the donor of the seamless copy, so it has to be there too.
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (7,9,28) AND status = '1' AND delete_flag = '0'", 3),
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 7 AND url_slug = 'dexte-compression-period-shorts-black'", 1),
            ),
            '20261106_sports_period_shorts_second_v1' => array(
                // The state the previous migration leaves behind. A replay after
                // this has run no longer matches, so it fails closed.
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 28 AND status = '0' AND url_slug = 'seamless-period-boyshorts-black'", 1),
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 6 AND status = '1' AND title = 'DEXTE Period Shorts - Black'", 1),
            ),
            '20261106_sports_sheet_pair_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (6,7,28) AND delete_flag = '0'", 3),
                // Preconditions that say the swap has not happened yet. A replay
                // after it has run must fail closed, not shuffle the products back.
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 7 AND url_slug = 'seamless-period-panty-black-lace'", 1),
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 28 AND url_slug = 'dexte-compression-period-shorts-black'", 1),
                array("SELECT COUNT(*) AS total FROM tbl_categories WHERE url_slug = 'sports'", 1),
            ),
            '20261106_cotton_absorbency_v1' => array(
                // Four live cotton panties. Not asserting the old value: a rating
                // edited in admin beforehand must not stop the migrations after it.
                array("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'cotton' AND p.status = '1' AND p.delete_flag = '0'", 4),
            ),
            '20261106_cotton_black_gallery_v1' => array(
                // All eight present before, so a replay after it has already run
                // fails closed instead of silently re-ordering a gallery.
                array("SELECT COUNT(*) AS total FROM tbl_product_images WHERE product_id = 30 AND image IN ('1792566790_30_1.jpg','1792566790_30_2.jpg','1792566790_30_3.jpg','1792566790_30_4.jpg','1792566790_30_5.jpg','dx-sheet-cotton-black-logo-v1.jpg','dx-sheet-cotton-black-angle-v1.jpg','dx-sheet-cotton-black-side-v1.jpg')", 8),
            ),
            '20261031_cotton_youth_sizes_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (30,31,36,37) AND status = '1' AND delete_flag = '0'", 4),
                // Fail closed rather than duplicate them if the marker is lost.
                array("SELECT COUNT(*) AS total FROM tbl_product_variation WHERE product_id IN (30,31,36,37) AND size IN ('10-12 Years','12-14 Years')", 0),
            ),
            '20261031_sports_split_v1' => array(
                array("SELECT COUNT(*) AS total FROM tbl_categories WHERE id = 4", 1),
                array("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (1,6,28) AND delete_flag = '0'", 3),
                array("SELECT COUNT(*) AS total FROM tbl_slider WHERE type = 'Footer' AND title = 'Sports & Activities'", 1),
            ),
        );
        if (isset($checks[$key])) {
            foreach ($checks[$key] as $check) { $this->require_count($check[0], $check[1], $key); }
        }
    }

    private function check_result($key)
    {
        if ($key === '20261226_review_corrections_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE (product_id = 37 AND image = 'dx-wa-20261226-cotton-wine-portrait.jpg') OR (image = 'dx-teen-wine-dx-wa-20261226-cotton-wine-portrait.jpg' AND product_id IN (SELECT id FROM tbl_products WHERE url_slug = 'teen-period-panty-wine'))", 0, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE ((product_id = 31 AND image = 'dx-wa-20261226-cotton-grey-rear-angle.jpg') OR (image = 'dx-teen-grey-dx-wa-20261226-cotton-grey-rear-angle.jpg' AND product_id IN (SELECT id FROM tbl_products WHERE url_slug = 'teen-period-panty-grey'))) AND img_tag LIKE '%rear%'", 0, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 28 AND status = '0' AND is_featured = 'no'", 1, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE url_slug = 'teen-period-panty-navy-blue' AND product_code = 'dexte-teen-colours-20261226' AND (status <> '0' OR delete_flag <> '1')", 0, $key);
        }
        if ($key === '20261226_teen_colours_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'teen' AND p.product_code = 'dexte-teen-colours-20261226' AND p.delete_flag = '0' AND p.price = 550.00 AND p.qty = 100", 7, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'teen' AND p.product_code = 'dexte-teen-colours-20261226' AND p.url_slug NOT IN ('teen-period-panty-navy-blue','teen-period-panty-red') AND p.status = '1' AND p.delete_flag = '0'", 5, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_variation v JOIN tbl_products p ON p.id = v.product_id WHERE p.product_code = 'dexte-teen-colours-20261226' AND UPPER(v.size) IN ('XS','S','M','L','XL') AND v.qty = 20 AND v.price IS NULL", 35, $key);
            $this->require_count("SELECT COUNT(DISTINCT p.id) AS total FROM tbl_product_images i JOIN tbl_products p ON p.id = i.product_id WHERE p.product_code = 'dexte-teen-colours-20261226' AND p.url_slug IN ('teen-period-panty-black','teen-period-panty-maroon','teen-period-panty-wine','teen-period-panty-grey') AND i.image LIKE 'dx-teen-%'", 4, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p WHERE p.url_slug = 'teen-period-panty-navy-blue' AND p.status = '1' AND NOT EXISTS (SELECT 1 FROM tbl_product_images i WHERE i.product_id = p.id)", 0, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'bamboo' AND p.id <> 39 AND p.status = '1' AND p.delete_flag = '0'", 0, $key);
        }
        if ($key === '20261226_teen_confirmation_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 35 AND price = 550.00 AND special_price = 0.00 AND discount = 0 AND qty = 100", 1, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_variation WHERE product_id = 35 AND UPPER(size) IN ('XS','S','M','L','XL') AND qty = 20 AND price IS NULL", 5, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'bamboo' AND p.id <> 39 AND p.status = '1' AND p.delete_flag = '0'", 0, $key);
        }
        if ($key === '20261226_supplied_photos_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE product_id IN (31,35,37,38,39) AND image LIKE 'dx-wa-20261226-%'", 16, $key);
        }
        if ($key === '20261226_cotton_links_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (30,31,32,35,36,37,38,39,40) AND status = '1' AND delete_flag = '0' AND absorbency_rate <> 4", 0, $key);
        }
        if ($key === '20261028_collections_contact_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_categories WHERE url_slug = 'seamless'", 1, $key);
        }
        if ($key === '20261028_combo_gallery_teen_copy_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images i JOIN tbl_products p ON p.id = i.product_id WHERE (p.url_slug = 'cotton-period-panty-pack-of-2' AND i.image = 'dx-combo-pack-v2.jpg') OR (p.url_slug = 'seamless-period-panty-pack-of-2' AND i.image IN ('dx-combo-seamless-pack2-v1.jpg','dx-combo-seamless-pack2-warm-v1.jpg'))", 3, $key);
        }
        if ($key === '20261029_seamless_range_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (1,6,7,8,9,10,11,14,15,16,17,18,19,20,21,28) AND url_slug IN ('seamless-period-panty-zebra-print','seamless-period-shorts-black','seamless-period-panty-black-lace','seamless-period-panty-black','seamless-period-panty-berry-red','seamless-period-panty-beige','seamless-period-panty-deep-navy','seamless-period-panty-light-onion','seamless-period-panty-navy-blue','seamless-period-panty-coral-pink','seamless-period-panty-onion','seamless-period-panty-nude-pink','seamless-period-panty-pistachio','seamless-period-panty-tomato-red','seamless-period-panty-dark-orange','seamless-period-boyshorts-black')", 16, $key);
        }
        if ($key === '20261029_sheet_copy_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id IN (6,7) AND url_slug IN ('dexte-period-shorts-black','dexte-compression-period-shorts-black')", 2, $key);
        }
        if ($key === '20261028_teen_combo_approved_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE url_slug = 'cotton-teen-period-panty-pack-of-2'", 1, $key);
        }
        if ($key === '20261106_sports_period_shorts_second_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 28 AND status = '1' AND title = 'DEXTE Period Shorts - Black' AND url_slug = 'dexte-period-shorts-black-2' AND price = 1850.00", 1, $key);
            // Her row 7 copy, byte for byte, on both Period Shorts.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products a JOIN tbl_products b ON b.id = 6 WHERE a.id = 28 AND a.short_description = b.short_description AND a.meta_description = b.meta_description", 1, $key);
            // Sports: the two Period Shorts and the compression product, nothing else.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'sports' AND p.status = '1' AND p.delete_flag = '0'", 3, $key);
            // Row 8 is untouched.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 7 AND title = 'DEXTE Compression-Style Period Shorts - Black' AND url_slug = 'dexte-compression-period-shorts-black'", 1, $key);
        }
        if ($key === '20261106_sports_sheet_pair_v1') {
            // Her row 8 on the product that carries her row 8 photo.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE p.id = 7 AND c.url_slug = 'sports' AND p.status = '1' AND p.price = 1850.00 AND p.url_slug = 'dexte-compression-period-shorts-black' AND p.title = 'DEXTE Compression-Style Period Shorts - Black'", 1, $key);
            // The copy actually moved - not just the name.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 7 AND short_description LIKE '%COMPRESSION-STYLE PERIOD SHORTS%' AND short_description NOT LIKE '%Seamless construction%'", 1, $key);
            // 28 is out of the storefront; Sports holds exactly her two rows.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 28 AND status = '0'", 1, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'sports' AND p.status = '1' AND p.delete_flag = '0'", 2, $key);
            // One photo each, and it is the one in her sheet.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE product_id = 6 AND image = '1684151774_3_2.jpg'", 1, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE product_id = 7 AND image = '1684152041_15_1.JPG'", 1, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE product_id IN (6,7)", 2, $key);
        }
        if ($key === '20261106_cotton_absorbency_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'cotton' AND p.status = '1' AND p.delete_flag = '0' AND p.absorbency_rate = 4", 4, $key);
        }
        if ($key === '20261106_cotton_black_gallery_v1') {
            // Exactly her six photos, the standing one first, no pad photo left.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE product_id = 30", 6, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE product_id = 30 AND image IN ('1792566790_30_4.jpg','1792566790_30_5.jpg')", 0, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE product_id = 30 AND position = 1 AND image = '1792566790_30_2.jpg'", 1, $key);
            $this->require_count("SELECT COUNT(DISTINCT position) AS total FROM tbl_product_images WHERE product_id = 30 AND position BETWEEN 1 AND 6", 6, $key);
        }
        if ($key === '20261101_razorpay_columns_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_order WHERE amount_paise = 0 AND final_amount > 0", 0, $key);
        }
        if ($key === '20261031_cotton_youth_sizes_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_variation WHERE product_id IN (30,31,36,37) AND size IN ('10-12 Years','12-14 Years')", 8, $key);
            // They must inherit the 499 base, not carry the 599 of the big sizes.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_variation WHERE product_id IN (30,31,36,37) AND size IN ('10-12 Years','12-14 Years') AND price IS NULL", 8, $key);
        }
        if ($key === '20261031_sports_split_v1') {
            // Seamless must hold panties only, Sports must hold the two shorts,
            // and the zebra print must be off the storefront.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'seamless' AND p.status = '1' AND p.delete_flag = '0' AND p.title LIKE '%Shorts%'", 0, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE c.url_slug = 'sports' AND p.status = '1' AND p.delete_flag = '0'", 2, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 1 AND status = '1'", 0, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_slider WHERE type = 'Footer' AND title = 'Sports & Activities' AND button_link = 'sports'", 1, $key);
        }
        if ($key === '20261031_shorts_identity_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 7 AND url_slug = 'seamless-period-panty-black-lace' AND price = 999.00", 1, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 28 AND url_slug = 'dexte-compression-period-shorts-black' AND price = 1850.00", 1, $key);
            // The copy has to have actually moved, not just the names.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 7 AND short_description LIKE '%Seamless construction%'", 1, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE id = 28 AND short_description LIKE '%compression-style fit%'", 1, $key);
        }
        if ($key === '20261031_featured_mix_v1') {
            // The point of the migration is the spread, so check the spread:
            // eight cards drawn from five different collections.
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products WHERE is_featured = 'yes' AND status = '1' AND delete_flag = '0'", 8, $key);
            $this->require_count("SELECT COUNT(DISTINCT p.cat_id) AS total FROM tbl_products p WHERE p.is_featured = 'yes' AND p.status = '1' AND p.delete_flag = '0'", 5, $key);
        }
        if ($key === '20261030_sheet_catalogue_v1') {
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_products p JOIN tbl_categories c ON c.id = p.cat_id WHERE p.id IN (30,31,36,37) AND c.url_slug = 'cotton' AND p.price = 499.00", 4, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_variation WHERE product_id IN (30,31,36,37) AND UPPER(size) IN ('XXL','2XL','XXXL','3XL','XXXXL','4XL','XXXXXL','5XL','XXXXXXL','6XL') AND price = 599.00", 20, $key);
            $this->require_count("SELECT COUNT(*) AS total FROM tbl_product_images WHERE image IN ('dx-sheet-cotton-black-logo-v1.jpg','dx-sheet-cotton-black-angle-v1.jpg','dx-sheet-cotton-black-side-v1.jpg','dx-sheet-cotton-maroon-standing-v1.jpg','dx-sheet-cotton-wine-back-v1.jpg','dx-sheet-cotton-grey-back-v1.jpg','dx-sheet-cotton-grey-cutout-v1.png')", 7, $key);
        }
    }
}
