---
title: New-lead alerts
nav_order: 4
---

# New-lead alerts

Two ways to hear about a lead the moment it arrives. Both are off until you turn them on.

## Email

1. Go to **Lead Dashboard → Settings → Notification Settings**.
2. Turn on email notifications and enter the address that should receive them.
3. Save.

The email uses your site's normal mail setup (`wp_mail()`). If your site's other emails don't arrive, these won't either. Fix that with an SMTP plugin first.

## Telegram

A message on your phone for each new lead, with the submitted details and a link straight to that lead in your dashboard.

### Set it up

1. In Telegram, message **@BotFather** and send `/newbot`. Follow the prompts. It replies with a **token** that looks like `123456789:AA...`.
2. Send any message to your new bot (otherwise it isn't allowed to message you).
3. Get your **chat ID**: message **@userinfobot** and it replies with your ID. For a group, add your bot to the group and use the group's ID (it starts with a minus sign).
4. Go to **Lead Dashboard → Settings → Telegram Alerts**, tick enable, paste the token and chat ID, and **Save**.
5. Press **Send test message**. You should get it within a few seconds.

To get alerts only from some forms, tick those forms. Leave them all unticked to get alerts from every form.

<!-- screenshot: Settings, Telegram Alerts -->

### What gets sent

The form name, the submitted fields, the entry ID and a link to the lead. Messages go only to the chat you set. Nothing is sent to me or anyone else. Alerts are one-way: you can't change a lead from Telegram.

### If it doesn't work

**Send test message** shows Telegram's own error. The common ones:

- **chat not found**: the chat ID is wrong, or you never messaged the bot (step 2).
- **Unauthorized**: the token is wrong. Copy it again from BotFather.

If the test works but real alerts come late, see [Troubleshooting](troubleshooting.md#telegram-alerts-are-late).
