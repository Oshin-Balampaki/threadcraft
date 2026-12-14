<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Privacy policy';
require __DIR__ . '/includes/header.php';
?>
<article class="prose">
    <h1>Privacy policy</h1>
    <p>ThreadCraft is a fictitious store built for a university course. This page explains, in plain language, how the demo handles your data.</p>
    <h2>What we collect</h2>
    <p>Only what an order needs: your name, email, phone number and (for delivery) your address. We never ask for card or bank details &mdash; payment is cash on delivery.</p>
    <h2>How we protect it</h2>
    <ul>
        <li>Passwords are stored as one-way bcrypt hashes, never as plain text.</li>
        <li>Database queries use prepared statements and every form uses a CSRF token.</li>
        <li>Vendors can only see orders for their own products.</li>
    </ul>
    <h2>Cookies and tracking</h2>
    <p>We use one session cookie to keep you logged in and remember your cart. There are no advertising or analytics trackers.</p>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
