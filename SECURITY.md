# Security Policy

Inquira is a WooCommerce plugin that stores customer order requests (name, phone number, email address, address, note, IP address and user agent). Security reports are taken seriously and handled privately.

## Supported versions

Only the latest release receives security fixes.

| Version | Supported |
| ------- | --------- |
| 1.0.x   | Yes       |
| < 1.0   | No        |

Always update to the newest release before reporting, in case the issue is already fixed.

## Reporting a vulnerability

**Please do not report security issues in public GitHub issues, pull requests or discussions.**

Report privately through GitHub's private vulnerability reporting:

1. Open the [Security tab](https://github.com/cendysaputra/Inquira/security) of this repository.
2. Click **Report a vulnerability**, or go straight to [the new advisory form](https://github.com/cendysaputra/Inquira/security/advisories/new).
3. Fill in the form. Only the maintainer can see the report.

Please include:

- The Inquira, WordPress, WooCommerce and PHP versions you tested on.
- The affected file, setting or request (for example the `inquira_submit` AJAX action).
- Step-by-step instructions to reproduce, with a proof of concept if you have one.
- The impact: what an attacker can read, change or trigger, and which role they need (anonymous visitor, customer, shop manager, administrator).
- Any suggested fix.

Test only on a site you own or are allowed to test. Do not access, change or delete other people's data, and do not send spam or run denial-of-service tests against live sites.

## What to expect

This is a small project maintained on a best-effort basis. The goal is to:

- Acknowledge your report within 7 days.
- Confirm whether it is a vulnerability and share an assessment within 14 days.
- Release a fix as soon as practical, depending on severity and complexity.

You will be kept updated in the private advisory. Once a fix is released, a GitHub Security Advisory is published, and you will be credited unless you prefer to stay anonymous. Please keep the details private until the fix is released.

## Scope

In scope:

- The plugin code in the `inquira/` folder: PHP, templates, JavaScript and CSS.
- Issues such as SQL injection, cross-site scripting, cross-site request forgery, broken access control, exposure of submission data, bypassing server-side price calculation, abuse of the order form or emails, and bypassing the anti-spam protection.

Out of scope:

- Vulnerabilities in WordPress core, WooCommerce, themes or other plugins. Please report those to their own maintainers.
- Issues that need a user who can already change plugin settings or install code (`manage_woocommerce`, `manage_options`, `unfiltered_html` and above), unless they lead to a privilege escalation.
- Template overrides and custom code added by a site owner through `yourtheme/inquira/` or the plugin's filters.
- Server or hosting misconfiguration, such as choosing a proxy IP source in the anti-spam settings when the site is not behind that proxy.
- Self-XSS, missing security headers, or best-practice suggestions without a demonstrated impact.
- Spam that stays within the configured rate limit.
- The `tests/` folder, which is not shipped in the plugin zip.
