"""Actual gallery SQL against disposable fixtures; validates source-asset hashes."""
from pathlib import Path
import sqlite3, json, hashlib
root=Path(__file__).resolve().parents[3]
manifest=json.loads((root/'deploy/20261226-client-asset-manifest.json').read_text())
for item in manifest:
    asset=root/'assets/front/media'/item['file']
    assert hashlib.sha256(asset.read_bytes()).hexdigest()==item['sha256'], item['file']
db=sqlite3.connect(':memory:')
db.executescript('CREATE TABLE tbl_products(id INTEGER PRIMARY KEY,price INTEGER,qty INTEGER); CREATE TABLE tbl_product_images(id INTEGER PRIMARY KEY AUTOINCREMENT,product_id INTEGER,image TEXT,thumb_image TEXT,img_tag TEXT,position INTEGER);')
for pid,count in [(31,6),(35,4),(37,5),(38,1),(39,1),(6,1)]:
    db.execute('INSERT INTO tbl_products VALUES (?,499,17)',(pid,))
    for i in range(count):
        name=('dx-sheet-cotton-'+('grey' if pid==31 else 'wine')+'-back-v1.jpg') if pid in [31,37] and i==count-1 else f'existing-{pid}-{i}.jpg'
        db.execute('INSERT INTO tbl_product_images(product_id,image,thumb_image,img_tag,position) VALUES (?,?,?,?,?)',(pid,name,name,'Existing',i+1))
before_products=db.execute('SELECT * FROM tbl_products').fetchall()
before_unrelated=db.execute('SELECT * FROM tbl_product_images WHERE product_id=6').fetchall()
before_ids={pid:db.execute('SELECT id FROM tbl_product_images WHERE product_id=? AND image LIKE ?', (pid,'dx-sheet%')).fetchone()[0] for pid in [31,37]}
sql=(root/'application/models/sql/20261226_supplied_photos.sql').read_text()
db.executescript(sql)
for pid,count in [(31,7),(35,7),(37,7),(38,4),(39,6)]:assert db.execute('SELECT COUNT(*) FROM tbl_product_images WHERE product_id=?',(pid,)).fetchone()[0]==count
assert db.execute("SELECT COUNT(*) FROM tbl_product_images WHERE image LIKE 'dx-wa-20261226-%'").fetchone()[0]==16
for pid in [31,37]:assert db.execute('SELECT image FROM tbl_product_images WHERE id=?',(before_ids[pid],)).fetchone()[0].startswith('dx-wa-20261226-')
assert before_products==db.execute('SELECT * FROM tbl_products').fetchall()
assert before_unrelated==db.execute('SELECT * FROM tbl_product_images WHERE product_id=6').fetchall()
first=db.execute('SELECT * FROM tbl_product_images ORDER BY id').fetchall()
db.executescript(sql)
assert first==db.execute('SELECT * FROM tbl_product_images ORDER BY id').fetchall()
print('PASS: 16 supplied JPEGs and exact PDF logo match provenance hashes; actual SQL adds 14 views, upgrades two rear views without changing row IDs, preserves products/unrelated galleries and replays without duplication (SQLite fixtures).')
