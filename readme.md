# Squatch Brevo Mailer

A lightweight WordPress plugin that sends WordPress emails through the [Brevo Transactional Email API](https://developers.brevo.com/reference/send-transac-email) instead of SMTP.

## Features

- Intercepts outgoing `wp_mail()` calls.
- Sends email through Brevo over HTTPS.
- Supports HTML and plain-text messages, CC, BCC, Reply-To, and attachments.
- Provides settings under **Tools → Squatch Brevo Mailer**.
- Includes a test email form.
- Falls back to normal WordPress mail handling when Brevo credentials are not configured.

## Setup

1. Upload and activate the plugin.
2. Go to **Tools → Squatch Brevo Mailer**.
3. Enter your Brevo API v3 key.
4. Enter a verified sender email address and sender name.
5. Save your settings and send a test email.

No SMTP configuration is required.

## Requirements

- WordPress
- A Brevo account with transactional email enabled
- A verified sender address in Brevo
