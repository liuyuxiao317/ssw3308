@echo off
REM Starts the dedicated Lab 4 MySQL instance on 127.0.0.1:3307.
REM The normal Windows service "MySQL80" stays untouched on port 3306.
set "BASE=C:\Program Files\MySQL\MySQL Server 8.0"
set "DATA=D:\mysql-lab4\data"

start "" "%BASE%\bin\mysqld.exe" --basedir="%BASE%" --datadir="%DATA%" --port=3307 --mysqlx=0 --bind-address=127.0.0.1 --log-error="D:\mysql-lab4\server.err" --pid-file="D:\mysql-lab4\mysqld.pid"
echo MySQL lab instance is starting on 127.0.0.1:3307 ...
