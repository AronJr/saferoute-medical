# SafeRoute Medical 🏥

> South Africa's C2C Medical Equipment Marketplace — ITECA3-12 Project | Eduvos

**Live Demo:** [saferoutemedical.free.nf](http://saferoutemedical.free.nf)

---

## About

SafeRoute Medical is a Consumer-to-Consumer (C2C) web-based marketplace built for South Africa's healthcare sector. It allows individual sellers and verified businesses to list, buy, and sell medical equipment safely and transparently online.

Built as a university assignment (ITECA3-12) at Eduvos by **Arone Simbine Junior** (Student No: 92JQZT372).

---

## Features

- **User Roles** — Buyer, Individual Seller, Business Seller, Admin (RBAC)
- **Listings** — Post, edit, search, filter by category/condition/price/location
- **Business Verification** — Sellers apply; admin approves/rejects
- **Secure Messaging** — In-platform chat with file attachments (Proof of Payment)
- **Wishlist** — Save and manage favourite listings
- **Reviews** — Rate sellers after completed transactions
- **Reports** — Flag suspicious listings for admin review
- **Avatar Upload** — Profile photos for all users
- **Public Seller Profiles** — View seller listings, ratings, and activity
- **Admin Panel** — Manage users, listings, businesses, reports
- **Auto-Expiry** — Consumable listings auto-expire by date

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8 (no framework) |
| Database | MySQL with PDO prepared statements |
| Frontend | Bootstrap 5 + Custom CSS |
| Hosting | InfinityFree (free tier) |
| Auth | PHP Sessions + bcrypt (cost 12) |

---

## Security Practices

- SQL injection prevention via PDO prepared statements
- XSS prevention via `htmlspecialchars()` on all output
- File upload validation using `mime_content_type()` (not extension)
- Password hashing with `password_hash()` / `password_verify()` (bcrypt)
- Session fixation prevention with `session_regenerate_id(true)`

---

## Database

11 tables: `roles`, `users`, `business_profiles`, `categories`, `listings`, `listing_images`, `orders`, `reviews`, `messages`, `wishlist`, `reports`

Import `database/saferoute_online.sql` to set up the schema.

---

## Installation

```bash
# 1. Clone the repository
git clone https://github.com/AronJr/saferoute-medical.git

# 2. Copy the database config template
cp config/db.example.php config/db.php

# 3. Fill in your database credentials in config/db.php

# 4. Import the database
mysql -u root -p your_db_name < database/saferoute_online.sql

# 5. Create upload directories
mkdir -p uploads/avatars uploads/listings uploads/messages

# 6. Serve with Apache/XAMPP pointing to the project folder
```

**Admin login:** `admin@saferoute.co.za` / `Admin@1234`

---

## Pages

| Page | Description |
|------|-------------|
| `index.php` | Homepage |
| `products.php` | Browse & filter listings |
| `listing.php` | Listing detail |
| `seller.php` | Public seller profile |
| `register.php` / `login.php` | Authentication |
| `dashboard.php` | User dashboard |
| `profile.php` | Edit profile & apply for business |
| `sell.php` | Post a listing |
| `messages.php` | In-platform messaging |
| `admin/index.php` | Admin panel |

---

## License

Built for educational purposes — ITECA3-12 Assignment, Eduvos, 2026.
