---
title: Email verification (OTP)
nav_order: 5
---

# Email verification (OTP)

Spam bots fill in forms with fake email addresses. With email verification on, a visitor has to confirm their email with a 6-digit code before the form will send. Fake addresses never become leads.

Works with **Forminator forms only** for now.

## What the visitor sees

A small box above the submit button asks them to verify their email. They click to get a code, it arrives by email, they type it in, and the form sends as normal.

<!-- screenshot: OTP box on a Forminator form -->

Codes expire after 10 minutes. After 5 wrong codes, the code stops working and they need a new one. Each visitor can request 5 codes an hour.

## Set it up

Verification emails need a working SMTP account. The settings are pre-filled for [Brevo](https://www.brevo.com/), which has a free plan, but any SMTP provider works.

1. Go to **Lead Dashboard → Settings → Spam Prevention - Email OTP**.
2. Fill in your SMTP host, port, encryption, username and password. For Brevo: host `smtp-relay.brevo.com`, port `587`, encryption TLS, and the SMTP login and key from your Brevo account.
3. Set the sender name and sender email. The sender email must be one your SMTP provider allows you to send from.
4. Tick the Forminator forms that should ask for verification.
5. Save, then try the form yourself in a private browser window.

The SMTP password is stored encrypted, and these SMTP settings are used only for verification emails. Your site's other emails are not affected.

## Sites behind Cloudflare or a proxy

The 5-codes-an-hour limit is per visitor IP address. If your site sits behind Cloudflare or another reverse proxy, every visitor looks like it has the proxy's IP, so they'd all share one limit.

Tell the plugin which header your proxy uses for the real visitor IP by adding this to a small plugin or your theme's `functions.php`:

```php
add_filter( 'dxleda_client_ip_headers', function () {
	return array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' );
} );
```

Use `HTTP_CF_CONNECTING_IP` for Cloudflare. For other proxies, use the header they set (often `HTTP_X_FORWARDED_FOR`). Only do this if a proxy really is in front of your site: otherwise visitors could fake the header and get around the limit.
