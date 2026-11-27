# CloudCart

CloudCart is a PHP e-commerce demonstration for Azure App Service and Azure
SQL Database. Its current catalogue is a luxury-vehicle shop. Products,
inventory quantities, simulated checkout payments, orders, and fulfillment
statuses are stored in Azure SQL.

## Features

- Database-backed catalogue with administrator product creation, editing,
  stock updates, and hide/publish controls.
- Session shopping cart with stock checks and transactional order placement.
- Simulated card, wallet, and bank payment choices. No payment details are
  collected and no real money is transferred.
- Customer order history and status tracking; order status refreshes every
  30 seconds and administrators can update fulfillment status.
- Password-hashed accounts, optional TOTP multi-factor authentication,
  Google OAuth sign-in, CSRF protection, and role-protected administration.
- Favourites, comparison, and customer vehicle enquiries.

## Database setup

The application uses Microsoft's `sqlsrv` PHP extension. Before deploying a
schema change to a database with existing data, take a backup. Run
[`database/schema.sql`](database/schema.sql) against the Azure SQL database
using Azure Data Studio or `sqlcmd`. It creates or upgrades the account and
product tables, creates order tables, and seeds the vehicle catalogue.
Pre-existing product rows that do not have vehicle details are kept but hidden
from the public catalogue; review them in the database before republishing.

Configure these values in **App Service > Configuration > Application
settings**:

```text
DB_SERVER=tcp:your-server.database.windows.net,1433
DB_NAME=your-database
DB_USER=your-user
DB_PASSWORD=your-password
```

Never commit database credentials to source control.

If the live catalogue query fails, the storefront logs the failure and shows
read-only sample vehicles with zero stock so browsing pages remain available.
Checkout, order tracking, and administration still require the configured
database and the schema migration below.

### Administrator account

Register a normal account, then promote that account explicitly in SQL:

```sql
UPDATE dbo.shopusers
SET role = 'admin'
WHERE email = 'your-admin-email@example.com';
```

Administrators can access `admin_products.php`, `admin_orders.php`, and the
customer analytics pages. Do not expose administrator credentials.

### Multi-factor and Google sign-in

Customers can enable a TOTP authenticator from **My account > Multi-factor
authentication**. Setup secrets are displayed once and expire after ten
minutes.

Google OAuth is optional. Configure a Google OAuth client and set:

```text
GOOGLE_CLIENT_ID=your-client-id
GOOGLE_CLIENT_SECRET=your-client-secret
GOOGLE_REDIRECT_URI=https://your-app.azurewebsites.net/google_callback.php
```

Register that exact callback URL in the Google OAuth client. Keep the client
secret in Azure App Service settings, never in the repository. Google sign-in
requires PHP cURL and links only accounts with a Google-verified email.

## Local development

1. Install PHP 8.2 with the `sqlsrv` extension and Microsoft ODBC Driver for
   SQL Server. Install PHP cURL if testing Google OAuth.
2. Set the database environment variables above and run the database schema.
3. Start the PHP development server:

   ```bash
   php -S localhost:8000
   ```

4. Open `http://localhost:8000`.

The repository's GitHub Actions workflow deploys to an existing Azure Web App
using its configured publish-profile secret. It does not create Azure
resources. The optional
[`infra/app-service-autoscale.bicep`](infra/app-service-autoscale.bicep)
template sets CPU-based scaling on an existing App Service plan (1–3 instances
by default). Review expected Azure charges and deploy it to the resource group
containing the plan:

```bash
az deployment group create --resource-group YOUR_RESOURCE_GROUP --template-file infra/app-service-autoscale.bicep --parameters appServicePlanName=YOUR_APP_SERVICE_PLAN
```

CDN/load-balancer configuration and deployment evidence still need to be
configured and evaluated separately. Do not claim autoscaling until the
template has actually been deployed and the scale-out behavior observed.

## Assessment work still required

The source code alone does not provide the deployed application link, the
3,000-word report, or the ZIP submission. The report should be written and
verified by the student and include the actual cloud architecture and UML
diagrams, Azure deployment evidence, scalability/load-test measurements,
security and GDPR decisions, SOAP-versus-REST and container analysis,
technical trade-offs, evaluation, and Harvard references. Do not claim a
cloud control or benchmark unless it has actually been configured and tested.
