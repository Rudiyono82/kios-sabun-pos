import sqlite3, os
conn = sqlite3.connect('writable/database.db')
cursor = conn.cursor()
cursor.execute("SELECT id_barang, nama_barang, gambar, path_file FROM barang WHERE id_barang = 'B2026073'")
print(cursor.fetchall())
# count produk with path_file set
cursor.execute("SELECT COUNT(*) FROM barang")
total = cursor.fetchone()[0]
print('total barang:', total)
cursor.execute("SELECT COUNT(*) FROM barang WHERE path_file IS NOT NULL AND path_file != ''")
print('with path_file:', cursor.fetchone()[0])
