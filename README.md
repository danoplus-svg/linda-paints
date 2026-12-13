# Linda Paints — InMotion Hosting Deployment Guide

This is a **100% self-hosted PHP + HTML/JS** e-commerce website and phone-camera uploader built specifically for **InMotion Hosting (cPanel)**—no Node.js, no database setup, and no extra monthly SaaS fees required.

---

## Deploy to InMotion Hosting in 4 Steps

### 1. Set Up the Domain / Folder in cPanel
- Log in to your **InMotion Hosting cPanel** (the same account hosting `highpowersecurity.com` and `zoomcreds.com`).
- Go to **Domains** → **Create A New Domain** (e.g., `lindapaints.com` or a subdomain like `art.zoomcreds.com`), and note its **Document Root** (for example, `public_html/lindapaints.com`).

### 2. Upload & Extract the ZIP File
- Open **File Manager** in cPanel and navigate to that Document Root folder.
- Click **Upload**, select `linda-paints-inmotion.zip`, then right-click the uploaded ZIP and choose **Extract**.
- Make sure `index.html`, `api.php`, `config.php`, `.htaccess`, `assets/`, `uploads/`, and `data/` are directly inside the document root (not nested in an extra subfolder).

### 3. Edit `config.php` (Password, Email & Venmo)
- In cPanel File Manager, right-click **`config.php`** → **Edit**:
  - Change `'admin_password'` from `LindaPaints2026!` to your own private password.
  - Set `'notify_email'` to Cameron's or Linda's email address for instant order alerts.
  - Set `'venmo_handle'` to Linda's or Cameron's Venmo username (without the `@`) so checkout opens Venmo pre-filled with the exact total and order number.
  - *(Optional)* Paste a **Stripe Payment Link** into `'stripe_payment_link'` if you also want credit card checkout later.

### 4. Upload Paintings From a Phone!
- Open `https://your-domain.com/#studio` on Linda's or Cameron's iPhone/Android.
- Sign in once with your Studio Password (stays logged in for 14 days).
- Tap **Share → Add to Home Screen** so it sits on the phone like an app icon.
- Tap **Take Photo** to open the phone camera, enter the title + price, and tap **Publish Live to Website**—the image saves directly into `/uploads/` on your InMotion server and goes live immediately!

---

## Security Built In
- `.htaccess` forces HTTPS and blocks all direct browser access to `config.php` and `/data/orders.json`.
- `uploads/.htaccess` disables PHP/script execution inside `/uploads/`.
- `api.php` validates real image magic bytes (`getimagesizefromstring`) before saving any uploaded photo.
