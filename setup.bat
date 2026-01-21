@echo off
REM BeeUnity Quick Setup Script for Windows
REM This script helps automate the initial setup of the BeeUnity plugin

echo ======================================
echo BeeUnity Plugin - Quick Setup
echo ======================================
echo.

REM Get plugin directory
set PLUGIN_DIR=%~dp0
set UPLOAD_DIR=%PLUGIN_DIR%..\..\..\..\uploads\beeunity
set ML_DIR=%PLUGIN_DIR%ml-scripts

echo Plugin directory: %PLUGIN_DIR%
echo.

REM Step 1: Check Python installation
echo Step 1: Checking Python installation...
python --version >nul 2>&1
if %errorlevel% equ 0 (
    for /f "tokens=*" %%i in ('python --version') do set PYTHON_VERSION=%%i
    echo [OK] Python found: %PYTHON_VERSION%
) else (
    echo [ERROR] Python not found. Please install Python 3.8 or higher.
    pause
    exit /b 1
)

REM Step 2: Create necessary directories
echo.
echo Step 2: Creating directory structure...
if not exist "%UPLOAD_DIR%" mkdir "%UPLOAD_DIR%"
if not exist "%UPLOAD_DIR%\models" mkdir "%UPLOAD_DIR%\models"
if not exist "%UPLOAD_DIR%\images" mkdir "%UPLOAD_DIR%\images"
if not exist "%UPLOAD_DIR%\audio" mkdir "%UPLOAD_DIR%\audio"
if not exist "%UPLOAD_DIR%\data" mkdir "%UPLOAD_DIR%\data"
if not exist "%UPLOAD_DIR%\exports" mkdir "%UPLOAD_DIR%\exports"
if not exist "%UPLOAD_DIR%\visualizations" mkdir "%UPLOAD_DIR%\visualizations"

if %errorlevel% equ 0 (
    echo [OK] Directories created successfully
) else (
    echo [ERROR] Failed to create directories
    pause
    exit /b 1
)

REM Step 3: Check for virtual environment
echo.
echo Step 3: Setting up Python virtual environment...
cd /d "%ML_DIR%"

if not exist "venv" (
    echo Creating virtual environment...
    python -m venv venv
    if %errorlevel% equ 0 (
        echo [OK] Virtual environment created
    ) else (
        echo [ERROR] Failed to create virtual environment
        pause
        exit /b 1
    )
) else (
    echo [OK] Virtual environment already exists
)

REM Step 4: Activate virtual environment and install dependencies
echo.
echo Step 4: Installing Python dependencies...
call venv\Scripts\activate.bat

if %errorlevel% equ 0 (
    echo Installing packages (this may take a few minutes)...
    python -m pip install --upgrade pip >nul 2>&1
    pip install -r requirements.txt
    
    if %errorlevel% equ 0 (
        echo [OK] Python dependencies installed successfully
    ) else (
        echo [ERROR] Failed to install dependencies
        pause
        exit /b 1
    )
) else (
    echo [WARNING] Could not activate virtual environment
)

REM Step 5: Verify TensorFlow installation
echo.
echo Step 5: Verifying TensorFlow installation...
python -c "import tensorflow as tf; print('TensorFlow version:', tf.__version__)" 2>nul

if %errorlevel% equ 0 (
    echo [OK] TensorFlow is working correctly
) else (
    echo [WARNING] TensorFlow verification failed
)

REM Step 6: Display next steps
echo.
echo ======================================
echo Setup Complete!
echo ======================================
echo.
echo Next steps:
echo 1. Activate the BeeUnity plugin in WordPress Admin
echo 2. Go to BeeUnity ^> Dashboard
echo 3. Click 'Sync Data Now' to fetch historical data
echo 4. Wait for data sync to complete (5-10 minutes)
echo 5. Go to BeeUnity ^> Data Management and export training data
echo 6. Train the ML models:
echo.
echo    cd %ML_DIR%
echo    venv\Scripts\activate
echo    python train_colonization_model.py %UPLOAD_DIR%\models\colonization_training_data.json
echo    python train_disease_model.py %UPLOAD_DIR%\models\disease_training_data.json
echo    python train_yield_model.py %UPLOAD_DIR%\models\yield_training_data.json
echo.
echo 7. Test predictions in BeeUnity ^> Predictions
echo.
echo For detailed instructions, see SETUP_GUIDE.md
echo.
echo Happy Beekeeping! [bee emoji]
echo.

pause
