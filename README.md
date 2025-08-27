# Modular User Authentication System (PHP + MySQL + JWT)

A clean, modular authentication API built in vanilla PHP with PDO and JWT, featuring input validation, password hashing, and middleware. Includes a Postman collection, MySQL schema, and a small HTML demo.

## Tech Stack
- PHP 8+ (vanilla)
- MySQL 5.7/8 (PDO)
- JWT (HS256, no external library)
- Apache (.htaccess) or PHP's built-in server

## Features
- Register with full name, email, password, confirm password
- Input validation (email format, password strength, required fields)
- Password hashing with `password_hash` (bcrypt)
- Email verification flow with token and `/verify`
- Login returns JWT (short TTL) and optional Remember Me cookie (long TTL)
- Logout invalidates token using a blacklist
- `GET /me` protected route via Bearer token
- Modular structure: routes/controllers/services/middleware/utils/database
- Postman collection and demo HTML

## Project Structure
```
public/
  index.php        # Router + endpoints
  .htaccess        # Pretty URLs
  demo.html        # Minimal front-end to test
src/
  controllers/AuthController.php
  services/UserService.php
  middleware/{AuthMiddleware.php, Validation.php}
  utils/{JWT.php, Response.php}
  database/Database.php
config/
  config.php
  .env.example
sql/
  schema.sql
postman/
  collection.json
README.md
```

## Setup
1. Create database and import schema:
   ```sql
   CREATE DATABASE authdb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE authdb;
   SOURCE sql/schema.sql;
   ```

2. Copy env and configure:
   ```bash
   cp config/.env.example config/.env
   ```
   Then edit `config/.env`:
   ```
   APP_KEY=REPLACE_WITH_A_LONG_RANDOM_SECRET
   APP_URL=http://localhost/php-auth-modular/public
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=authdb
   DB_USER=root
   DB_PASS=
   JWT_TTL=3600
   JWT_REMEMBER_TTL=2592000
   ```

3. Serve the app (choose one):
   - **Apache**: Put the project so that `/public` is accessible; `.htaccess` routes to `index.php`.
   - **Built-in server** (for local testing):
     ```bash
     php -S localhost:8000 -t public
     ```

4. Test with Postman or the included `public/demo.html` page.

## API Endpoints
- `POST /register` JSON body:
  ```json
  {"full_name":"Jane Doe","email":"jane@example.com","password":"Secret123","confirm_password":"Secret123"}
  ```
  Response includes `verify_link` for manual verification during local testing.

- `GET /verify?token=...`

- `POST /login` JSON body:
  ```json
  {"email":"jane@example.com","password":"Secret123","remember":true}
  ```

- `GET /me` with header `Authorization: Bearer <token>`

- `POST /logout` JSON body:
  ```json
  {"token":"<token>"}
  ```
  (or pass in `Authorization` header)

## Sample Credentials (for quick testing)
After registering and verifying the user, use the same email/password to log in.

## Security Notes
- Uses PDO prepared statements to prevent SQL injection.
- Passwords are stored using bcrypt via `password_hash`.
- JWT is signed with `APP_KEY`; keep it secret!
- Logout uses token blacklist table until token expiry.
- CORS is open (`*`) for demo; lock it down in production.

## Bonus
- Remember Me via secure HttpOnly cookie when `remember=true`.
- Email verification flow stub returns a `verify_link` for local use. Integrate with a mailer in production.
- Environment variables via simple `.env` loader.

## Import to Postman
Import `postman/collection.json` and set the `base_url` variable (e.g., `http://localhost:8000` or the full `/public` path depending on how you host).
