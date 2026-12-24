import sqlite3

db_path = r'D:\dev\ksr\APLIKASI POS\pos-ci-ci4\writable\database.db'
conn = sqlite3.connect(db_path)
cur = conn.cursor()

cur.execute("SELECT name FROM sqlite_master WHERE type='table';")
tables = [row[0] for row in cur.fetchall()]
print("Tables in SQLite DB:", tables)

try:
    cur.execute("SELECT id_barang, nama_barang, status, stok FROM barang WHERE status != 'Aktif' AND stok > 0")
    rows = cur.fetchall()
    print(f"\nBarang non-aktif / pending dengan stok > 0 ({len(rows)} item):")
    for r in rows:
        print(r)
except Exception as e:
    print("Query error:", e)

conn.close()
