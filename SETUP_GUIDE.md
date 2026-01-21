# BeeUnity Plugin - Complete Setup Guide

## Overview
BeeUnity is a cutting-edge WordPress plugin that leverages deep learning and predictive analytics to support community beekeeping in Makueni County, Kenya. This guide will walk you through the complete setup process.

## Table of Contents
1. [Prerequisites](#prerequisites)
2. [Installation](#installation)
3. [Initial Configuration](#initial-configuration)
4. [Data Collection Setup](#data-collection-setup)
5. [Model Training](#model-training)
6. [Testing & Verification](#testing--verification)
7. [Usage Examples](#usage-examples)
8. [Troubleshooting](#troubleshooting)

## Prerequisites

### WordPress Environment
- WordPress 5.8 or higher
- PHP 7.4 or higher
- MySQL 5.7 or higher
- At least 512MB PHP memory limit
- Cron enabled for scheduled tasks

### Python Environment (for ML training)
- Python 3.8 or higher
- pip package manager
- Virtual environment (recommended)

### Server Requirements
- Sufficient disk space (at least 1GB for data and models)
- Write permissions for wp-content/uploads directory
- Internet connection for API access

## Installation

### Step 1: Upload Plugin Files
```bash
# Via WordPress Admin
1. Download the plugin ZIP file
2. Go to WordPress Admin > Plugins > Add New
3. Click "Upload Plugin"
4. Select the ZIP file and click "Install Now"
5. Click "Activate"

# OR via FTP/SSH
1. Upload the 'Matthew@B' folder to /wp-content/plugins/
2. Go to WordPress Admin > Plugins
3. Find "BeeUnity" and click "Activate"
```

### Step 2: Database Setup
Upon activation, the plugin automatically creates these database tables:
- `wp_beeunity_weather_data` - Weather records
- `wp_beeunity_ndvi_data` - Vegetation indices
- `wp_beeunity_hive_observations` - Manual observations
- `wp_beeunity_predictions` - ML predictions
- `wp_beeunity_marketplace` - Product listings
- `wp_beeunity_training_data` - ML training datasets

Verify tables were created:
```sql
SHOW TABLES LIKE 'wp_beeunity_%';
```

### Step 3: Set Up Python Environment
```bash
# Navigate to plugin ML scripts directory
cd wp-content/plugins/Matthew@B/ml-scripts

# Create virtual environment (recommended)
python -m venv venv

# Activate virtual environment
# On Windows:
venv\Scripts\activate
# On Linux/Mac:
source venv/bin/activate

# Install required packages
pip install -r requirements.txt

# Verify installation
python -c "import tensorflow as tf; print(tf.__version__)"
```

## Initial Configuration

### Step 1: Access Plugin Dashboard
1. Log into WordPress Admin
2. Navigate to **BeeUnity > Dashboard**
3. You should see the dashboard with 9 hives displayed on a map

### Step 2: Configure Settings
1. Go to **BeeUnity > Settings**
2. Set your preferences:
   - **Language**: English, Kiswahili, or Kamba
   - **Data Sync**: Enable automatic daily sync
   - **Notifications**: Enable alerts for high-risk conditions

### Step 3: Verify File Permissions
Ensure these directories are writable:
```bash
chmod -R 755 wp-content/uploads/beeunity/
```

The plugin creates these subdirectories:
- `/models/` - ML model files
- `/images/` - Hive images
- `/audio/` - Acoustic monitoring
- `/data/` - Exported datasets
- `/exports/` - CSV exports

## Data Collection Setup

### Step 1: Initial Data Sync
1. Go to **BeeUnity > Dashboard**
2. Click **"Sync Data Now"** button
3. Wait for the sync to complete (this may take 5-10 minutes for historical data)

This will fetch:
- Weather data (2023-01-01 to 2025-12-31) from Open-Meteo
- NDVI/vegetation data from Google Earth Engine

### Step 2: Verify Data Collection
```sql
-- Check weather data
SELECT hive_id, COUNT(*) as records, MIN(date_recorded), MAX(date_recorded)
FROM wp_beeunity_weather_data
GROUP BY hive_id;

-- Check NDVI data
SELECT hive_id, COUNT(*) as records, MIN(date_recorded), MAX(date_recorded)
FROM wp_beeunity_ndvi_data
GROUP BY hive_id;
```

Expected results: ~1,095 days × 9 hives = ~9,855 weather records

### Step 3: Set Up Automated Sync
The plugin automatically schedules daily syncs. Verify cron:
```bash
wp cron event list --path=/path/to/wordpress
```

Look for: `beeunity_daily_data_sync`

## Model Training

### Step 1: Prepare Training Data
1. Go to **BeeUnity > Data Management**
2. Click **"Export Training Data"**
3. Select hive(s) or export all
4. Download the exported JSON files

### Step 2: Train Colonization Model
```bash
cd wp-content/plugins/Matthew@B/ml-scripts

# Train the model
python train_colonization_model.py ../../../uploads/beeunity/models/colonization_training_data.json

# Expected output:
# - Model saved to: .../colonization_model.h5
# - Scaler saved to: .../colonization_scaler.json
# - TensorFlow.js version saved to: .../colonization_tfjs/
```

### Step 3: Train Disease Detection Model
```bash
python train_disease_model.py ../../../uploads/beeunity/models/disease_training_data.json
```

### Step 4: Train Yield Prediction Model
```bash
python train_yield_model.py ../../../uploads/beeunity/models/yield_training_data.json
```

### Step 5: Verify Models
Check that model files exist:
```bash
ls -lh ../../../uploads/beeunity/models/
```

You should see:
- `colonization_model.h5`
- `disease_model.h5`
- `yield_model.h5`
- Associated `.json` scaler files

## Testing & Verification

### Test 1: Colonization Prediction
1. Go to **BeeUnity > Predictions**
2. Select **Hive 1**
3. Click **"Run Colonization Prediction"**
4. Verify you see predictions for next 30 days with confidence scores

### Test 2: Disease Detection
1. Go to **BeeUnity > Disease & Pests**
2. Select **Hive 1**
3. Click **"Detect Risks"**
4. Verify risk analysis for Varroa mites, AFB, Nosema, etc.

### Test 3: Yield Prediction
1. Go to **BeeUnity > Yield Optimizer**
2. Select **Hive 1**
3. Set harvest date (e.g., 30 days from now)
4. Click **"Predict Yield"**
5. Verify predicted yield and recommendations

### Test 4: Marketplace
1. Go to **BeeUnity > Marketplace**
2. Create a test listing:
   - Product: Honey
   - Quantity: 5 kg
   - Price: 1500 KSh/kg
3. Verify listing appears
4. Add shortcode `[beeunity_marketplace]` to a page
5. Verify public marketplace display

## Usage Examples

### Example 1: Find Best Colonization Window
```php
// In WordPress theme or plugin
$predictor = new BeeUnity_Colonization_Predictor();
$windows = $predictor->get_best_windows(1, 90); // Hive 1, next 90 days

if ($windows['success']) {
    foreach ($windows['windows'] as $window) {
        echo "Best period: {$window['start']} to {$window['end']}\n";
        echo "Average score: " . ($window['avg_score'] * 100) . "%\n";
    }
}
```

### Example 2: Monitor Disease Risks
```php
$detector = new BeeUnity_Disease_Detector();
$risks = $detector->detect_risks(1); // Hive 1

if ($risks['success']) {
    foreach ($risks['risks'] as $risk) {
        if ($risk['risk_level'] > 0.7) {
            // Send alert
            $message = "High risk of {$risk['name']} detected in Hive 1!";
            wp_mail('farmer@example.com', 'BeeUnity Alert', $message);
        }
    }
}
```

### Example 3: Optimize Harvest Timing
```php
$optimizer = new BeeUnity_Yield_Optimizer();
$optimal = $optimizer->optimize_harvest_timing(1); // Hive 1

if ($optimal['success'] && $optimal['optimal_date']) {
    echo "Best harvest date: {$optimal['optimal_date']['date']}\n";
    echo "Expected yield: {$optimal['optimal_date']['yield']} kg\n";
}
```

### Example 4: Display Hive Status (Shortcode)
```html
<!-- Add to any WordPress page/post -->
[beeunity_hive_status hive_id="1"]
```

## Data Visualization

### Generate Visualizations
```bash
cd wp-content/plugins/Matthew@B/ml-scripts

# Export data first
python visualize_data.py ../../../uploads/beeunity/exports/beeunity_data_all_2026-01-12.json

# Generated plots:
# - time_series_analysis.png
# - correlation_heatmap.png
# - scatter_plots.png
# - seasonal_analysis.png
# - summary_statistics.txt
```

## Troubleshooting

### Issue: Data Sync Fails
**Solution:**
```php
// Check error logs
tail -f wp-content/debug.log

// Manually sync via code
$weather_api = new BeeUnity_OpenMeteo_API();
$results = $weather_api->sync_all_hives('2024-01-01', '2024-12-31');
var_dump($results);
```

### Issue: Python Models Won't Train
**Solution:**
```bash
# Verify Python version
python --version  # Should be 3.8+

# Check TensorFlow installation
python -c "import tensorflow as tf; print(tf.__version__)"

# Reinstall if needed
pip uninstall tensorflow
pip install tensorflow==2.13.0
```

### Issue: Cron Not Running
**Solution:**
```bash
# Check WordPress cron
wp cron event list

# Manually trigger sync
wp cron event run beeunity_daily_data_sync

# If cron is disabled, add to system cron:
*/5 * * * * wget -q -O - https://yoursite.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```

### Issue: Missing Visualizations
**Solution:**
```php
// Check Chart.js and Leaflet are loading
// View page source and verify:
// - chart.js is loaded
// - leaflet.js is loaded
// - beeunity-admin.js is loaded

// Clear cache
wp cache flush
```

## Advanced Configuration

### Custom Hive Locations
Edit the plugin constants in `beeunity.php`:
```php
define('BEEUNITY_HIVES', [
    1 => ['lat' => YOUR_LAT, 'lon' => YOUR_LON, 'name' => 'Your Hive 1'],
    // Add more hives...
]);
```

### Adjust Data Collection Period
```php
define('BEEUNITY_DATA_START_DATE', '2023-01-01');
define('BEEUNITY_DATA_END_DATE', '2025-12-31');
```

### API Configuration
The Google Earth Engine API key is pre-configured. To use your own:
```php
define('BEEUNITY_GEE_API_KEY', 'YOUR_API_KEY');
```

## Performance Optimization

### Database Indexing
Already optimized with indexes on:
- `(hive_id, date_recorded)`
- `(hive_id, prediction_type, prediction_date)`

### Caching
Enable object caching for better performance:
```php
// wp-config.php
define('WP_CACHE', true);
```

### AJAX Optimization
Predictions are cached for 1 hour. Adjust if needed in AJAX handlers.

## Security Best Practices

1. **Restrict Access**: Only administrators can access BeeUnity admin pages
2. **Nonce Verification**: All AJAX requests use WordPress nonces
3. **Data Sanitization**: All user inputs are sanitized
4. **SQL Injection Prevention**: Using prepared statements

## Support & Resources

- **Documentation**: Full API documentation in README.md
- **Issue Tracker**: Report bugs via plugin support
- **Community**: Join the Makueni beekeepers community
- **Updates**: Check for plugin updates regularly

## Next Steps

1. ✅ Plugin installed and activated
2. ✅ Data synced from APIs
3. ✅ ML models trained
4. ✅ Predictions working
5. ⏭️ Train farmers on using the system
6. ⏭️ Set up marketplace for honey sales
7. ⏭️ Monitor and refine predictions
8. ⏭️ Collect feedback and iterate

## Success Metrics

Track these KPIs:
- Hive colonization success rate
- Early disease detection rate
- Honey yield improvement
- Marketplace transactions
- Farmer satisfaction

---

**Congratulations!** Your BeeUnity plugin is now fully configured and ready to support community beekeeping in Makueni County. 🐝

For questions or support, contact: support@beeunity.makueni.org
