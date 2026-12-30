# Woo COD Fraud Checker

## Problem

Fake cash on delivery orders cost courier fees, packing time and returned stock. In Pakistan and Middle East ecommerce, COD is common and repeat fake orders often come from the same phone or email.

## Why existing plugins are not enough

Generic fraud plugins use external scoring services, cost monthly fees, and send customer data outside the store. This plugin uses only the store's own order history, so it is free, private, and tuned to COD behaviour.

## Features

- Checks new COD orders against cancelled, failed and refunded orders by billing phone and email
- Configurable bad-order limit, lookback days and gateway IDs
- Puts risky orders on hold or flags only, with an order note explaining why
- Admin list of recently flagged orders
- HPOS compatible, no external service
- Settings page with capability check, nonce, sanitization and escaping
- Activation defaults and uninstall cleanup

## Install

1. Copy this folder into `wp-content/plugins/`.
2. Activate it in WordPress admin.
3. Open its settings page under WooCommerce (or Tools for the update checker) and configure it.

Requires WordPress 6.0+ and PHP 7.4+. WooCommerce plugins require WooCommerce 7.0+.

## Interview answer

Why not use an existing fraud plugin? Most are built for card payments and external scoring. COD fraud is local and repeat based, so the store's own history is the strongest signal. Mine is focused, light and private.

## Status

Smoke tested locally on 30 Dec 2026: PHP 8.3, WordPress 7.2, WooCommerce 11.4.2, SQLite database. Plugin activated cleanly, admin page rendered, and core hook tests passed (29 checks across the five plugins). Not yet tested on a live production store. No client names, results or metrics are claimed. This is original portfolio code by Muhammad Ibrahim.
