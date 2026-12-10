@echo off
REM Démarre le service temps réel (Node.js doit être installé : https://nodejs.org)
cd /d "%~dp0"
if not exist node_modules (
  echo Installation des dependances...
  call npm install
)
node server.js
pause
