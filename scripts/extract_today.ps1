$connStr = 'Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\dbgrosir.mdb'
$conn = New-Object System.Data.OleDb.OleDbConnection($connStr)
$conn.Open()

function QueryToTable($sql) {
    $cmd = $conn.CreateCommand()
    $cmd.CommandText = $sql
    $da = New-Object System.Data.OleDb.OleDbDataAdapter($cmd)
    $dt = New-Object System.Data.DataTable
    $null = $da.Fill($dt)
    return $dt
}

Write-Output "--- MASTERJUAL (30/11/2026) ---"
$mj = QueryToTable "SELECT * FROM MASTERJUAL WHERE TGL_JUAL >= #2026-11-30 00:00:00# AND TGL_JUAL <= #2026-11-30 23:59:59# ORDER BY ID_JUAL ASC"
Write-Output "Count: $($mj.Rows.Count)"
if ($mj.Rows.Count -gt 0) {
    $sumTotal = ($mj | Measure-Object -Property TOT_BIAYA -Sum).Sum
    $sumBayar = ($mj | Measure-Object -Property TOT_BAYAR -Sum).Sum
    Write-Output "Total Omzet (TOT_BIAYA): Rp $sumTotal"
    Write-Output "Total Bayar: Rp $sumBayar"
    Write-Output "First ID_JUAL: $($mj.Rows[0]['ID_JUAL']), Last ID_JUAL: $($mj.Rows[$mj.Rows.Count - 1]['ID_JUAL'])"
}

Write-Output "`n--- MASTERBELI (30/11/2026) ---"
$mb = QueryToTable "SELECT * FROM MASTERBELI WHERE TGL_BELI >= #2026-11-30 00:00:00# AND TGL_BELI <= #2026-11-30 23:59:59# ORDER BY ID_BELI ASC"
Write-Output "Count: $($mb.Rows.Count)"
if ($mb.Rows.Count -gt 0) {
    $sumBeli = ($mb | Measure-Object -Property TOT_BIAYA -Sum).Sum
    Write-Output "Total Beli (TOT_BIAYA): Rp $sumBeli"
    foreach ($r in $mb.Rows) {
        Write-Output "ID_BELI: $($r['ID_BELI']), Supplier: $($r['KODE_SUPPLIER']), Biaya: $($r['TOT_BIAYA']), Ket: $($r['KETERANGAN'])"
    }
}

Write-Output "`n--- DATA_KEUANGAN (30/11/2026) ---"
$dk = QueryToTable "SELECT * FROM DATA_KEUANGAN WHERE Tanggal >= #2026-11-30 00:00:00# AND Tanggal <= #2026-11-30 23:59:59# ORDER BY ID ASC"
Write-Output "Count: $($dk.Rows.Count)"
foreach ($r in $dk.Rows) {
    Write-Output "ID: $($r['ID']), Jenis: $($r['JenisKeuangan']), Kode: $($r['KodeKeuangan']), Nama: $($r['NamaKeuangan']), Total: $($r['Total'])"
}

Write-Output "`n--- STOK_OPNAME_HDR (Recent) ---"
$soHdr = QueryToTable "SELECT TOP 5 * FROM STOK_OPNAME_HDR ORDER BY ID DESC"
foreach ($r in $soHdr.Rows) {
    Write-Output "ID: $($r['ID']), NO_STO: $($r['NO_STO']), Start: $($r['TGL_STO_START']), End: $($r['TGL_STO_END']), Ket: $($r['KETERANGAN']), Status: $($r['STATUS'])"
}

Write-Output "`n--- STOK_OPNAME_DTL (30/11/2026) ---"
$soDtl = QueryToTable "SELECT * FROM STOK_OPNAME_DTL WHERE TGL_STO >= #2026-11-30 00:00:00# AND TGL_STO <= #2026-11-30 23:59:59#"
Write-Output "Count: $($soDtl.Rows.Count)"
if ($soDtl.Rows.Count -gt 0) {
    foreach ($r in $soDtl.Rows | Select-Object -First 10) {
        Write-Output "ID_BARANG: $($r['ID_BARANG']), Nama: $($r['NAMA']), Awal: $($r['STOK_AWALSTO']), Akhir: $($r['STOK']), Ket: $($r['KETERANGAN'])"
    }
}

$conn.Close()
