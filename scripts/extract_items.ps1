$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\DATA\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

$cmd = $conn.CreateCommand()
$cmd.CommandText = @"
SELECT p.*, m.TGL_JUAL
FROM PENJUALAN p 
INNER JOIN MASTERJUAL m ON p.ID_JUAL = m.ID_JUAL
WHERE m.TGL_JUAL >= #2026-11-29 00:00:00# AND m.TGL_JUAL <= #2026-11-29 23:59:59#
ORDER BY p.ID_JUAL, p.ID
"@

$adapter = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
$dt = New-Object System.Data.DataTable
$null = $adapter.Fill($dt)

Write-Output ('Total detail rows: ' + $dt.Rows.Count)

$list = @()
foreach ($row in $dt.Rows) {
    $list += [PSCustomObject]@{
        ID_JUAL     = $row['ID_JUAL']
        ID_BARANG   = $row['ID_BARANG']
        HARGA_JUAL  = [double]$row['HARGA_JUAL']
        JUMLAH      = [double]$row['JUMLAH']
        HRG_BELI    = [double]$row['HRG_BELI']
        KETERANGAN  = [string]$row['KETERANGAN']
        PAKAI_VOUCHER = [bool]$row['PAKAI_VOUCHER']
    }
}

$json = $list | ConvertTo-Json -Depth 3
[System.IO.File]::WriteAllText('d:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_items_29nov.json', $json)
Write-Output 'Saved access_items_29nov.json'
$conn.Close()
