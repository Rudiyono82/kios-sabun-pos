$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

foreach ($tbl in @('MASTERJUAL', 'PENJUALAN', 'MASTERBELI', 'PEMBELIAN', 'DATA_KEUANGAN', 'STOK_OPNAME_HDR', 'STOK_OPNAME_DTL')) {
    Write-Output "=== TABLE: $tbl ==="
    $cmd = $conn.CreateCommand()
    $cmd.CommandText = "SELECT TOP 1 * FROM [$tbl]"
    $da = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
    $dt = New-Object System.Data.DataTable
    try {
        $null = $da.Fill($dt)
        $cols = ($dt.Columns | ForEach-Object { $_.ColumnName }) -join ', '
        Write-Output "Columns: $cols"
    } catch {
        Write-Output "Error: $_"
    }
}

$conn.Close()
