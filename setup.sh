#!/bin/bash
#
# BeeUnity Quick Setup Script
# This script helps automate the initial setup of the BeeUnity plugin
#

echo "======================================"
echo "BeeUnity Plugin - Quick Setup"
echo "======================================"
echo ""

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Get plugin directory
PLUGIN_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
UPLOAD_DIR="$PLUGIN_DIR/../../../uploads/beeunity"
ML_DIR="$PLUGIN_DIR/ml-scripts"

echo "Plugin directory: $PLUGIN_DIR"
echo ""

# Step 1: Check Python installation
echo "Step 1: Checking Python installation..."
if command -v python3 &> /dev/null; then
    PYTHON_VERSION=$(python3 --version)
    echo -e "${GREEN}✓${NC} Python found: $PYTHON_VERSION"
else
    echo -e "${RED}✗${NC} Python 3 not found. Please install Python 3.8 or higher."
    exit 1
fi

# Step 2: Create necessary directories
echo ""
echo "Step 2: Creating directory structure..."
mkdir -p "$UPLOAD_DIR"/{models,images,audio,data,exports,visualizations}
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓${NC} Directories created successfully"
else
    echo -e "${RED}✗${NC} Failed to create directories"
    exit 1
fi

# Step 3: Set permissions
echo ""
echo "Step 3: Setting directory permissions..."
chmod -R 755 "$UPLOAD_DIR"
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓${NC} Permissions set successfully"
else
    echo -e "${YELLOW}⚠${NC} Warning: Could not set permissions. You may need to do this manually."
fi

# Step 4: Check for virtual environment
echo ""
echo "Step 4: Setting up Python virtual environment..."
cd "$ML_DIR"

if [ ! -d "venv" ]; then
    echo "Creating virtual environment..."
    python3 -m venv venv
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}✓${NC} Virtual environment created"
    else
        echo -e "${RED}✗${NC} Failed to create virtual environment"
        exit 1
    fi
else
    echo -e "${GREEN}✓${NC} Virtual environment already exists"
fi

# Step 5: Activate virtual environment and install dependencies
echo ""
echo "Step 5: Installing Python dependencies..."
source venv/bin/activate 2>/dev/null || source venv/Scripts/activate 2>/dev/null

if [ $? -eq 0 ]; then
    echo "Installing packages (this may take a few minutes)..."
    pip install --upgrade pip > /dev/null 2>&1
    pip install -r requirements.txt
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}✓${NC} Python dependencies installed successfully"
    else
        echo -e "${RED}✗${NC} Failed to install dependencies"
        exit 1
    fi
else
    echo -e "${YELLOW}⚠${NC} Could not activate virtual environment. Skipping dependency installation."
fi

# Step 6: Verify TensorFlow installation
echo ""
echo "Step 6: Verifying TensorFlow installation..."
python3 -c "import tensorflow as tf; print('TensorFlow version:', tf.__version__)" 2>/dev/null

if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓${NC} TensorFlow is working correctly"
else
    echo -e "${YELLOW}⚠${NC} TensorFlow verification failed. Models may need to be retrained."
fi

# Step 7: Check for WordPress
echo ""
echo "Step 7: Checking WordPress installation..."
WP_CONFIG="$PLUGIN_DIR/../../../wp-config.php"

if [ -f "$WP_CONFIG" ]; then
    echo -e "${GREEN}✓${NC} WordPress installation found"
else
    echo -e "${YELLOW}⚠${NC} WordPress config not found at expected location"
fi

# Step 8: Display next steps
echo ""
echo "======================================"
echo "Setup Complete!"
echo "======================================"
echo ""
echo "Next steps:"
echo "1. Activate the BeeUnity plugin in WordPress Admin"
echo "2. Go to BeeUnity > Dashboard"
echo "3. Click 'Sync Data Now' to fetch historical data"
echo "4. Wait for data sync to complete (5-10 minutes)"
echo "5. Go to BeeUnity > Data Management and export training data"
echo "6. Train the ML models:"
echo ""
echo "   cd $ML_DIR"
echo "   source venv/bin/activate"
echo "   python train_colonization_model.py $UPLOAD_DIR/models/colonization_training_data.json"
echo "   python train_disease_model.py $UPLOAD_DIR/models/disease_training_data.json"
echo "   python train_yield_model.py $UPLOAD_DIR/models/yield_training_data.json"
echo ""
echo "7. Test predictions in BeeUnity > Predictions"
echo ""
echo "For detailed instructions, see SETUP_GUIDE.md"
echo ""
echo -e "${GREEN}Happy Beekeeping! 🐝${NC}"
echo ""
