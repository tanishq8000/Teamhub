# Quick Setup Guide for TeamHub Backend

## Step 1: Start MySQL in XAMPP

1. Open **XAMPP Control Panel**
2. Click **Start** next to **MySQL**
3. Wait until it shows "Running"

## Step 2: Create Database

Once MySQL is running, open a new terminal and run:

```bash
cd "C:\Users\Tanishq Khandelwal\OneDrive\Desktop\TeamHub"
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS teamhub;"
C:\xampp\mysql\bin\mysql.exe -u root teamhub < database\schema.sql
```

Or simply open phpMyAdmin at http://localhost/phpmyadmin and:
1. Click "New" to create a database
2. Name it "teamhub"
3. Go to "Import" tab
4. Select `database/schema.sql` file
5. Click "Go"

## Step 3: Verify Backend is Running

The PHP server is already running at: **http://localhost:8080**

Test it by visiting: http://localhost:8080/api/auth/login

## Step 4: Access the Application

Open your browser and go to: **http://localhost:3000**

You should now be able to:
- Sign up for a new account
- Log in
- Create teams and projects
- Manage tasks

## Troubleshooting

**If MySQL won't start:**
- Make sure port 3306 is not in use
- Check XAMPP Control Panel for error messages

**If backend shows database errors:**
- Verify MySQL is running in XAMPP
- Verify database "teamhub" exists
- Check the .env file has correct database credentials
