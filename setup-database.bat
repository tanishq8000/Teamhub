@echo off
echo Starting XAMPP MySQL...
call C:\xampp\mysql_start.bat

timeout /t 5

echo Creating TeamHub database...
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS teamhub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

echo Importing schema...
C:\xampp\mysql\bin\mysql.exe -u root teamhub < database\schema.sql

echo Database setup complete!
pause
