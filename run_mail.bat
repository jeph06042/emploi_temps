@echo off
setlocal
cd /d "C:\xampp\htdocs\emploi_temps"

if not exist "storage" mkdir "storage"

"C:\xampp\php\php.exe" "C:\xampp\htdocs\emploi_temps\bin\envoyer_notifications.php" >> "C:\xampp\htdocs\emploi_temps\storage\worker.log" 2>&1

endlocal
