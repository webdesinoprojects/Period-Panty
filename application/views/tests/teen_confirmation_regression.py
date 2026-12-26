"""Execute Teen stock/price and Bamboo-only-Black correction in disposable fixtures."""
from pathlib import Path
import sqlite3
root=Path(__file__).resolve().parents[3]
db=sqlite3.connect(':memory:')
db.create_function('CONCAT',-1,lambda *parts:''.join(str(x) for x in parts))
db.executescript('CREATE TABLE tbl_categories(id INTEGER,url_slug TEXT); CREATE TABLE tbl_products(id INTEGER PRIMARY KEY,cat_id INTEGER,price REAL,special_price REAL,discount INTEGER,qty INTEGER,status TEXT,delete_flag TEXT,is_featured TEXT); CREATE TABLE tbl_product_variation(id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,size TEXT,sku TEXT,qty INTEGER,price REAL);')
db.executemany('INSERT INTO tbl_categories VALUES (?,?)',[(21,'bamboo'),(22,'teen'),(18,'combo'),(20,'cotton')])
for pid,cat,price in [(35,22,550),(38,21,799),(39,21,799),(40,18,1100),(37,20,499)]:
    db.execute("INSERT INTO tbl_products VALUES (?,?,?,0,0,100,'1','0','no')",(pid,cat,price))
for size in ['XS','S','M','XXL']:
    db.execute('INSERT INTO tbl_product_variation(product_id,size,sku,qty,price) VALUES (35,?,?,100,575)',(size,'existing-'+size))
db.execute("INSERT INTO tbl_product_variation(product_id,size,sku,qty,price) VALUES (40,'XS','COMBO-XS',20,NULL)")
before_other_products=db.execute('SELECT * FROM tbl_products WHERE id NOT IN (35,38) ORDER BY id').fetchall()
before_other_vars=db.execute('SELECT * FROM tbl_product_variation WHERE product_id<>35').fetchall()
history_ids=db.execute('SELECT id FROM tbl_product_variation WHERE product_id=35 ORDER BY id').fetchall()
sql=(root/'application/models/sql/20261226_teen_confirmation.sql').read_text()
db.executescript(sql)
assert db.execute('SELECT price,qty FROM tbl_products WHERE id=35').fetchone()==(550,100)
assert db.execute('SELECT SUM(qty) FROM tbl_product_variation WHERE product_id=35').fetchone()[0]==100
assert db.execute("SELECT COUNT(*) FROM tbl_product_variation WHERE product_id=35 AND size IN ('XS','S','M','L','XL') AND qty=20 AND price IS NULL").fetchone()[0]==5
assert all(row in db.execute('SELECT id FROM tbl_product_variation WHERE product_id=35').fetchall() for row in history_ids)
assert db.execute("SELECT id FROM tbl_products WHERE cat_id=21 AND status='1'").fetchall()==[(39,)]
assert db.execute("SELECT COUNT(*) FROM tbl_products WHERE id=38 AND status='0' AND delete_flag='0' AND price=799 AND qty=100").fetchone()[0]==1
assert before_other_products==db.execute('SELECT * FROM tbl_products WHERE id NOT IN (35,38) ORDER BY id').fetchall()
assert before_other_vars==db.execute('SELECT * FROM tbl_product_variation WHERE product_id<>35').fetchall()
first=(db.execute('SELECT * FROM tbl_products ORDER BY id').fetchall(),db.execute('SELECT * FROM tbl_product_variation ORDER BY id').fetchall())
db.executescript(sql)
assert first==(db.execute('SELECT * FROM tbl_products ORDER BY id').fetchall(),db.execute('SELECT * FROM tbl_product_variation ORDER BY id').fetchall())
print('PASS: Teen Rs.550, total stock 100 over XS-XL, old variation IDs preserved, Bamboo Black only, Cream reversibly hidden, unrelated/Combo prices and stock preserved, stable replay (SQLite fixtures).')
