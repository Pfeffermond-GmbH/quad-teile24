-- Anonymizes and defuses a COPY of the live database (decision D9).
-- Run only via tools/live-copy/anonymize.sh, never against live or DDEV directly.
-- Placeholders replaced by the script: @LOCAL_URL@, @PASSWORD_HASH@.
-- Column list derived from the local schema (all live plugins installed), 2026-12-21.

SET FOREIGN_KEY_CHECKS = 0;
SET @pw = '@PASSWORD_HASH@'; -- bcrypt of "shopware": login for all customers and admin users

-- ---------------------------------------------------------------- customers
UPDATE customer SET
    first_name = 'Max', last_name = 'Mustermann', title = NULL,
    email = CONCAT('kunde-', LOWER(HEX(id)), '@example.com'),
    company = IF(company IS NULL OR company = '', company, 'Musterfirma'),
    vat_ids = NULL, birthday = NULL, remote_address = NULL, hash = NULL, custom_fields = NULL,
    password = IF(guest = 1, NULL, @pw), legacy_password = NULL, legacy_encoder = NULL;

UPDATE customer_address SET
    first_name = 'Max', last_name = 'Mustermann', title = NULL,
    company = IF(company IS NULL OR company = '', company, 'Musterfirma'), department = NULL,
    street = 'Musterstraße 1', zipcode = '12345', city = 'Musterstadt',
    phone_number = NULL, additional_address_line1 = NULL, additional_address_line2 = NULL, custom_fields = NULL;

UPDATE newsletter_recipient SET
    email = CONCAT('newsletter-', LOWER(HEX(id)), '@example.com'),
    first_name = IF(first_name IS NULL, NULL, 'Max'), last_name = IF(last_name IS NULL, NULL, 'Mustermann'),
    title = NULL, street = NULL, zip_code = NULL, city = NULL, hash = LOWER(HEX(id)), custom_fields = NULL;

UPDATE customer_wishlist SET custom_fields = NULL;
UPDATE product_review SET external_email = NULL, external_user = IF(external_user IS NULL, NULL, 'Kunde');
UPDATE promotion_individual_code SET payload = NULL;

-- ---------------------------------------------------------------- orders
UPDATE order_customer SET
    first_name = 'Max', last_name = 'Mustermann', title = NULL,
    email = CONCAT('kunde-', LOWER(HEX(COALESCE(customer_id, id))), '@example.com'),
    company = IF(company IS NULL OR company = '', company, 'Musterfirma'),
    vat_ids = NULL, remote_address = NULL, custom_fields = NULL;

UPDATE order_address SET
    first_name = 'Max', last_name = 'Mustermann', title = NULL,
    company = IF(company IS NULL OR company = '', company, 'Musterfirma'), department = NULL, vat_id = NULL,
    street = 'Musterstraße 1', zipcode = '12345', city = 'Musterstadt',
    phone_number = NULL, additional_address_line1 = NULL, additional_address_line2 = NULL, custom_fields = NULL;

-- deep link codes open orders/documents on live without login: regenerate
UPDATE `order` SET customer_comment = NULL, internal_comment = NULL, custom_fields = NULL, deep_link_code = MD5(RANDOM_BYTES(16));
UPDATE document SET deep_link_code = MD5(RANDOM_BYTES(16));
UPDATE order_delivery SET tracking_codes = '[]', custom_fields = NULL;
UPDATE order_transaction SET custom_fields = NULL, validation_data = NULL;

-- Pickware shipments contain receiver addresses; their label PDFs are not copied anyway
TRUNCATE pickware_shipping_tracking_code;
TRUNCATE pickware_shipping_document_tracking_code_mapping;
TRUNCATE pickware_shipping_document_shipment_mapping;
TRUNCATE pickware_shipping_shipment_order_mapping;
TRUNCATE pickware_shipping_shipment;
TRUNCATE pickware_document;

-- ---------------------------------------------------------------- admin users and access
UPDATE user SET
    username = CONCAT('user-', LEFT(LOWER(HEX(id)), 8)),
    first_name = 'Max', last_name = 'Mustermann', title = NULL,
    email = CONCAT('admin-', LOWER(HEX(id)), '@example.com'),
    password = @pw, avatar_id = NULL, store_token = NULL, custom_fields = NULL;
UPDATE user SET username = 'admin' WHERE admin = 1 ORDER BY created_at LIMIT 1; -- login: admin / shopware

TRUNCATE user_access_key;
TRUNCATE user_recovery;
TRUNCATE customer_recovery;
TRUNCATE refresh_token;
TRUNCATE oauth_user;
UPDATE integration SET secret_access_key = @pw;

-- ---------------------------------------------------------------- sessions, carts, logs, queues
TRUNCATE cart;
TRUNCATE sales_channel_api_context;
TRUNCATE pickware_shipping_sales_channel_api_context;
TRUNCATE payment_token;
TRUNCATE log_entry;
TRUNCATE messenger_messages;
TRUNCATE notification;
TRUNCATE increment;
TRUNCATE import_export_log;
TRUNCATE import_export_file;
TRUNCATE version_commit_data;
TRUNCATE version_commit;
TRUNCATE webhook_event_log;
TRUNCATE periodrequestform; -- form submissions (name, address, e-mail)

-- ---------------------------------------------------------------- PayPal and migration assistant
TRUNCATE swag_paypal_vault_token_mapping;
TRUNCATE swag_paypal_vault_token;
TRUNCATE swag_paypal_transaction_report;
UPDATE swag_paypal_pos_sales_channel SET api_key = '';
UPDATE swag_migration_connection SET credential_fields = NULL;
TRUNCATE swag_migration_data;
TRUNCATE swag_migration_mapping;
TRUNCATE swag_migration_logging;
TRUNCATE swag_migration_media_file;
TRUNCATE swag_migration_run;

-- ---------------------------------------------------------------- defuse: no contact with live services
-- Secrets and shop identity (PayPal, SMTP, Pickware/DHL, store, app shop id). Mailer falls back to MAILER_DSN (Mailpit).
DELETE FROM system_config WHERE
    configuration_key LIKE 'core.mailerSettings.%'
    OR configuration_key LIKE 'core.store.%'
    OR configuration_key = 'core.app.shopId'
    OR (configuration_key REGEXP 'password|secret|token|clientid|apikey|api_key|accesskey|username|licen|merchant|webhook|customernumber|billingnumber|participation|credential'
        AND configuration_key NOT REGEXP 'minlength|lifetime|^LeadPartstream\\.');

UPDATE app SET active = 0, app_secret = NULL;
UPDATE webhook SET active = 0;
UPDATE sales_channel_analytics SET active = 0;
UPDATE sales_channel SET maintenance_ip_whitelist = NULL, access_key = CONCAT('SWSC', UPPER(LEFT(MD5(RANDOM_BYTES(16)), 22)));
UPDATE product_export SET access_key = CONCAT('SWPE', UPPER(LEFT(MD5(RANDOM_BYTES(16)), 22)));

-- Sales channel domains -> local URL (http/https only, headless channels untouched; keeps the path; duplicates get a /_dupN prefix to stay unique)
UPDATE sales_channel_domain d
JOIN (
    SELECT id, ROW_NUMBER() OVER (
        PARTITION BY REGEXP_REPLACE(url, '^https?://[^/]+', '')
        ORDER BY (url LIKE 'https://%') DESC, created_at
    ) AS rn
    FROM sales_channel_domain
    WHERE url REGEXP '^https?://'
) x ON x.id = d.id
SET d.url = CONCAT('@LOCAL_URL@', IF(x.rn = 1, '', CONCAT('/_dup', x.rn)), REGEXP_REPLACE(d.url, '^https?://[^/]+', ''));

SET FOREIGN_KEY_CHECKS = 1;
