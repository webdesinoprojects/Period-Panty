"""Run the actual Teen DML and its migration guards in a disposable SQLite fixture.

Only MySQL's SET session variable is substituted; no production DB is accessed.
"""
from pathlib import Path
import sqlite3,json,re,hashlib
root=Path(__file__).resolve().parents[3]
sql=(root/'application/models/sql/20261226_teen_colours.sql').read_text()
manifest=json.loads((root/'deploy/20261226-teen-asset-manifest.json').read_text())
cols=re.search(r'INSERT INTO tbl_products \(([^)]+)\)',sql)[1].split(',')
numeric={'cat_id','price','special_price','discount','min_order','max_order','qty','featured_pos','absorbency_rate'}
schema=', '.join(c+(' NUMERIC DEFAULT 0' if c in numeric else " TEXT DEFAULT ''") for c in cols)
db=sqlite3.connect(':memory:')
db.create_function('CONCAT',-1,lambda *v:''.join(str(x) for x in v))
db.create_function('NOW',0,lambda:'2026-12-26 17:00:00')
db.executescript('CREATE TABLE tbl_products(id INTEGER PRIMARY KEY AUTOINCREMENT,'+schema+'); CREATE TABLE tbl_categories(id INTEGER PRIMARY KEY,url_slug TEXT,status TEXT,image TEXT); CREATE TABLE tbl_product_variation(id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,size TEXT,sku TEXT,qty INTEGER,price NUMERIC); CREATE TABLE tbl_product_images(id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,image TEXT,thumb_image TEXT,img_tag TEXT,position INTEGER);')
db.executemany('INSERT INTO tbl_categories VALUES (?,?,?,?)',[(18,'combo','1','combo.jpg'),(20,'cotton','1','cotton.jpg'),(21,'bamboo','1','bamboo.jpg'),(22,'teen','1','teen.jpg')])
seeds=[(30,20,'cotton-period-panty-black',499,'1'),(31,20,'cotton-period-panty-dark-grey',499,'1'),(36,20,'cotton-period-panty-maroon',499,'1'),(37,20,'cotton-period-panty-wine',499,'1'),(35,22,'teen-period-panty-red',550,'1'),(38,21,'bamboo-cotton-period-panty-cream',799,'0'),(39,21,'bamboo-cotton-period-panty-black',799,'1'),(40,18,'cotton-teen-period-panty-pack-of-2',1100,'1')]
for pid,cat,slug,price,status in seeds:
    db.execute("INSERT INTO tbl_products(id,cat_id,url_slug,title,product_code,price,qty,status,delete_flag,is_featured) VALUES (?,?,?,?,?,?,100,?,'0','no')",(pid,cat,slug,slug,'adult-'+str(cat),price,status))
    for size in ['XS','S','M','L','XL','XXL','XXXL']:
        db.execute('INSERT INTO tbl_product_variation(product_id,size,sku,qty,price) VALUES (?,?,?,100,?)',(pid,size,'existing-'+str(pid)+'-'+size,599 if cat==20 and size in ['XXL','XXXL'] else None))
source_ids={'black':30,'grey':31,'maroon':36,'wine':37}
for i,item in enumerate(manifest):
    pid=source_ids[item['teen_slug'].removeprefix('teen-period-panty-')]
    db.execute('INSERT INTO tbl_product_images(product_id,image,thumb_image,img_tag,position) VALUES (?,?,?,?,?)',(pid,item['source_image'],item['source_image'],'Existing photo',i+1))
    copy=root/'assets/front/media'/item['file']
    assert hashlib.sha256(copy.read_bytes()).hexdigest()==item['sha256']
    assert item['file']!=item['source_image']
for pid,count in [(35,7),(38,4),(39,6),(40,1)]:
    for i in range(count):db.execute('INSERT INTO tbl_product_images(product_id,image,thumb_image,img_tag,position) VALUES (?,?,?,?,?)',(pid,f'own-{pid}-{i}.jpg',f'own-{pid}-{i}.jpg','Original',i+1))
before_adults=db.execute('SELECT * FROM tbl_products WHERE id IN (30,31,36,37,39,40) ORDER BY id').fetchall()
before_adult_vars=db.execute('SELECT * FROM tbl_product_variation WHERE product_id IN (30,31,36,37,39,40) ORDER BY id').fetchall()
before_source_images=db.execute('SELECT * FROM tbl_product_images WHERE product_id IN (30,31,36,37,39,40) ORDER BY id').fetchall()
before_existing_ids=db.execute('SELECT id FROM tbl_product_variation WHERE product_id IN (35,38) ORDER BY id').fetchall()

runner=(root/'application/models/Site_refresh_model.php').read_text()
pre=re.search(r"'20261226_teen_colours_v1' => array\((.*?)\n            \),",runner,re.S)[1]
post=re.search(r"if \(\$key === '20261226_teen_colours_v1'\) \{(.*?)\n        \}",runner,re.S)[1]
def guards(source):
    queries=re.findall(r'(?:array\(|require_count\()"(SELECT[^"]+)", (\d+)',source)
    assert queries
    for query,expected in queries:assert db.execute(query).fetchone()[0]==int(expected),(query,expected)
guards(pre)
def migrate():
    for statement in re.split(r';\s*(?:\r?\n|$)',sql.strip()):
        statement=re.sub(r'^--[^\n]*','',statement,flags=re.M).strip()
        if not statement or statement.startswith('SET @dx_teen_category'):continue
        db.execute(statement.replace('@dx_teen_category','22'))
migrate();guards(post)
products=db.execute("SELECT id,url_slug,price,qty,status FROM tbl_products WHERE product_code='dexte-teen-colours-20261226' ORDER BY url_slug").fetchall()
assert len(products)==7
assert sum(p[4]=='1' for p in products)==6
assert all((p[2],p[3])==(550,100) for p in products)
for pid,slug,_,_,status in products:
    active=db.execute('SELECT size,qty,price FROM tbl_product_variation WHERE product_id=? AND qty>0 ORDER BY size',(pid,)).fetchall()
    assert len(active)==5 and {r[0] for r in active}=={'XS','S','M','L','XL'}
    assert sum(r[1] for r in active)==100 and all(r[2] is None for r in active)
    photos=db.execute('SELECT image FROM tbl_product_images WHERE product_id=?',(pid,)).fetchall()
    if slug=='teen-period-panty-navy-blue':assert status=='0' and not photos
    else:assert photos
assert db.execute("SELECT cat_id,status,price FROM tbl_products WHERE id=38").fetchone()==(22,'1',550)
assert db.execute("SELECT id FROM tbl_products WHERE cat_id=21 AND status='1'").fetchall()==[(39,)]
assert before_adults==db.execute('SELECT * FROM tbl_products WHERE id IN (30,31,36,37,39,40) ORDER BY id').fetchall()
assert before_adult_vars==db.execute('SELECT * FROM tbl_product_variation WHERE product_id IN (30,31,36,37,39,40) ORDER BY id').fetchall()
assert before_source_images==db.execute('SELECT * FROM tbl_product_images WHERE product_id IN (30,31,36,37,39,40) ORDER BY id').fetchall()
assert before_existing_ids==db.execute('SELECT id FROM tbl_product_variation WHERE product_id IN (35,38) AND id<=? ORDER BY id',(max(r[0] for r in before_existing_ids),)).fetchall()
assert db.execute("SELECT COUNT(*) FROM tbl_products WHERE product_code='dexte-teen-colours-20261226' AND status='1'").fetchone()[0]==6
before=[db.execute('SELECT * FROM '+table+' ORDER BY id').fetchall() for table in ['tbl_products','tbl_product_variation','tbl_product_images','tbl_categories']]
migrate();guards(post)
assert before==[db.execute('SELECT * FROM '+table+' ORDER BY id').fetchall() for table in ['tbl_products','tbl_product_variation','tbl_product_images','tbl_categories']]
print('PASS: actual Teen DML + pre/post guards; six active colours, Navy draft without a photo, all seven Rs.550/stock100/XS-XL; 26 independent image copies; Cream restored in Teen; Bamboo Black only; adult Cotton/combos and old IDs preserved; stable replay (SQLite fixtures, session variable substituted).')
