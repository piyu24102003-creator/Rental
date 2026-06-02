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

Render deploys this app as a Docker service, but Render does not provide a managed MySQL database. You must use an external MySQL-compatible database service and set the environment variables above to match that service.

This repo includes a Render blueprint at `render.yaml` for a Docker-based web service.

### Deploy on Render

1. Create a Render account.
2. Connect your GitHub repo: `https://github.com/piyu24102003-creator/Rental.git`.
3. Add a new Web Service and choose the repo and branch `main`.
4. Use the existing `Dockerfile` from this project.
5. Set environment variables:
   - `DB_HOST`
   - `DB_USER`
   - `DB_PASSWORD`
   - `DB_NAME` (usually `rental`)
6. Deploy the service.

### Recommended MySQL hosts for Render

- ClearDB
- PlanetScale (MySQL compatibility mode)
- Amazon RDS / Amazon Aurora MySQL
- DigitalOcean Managed Databases (MySQL)
- Any other external MySQL server you control

## Notes

- This project is PHP/MySQL and cannot be deployed directly on Netlify or Vercel.
- Recommended deployment platforms for this app:
  - Render
  - Railway
  - DigitalOcean App Platform
  - Cloudways
  - A VPS with Apache/Nginx and PHP
- For Docker-capable hosting, use the included `Dockerfile` and `docker-compose.yml`.
