# MySQL Port Conflict - Solution

## Problem
You have **MySQL80 service already running** on port 3306, which prevents XAMPP's MySQL from starting.

## Solution Options

### Option 1: Use the Existing MySQL80 Service (Recommended)

Since you already have MySQL running, let's use it instead of XAMPP's MySQL!

1. **Create the database:**
   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS teamhub;"
   mysql -u root -p teamhub < database\schema.sql
   ```

2. **If MySQL command is not found**, try:
   ```bash
   "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p
   ```

3. **Or use MySQL Workbench** (if installed):
   - Open MySQL Workbench
   - Connect to localhost
   - Run the SQL from `database/schema.sql`

### Option 2: Stop MySQL80 and Use XAMPP MySQL

If you want to use XAMPP's MySQL instead:

1. **Stop the MySQL80 service:**
   ```bash
   net stop MySQL80
   ```
   (Run Command Prompt as Administrator)

2. **Then start MySQL in XAMPP Control Panel**

### Option 3: Change XAMPP MySQL Port

Configure XAMPP to use a different port (e.g., 3307) instead of 3306.

## Recommended: Use MySQL Workbench

If you have MySQL Workbench installed:
1. Open MySQL Workbench
2. Connect to Local instance (usually root with no password or your password)
3. File → Run SQL Script
4. Select: `database/schema.sql`
5. Click "Run"

Done! The database is ready.
