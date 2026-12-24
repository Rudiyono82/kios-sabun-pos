import pyodbc

mdb_path = r'D:\dev\ksr\APLIKASI POS\DATA\dbgrosir.mdb'
conn_str = f'DRIVER={{Microsoft Access Driver (*.mdb, *.accdb)}};DBQ={mdb_path};'

try:
    conn = pyodbc.connect(conn_str)
    cur = conn.cursor()
    tables = [t.table_name for t in cur.tables(tableType=['TABLE'])]
    print("Tables:", tables[:20])
    cur.close()
    conn.close()
except Exception as e:
    print("Error:", e)
