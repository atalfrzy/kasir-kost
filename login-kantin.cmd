@echo off
setlocal
title Login Northflank - Kantin Nav
cd /d "%~dp0"
set "NF_CONFIG_DIR=%TEMP%\kantin-nav-northflank"
echo Salin tautan Northflank yang muncul di bawah ke Chrome.
echo Jika diminta menampilkan URL lengkap, ketik Y lalu tekan Enter.
echo Biarkan jendela ini terbuka selama login. Simpan tautan untuk diri sendiri.
echo.
call ".deploy\northflank-cli\node_modules\.bin\nf.cmd" login --do-not-open-browser --name kantin-nav
if errorlevel 1 (
  echo Login belum selesai. Jalankan kembali file ini untuk mendapat tautan baru.
) else (
  echo Login selesai. Kamu bisa kembali ke chat.
)
pause
