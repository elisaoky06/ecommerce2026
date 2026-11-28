-- =====================================================================
-- Migration 004: FAQ page content + placeholder product photos.
-- Run ONCE on an existing database (after 003).
--
-- FAQ answers can use these tokens, replaced from settings/config.php:
--   {delivery_fee}  {phone}  {email}  {address}
-- Edit questions in Admin -> FAQ. Review every answer against your real
-- policies before going live (especially returns and warranty).
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS faqs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category    VARCHAR(60)  NOT NULL,
    question    VARCHAR(255) NOT NULL,
    answer      TEXT         NOT NULL,
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_faqs_active (is_active, category, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO faqs (category, question, answer, sort_order)
SELECT * FROM (
    SELECT 'Orders & delivery' AS category, 'How do I place an order?' AS question,
           'Add the parts you need to your cart, then go to checkout. Choose pickup or delivery, check your contact details and place the order. You will get an order number straight away and can follow its progress in My account.' AS answer, 1 AS sort_order
    UNION ALL SELECT 'Orders & delivery', 'Can I collect my order from the shop?',
           'Yes. Pickup from our workshop at {address} is free. We will call you when your order is ready. Please bring your order number.', 2
    UNION ALL SELECT 'Orders & delivery', 'How much does delivery cost?',
           'Delivery is a flat {delivery_fee}. At checkout you can drop a pin on the map and add a nearby landmark so our rider can find you easily.', 3
    UNION ALL SELECT 'Orders & delivery', 'How do I track my order?',
           'Log in and open My account, then choose your order. You will see each stage: received, preparing, ready for pickup or out for delivery, and completed.', 4
    UNION ALL SELECT 'Orders & delivery', 'Can I change or cancel my order?',
           'Call us on {phone} as soon as possible. If your order has not been prepared yet, we can change or cancel it for you.', 5

    UNION ALL SELECT 'Payments', 'Which payment methods do you accept?',
           'Mobile Money (MTN MoMo, Telecel Cash and AT Money) and Visa or Mastercard. You can also pay when you collect your order in store.', 1
    UNION ALL SELECT 'Payments', 'Are there any hidden fees?',
           'No. The price on the product page is what you pay for the part. Delivery is the only extra, and only if you choose it. For servicing, we agree the final price with you before doing any extra work.', 2

    UNION ALL SELECT 'Parts & fitment', 'How do I know a part fits my car?',
           'Choose your make, model and year in the vehicle finder and the shop will only show parts that fit. Each product page also says whether it fits your car and lists every vehicle it fits. If you are unsure, call us with your number plate and we will check.', 1
    UNION ALL SELECT 'Parts & fitment', 'What does the "Genuine" badge mean?',
           'Genuine parts are original equipment (OEM) parts from the car maker''s own parts brand, such as Toyota Genuine Parts. Our other parts come from trusted aftermarket brands like Bosch, Brembo, NGK and Denso.', 2
    UNION ALL SELECT 'Parts & fitment', 'A part is out of stock. Can you get it for me?',
           'Often, yes. Send us a message or call {phone} with the part and your car details and we will check with our suppliers.', 3

    UNION ALL SELECT 'Servicing & bookings', 'How do I book a service?',
           'Go to Book a service, choose the service, your vehicle and a free time slot. You can follow your booking online from requested to completed.', 1
    UNION ALL SELECT 'Servicing & bookings', 'How long will my service take?',
           'Each service shows an estimated time when you book, for example about 45 minutes for an oil change. We will let you know if we find anything that needs more time.', 2
    UNION ALL SELECT 'Servicing & bookings', 'Can I cancel or move my booking?',
           'You can cancel online from your booking page until work starts. To move it, cancel and book a new time, or call us on {phone}.', 3
    UNION ALL SELECT 'Servicing & bookings', 'Can you fit parts I buy from you online?',
           'Yes. Book a service and mention the parts in the notes, or choose pickup and bring them with you.', 4

    UNION ALL SELECT 'Returns & warranty', 'Can I return a part?',
           'If a part does not fit or you no longer need it, contact us before fitting it. Keep the original packaging and your order number. Our return policy explains the full conditions.', 1
    UNION ALL SELECT 'Returns & warranty', 'Do parts come with a warranty?',
           'Many of our parts carry a warranty. The warranty period is shown on each product page. Keep your order number as proof of purchase.', 2

    UNION ALL SELECT 'Your account', 'Do I need an account to shop?',
           'You can browse and add parts to your cart without one. You need an account to check out or book a service so you can track your orders and bookings.', 1
    UNION ALL SELECT 'Your account', 'I forgot my password. What should I do?',
           'Contact us on {phone} or {email} and we will help you get back into your account.', 2
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM faqs);

-- Placeholder product photos (Creative Commons; see image credits page).
-- Only added for products that have no images yet.
INSERT INTO product_images (product_id, path, alt_text, sort_order, is_primary)
SELECT v.product_id, v.path, 'Placeholder photo', 1, 1 FROM (
    SELECT 1 AS product_id, 'assets/img/products/pads-2.jpg' AS path
    UNION ALL SELECT 2, 'assets/img/products/pads-2.jpg'
    UNION ALL SELECT 4, 'assets/img/products/pads-2.jpg'
    UNION ALL SELECT 29, 'assets/img/products/pads-2.jpg'
    UNION ALL SELECT 3, 'assets/img/products/tierod-1.jpg'
    UNION ALL SELECT 5, 'assets/img/products/shock-6.jpg'
    UNION ALL SELECT 30, 'assets/img/products/shock-6.jpg'
    UNION ALL SELECT 6, 'assets/img/products/shock-5.jpg'
    UNION ALL SELECT 7, 'assets/img/products/tierod-6.jpg'
    UNION ALL SELECT 8, 'assets/img/products/tierod-3.jpg'
    UNION ALL SELECT 9, 'assets/img/products/plug-2.jpg'
    UNION ALL SELECT 10, 'assets/img/products/coil-1.jpg'
    UNION ALL SELECT 11, 'assets/img/products/belt-5.jpg'
    UNION ALL SELECT 13, 'assets/img/products/ofilter-6.jpg'
    UNION ALL SELECT 14, 'assets/img/products/afilter-3.jpg'
    UNION ALL SELECT 15, 'assets/img/products/afilter-3.jpg'
    UNION ALL SELECT 18, 'assets/img/products/fluid-1.jpg'
    UNION ALL SELECT 19, 'assets/img/products/battery-1.jpg'
    UNION ALL SELECT 20, 'assets/img/products/alt-3.jpg'
    UNION ALL SELECT 21, 'assets/img/products/bulb-3.jpg'
    UNION ALL SELECT 22, 'assets/img/products/lamp-6.jpg'
    UNION ALL SELECT 26, 'assets/img/products/ac-1.jpg'
    UNION ALL SELECT 28, 'assets/img/products/mount-3.jpg'
    UNION ALL SELECT 12, 'assets/img/photos/svc-ac.jpg'
    UNION ALL SELECT 16, 'assets/img/photos/svc-oil.jpg'
    UNION ALL SELECT 17, 'assets/img/photos/svc-oil.jpg'
    UNION ALL SELECT 23, 'assets/img/photos/svc-tyres.jpg'
    UNION ALL SELECT 24, 'assets/img/photos/svc-tyres.jpg'
    UNION ALL SELECT 25, 'assets/img/photos/svc-ac.jpg'
) AS v
JOIN products p ON p.id = v.product_id
WHERE NOT EXISTS (SELECT 1 FROM product_images i WHERE i.product_id = v.product_id);
