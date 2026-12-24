$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\DATA\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

$cmd = $conn.CreateCommand()
$cmd.CommandText = 'SELECT d.NoFaktur, d.Kode, d.Nama, d.Harga, d.Jumlah, d.SubTotal FROM DETAILJUAL d INNER JOIN MASTERJUAL m ON d.NoFaktur = m.NoFaktur WHERE m.Tanggal >= #2026-11-29 00:00:00# AND m.Tanggal <= #2026-11-29 23:59:59# ORDER BY d.NoFaktur'

$adapter = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
$dt = New-Object System.Data.DataTable
$null = $adapter.Fill($dt)

Write-Output ('Total detail rows: ' + $dt.Rows.Count)

$list = @()
foreach ($row in $dt.Rows) {
    $list += [PSCustomObject]@{
        NoFaktur = $row['NoFaktur']
        Kode     = $row['Kode']
        Nama     = $row['Nama']
        Harga    = [double]$row['Harga']
        Jumlah   = [double]$row['Jumlah']
        SubTotal = [double]$row['SubTotal']
    }
}

$json = $list | ConvertTo-Json -Depth 3
[System.IO.File]::WriteAllText('d:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_detail_29nov.json', $json)
Write-Output 'Saved access_detail_29nov.json'
$conn.Close()
