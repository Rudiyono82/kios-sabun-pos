$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\DATA\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

$cmd = $conn.CreateCommand()
$cmd.CommandText = "SELECT ID_BARANG, NAMA_BARANG, HARGA_JUAL, HARGA_BELI FROM BARANG WHERE ID_BARANG IN ('B2019094', 'B2019289', 'B2020401', 'B2020404', 'B2020402', 'B2020400')"
$adapter = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
$dt = New-Object System.Data.DataTable
$null = $adapter.Fill($dt)

foreach ($row in $dt.Rows) {
    Write-Output ($row['ID_BARANG'] + ' | ' + $row['NAMA_BARANG'] + ' | Rp ' + $row['HARGA_JUAL'])
}

$conn.Close()
