#!/bin/bash

# Define variables
PLUGIN_SLUG="atom"
BUILD_DIR="build"
ZIP_NAME="${PLUGIN_SLUG}.zip"

# Clean up previous build
echo "Cleaning up previous build..."
rm -rf "$BUILD_DIR"
rm -f "$ZIP_NAME"

# Create build directory structure
echo "Creating build directory..."
mkdir -p "$BUILD_DIR/$PLUGIN_SLUG"

# Copy files to build directory
echo "Copying plugin files..."
cp "atom.php" "$BUILD_DIR/$PLUGIN_SLUG/"
cp "uninstall.php" "$BUILD_DIR/$PLUGIN_SLUG/"
cp -r "assets" "$BUILD_DIR/$PLUGIN_SLUG/"
cp -r "includes" "$BUILD_DIR/$PLUGIN_SLUG/"
cp -r "templates" "$BUILD_DIR/$PLUGIN_SLUG/"

# Exclude specific files/directories if they accidentally got copied (though we copied specifically above)
# This is a double check/cleanup if we used copy all approach, but specific copy is safer.
# However, if includes/ or templates/ have junk, we clean it here.
echo "Cleaning up unwanted files from build..."
find "$BUILD_DIR/$PLUGIN_SLUG" -name ".DS_Store" -delete
find "$BUILD_DIR/$PLUGIN_SLUG" -name ".git" -exec rm -rf {} +
find "$BUILD_DIR/$PLUGIN_SLUG" -name "debug_data.php" -delete

# Zip the plugin
echo "Zipping the plugin..."
cd "$BUILD_DIR" || exit
zip -r "../$ZIP_NAME" "$PLUGIN_SLUG" > /dev/null
cd ..

# Verification
if [ -f "$ZIP_NAME" ]; then
    echo "Build successful! Created $ZIP_NAME"
    echo "Contents:"
    unzip -l "$ZIP_NAME"
else
    echo "Build failed!"
    exit 1
fi

# Clean up build dir
rm -rf "$BUILD_DIR"
