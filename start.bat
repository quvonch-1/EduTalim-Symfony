@echo off
chcp 65001 >nul
title EduTalim server
echo.
echo  EduTalim - masofaviy ta'lim platformasi
echo  ---------------------------------------
echo  1) XAMPP Control Panel'da MySQL ishga tushirilgan bo'lishi kerak.
echo  2) Brauzerda oching:  http://127.0.0.1:8000
echo.
cd /d "%~dp0"
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
