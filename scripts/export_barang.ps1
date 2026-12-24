$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()
$cmd = $conn.CreateCommand()
$cmd.CommandText = 'SELECT ID_BARANG, KODE_BARCODE, NAMA, KATEGORI, SATUAN, HRG_BELI, HRG_JUAL, QTY_PAKET_A, HRG_PAKET_A, QTY_PAKET_B, HRG_PAKET_B, QTY_PAKET_C, HRG_PAKET_C, STOKAWAL, QTYMASUK, QTYKELUAR, STOK, ISACTIVE, KODE_SUPPLIER FROM BARANG'
$da = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
$dt = New-Object System.Data.DataTable
try {
    $null = $da.Fill($dt)
    $rows = @()
    foreach ($r in $dt.Rows) {
        $obj = [ordered]@{}
        foreach ($c in $dt.Columns) {
            $val = $r[$c.ColumnName]
            if ($val -is [DBNull]) { $obj[$c.ColumnName] = $null }
            else { $obj[$c.ColumnName] = $val }
        }
        $rows += $obj
    }
    $json = $rows | ConvertTo-Json -Depth 5
    [System.IO.File]::WriteAllText('D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_barang_all.json', $json, [System.Text.Encoding]::UTF8)
    Write-Output "Successfully exported $($rows.Count) barang records to access_barang_all.json"
} catch {
    Write-Output "Error: $_"
}
$conn.Close()
