$conn = New-Object -ComObject ADODB.Connection
$conn.Open("Provider=Microsoft.Jet.OLEDB.4.0;Data Source=D:\dev\ksr\APLIKASI POS\DATA\dbgrosir.mdb;")
$rs = $conn.Execute("SELECT NO_FAKTUR, TANGGAL, TOTAL, BAYAR, SISA, METODE_PEMBAYARAN FROM PENJUALAN ORDER BY NO_FAKTUR ASC")
$items = @()
$sum = 0
while (-not $rs.EOF) {
    try {
        $dt = [datetime]$rs.Fields.Item('TANGGAL').Value
        if ($dt.ToString("yyyy-MM-dd") -eq "2026-11-29") {
            $faktur = [string]$rs.Fields.Item('NO_FAKTUR').Value
            $tot = [double]$rs.Fields.Item('TOTAL').Value
            $sum += $tot
            $items += [PSCustomObject]@{
                Faktur = $faktur
                Tanggal = $dt.ToString("yyyy-MM-dd HH:mm:ss")
                Total = $tot
                Bayar = [double]$rs.Fields.Item('BAYAR').Value
                Metode = [string]$rs.Fields.Item('METODE_PEMBAYARAN').Value
            }
        }
    } catch {}
    $rs.MoveNext()
}
$rs.Close()
$conn.Close()

Write-Output ("Total Records in Access: " + $items.Count)
Write-Output ("Total Omzet in Access: Rp " + $sum.ToString("N0"))

# Export to json so we can easily compare
$items | ConvertTo-Json -Depth 3 | Set-Content "d:\dev\ksr\APLIKASI POS\pos-ci-ci4\scripts\access_today.json"
Write-Output "Saved to access_today.json"
