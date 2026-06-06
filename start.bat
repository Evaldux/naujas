@echo off
echo ========================================
echo   Taisykla Kaunas - Svetaine paleidziama
echo ========================================

:: Naudojame PHP iš vietinio php/ aplanko
set PHP_PATH=php\php.exe
set PORT=8080

echo Tikrinama PHP...
if exist %PHP_PATH% (
    echo PHP rastas. Paleidziamas serveris ant porto %PORT%...
    
    :: Atidarome naršyklę su index.html
    start http://127.0.0.1:%PORT%/index.html
    
    :: Paleidžiame PHP serverį
    %PHP_PATH% -S 127.0.0.1:%PORT% -t .
) else (
    echo KLAIDA: php\php.exe nerastas!
    echo Patikrink, ar aplanke "php" yra failas php.exe
    pause
    exit
)

pause