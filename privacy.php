<?php
require_once __DIR__ . '/auth.php';
start_user_session();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Privacy policy | Price Prestige Motors</title>
<style>
body{background:#f5f3ef;color:#171717;font-family:Arial,sans-serif;margin:0}
.card{background:#fff;margin:60px auto;max-width:760px;padding:44px;line-height:1.65}
.eyebrow{color:#b79b68;font-size:.7rem;letter-spacing:.2em;text-transform:uppercase}
h1,h2{font-family:Georgia,serif;font-weight:500}
h2{font-size:1.25rem;margin-top:32px}
.muted{color:#737373}
table{border-collapse:collapse;width:100%}
th,td{border-bottom:1px solid #dedbd4;padding:10px 8px;text-align:left;vertical-align:top}
a{color:#171717}
</style>
</head>
<body>
<main class="card">
<span class="eyebrow">Price Prestige Motors</span>
<h1>Privacy policy</h1>
<p class="muted">Last updated: 4 December 2026</p>

<p>Price Prestige Motors is a university coursework project (Cardiff Metropolitan University, DAT6007 Cloud Computing Deployment). It is a demonstration shop: no real vehicles are sold and no real payments are taken. This policy explains what personal data the site handles and why, in line with the UK GDPR and EU GDPR.</p>

<h2>Who is responsible for your data</h2>
<p>The data controller is Calum Price. Contact: <a href="mailto:ceprice0@gmail.com">ceprice0@gmail.com</a>.</p>

<h2>What we collect and why</h2>
<table>
<tr><th>Data</th><th>Purpose</th><th>Lawful basis</th></tr>
<tr><td>Name, email address and a hashed password (never the password itself)</td><td>Creating and signing in to your account</td><td>Contract</td></tr>
<tr><td>Google account identifier, name and verified email (only if you choose “Continue with Google”)</td><td>Signing you in with Google</td><td>Contract</td></tr>
<tr><td>Multi-factor authentication secret (only if you turn MFA on)</td><td>Checking the codes from your authenticator app</td><td>Contract</td></tr>
<tr><td>Orders: vehicles, quantities, prices, chosen simulated payment method and order status</td><td>Processing and tracking your orders</td><td>Contract</td></tr>
<tr><td>Cart, favourites, recently viewed vehicles, comparisons and enquiries</td><td>Remembering your choices while you browse. Held only in your session, not saved to the database.</td><td>Contract</td></tr>
</table>
<p>We do not collect payment card details. All payments on this site are simulated. We do not use advertising or analytics cookies, and we do not sell or share your data for marketing.</p>

<h2>Cookies</h2>
<p>We use one strictly necessary session cookie (<code>PHPSESSID</code>) to keep you signed in and remember your cart. Microsoft Azure may also set a cookie (<code>ARRAffinity</code>) so your requests reach the same server. These cookies are essential for the site to work, so they do not require consent.</p>

<h2>Where your data is stored and how it is protected</h2>
<p>The site is hosted on Microsoft Azure in the Switzerland North region. Switzerland is recognised by the UK and the EU as providing adequate data protection. Data is encrypted in transit with HTTPS and at rest by Azure SQL Transparent Data Encryption. Passwords are hashed, database access is restricted by firewall rules, and you can protect your account with multi-factor authentication.</p>
<p>Service providers that process data for us: Microsoft (hosting and database) and, only if you use it, Google (sign-in).</p>

<h2>How long we keep it</h2>
<p>Account and order data is kept while your account exists. Session data (cart, favourites, recently viewed vehicles, enquiries) is discarded when your session ends. Because this is a coursework project, all data will be deleted when the project is decommissioned.</p>

<h2>Your rights</h2>
<p>You can ask to access, correct, delete or receive a copy of your data, or object to or restrict how it is used. Email <a href="mailto:ceprice0@gmail.com">ceprice0@gmail.com</a> and we will respond within one month. You can also complain to the Information Commissioner’s Office at <a href="https://ico.org.uk/make-a-complaint/">ico.org.uk</a>.</p>

<p><a href="index.php">&larr; Back to Price Prestige Motors</a></p>
</main>
</body>
</html>
