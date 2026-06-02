# Rental PHP Project

This is a PHP + MySQL rental system designed for local development under XAMPP.

## Local setup

1. Start XAMPP Apache and MySQL.
2. Open `http://localhost/phpmyadmin`.
3. Create a database named `rental`.
4. Import `rental.sql`.
5. Open the app:
   - User: `http://localhost/rental/main/index.php`
   - Admin: `http://localhost/rental/admin/index.php`

## Database credentials

The code uses default XAMPP MySQL credentials:

- Host: `localhost`
- Database: `rental`
- User: `root`
- Password: `` (blank)

## Docker local development

This repo now includes Docker support for local development.

1. Install Docker Desktop.
2. From the project root run:
   ```bash
   docker-compose up --build
   ```
3. Visit:
   - User: `http://localhost:8080/main/index.php`
   - Admin: `http://localhost:8080/admin/index.php`

The database will be initialized from `rental.sql`.

## Remote deployment

For remote deployment, this project now reads database credentials from environment variables:

- `DB_HOST`
- `DB_USER`
- `DB_PASSWORD`
- `DB_NAME`

If your platform supports Docker, you can deploy the repository with the existing `Dockerfile` and `docker-compose.yml` (for local testing) and use a separate managed MySQL service for production.

In your hosting provider, set the environment variables above to match your MySQL service connection information.

## Notes

- This project is PHP/MySQL and cannot be deployed directly on Netlify or Vercel.
- Recommended deployment platforms for this app:
  - Render
  - Railway
  - DigitalOcean App Platform
  - Cloudways
  - A VPS with Apache/Nginx and PHP
- For Docker-capable hosting, use the included `Dockerfile` and `docker-compose.yml`.
