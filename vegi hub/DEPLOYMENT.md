# Vegi Hub Deployment

## Production checklist

1. Install a PHP web stack with Apache or Nginx, PHP 8.1+ with `pdo_mysql`, `curl`, `openssl`, `mbstring`, and MySQL or MariaDB.
2. Copy the project into the web root and keep the `config/` directory readable by PHP but not directly downloadable from the web.
3. Copy `config/secrets.example.php` to `config/secrets.local.php` and fill in real values for:
   - `APP_URL`
   - `APP_ALLOWED_ORIGINS`
   - database credentials
   - SMTP credentials
   - Groq API key if AI chat should be enabled
   - Razorpay credentials if online payments should be enabled
4. Use HTTPS in production and keep `SESSION_COOKIE_SECURE` set to `true`.
5. Import `db_schema.sql` into the production database.
6. Confirm the web server can write to `uploads/profiles/`.
7. If using Apache, keep `config/.htaccess` enabled so config files are not web-accessible.

## Recommended runtime values

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_ALLOWED_ORIGINS=https://your-domain.example`
- `SESSION_COOKIE_SECURE=true`
- `SESSION_COOKIE_SAMESITE=Lax`
- Use a non-root database user with only the required permissions on `vegihub_db`

## Validation after deploy

1. Open `/api/payment_config.php` and confirm the JSON reflects the expected payment state.
2. Register a test account and verify the email flow.
3. Log in as buyer and create a test Razorpay order.
4. Verify the AI chat endpoint only if a Groq API key is configured.
5. Check Apache or PHP error logs for startup and SMTP or payment gateway errors.

## Notes

- Do not commit `config/secrets.local.php`.
- Replace all test API keys before a real production launch.
- This repo currently ships plain HTML assets, so deployment is a static frontend plus PHP API setup rather than a build pipeline.
