import { Link } from '@inertiajs/react';
import { CONTACT_EMAIL, LegalPage } from './legal-page';

export default function Privacy() {
    return (
        <LegalPage title="Privacy Policy" updated="2 December 2026">
            <p>
                This policy explains what personal data NEMART collects when you use our website (nemart.nemteksolutionsltd.com.ng) and mobile app, why we collect it, who we
                share it with and the choices you have. NEMART is operated by <strong>NEMTEK SOLUTIONS LTD</strong>, No. 5 Aliyu Mohammed Way, Life Camp, Abuja, Nigeria
                (&ldquo;we&rdquo;, &ldquo;us&rdquo;). We process personal data in line with the Nigeria Data Protection Act 2023 (NDPA).
            </p>

            <h2>1. Data we collect</h2>
            <ul>
                <li>
                    <strong>Account details:</strong> your name, email address, phone number and password (stored only in encrypted, hashed form).
                </li>
                <li>
                    <strong>Delivery details:</strong> the addresses you save and the delivery address on each order. If you buy for a business, the company name you give us.
                </li>
                <li>
                    <strong>Orders and purchase history:</strong> what you ordered, prices, order status, delivery and installation records, quotations and quote requests.
                </li>
                <li>
                    <strong>Payment information:</strong> payments are handled by Paystack. We receive a payment reference, amount, status and the payment method type (for example
                    &ldquo;card&rdquo;). <strong>We never see or store your full card number, PIN or bank login.</strong>
                </li>
                <li>
                    <strong>Compliance documents:</strong> for regulated items (for example certain drones or surveillance equipment), the End-User Certificate, licence or other
                    documents the law requires us to collect before supplying the item.
                </li>
                <li>
                    <strong>Support and reviews:</strong> messages you send to our support team, warranty or return requests, and product reviews you write.
                </li>
                <li>
                    <strong>Device and technical data:</strong> your IP address, browser or device type and app version, collected in server logs for security. If you allow
                    notifications in the app, a push notification token for your device.
                </li>
                <li>
                    <strong>Cookies:</strong> the website uses essential cookies only, to keep you signed in, remember your cart and protect forms. We do not use advertising or
                    tracking cookies.
                </li>
            </ul>

            <h2>2. Why we use it</h2>
            <ul>
                <li>To create and manage your account and sign you in (performance of a contract).</li>
                <li>To process orders and payments, deliver and install products, and handle warranties, returns and refunds (performance of a contract).</li>
                <li>To verify buyers of regulated items and keep the records regulators require (legal obligation).</li>
                <li>To keep tax and accounting records (legal obligation).</li>
                <li>To send you updates about your orders, payments, quotations and support cases (performance of a contract).</li>
                <li>To prevent fraud, duplicate charges and abuse, and to keep our services secure (legitimate interest).</li>
            </ul>
            <p>We do not sell your personal data, and we do not use it for advertising.</p>

            <h2>3. Who we share it with</h2>
            <ul>
                <li>
                    <strong>Paystack</strong>, to take payments and issue refunds. Paystack&rsquo;s own privacy policy applies to the details you enter on its checkout.
                </li>
                <li>
                    <strong>Delivery and installation partners</strong>, who receive your name, phone number and delivery address so they can reach you.
                </li>
                <li>
                    <strong>Our hosting and email providers</strong>, who store data and send emails on our behalf under confidentiality obligations.
                </li>
                <li>
                    <strong>Google (Firebase Cloud Messaging)</strong>, only if push notifications are enabled, to deliver notifications to your device.
                </li>
                <li>
                    <strong>Regulators, law enforcement or courts</strong>, when the law requires it, for example for regulated security equipment.
                </li>
            </ul>
            <p>Some of these providers may process data outside Nigeria. Where they do, we rely on the safeguards the NDPA requires.</p>

            <h2>4. How long we keep it</h2>
            <ul>
                <li>Account details, saved addresses, cart, wishlist and reviews: until you delete your account.</li>
                <li>
                    Orders, invoices, payment and refund records: six (6) years after the order, as Nigerian tax and accounting law requires. When you delete your account these
                    records are kept but no longer linked to your name, email or phone number.
                </li>
                <li>Compliance documents for regulated items: for as long as the relevant regulation requires.</li>
                <li>Server security logs: up to 90 days.</li>
            </ul>

            <h2>5. Your rights</h2>
            <p>Under the NDPA you can ask us to:</p>
            <ul>
                <li>give you a copy of the personal data we hold about you;</li>
                <li>correct data that is wrong (you can also edit most details yourself in your account);</li>
                <li>
                    delete your data. You can delete your account yourself; see <Link href={route('account-deletion')}>how to delete your account</Link>;
                </li>
                <li>stop or restrict certain processing, or send your data to another provider.</li>
            </ul>
            <p>
                Email <a href={`mailto:${CONTACT_EMAIL}`}>{CONTACT_EMAIL}</a> and we will reply within 30 days. If you are not satisfied, you can complain to the Nigeria Data
                Protection Commission (NDPC).
            </p>

            <h2>6. Security</h2>
            <p>
                Data is sent over encrypted connections (HTTPS), passwords are hashed, and access to customer data and compliance documents is limited to staff who need it.
                No system is perfectly secure, so please use a strong, unique password and tell us straight away if you think your account has been misused.
            </p>

            <h2>7. Children</h2>
            <p>NEMART is intended for adults aged 18 and over. We do not knowingly collect data from children.</p>

            <h2>8. Changes to this policy</h2>
            <p>If we make significant changes we will update the date above and, where appropriate, tell you by email or in the app.</p>

            <h2>9. Contact us</h2>
            <p>
                NEMTEK SOLUTIONS LTD, No. 5 Aliyu Mohammed Way, Life Camp, Abuja, Nigeria
                <br />
                Email: <a href={`mailto:${CONTACT_EMAIL}`}>{CONTACT_EMAIL}</a> · Phone: <a href="tel:+2348168122640">081 6812 2640</a>
            </p>
        </LegalPage>
    );
}
