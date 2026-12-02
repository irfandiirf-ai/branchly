# Branchly — AI Multi-Brand Content, Asset Bank & Auto-Post Hub

A white-label **Full-Stack Web Application** powered by **Google Gemini API**, **Google Drive API v3**, and **Instagram / TikTok Auto-Post**, featuring a mandatory animated **Sign-In Portal**, **Admin Dashboard**, **Asset Bank with External Share Links**, and **Connected Brief-to-SPK Insights**.

---

## Key Modules & Connected Ecosystem

1. **Animated Sign-In Portal & Session Auth Gate ([login.php](login.php))**
   - Opening the application requires signing in first through the orbital portal sign-in page (`floo-signin` / `pro-sign-in-animation`).
   - Supports Email + Password authentication (`bcrypt` via `password_hash`), self-registration (`Viewer` role by default), password updates, and 1-click Demo Role testing (`admin123`).
   - React/TypeScript reference component is also included at `components/ui/pro-sign-in-animation.tsx`.
2. **Connected Content Hub, Auto-Post & Insights (Single Source of Truth)**
   - Every **Published Posts Breakdown** entry in `Insights` and every **Auto-Post** job is directly linked (`content_id`) to its **Content Hub Brief** (`Title`, `Pillar`, `Funnel`, `Hashtags`, `IG Caption`, `TikTok Script`).
   - Clicking any **📝 Brief #ID** pill in `Insights` or `Auto Post` opens the exact campaign brief in AI Content Studio; updating a brief automatically syncs its title, branch, pillar, and funnel across linked records.
3. **Asset Bank + Google Drive API v3 + External Batch Share ([app/GoogleDriveService.php](app/GoogleDriveService.php) & [share.php](share.php))**
   - Upload, preview, edit, rename, and batch-delete creative assets organized per **Brand** and **Branch**.
   - **Google Drive API v3 Integration**: Supports Service Account JSON (RS256 JWT) or OAuth2 Refresh/Access Token + Folder ID for direct cloud upload, rename sync, and 1-click **Pull from Google Drive**.
   - **External Batch Share Links (`share.php?t=<token>`)**: Share single or multiple selected assets with external agencies/partners — choose **Public (No Password)** or **Password-Protected**, set **Time Expiration** (`1 Hour`, `24 Hours`, `7 Days`, `30 Days`, `Custom Date & Time`, or `No Expiration`), track view counts, and revoke links anytime.
4. **1-Month Insights + Leads, SPK & Conversion Rate**
   - Tracks `Views`, `Reach`, `Likes`, `Comments`, `Shares`, `Saves`, `UTM Clicks`, **`Incoming Leads`**, **`Closed SPK`**, **`Engagement Rate %`**, and **`Lead → SPK Conversion Rate %`** per platform (`Instagram` & `TikTok`).
   - Includes a **Content-to-SPK Conversion Pipeline** chart (`Views → Clicks → Leads → SPK`), Timeline chart, Platform Donut & Metric comparison bars, Pillar/Funnel charts, Manual logging, and Gemini AI Smart Report Parser / Benchmark Projector / Executive Summary.
5. **Auto Post — Instagram & TikTok (Instant & Scheduled) ([app/SocialPublishService.php](app/SocialPublishService.php))**
   - Publish **Instantly** or **Schedule** for a future date & time to **Instagram** (`Feed`, `Reels`, `Story`) and **TikTok** (`Video`), pre-filled from Content Hub briefs and Asset Bank media.
   - Supports Meta Instagram Graph API v21.0, TikTok Content Posting API v2, Custom Webhook Bridges (Make/n8n/Zapier), and built-in Sandbox Simulation mode.
6. **Admin Dashboard (`Brands`, `Branches`, `Users & Access`, `App Settings`)**
   - Customize Application Name & Logo, CRUD **Brands**, CRUD **Branches**, and CRUD **Users & Access** (`Super Admin`, `Brand Manager`, `Content Creator`, `Viewer`).

7. **Commercial Multi-Tenant Licensing & Isolated Customer Databases ([owner.php](owner.php) & [activate.php](activate.php))**
   - **Owner Console (`owner.php`)**: Generate and manage **Serial Numbers** (`BRCH-XXXX-XXXX-XXXX`) with `30 Days`, `90 Days`, `1 Year`, `Lifetime`, or custom durations; monitor customer workspaces; suspend/reactivate access; extend/edit licenses; reset customer Super Admin passwords; and download SQLite database backups.
   - **First-Time Serial Activation (`activate.php`)**: Customers verify their Serial Number, set their Workspace Name & Super Admin account, and automatically receive an isolated per-customer database (`storage/tenants/<tenant_code>.sqlite` in SQLite mode, or auto-created `<DB_TENANT_PREFIX><tenant_code>` in MySQL mode) plus isolated upload directories (`uploads/tenants/<tenant_code>/`).
   - **Email-Based Auto-Routing (`login.php`)**: Existing and newly activated customers sign in with just Email + Password; `MasterDatabase` routes each user to their isolated workspace database and enforces active/expiry license checks.

---

## Quick Start

1. **Requirements:** PHP 8.1+ with `pdo_sqlite` (or `pdo_mysql`), `fileinfo`, `curl`, `openssl`, `mbstring`, and `dom` enabled.
2. **Run Locally:**
   - Open via Laragon (`http://localhost/branchly`) or `php -S localhost:8080`.
   - **Owner Console:** Visit `/owner.php` (default initial credentials: `owner@branchly.app` / `owner123456`, configurable via `.env` and changeable in **Platform & Security**) to generate Serial Numbers.
   - **Customer Activation:** Visit `/activate.php` to activate a Serial Number and provision a new isolated customer database.
   - **Customer Sign-In:** Sign in at `/login.php` (existing legacy `storage/branchly.sqlite` workspaces are automatically registered on first boot).
