$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

function ExportTableToJson($sql, $outPath) {
    $cmd = $conn.CreateCommand()
    $cmd.CommandText = $sql
    $da = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
    $dt = New-Object System.Data.DataTable
    $null = $da.Fill($dt)
    
    $rows = @()
    foreach ($r in $dt.Rows) {
        $obj = [ordered]@{}
        foreach ($c in $dt.Columns) {
            $val = $r[$c.ColumnName]
            if ($val -is [DBNull]) {
                $obj[$c.ColumnName] = $null
            } elseif ($val -is [DateTime]) {
                $obj[$c.ColumnName] = $val.ToString("yyyy-MM-dd HH:mm:ss")
            } else {
                $obj[$c.ColumnName] = $val
            }
        }
        $rows += $obj
    }
    
    $json = $rows | ConvertTo-Json -Depth 5
    [System.IO.File]::WriteAllText($outPath, $json, [System.Text.Encoding]::UTF8)
    Write-Output "Exported $($rows.Count) rows to $outPath"
}

# 1. Penjualan 30 Nov
ExportTableToJson "SELECT * FROM MASTERJUAL WHERE TGL_JUAL >= #2026-11-30 00:00:00# AND TGL_JUAL <= #2026-11-30 23:59:59# ORDER BY ID_JUAL ASC" "D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_masterjual_30nov.json"
ExportTableToJson "SELECT p.* FROM PENJUALAN p INNER JOIN MASTERJUAL m ON p.ID_MASTERJUAL = m.ID WHERE m.TGL_JUAL >= #2026-11-30 00:00:00# AND m.TGL_JUAL <= #2026-11-30 23:59:59# ORDER BY p.ID ASC" "D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_penjualan_detail_30nov.json"

# 2. Pembelian 30 Nov
ExportTableToJson "SELECT * FROM MASTERBELI WHERE TGL_BELI >= #2026-11-30 00:00:00# AND TGL_BELI <= #2026-11-30 23:59:59# ORDER BY ID_BELI ASC" "D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_masterbeli_30nov.json"
ExportTableToJson "SELECT p.* FROM PEMBELIAN p INNER JOIN MASTERBELI m ON p.ID_MASTERBELI = m.ID WHERE m.TGL_BELI >= #2026-11-30 00:00:00# AND m.TGL_BELI <= #2026-11-30 23:59:59# ORDER BY p.ID ASC" "D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_pembelian_detail_30nov.json"

# 3. Keuangan 30 Nov
ExportTableToJson "SELECT * FROM DATA_KEUANGAN WHERE Tanggal >= #2026-11-30 00:00:00# AND Tanggal <= #2026-11-30 23:59:59# ORDER BY ID ASC" "D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_keuangan_30nov.json"

# 4. Stok Opname (Recent 20 rows of STOK_OPNAME_HDR and STOK_OPNAME_DTL)
ExportTableToJson "SELECT TOP 10 * FROM STOK_OPNAME_HDR ORDER BY ID DESC" "D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_sto_hdr.json"
ExportTableToJson "SELECT TOP 50 * FROM STOK_OPNAME_DTL ORDER BY ID DESC" "D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_sto_dtl.json"

# 5. Barang Terupdate (Current Master Barang Stok in Access)
ExportTableToJson "SELECT ID_BARANG, BARCODE, NAMA, SATUAN, HRG_BELI, HRG_JUAL, HRG_GROSIR, QTY_GROSIR, STOK, MIN_STOK, IS_JERIGEN, KODE_SUPPLIER, KODE_SUPPLIER2, QTY_PAKET_A, HRG_PAKET_A, QTY_PAKET_B, HRG_PAKET_B, QTY_PAKET_C, HRG_PAKET_C FROM BARANG" "D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_barang_all.json"

$conn.Close()
Write-Output "All exports completed successfully!"
