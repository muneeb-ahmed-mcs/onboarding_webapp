# Laravel Multi-Tenant SaaS Onboarding Flow

This project implements a **5-step onboarding and tenant provisioning system** for a Laravel SaaS platform using **Spatie Multitenancy (Isolated DB)** and **Laravel Queues**.  
Frontend is built with **Blade templates**.

---

## **Requirements**
- PHP 8.1+
- Composer
- MySQL (permissions to create databases for tenants)
- Redis or Database queue driver
- Laravel 11.x
- Local development with wildcard subdomain support (e.g., `*.myapp.test`)

---

## **Installation**

### 1. Install Laravel
```bash
composer create-project laravel/laravel laravel-saas
cd laravel-saas
