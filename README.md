# Nafasi – Emergency & Health Services Routing Platform

> *Because nobody should run in the dark, not knowing where to go.*

Nafasi (Swahili for "opportunity") connects people in East Africa to the nearest appropriate emergency and health services – hospitals, pharmacies, fire stations, police posts, and community responders – via web, USSD, SMS, and a mobile PWA. It includes crisis intervention, anonymous reporting, referral chains, and a full facility management suite.

**Born from personal experience** – the platform was conceived out of firsthand encounters with the gaps in emergency response systems across the region. Nafasi exists to ensure that everyone, regardless of location or literacy level, can access life‑saving help when every second counts.

---

## 🚨 The Problem We Solve

- **Over 50 million people** in Africa lack access to emergency service location data.
- **80% of health emergencies** result in delayed care due to lack of nearby facility awareness.
- **Trafficking & exploitation** often go unreported because victims don't know where to turn.
- **Facility congestion** causes unnecessary deaths – patients go to overwhelmed hospitals while nearby clinics have capacity.

Nafasi bridges this gap with intelligent routing, real‑time congestion updates, and multilingual access (voice, text, USSD).

---

## ✨ Key Features

- **Intelligent Routing** – ML‑powered classification of user queries (emergency, crisis, routine) and ranking of facilities by distance, congestion, capabilities, and context (e.g., transport realities, seasonal risks).
- **Multi‑Channel Access** – Web, USSD (`*384#` in Kenya), SMS, and PWA (installable on mobile).
- **Emergency Dispatch** – One‑click "Help Comes to Me" with coordinator dashboard to accept, dispatch motorbike riders, and resolve.
- **Crisis Intervention** – Anonymous encrypted chat with crisis counselors; session data is destroyed on end.
- **Anonymous Reporting** – Report trafficking, domestic violence, or exploitation without revealing identity; generates a random reference for follow‑up.
- **Facility Management** – 7‑step registration, verification by partners, congestion status, and staff management.
- **Referral Chains** – Seamless patient referrals between facilities with tracking.
- **SMS Notifications** – Automated alerts for bookings, dispatches, and crisis referrals.
- **Payments** – M‑Pesa STK Push (and Airtel Money planned) for subscription and service fees.
- **Multi‑Tenant** – Database‑per‑county, enabling secure and scalable deployment across regions.

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|------------|
| **Backend** | Laravel 12 (PHP 8.2) |
| **Frontend** | Livewire 3 + Alpine.js + Tailwind CSS |
| **Authentication** | Laravel Fortify + Breeze (Livewire stack) |
| **Roles & Permissions** | Spatie Laravel Permission |
| **Multi‑tenancy** | stancl/tenancy (database‑per‑tenant, domain identification) |
| **ML Service** | Python Flask + scikit‑learn (with fallback keyword matching) |
| **Payments** | Safaricom Daraja API (M‑Pesa) |
| **SMS** | Africa's Talking |
| **Queue / Jobs** | Redis (for future scaling) |
| **Real‑time** | Planned (WebSockets for coordinator chat) |
| **PWA** | Manifest + service worker (Bubblewrap‑ready) |

---

## 🏗️ Architecture

- **Central database** – stores tenants, users, roles, permissions, and global dictionaries.
- **Tenant databases** – isolated per county, containing facilities, appointments, requests, referrals, and crisis sessions.
- **Domain‑based tenant identification** – e.g., `kiambu.nafasi.test` boots the Kiambu tenant.
- **ML microservice** – runs separately; Laravel client includes circuit breaker and fallback.
- **All server‑side** – no client‑side API keys; logic protected by Laravel's security layers.

---

## 🚀 Quick Setup (Development)

### Prerequisites
- PHP 8.2+, Composer, Node.js, MySQL, Redis (optional)
- Python 3.9+ (for ML service)

### 1. Clone & Install
```bash
git clone https://github.com/yourusername/nafasi.git
cd nafasi
composer install
npm install && npm run build
cp .env.example .env