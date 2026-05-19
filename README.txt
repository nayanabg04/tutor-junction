# Bright Minds Tuition Website — README
# =======================================
#
# STRUCTURE
# ---------
# index.html        Main landing page
# register.php      Form handler — saves registrations to CSV
# admin.php         Password-protected admin panel
# data/
#   registrations.csv   Auto-created on first submission
#   .htaccess           Blocks direct browser access to data/
#
# BEFORE GOING LIVE
# -----------------
# 1. Open admin.php and change ADMIN_PASSWORD to something strong
# 2. Optionally set NOTIFY_EMAIL in register.php to get email alerts
# 3. Update all placeholder content in index.html (name, address, phone, etc.)
#
# FUTURE UPGRADE PATH (CSV → MySQL)
# ----------------------------------
# The register.php saveToCSV() function is the only thing to swap out.
# Hostinger's shared plans include MySQL + phpMyAdmin — when ready:
#   1. Create a DB via Hostinger hPanel
#   2. Replace saveToCSV() with a PDO INSERT
#   3. Update admin.php to read from DB instead of CSV
#   All field names stay the same — clean migration!
#
# UPLOADING TO HOSTINGER
# ----------------------
# 1. Log into Hostinger hPanel
# 2. Go to Files → File Manager
# 3. Navigate to public_html
# 4. Upload brightminds.zip and extract it
# 5. Done! Visit yoursite.com to see it live 🎉
