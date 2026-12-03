import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { CONTACT_EMAIL, LegalPage } from './legal-page';

export default function AccountDeletion() {
    const { auth } = usePage<SharedData>().props;

    return (
        <LegalPage title="Delete your NEMART account" updated="2 December 2026">
            <p>You can permanently delete your NEMART account at any time, from the app or the website. Deleting is free and takes effect immediately.</p>

            <h2>In the NEMART app</h2>
            <ol>
                <li>Open the app and sign in.</li>
                <li>
                    Tap the <strong>person icon</strong> in the bottom bar to open your Profile, scroll to the bottom and tap <strong>Delete account</strong>.
                </li>
                <li>Enter your password and confirm.</li>
            </ol>

            <h2>On the website</h2>
            <ol>
                <li>
                    {auth.user ? (
                        <>
                            Go to <Link href={route('profile.edit')}>Settings → Profile</Link>.
                        </>
                    ) : (
                        <>
                            <Link href={route('login')}>Sign in</Link>, then go to <strong>Settings → Profile</strong>.
                        </>
                    )}
                </li>
                <li>
                    Under <strong>Delete account</strong>, select <strong>Delete account</strong>, enter your password and confirm.
                </li>
            </ol>

            <h2>Can&rsquo;t sign in?</h2>
            <p>
                Email <a href={`mailto:${CONTACT_EMAIL}?subject=Delete%20my%20NEMART%20account`}>{CONTACT_EMAIL}</a> from the email address on your account with the subject
                &ldquo;Delete my NEMART account&rdquo;. We will confirm it is you and delete the account within 30 days.
            </p>

            <h2>What is deleted</h2>
            <ul>
                <li>Your name, email address, phone number and password</li>
                <li>Saved addresses and business profile</li>
                <li>Cart, wishlist and product reviews</li>
                <li>Notifications, signed-in devices and push notification tokens</li>
                <li>Your contact details on quote requests</li>
            </ul>

            <h2>What is kept, and for how long</h2>
            <p>
                Records of orders, payments and refunds are kept for <strong>six (6) years</strong>, because Nigerian tax and accounting law requires it. They are no longer
                linked to your name, email or phone number. Compliance documents for regulated items are kept for as long as the regulation requires. See our{' '}
                <Link href={route('privacy')}>Privacy Policy</Link>.
            </p>

            <h2>Before you delete</h2>
            <ul>
                <li>Orders that are paid and still being delivered must be delivered or cancelled first.</li>
                <li>Refunds still being processed must complete first.</li>
                <li>Unpaid orders are cancelled automatically.</li>
                <li>Deletion can&rsquo;t be undone. To shop again, create a new account.</li>
            </ul>
        </LegalPage>
    );
}
