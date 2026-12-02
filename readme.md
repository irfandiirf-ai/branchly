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

---

## Quick Start

1. **Requirements:** PHP 8.1+ with `pdo_sqlite` (or `pdo_mysql`), `fileinfo`, `curl`, `openssl`, `mbstring`, and `dom` enabled.
2. **Run Locally:**
   - Open via Laragon (`http://localhost/plazaauto`) or `php -S localhost:8080`.
   - Sign in at `/login.php` (seeded demo accounts use password `admin123`).
   - Database (`storage/branchly.sqlite`) and `v8` migrations run automatically on first load.
