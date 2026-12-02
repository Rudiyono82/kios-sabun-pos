@echo off
echo Memasang KSP Raw Print Bridge agar otomatis berjalan saat Windows menyala...
set "TARGET=%~dp0KspRawPrintBridge.exe"
set "STARTUP=%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup"
set "VBS=%TEMP%\ksp_shortcut.vbs"

echo Set oWS = WScript.CreateObject("WScript.Shell") > "%VBS%"
echo sLinkFile = "%STARTUP%\KSP Raw Print Bridge.lnk" >> "%VBS%"
echo Set oLink = oWS.CreateShortcut(sLinkFile) >> "%VBS%"
echo oLink.TargetPath = "%TARGET%" >> "%VBS%"
echo oLink.WorkingDirectory = "%~dp0" >> "%VBS%"
echo oLink.Save >> "%VBS%"
cscript //nologo "%VBS%"
del "%VBS%"

start "" "%TARGET%"
echo.
echo [SUKSES] KSP Raw Print Bridge sudah berjalan dan terpasang di Startup Windows!
echo Cek ikon di pojok kanan bawah (System Tray) untuk Cetak Test Struk atau pilih printer.
pause
