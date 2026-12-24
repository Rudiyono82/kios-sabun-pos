$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

$cmd = $conn.CreateCommand()
$cmd.CommandText = "SELECT * FROM BARANG_PENDING_STOK ORDER BY ID ASC"
$da = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
$dt = New-Object System.Data.DataTable
$null = $da.Fill($dt)

$rows = @()
foreach ($r in $dt.Rows) {
    $obj = [ordered]@{}
    foreach ($c in $dt.Columns) {
        $val = $r[$c.ColumnName]
        if ($val -is [DBNull]) { $obj[$c.ColumnName] = $null }
        elseif ($val -is [DateTime]) { $obj[$c.ColumnName] = $val.ToString("yyyy-MM-dd HH:mm:ss") }
        else { $obj[$c.ColumnName] = $val }
    }
    $rows += $obj
}

$json = $rows | ConvertTo-Json -Depth 5
[System.IO.File]::WriteAllText('D:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_pending_stok.json', $json, [System.Text.Encoding]::UTF8)
Write-Output "Exported $($rows.Count) rows of BARANG_PENDING_STOK"

$conn.Close()
