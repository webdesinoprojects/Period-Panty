"""Execute the corrective SQL against a disposable SQLite fixture, never a live DB."""
import sqlite3
from pathlib import Path
root = Path(__file__).resolve().parents[3]
db = sqlite3.connect(':memory:')
db.executescript('CREATE TABLE tbl_products (id INTEGER, status TEXT, delete_flag TEXT, absorbency_rate INTEGER, price INTEGER, qty INTEGER); CREATE TABLE tbl_slider (id INTEGER, type TEXT, title TEXT, button_link TEXT);')
cotton = [30,31,32,35,36,37,38,39,40]
for pid in cotton + [6,7,34,200,201]:
    db.execute('INSERT INTO tbl_products VALUES (?, ?, ?, 3, 999, 17)', (pid, '0' if pid==200 else '1', '1' if pid==201 else '0'))
topics = {'Teenagers':'teen.html','Working Women':'cotton.html','Post Delivery':'cotton.html','Spotting':'seamless.html','Menopause':'bamboo.html','Urine Incontinence':'cotton.html','Sports & Activities':'sports.html'}
for i,title in enumerate(topics): db.execute('INSERT INTO tbl_slider VALUES (?, ?, ?, ?)',(i,'Footer',title,'sports' if title=='Sports & Activities' else 'shop'))
db.execute("INSERT INTO tbl_slider VALUES (99,'Footer','Teenagers','https://example.com/custom')")
db.execute("INSERT INTO tbl_slider VALUES (100,'Upper','Teenagers','shop')")
sql = (root/'application/models/sql/20261226_cotton_links.sql').read_text()
db.executescript(sql)
assert db.execute('SELECT COUNT(*) FROM tbl_products WHERE absorbency_rate=4').fetchone()[0]==9
assert db.execute('SELECT COUNT(*) FROM tbl_products WHERE price<>999 OR qty<>17').fetchone()[0]==0
assert db.execute('SELECT COUNT(*) FROM tbl_products WHERE id IN (6,7,34,200,201) AND absorbency_rate<>3').fetchone()[0]==0
for i,(title,destination) in enumerate(topics.items()):assert db.execute('SELECT button_link FROM tbl_slider WHERE id=?',(i,)).fetchone()[0]==destination
assert db.execute('SELECT button_link FROM tbl_slider WHERE id=99').fetchone()[0]=='https://example.com/custom'
assert db.execute('SELECT button_link FROM tbl_slider WHERE id=100').fetchone()[0]=='shop'
first=(db.execute('SELECT * FROM tbl_products').fetchall(),db.execute('SELECT * FROM tbl_slider').fetchall())
db.executescript(sql)
assert first==(db.execute('SELECT * FROM tbl_products').fetchall(),db.execute('SELECT * FROM tbl_slider').fetchall())
print('PASS: actual SQL sets nine Cotton-family ratings and seven collection links; preserves unrelated products, prices, stock and custom CMS links; replay is stable (SQLite fixtures).')
