@echo off
REM Stops the dedicated Lab 4 MySQL instance.
set "BASE=C:\Program Files\MySQL\MySQL Server 8.0"
"%BASE%\bin\mysqladmin.exe" -u root -h 127.0.0.1 -P 3307 shutdown
echo MySQL lab instance stopped.
