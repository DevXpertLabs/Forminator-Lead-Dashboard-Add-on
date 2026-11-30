---
title: Troubleshooting
nav_order: 7
---

# Troubleshooting

## I installed it but there are no leads

- **Is Forminator or Contact Form 7 active?** If neither is, the plugin shows a notice at the top of your admin and the Lead Dashboard menu doesn't appear.
- **Has anyone submitted since?** For Contact Form 7, only submissions sent after you activated this plugin are captured. CF7 doesn't keep anything older.
- **Did the submission go through?** Forminator submissions that fail validation, and CF7 submissions marked as spam, are not leads.
- **Is email verification on for that form?** Then the visitor has to enter the code before the form sends. See [Email verification](email-verification.md).

The quickest test is to submit one of your forms yourself and reload the Dashboard.

## A lead is missing from All Leads

Check the filters at the top, especially the date range. Click **Reset** to clear them all.

## Telegram alerts are late

Alerts are sent in the background by WP-Cron, which runs when someone visits your site. On a quiet site, or one with `DISABLE_WP_CRON` set and no real cron job, they can be delayed. Ask your host to set up a real cron job for `wp-cron.php`, or add a free uptime monitor that visits the site every few minutes.

Failed deliveries are recorded in the lead's activity log, with Telegram's error message.

## Verification codes don't arrive

1. Check the visitor's spam folder.
2. Check the SMTP details in **Settings → Spam Prevention - Email OTP**. A wrong password or a sender email your provider doesn't allow are the usual causes.
3. Logged in as an administrator, try the form yourself: you'll see the SMTP error that visitors don't.

## Visitors say they can't request a code

Each visitor can request 5 codes an hour. If your site is behind Cloudflare or a proxy, everyone may be sharing one limit. See [Sites behind Cloudflare](email-verification.md#sites-behind-cloudflare-or-a-proxy).

## Still stuck

Ask on the [support forum](https://wordpress.org/support/plugin/devxpert-lead-dashboard-for-forminator/). Say which form plugin you use and what you expected to happen.
