"""Review fixes against actual DML/guards; isolated SQLite, no live DB or mail."""
from pathlib import Path
import contextlib, io, re, runpy

root = Path(__file__).resolve().parents[3]
with contextlib.redirect_stdout(io.StringIO()):
    fixture = runpy.run_path(str(Path(__file__).with_name('teen_colours_regression.py')))
db = fixture['db']
for pid, slug in [(6, 'dexte-period-shorts-black'), (7, 'dexte-compression-period-shorts-black'), (28, 'dexte-period-shorts-black-2')]:
    db.execute("INSERT INTO tbl_products(id,url_slug,title,status,delete_flag,is_featured,price,qty) VALUES (?,?,?,'1','0','yes',1850,100)", (pid, slug, slug))
before = {row[0]: row for row in db.execute('SELECT * FROM tbl_products')}
variations = db.execute('SELECT * FROM tbl_product_variation ORDER BY id').fetchall()
runner = (root/'application/models/Site_refresh_model.php').read_text()
sql = (root/'application/models/sql/20261226_review_corrections.sql').read_text()

def guards(key, phase, connection=db):
    if phase == 'pre':
        source = re.search(re.escape("'"+key+"' => array(")+r'(.*?)\n            \),', runner, re.S)[1]
    else:
        source = re.search(re.escape("if ($key === '"+key+"') {")+r'(.*?)\n        \}', runner, re.S)[1]
    checks = re.findall(r'(?:array\(|require_count\()"(SELECT[^"]+)", (\d+)', source)
    assert checks
    for query, expected in checks:
        assert connection.execute(query).fetchone()[0] == int(expected), (key, query, expected)

guards('20261226_review_corrections_v1', 'pre')
db.executescript(sql)
guards('20261226_review_corrections_v1', 'post')
assert not db.execute("SELECT 1 FROM tbl_product_images i JOIN tbl_products p ON p.id=i.product_id WHERE (p.id=37 OR p.url_slug='teen-period-panty-wine') AND i.image LIKE '%wine-portrait.jpg'").fetchall()
for slug, count in [('cotton-period-panty-wine', 6), ('teen-period-panty-wine', 6), ('cotton-period-panty-dark-grey', 7), ('teen-period-panty-grey', 7)]:
    assert db.execute('SELECT COUNT(*) FROM tbl_product_images i JOIN tbl_products p ON p.id=i.product_id WHERE p.url_slug=?', (slug,)).fetchone()[0] == count
assert db.execute("SELECT status,is_featured FROM tbl_products WHERE id=28").fetchone() == ('0','no')
assert db.execute("SELECT status,delete_flag FROM tbl_products WHERE url_slug='teen-period-panty-navy-blue'").fetchone() == ('0','1')
for row in db.execute('SELECT * FROM tbl_products WHERE id<>28 AND url_slug<>\'teen-period-panty-navy-blue\''):
    assert before[row[0]] == row, ('unrelated product changed', row[0])
assert variations == db.execute('SELECT * FROM tbl_product_variation ORDER BY id').fetchall()
first = [db.execute('SELECT * FROM '+table+' ORDER BY id').fetchall() for table in ['tbl_products','tbl_product_variation','tbl_product_images']]
db.executescript(sql)
guards('20261226_review_corrections_v1', 'post')
assert first == [db.execute('SELECT * FROM '+table+' ORDER BY id').fetchall() for table in ['tbl_products','tbl_product_variation','tbl_product_images']]
# A single missing optional donor view must not block the whole range. Execute
# actual target/result guards, not a duplicate list of expected image filenames.
donor = next(item for item in fixture['manifest'] if item['teen_slug']=='teen-period-panty-black')
db.execute('DELETE FROM tbl_product_images WHERE product_id=30 AND image=?', (donor['source_image'],))
db.execute("DELETE FROM tbl_product_images WHERE image=?", (donor['file'],))
guards('20261226_teen_colours_v1', 'pre')

# Start again before the Teen step, with an inactive Red and extra Bamboo item.
with contextlib.redirect_stdout(io.StringIO()):
    retry = runpy.run_path(str(Path(__file__).with_name('teen_colours_regression.py')))
retry_db = retry['db']
retry_db.execute("UPDATE tbl_products SET status='0' WHERE id=35")
retry_db.execute("INSERT INTO tbl_products(id,cat_id,url_slug,status,delete_flag) VALUES (80,21,'extra-bamboo','1','0')")
confirmation = (root/'application/models/sql/20261226_teen_confirmation.sql').read_text()
guards('20261226_teen_confirmation_v1', 'pre', retry_db)
retry_db.executescript(confirmation)
guards('20261226_teen_confirmation_v1', 'post', retry_db)
retry['migrate']()
guards('20261226_teen_colours_v1', 'post', retry_db)
assert retry_db.execute('SELECT status FROM tbl_products WHERE id=35').fetchone()[0] == '0'
assert retry_db.execute('SELECT status FROM tbl_products WHERE id=80').fetchone()[0] == '0'

assert "'dexte-period-shorts-black-2' => 'dexte-period-shorts-black'" in (root/'application/controllers/Product.php').read_text()
assert 'apply_catalogue_batch(array(' in runner
category_source = (root/'application/models/Category_model.php').read_text()
assert 'show_error(' not in category_source and 'set_status_header(' not in category_source
assert 'error_log($message)' in runner
assert 'Catalogue update pending' in (root/'application/views/admin/layout/header.php').read_text()
print('PASS: Wine/Grey associations corrected; Sports duplicate and Navy removed; adult/Teen prices, total stocks and variation IDs unchanged; idempotent repair; inactive Red, missing optional photo and extra Bamboo handled (SQLite fixtures).')
