# FoodScan - QrCode Restaurant Menu Maker

## Project Overview
FoodScan is a comprehensive contactless restaurant menu ordering system and QR code menu maker. It is built as a Single Page Application (SPA) utilizing a robust backend to handle orders, dining tables, branches, multi-payment gateways, inventory, and multi-language support.

## Tech Stack
### Backend
- **Framework:** Laravel 12.0 (PHP 8.2+)
- **Database:** MySQL (Default) / SQLite supported for testing
- **Authentication:** Laravel Sanctum (API token-based auth)
- **Role/Permission Management:** Spatie Laravel Permission
- **Media Management:** Spatie Laravel Medialibrary

### Frontend
- **Framework:** Vue 3
- **Build Tool:** Vite
- **State Management:** Vuex (with `vuex-persistedstate`)
- **Routing:** Vue Router
- **Internationalization:** Vue I18n
- **Styling:** Tailwind CSS (Custom themes in `tailwind.config.js`) + Bootstrap 5
- **HTTP Client:** Axios (Configured to use `x-api-key` and Bearer tokens)
- **Notifications:** Vue Toastification, SweetAlert2

## Codebase Architecture

### Backend Structure
- `app/Models/`: Contains all Eloquent models (e.g., `Order`, `Item`, `DiningTable`, `Branch`, `Inventory`, `TableSession`, `PaymentGateway`).
- `app/Http/Controllers/`: Handles API and web requests.
- `routes/api.php`: Core API routes for the SPA.
- `routes/web.php`: Web routes, primarily serving the SPA entry point or fallback routes.
- `database/migrations/`: Database schema definitions.

### Frontend Structure (`resources/js/`)
- `app.js`: Main entry point for Vue application, sets up Axios interceptors, Vuex, Router, and I18n.
- `components/`: Vue components including the main `DefaultComponent.vue`.
- `router/`: Vue Router configuration mapping frontend routes.
- `store/`: Vuex state modules handling authentication, global state, etc.
- `config/env.js`: Handles mapping environment variables (e.g., `API_URL`, `API_KEY`).
- `languages/`: Contains localization strings for the frontend.

## Development Commands

### Backend Setup
1. Copy environment file: `cp .env.example .env`
2. Install dependencies: `composer install`
3. Generate app key: `php artisan key:generate`
4. Run migrations: `php artisan migrate`
5. Serve application: `php artisan serve`

### Frontend Setup
1. Install dependencies: `npm install`
2. Start Vite dev server: `npm run dev`
3. Build for production: `npm run build`

### Testing
- **PHPUnit (Backend):** `php artisan test` or `./vendor/bin/phpunit`
- **Automation Tests:** Python scripts are located in `testsprite_tests/` (e.g., session status tests, table session tests).

## Conventions & Style Guidelines
- **API Responses:** Ensure consistent JSON responses via API resources/controllers.
- **Frontend State:** Use Vuex for global state (auth, language, theme) and local component state for UI-specific reactivity.
- **Styling:** Utilize TailwindCSS utility classes as defined in `tailwind.config.js`. Avoid hardcoding inline styles.
- **Localization:** All user-facing strings must be localizable using Laravel's `lang/` directory for backend messages and Vue I18n for the frontend.
- **Security:** Do not expose sensitive `.env` keys in the Vite frontend unless prefixed with `VITE_`.
- **Payment & SMS Gateways:** The project supports a multitude of regional and international gateways (Stripe, Paypal, Mollie, Cashfree, Iyzico, MyFatoorah, Mercadopago, Twilio, Vonage). Any new integration should follow the existing service pattern.
