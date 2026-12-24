$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\DATA\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

$cmd = $conn.CreateCommand()
$cmd.CommandText = 'SELECT TOP 1 * FROM MASTERJUAL'
$adapter = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
$dt = New-Object System.Data.DataTable
$null = $adapter.Fill($dt)

foreach ($col in $dt.Columns) {
    Write-Output ($col.ColumnName + ' : ' + $col.DataType.Name)
}

$conn.Close()
