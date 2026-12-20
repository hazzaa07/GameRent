@echo off
setlocal
if not exist "C:\xampp\php\php.exe" (
  echo PHP XAMPP tidak ditemukan. Jalankan siapkan.php lewat PHP CLI.
  pause
  exit /b 1
)
"C:\xampp\php\php.exe" "%~dp0siapkan.php"
pause
