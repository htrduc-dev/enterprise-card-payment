# Enterprise Card & Payment Platform

A B2B platform for issuing and managing **corporate payment cards** that employees use to pay for rides and other services. Companies sign a contract, receive prepaid or postpaid cards with monthly and daily limits, and settle their balance through monthly statements and e-invoices.

> This is an anonymised copy of a production system I worked on. Company names, branding, customer data, hosts and all credentials have been removed or replaced with placeholders. It is published to show code structure and design, not to be deployed as is.

## Applications

| App | Framework | Purpose |
|---|---|---|
| `admin/` | Laminas MVC | Back office: contracts, card issuing (single and batch import), approval workflow (creation → review → approval), vouchers, airtime top-up, reports and Excel exports, invoices |
| `portal/` | Laminas MVC | Self-service portal for corporate customers: employee cards and limits, statements, online payment of outstanding balances (VNPay) |
| `gateway/` | Mezzio (PSR-15) | REST API for partner systems: card tokenisation, PIN and OTP flows, QR payment create / verify / finish, settlement check and apply, merchant voucher hold |

## Technical highlights

- **Partner API security:** every request is signed with HMAC-SHA256 over the ordered parameters using a per-partner key; tokens and sensitive URI data are encrypted with AES-256-CBC.
- **QR payments:** dynamic QR codes with a checksum and HMAC, verified on the gateway before a payment is finished.
- **Settlement:** signed endpoints for partners to check and apply settlement batches.
- **Reporting:** large statement and transaction exports with PhpSpreadsheet; PDF vouchers with mPDF and QR codes.
- **Data:** MySQL through `laminas-db` table gateways (multiple adapters), MongoDB, Monolog to syslog.
- **Mail:** transactional emails (welcome, card info, partner activation) with HTML templates.

## Configuration

No secrets are stored in the code. Copy `.env.example` to `.env` and provide the values through environment variables. Database settings for each app go in `config/autoload/local.php`, created from `config/autoload_template/`.

Values such as encryption keys in some service classes are set to `change-me` placeholders in this copy.

## Running locally

```bash
cd admin   # or portal / gateway
composer install
cp config/autoload_template/* config/autoload/
php -S 0.0.0.0:8080 -t public
```

Requires PHP 7.4 with the `intl`, `mbstring`, `gd`, `zip` and `mongodb` extensions.
