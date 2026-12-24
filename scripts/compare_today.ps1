$conn = New-Object -ComObject ADODB.Connection
$conn.Open("Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\DATA\dbgrosir.mdb;")

$sql = "SELECT ID_JUAL, TGL_JUAL, TOT_BIAYA, TOT_BAYAR, TOT_SISA, KODE_USER, CARA_BAYAR, KETERANGAN FROM MASTERJUAL WHERE TGL_JUAL >= #2026-11-29 00:00:00# AND TGL_JUAL <= #2026-11-29 23:59:59# ORDER BY ID_JUAL ASC"
$rs = $conn.Execute($sql)

$accessList = @()
$totalBiaya = 0

while (-not $rs.EOF) {
    $idJual = [string]$rs.Fields.Item('ID_JUAL').Value
    $tgl = [datetime]$rs.Fields.Item('TGL_JUAL').Value
    $biaya = [double]$rs.Fields.Item('TOT_BIAYA').Value
    $bayar = [double]$rs.Fields.Item('TOT_BAYAR').Value
    $sisa = [double]$rs.Fields.Item('TOT_SISA').Value
    $user = [string]$rs.Fields.Item('KODE_USER').Value
    $cara = [string]$rs.Fields.Item('CARA_BAYAR').Value
    $ket = [string]$rs.Fields.Item('KETERANGAN').Value

    $totalBiaya += $biaya
    $accessList += [PSCustomObject]@{
        NoFaktur = $idJual
        Tanggal = $tgl.ToString("yyyy-MM-dd HH:mm:ss")
        Total = $biaya
        Bayar = $bayar
        Kembalian = $sisa
        User = $user
        CaraBayar = $cara
        Keterangan = $ket
    }
    $rs.MoveNext()
}
$rs.Close()
$conn.Close()

Write-Output ("ACCESS COUNT: " + $accessList.Count)
Write-Output ("ACCESS TOTAL: Rp " + $totalBiaya.ToString("N0"))

$accessList | ConvertTo-Json -Depth 4 | Set-Content "d:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_29nov.json"
Write-Output "Saved to access_29nov.json"
