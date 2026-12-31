# Development and verification

The [quick start](../README.md#run-locally) uses Docker Compose. PHP runs in the `app` service and connects to MySQL on the internal Docker network. The host exposes only the storefront on `127.0.0.1`. Use this configuration for local development and demonstrations.

## Verify a running demo

Run these commands from the repository root.

```sh
docker compose ps
docker compose exec -T app composer validate --strict
docker compose exec -T app php bin/console doctrine:schema:validate
docker compose exec -T app php bin/console lint:container
docker compose exec -T app php bin/console lint:twig templates
docker compose exec -T -e APP_ENV=test app php bin/phpunit
```

The functional tests use a new in-memory SQLite schema per test. They exercise registration, both demo logins, search and category results, admin access, cart changes, shipping fees, order privacy, cancellation and product edits. The schema check above runs separately against MySQL. Use the [order walkthrough](../README.md#try-an-order) to verify the end-to-end MySQL flow.

## How a purchase works

| Step | Code | Behavior |
| --- | --- | --- |
| Browse | [ProductController](../src/Controller/ProductController.php) | Combines search, price bounds, category, availability and sorting. |
| Add to cart | [CartController](../src/Controller/CartController.php) | Checks cumulative quantities against stock and returns line totals for the AJAX cart. Adding to the cart does not reserve inventory. |
| Submit | [CheckoutController](../src/Controller/CheckoutController.php) | Validates the customer’s address and payment choice. Fes, Fès and Fez qualify for free delivery. Other cities cost 40 MAD. |
| Reserve stock | [OrderInventory](../src/Service/OrderInventory.php) | Locks product rows in ID order, reads current prices, records order lines and reduces stock in one transaction. |
| Cancel | [OrderInventory](../src/Service/OrderInventory.php) | Locks the order, checks its status and restores the original quantities once. Cancelled orders cannot be reopened. |

Administrators can add and edit products, upload PNG, JPEG or WebP images, filter inventory, update orders and change user roles. A product or customer with an order history cannot be deleted. An administrator cannot delete their own account or change their own role.

## Data and local configuration

- The container generates a local application secret at startup. Recreating it may require a new login.
- The `data` volume stores MySQL records. The `uploads` volume stores product images. Neither is included in the repository.
- [The startup script](../docker/start.sh) applies migrations and runs [app:seed-demo](../src/Command/SeedDemoCommand.php). The command skips a store with any existing users, products or categories. The [fixtures](../src/DataFixtures/AppFixtures.php) define the original accounts and products.
- The Docker image contains a copy of the source. Rebuild with `docker compose up -d --build --wait` after edits. Use `docker compose logs --tail=100 app` to inspect startup and HTTP requests.
- This setup uses the PHP development server, public demo passwords and development dependencies. Keep it local. Do not place real customer information in the demo.

### Start an independent clean demo

Use a new Compose project name to create separate database and upload volumes without erasing your current store. From PowerShell, run the following in a new terminal.

```powershell
$env:MUSICSTORE_PORT = "8001"
docker compose -p musicstore-review up -d --build --wait
```

On macOS or Linux, run `MUSICSTORE_PORT=8001 docker compose -p musicstore-review up -d --build --wait`.

Open [the second store](http://127.0.0.1:8001/) in a private window. Stop it with `docker compose -p musicstore-review down`. Reusing the same project name reuses its volumes. Choose a different name for another fresh database.

## Native PHP alternative

The Docker setup is the tested path. For native development, use PHP 8.3 or 8.4, Composer 2 and MySQL 8.4. Enable PDO MySQL, PDO SQLite for tests, cURL, fileinfo, mbstring, iconv, ctype and XML/DOM. Create an empty database named `musicstore` and a dedicated MySQL user with permission to apply migrations to that database.

1. Create an ignored `.env.local` beside `composer.json`. Run `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` and put the resulting value in `APP_SECRET`. Set `DATABASE_URL` to match your own database. URL-encode special characters in your credentials.

   ```dotenv
   APP_SECRET=replace_with_the_generated_value
   DATABASE_URL="mysql://USER:PASSWORD@127.0.0.1:3306/musicstore?serverVersion=8.4.0&charset=utf8mb4"
   ```

2. Install locked packages and initialize the demo.

   ```sh
   composer install
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console app:seed-demo
   php -S 127.0.0.1:8000 -t public
   ```

3. Visit [the login page](http://127.0.0.1:8000/login). Use `php bin/phpunit` from a second terminal to run the functional tests. Stop the server with Ctrl+C.
