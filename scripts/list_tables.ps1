$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\DATA\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

$schema = $conn.GetSchema('Tables')
foreach ($row in $schema.Rows) {
    if ($row['TABLE_TYPE'] -eq 'TABLE') {
        Write-Output $row['TABLE_NAME']
    }
}

$conn.Close()
