# Project Specification Document: Restaurant Management System

## 1. Product Overview
The product is a comprehensive, full-stack Restaurant Management System built with Laravel (Backend) and Vue.js 3 (Frontend SPA). It serves as a unified platform to manage all aspects of a restaurant business, including Point of Sale (POS), Kitchen Display System (KDS), Order Status Screen (OSS), Dine-in Table Management (QR Ordering), Inventory, Menu Management, and multi-role staff administration. 

## 2. Target Audience
- **Restaurant Owners/Administrators:** For business analytics, tracking sales, and configuring the system.
- **Cashiers/Managers:** For punching orders via the POS system.
- **Chefs/Kitchen Staff:** For receiving and managing orders via the Kitchen Display System (KDS).
- **Waiters:** For managing table orders, assisting diners, and tracking pending orders.
- **Customers:** For ordering food online (takeaway/delivery) or scanning QR codes for Dine-in Table ordering.

## 3. Core Features & Capabilities

### 3.1. Point of Sale (POS) System
- Fast and intuitive interface for cashiers to punch in orders.
- Supports variations, extra items, and addons for menu items.
- Manages order types: Dine-in, Takeaway, and Delivery.
- Apply discounts, manage taxes, and split payments.
- Real-time cart calculation and customer data linking.

### 3.2. Dining Table & QR Ordering (Table Sessions)
- **Table Management:** Define dining tables, capacities, and layout.
- **QR Code Menu:** Customers scan a QR code at their table to access the digital menu.
- **Table Sessions:** Tracks active dining sessions, allowing customers to add more items to their running order.
- **Waitstaff Access:** Waiters can view table statuses, add items for customers, and request bills on behalf of the table.

### 3.3. Kitchen Display System (KDS) & Order Status Screen (OSS)
- **KDS (Kitchen Display System):** A dedicated screen for kitchen staff to view incoming orders in real-time. Orders can be marked as "Preparing" and "Ready".
- **OSS (Order Status Screen):** A customer-facing screen displaying the status of their orders (e.g., Preparing, Ready to Collect) based on their order number.

### 3.4. Menu & Inventory Management
- **Hierarchical Menu Structure:** Menu Categories $\rightarrow$ Menu Items.
- **Advanced Item Properties:** Support for item attributes, multiple variations, add-ons (optional extras), and specific item extras.
- **Inventory Tracking:** Real-time stock alerts and inventory transaction logs (Stock in/out). 

### 3.5. Multi-Role User Management
- Pre-configured roles: Administrator, Waiter, Chef, Customer, Employee.
- Role-based Access Control (RBAC): Fine-grained permission system to restrict access to specific modules (e.g., Cashier cannot access system settings).
- Employee and Customer management modules with address tracking and order history.

### 3.6. Promotions and Offers
- Create date-bound offers and link specific menu items to promotional discounts.

### 3.7. Settings & Configurations
- **Multi-Branch Support:** Configure multiple restaurant branches.
- **Payment Gateways:** Integration with various gateways (Stripe, PayPal, Mollie, Paytm, Razorpay, etc.) for online ordering and table payments.
- **SMS & Email Notifications:** Configurable gateways (Twilio, Vonage, custom SMTP) for sending order updates to customers.
- **Multi-language Support:** Dynamic localization for both frontend website and POS panels.
- **Taxes & Currencies:** Dynamically configure active currencies and tax rates based on location.

### 3.8. Analytics & Reporting
- Comprehensive Dashboard with real-time stats (Total Sales, Orders, Customers).
- Detailed sales reports, item reports, and credit balance reports.
- Export capabilities (CSV/PDF) for accounting purposes.

## 4. Technical Architecture
### 4.1. Backend (Laravel 12.x APIs)
- **Framework:** Laravel (PHP 8.2+).
- **Architecture:** RESTful API returning JSON responses.
- **Authentication:** Laravel Sanctum for API token-based authentication (supporting multi-device logins).
- **Database:** Relational Database (MySQL/PostgreSQL) managed via Eloquent ORM and migrations.

### 4.2. Frontend (Vue.js 3 SPA)
- **Framework:** Vue 3 using the Composition API and Vite bundler.
- **State Management:** Vuex for centralized state (Cart, User Auth, Settings).
- **Routing:** Vue Router for handling SPA navigation across different panels (Admin, POS, Frontend Website, Table QR).
- **Styling:** TailwindCSS with SCSS pre-processing.

## 5. Workflow Example (Dine-in Table Order)
1. **Seat & Scan:** A customer sits at Table 5 and scans the QR code.
2. **Session Start:** A "Table Session" is initiated on the backend.
3. **Ordering:** Customer adds a Pizza and a Coke to their cart and submits the order.
4. **KDS Update:** The Kitchen Display System immediately shows the new items for Table 5.
5. **Add-on:** Customer decides to order an extra dessert later; they use the same session on their phone to add it. KDS updates accordingly.
6. **Fulfillment:** Chef marks items as "Ready". Waiter delivers the food.
7. **Checkout:** Customer requests the bill from their phone. The Waiter/Cashier receives the prompt on the POS to process the payment (Cash/Card/Online) and closes the session. The table is now free.
