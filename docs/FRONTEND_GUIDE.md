# CampusEats – Shared Frontend Guide

## 1. Project Overview

CampusEats is a Food Ordering and Delivery Management System developed for Haramaya University.

All team members must use the shared frontend foundation to maintain a consistent design across the application.

**Design goals:**
- Clean, modern and professional interface.
- Realistic food photography.
- Warm ivory, charcoal and muted terracotta colors.
- Light and dark themes.
- Responsive layouts for desktop, tablet and mobile.
- Consistent buttons, cards, forms, tables and navigation.

## 2. Shared Frontend Files

Do not create duplicate versions of these files.

```text
assets/
├── css/
│   ├── style.css
│   ├── components.css
│   └── responsive.css
├── js/
│   └── main.js
└── images/

includes/
├── functions.php
├── header.php
├── navbar.php
├── footer.php
└── sidebar.php
```

## 3. Creating a New PHP Page

Every new page should include the shared header and footer.

Example:

```php
<?php
$pageTitle = 'My Page | CampusEats';
require_once "../includes/header.php";
?>

<div class="page-heading">
    <h1>My Page</h1>
    <p>Page description goes here.</p>
</div>

<!-- Your page content goes here -->

<?php require_once "../includes/footer.php"; ?>
```

For files in the project root, use:

```php
require_once "includes/header.php";
require_once "includes/footer.php";
```

For files inside a module folder such as `customer/`, use:

```php
require_once "../includes/header.php";
require_once "../includes/footer.php";
```

## 4. Shared UI Components

### Buttons

Primary action:

```html
<button class="btn-custom btn-primary-custom">
    Save Changes
</button>
```

Secondary action:

```html
<a href="#" class="btn-custom btn-secondary-custom">
    Cancel
</a>
```

Danger action:

```html
<button class="btn-custom btn-danger-custom">
    Delete
</button>
```

### Cards

```html
<div class="ui-card">
    <h3 class="ui-card-title">Card Title</h3>
    <p>Card content goes here.</p>
</div>
```

### Statistics

```html
<div class="stat-card">
    <div class="stat-label">Total Orders</div>
    <div class="stat-value">25</div>
</div>
```

### Forms

```html
<div class="form-group">
    <label class="form-label">Food Name</label>
    <input
        type="text"
        class="form-control-custom"
        placeholder="Enter food name"
    >
</div>
```

### Tables

```html
<div class="table-wrapper">
    <table class="table-custom">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>#001</td>
                <td>Customer Name</td>
                <td>
                    <span class="status status-success">
                        Delivered
                    </span>
                </td>
            </tr>
        </tbody>
    </table>
</div>
```

### Status Indicators

Available styles:

```html
<span class="status status-success">Completed</span>
<span class="status status-warning">Pending</span>
<span class="status status-danger">Cancelled</span>
<span class="status status-neutral">Processing</span>
```

### Alerts

```html
<div class="alert-custom alert-success-custom">
    Operation completed successfully.
</div>
```

Other available alert classes:

- `alert-danger-custom`
- `alert-warning-custom`

## 5. Dashboard Layout

Use the shared dashboard layout for pages that require a sidebar.

```php
<?php
$pageTitle = 'Dashboard | CampusEats';

$sidebarItems = [
    ['label' => 'Dashboard', 'url' => 'customer/dashboard.php', 'active' => true],
    ['label' => 'My Orders', 'url' => 'customer/order_history.php', 'active' => false],
];

require_once "../includes/header.php";
?>

<div class="dashboard-layout">
    <?php require_once "../includes/sidebar.php"; ?>

    <section class="dashboard-content">
        <div class="page-heading">
            <h1>Dashboard</h1>
            <p>Welcome to CampusEats.</p>
        </div>

        <!-- Dashboard content -->
    </section>
</div>

<?php require_once "../includes/footer.php"; ?>
```

Adapt sidebar links to your module and user role.

## 6. Theme Support

The shared JavaScript controls the light and dark themes.

All team members must:

- Use the existing theme toggle in the shared navbar.
- Use the CSS variables defined in `style.css`.
- Avoid hardcoding background and text colors when a shared variable exists.
- Avoid creating another theme toggle.

Example:

```css
.my-custom-section {
    background: var(--color-surface);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}
```

## 7. Important Development Rules

1. Do not replace or duplicate shared CSS and JavaScript files.
2. Do not create a separate header or footer for individual modules.
3. Reuse existing UI components whenever possible.
4. Keep PHP, HTML, CSS and JavaScript organized.
5. Use prepared statements for database queries.
6. Escape output using the shared `e()` function.
7. Validate user input on the server.
8. Keep pages responsive.
9. Test pages in both light and dark themes.
10. Do not modify another member's module without coordinating first.

## 8. Shared PHP Helpers

The project provides these functions in `includes/functions.php`:

| Function | Purpose |
|---|---|
| `e($value)` | Safely escapes HTML output |
| `url($path)` | Generates project-relative URLs |
| `isLoggedIn()` | Checks login session |
| `currentUserRole()` | Returns current user's role |
| `redirectTo($path)` | Redirects to a project page |

## 9. Module Ownership

| Team Member | Assigned Module |
|---|---|
| Yeabsira Kassa | Authentication & User Management |
| Yeabsira Tesfaye | Order Management & System Integration |
| Bak Dhel Bol | Restaurant Management |
| Yared Mekbib | Food Menu Management |
| Dinoor Sami | Food Browsing & Shopping Cart |
| Yitbarek Zeleke | Payment Management |
| Gebremedhin Sisay | Delivery Management & Tracking |

## 10. Final Integration Checklist

Before submitting a module:

- [ ] Shared header and footer are included.
- [ ] Shared CSS components are reused.
- [ ] Light theme works.
- [ ] Dark theme works.
- [ ] Desktop and mobile layouts work.
- [ ] Forms validate input.
- [ ] Database operations use prepared statements.
- [ ] Output is escaped.
- [ ] Navigation links work.
- [ ] No PHP errors or broken assets.

**CampusEats – One system, one consistent design.**
