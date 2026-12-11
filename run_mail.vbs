Option Explicit

Dim shell, scriptPath
Set shell = CreateObject("WScript.Shell")

scriptPath = "C:\xampp\htdocs\emploi_temps\run_mail.bat"
shell.Run Chr(34) & scriptPath & Chr(34), 0, True

Set shell = Nothing
