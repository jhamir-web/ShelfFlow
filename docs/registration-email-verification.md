# Borrower registration email verification

Public borrower registration uses a six-digit email code before creating a user account. Pending registrations are session-bound, store hashed passwords and OTPs, expire after five minutes, and are pruned hourly.

## Email setup

Configure a real email transport in `.env` before using registration:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_SCHEME=tls
MAIL_FROM_ADDRESS=your-verified-sender@example.com
MAIL_FROM_NAME="ShelfFlow"
```

Use the values supplied by your email provider and keep credentials out of source control. The `log` mailer and mail transports that fall back to `log` are intentionally rejected for registration codes so OTPs cannot be written to application logs. After changing mail settings, run `php artisan config:clear`.

Apply the pending-registration migration with `php artisan migrate`. For local development, run `php artisan schedule:work` in another terminal to prune expired pending registrations. In production, configure Laravel's scheduler to invoke `php artisan schedule:run` every minute.
