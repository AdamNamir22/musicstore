# MusicStore

MusicStore is a Symfony shop for musical instruments in Morocco. Customers browse the catalog, build a cart and place a cash-on-delivery order. Staff manage products, stock and order status from a separate dashboard.

**[Guide en français](docs/DEMARRAGE.md)** · [Demo accounts](#demo-accounts) · [Try an order](#try-an-order) · [Development and tests](docs/DEVELOPMENT.md)

## Run locally

Install Git and Docker Desktop with Docker Compose v2, or Docker Engine with the Compose plugin. Start Docker, then run these commands in PowerShell, Terminal or a Linux shell.

```sh
git clone https://github.com/AdamNamir22/musicstore.git
cd musicstore
docker compose up -d --build --wait
```

Open **[MusicStore](http://127.0.0.1:8000/)** once both services are healthy. If you downloaded a ZIP, extract it, open a terminal in the directory containing `compose.yaml` and run only the last command.

The first build downloads PHP 8.4, Composer dependencies and MySQL 8.4. Startup runs the Doctrine migrations and populates an empty database with **21 products in 7 categories**. Existing records are preserved. No separate PHP, Node.js or MySQL installation is needed.

## Demo accounts

Use the [login page](http://127.0.0.1:8000/login). Open a private window for the second account to keep both sessions active.

| Role | Email | Password | Start here |
| --- | --- | --- | --- |
| Customer | `customer@music.test` | `DemoShop!42` | [Catalog](http://127.0.0.1:8000/products) |
| Administrator | `admin@music.test` | `DemoAdmin!42` | [Dashboard](http://127.0.0.1:8000/admin/) |

These credentials are public and intended for a local demo. Use fictional contact details. The demo binds to the loopback interface. Keep it off the public internet. Orders do not trigger real payments, emails or shipments.

## Try an order

1. Sign in as the customer. In **Products**, search for **Fender Stratocaster**. Add two guitars to your cart. In a fresh catalog the subtotal is **1,799.98 MAD**.
2. Open the cart and proceed to checkout. Enter `Demo Customer`, `0600000000` and `12 Demo Street`. Choose **Fes** for free shipping or **Rabat** for a 40 MAD fee. The Rabat total should be **1,839.98 MAD**.
3. Select **Cash on Delivery**, place the order and note its order number. Open [My Orders](http://127.0.0.1:8000/my-orders) to see its status.
4. In the admin window, open [Orders](http://127.0.0.1:8000/admin/orders/). Find the same order and change its status to **Processing**. Under [Products](http://127.0.0.1:8000/admin/products/), the guitar stock should have fallen from 15 to 13.
5. Refresh **My Orders** as the customer and cancel the order. Refresh the admin product list. Stock returns to 15. Only pending and processing orders can be cancelled.

The map is optional. Enter the address manually to skip location lookup. Selecting a point sends coordinates to OpenStreetMap's Nominatim service. Bootstrap, icons, fonts, map tiles and sample product photos use external hosts and require internet access.

## Stop and restart

```sh
docker compose down
docker compose up -d --wait
```

Database records and uploaded product images persist in Docker volumes. After editing PHP or Twig files, rebuild with `docker compose up -d --build --wait`.

## Troubleshooting

- **Port 8000 is busy.** Set `MUSICSTORE_PORT=8001` in the shell, then start Compose again. In PowerShell use `$env:MUSICSTORE_PORT = "8001"`. Open [port 8001](http://127.0.0.1:8001/).
- **Startup fails.** Check `docker compose ps -a` and `docker compose logs --tail=80 app db`. Confirm Docker is running in Linux container mode and the first build has access to the internet.
- **A demo login fails.** Check the email, password and keyboard layout. Existing data is never reseeded automatically. The [developer guide](docs/DEVELOPMENT.md) explains how to start a separate clean demo without deleting your data.

## Inside the project

This two-person project uses Symfony 7.4, Doctrine ORM, Twig, JavaScript and MySQL. The [cart controller](src/Controller/CartController.php) checks quantities against current stock. [OrderInventory](src/Service/OrderInventory.php) locks product rows and records prices inside a database transaction. The [functional tests](tests/StoreTest.php) cover the catalog, access rules, stock changes, checkout and cancellation.

Run the test suite against a separate in-memory SQLite database while the app is running.

```sh
docker compose exec -T -e APP_ENV=test app php bin/phpunit
```
