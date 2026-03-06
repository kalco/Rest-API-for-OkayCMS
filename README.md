# RokaStudio — REST API for OkayCMS

An unofficial REST API module for OkayCMS 4.5.x.
Vendor: [roka.mk](https://roka.mk) · me@roka.mk

---

## Table of Contents

- [Installation](#installation)
- [Authentication](#authentication)
  - [Layer 1 – API Key](#layer-1--api-key)
  - [Layer 2 – Manager Token](#layer-2--manager-token)
  - [Permission Matrix](#permission-matrix)
- [Common Headers](#common-headers)
- [Response Format](#response-format)
- [Endpoints](#endpoints)
  - [Blogs](#blogs)
- [Error Codes](#error-codes)

---

![Screenshot](ss1.jpg)
![Screenshot](ss2.jpg)

## Installation

1. Copy the `RokaStudio/RestApi` folder into `Okay/Modules/RokaStudio/`.
2. Go to **OkayCMS Admin → Modules** and install **Unofficial REST API for OkayCMS**.
3. After install, a new menu item **REST API** appears in the admin sidebar.
4. Go to **REST API → Keys** and create your first API key.

---

## Authentication

Every request requires **two layers** of authentication for write operations, and **one layer** for reads.

### Layer 1 – API Key

Required for **every** request.

```
Authorization: Bearer ok_your_api_key_here
```

Each key has an `allowed_methods` field. The key must have the matching permission:

| HTTP Method | Required permission |
|-------------|---------------------|
| GET         | `read`              |
| POST        | `write`             |
| PUT / PATCH | `update`            |
| DELETE      | `delete`            |

A full-access key has: `read,write,update,delete`

---

### Layer 2 – Manager Token

Required for **POST / PUT / DELETE** on protected resources (products, categories, brands, orders, users).

**Step 1 — Login to get a token:**

```http
POST /api/manager/login
Authorization: Bearer <api_key>
Content-Type: application/json

{
  "username": "admin",
  "password": "your_password"
}
```

Response:
```json
{
  "success": true,
  "token": "a1b2c3d4e5f6...",
  "expires_in": 86400
}
```

**Step 2 — Use the token on write requests:**

```
X-Manager-Auth: a1b2c3d4e5f6...
```

**Alternative — HTTP Basic Auth** (instead of token):

```
Authorization: Bearer <api_key>
// plus standard HTTP Basic Auth header with manager credentials
```

> **Token lifetime:** 24 hours. Use `POST /api/manager/refresh` to get a new one without re-entering credentials.

---

### Permission Matrix

| Endpoint group    | GET (list/show)    | POST create            | PUT update             | DELETE delete          |
|-------------------|--------------------|------------------------|------------------------|------------------------|
| `/api/products`   | API Key only       | API Key + Manager `products` | API Key + Manager `products` | API Key + Manager `products` |
| `/api/categories` | API Key only       | API Key + Manager `categories` | API Key + Manager `categories` | API Key + Manager `categories` |
| `/api/brands`     | API Key only       | API Key + Manager `brands` | API Key + Manager `brands` | API Key + Manager `brands` |
| `/api/orders`     | API Key + Manager `orders` | — | API Key + Manager `orders` | — |
| `/api/users`      | API Key + Manager `users` | API Key + Manager `users` | API Key + Manager `users` | API Key + Manager `users` |
| `/api/blogs`      | API Key only       | — | — | — |
| `/api/pages`      | API Key only       | — | — | — |
| `/api/currencies` | API Key only       | — | — | — |
| `/api/deliveries` | API Key only       | — | — | — |
| `/api/payments`   | API Key only       | — | — | — |
| `/api/features`   | API Key only       | — | — | — |
| `/api/feedbacks`  | API Key + Manager `feedback` | API Key only (public form) | — | — |
| `/api/callbacks`  | API Key + Manager `feedback` | — | — | — |

---

## Common Headers

```
Authorization: Bearer <api_key>         # Always required
X-Manager-Auth: <manager_token>         # Required for write operations
Content-Type: application/json          # Required for POST/PUT with JSON body
X-Language: en                          # Optional — language code (default: main language)
```

Query parameters also accepted:
```
?lang=en       # same as X-Language header
?page=1        # pagination (default: 1)
?limit=50      # items per page (default: 50, max: 200)
```

---

## Response Format

**Success (list):**
```json
{
  "success": true,
  "timestamp": 1709123456,
  "data": [...],
  "meta": {
    "page": 1,
    "limit": 50,
    "total": 120,
    "pages": 3,
    "has_next": true,
    "has_prev": false
  }
}
```

**Success (single):**
```json
{
  "success": true,
  "timestamp": 1709123456,
  "message": "Product retrieved successfully",
  "data": { ... }
}
```

**Error:**
```json
{
  "success": false,
  "error": "Unauthorized: Invalid or missing API key",
  "timestamp": 1709123456
}
```

---

## Endpoints

### Health

| Method | URL           | Auth        | Description        |
|--------|---------------|-------------|--------------------|
| GET    | `/api/health` | API Key     | Check API status   |

---

### Manager Auth

| Method | URL                     | Auth                  | Description                  |
|--------|-------------------------|-----------------------|------------------------------|
| POST   | `/api/manager/login`    | API Key               | Login, receive token         |
| POST   | `/api/manager/logout`   | API Key + Token       | Revoke token                 |
| POST   | `/api/manager/refresh`  | API Key + Token       | Rotate token (new 24h token) |
| GET    | `/api/manager/profile`  | API Key + Token       | Get current manager info     |
| POST   | `/api/manager/register` | API Key + Manager `managers` | Create new manager    |

**Login body:**
```json
{ "username": "admin", "password": "secret" }
```

**Register body:**
```json
{
  "login": "newmanager",
  "password": "secret",
  "email": "manager@example.com",
  "permissions": ["products", "categories", "brands"]
}
```

---

### Products

| Method | URL                          | Auth                        | Description           |
|--------|------------------------------|-----------------------------|-----------------------|
| GET    | `/api/products`              | API Key                     | List products         |
| GET    | `/api/products/{id}`         | API Key                     | Get single product    |
| POST   | `/api/products/create`       | API Key + Manager `products`| Create product        |
| PUT    | `/api/products/update/{id}`  | API Key + Manager `products`| Update product        |
| DELETE | `/api/products/delete/{id}`  | API Key + Manager `products`| Delete product        |

**GET query filters:**
```
?page=1&limit=50
?category_id=5
?brand_id=3
?search=keyword
?in_stock=1
?price_min=100&price_max=500
?sort=newest|oldest|price_asc|price_desc|name_asc|name_desc|position
?lang=en
```

**POST create body:**
```json
{
  "name": "My Product",
  "annotation": "Short description",
  "description": "Full HTML description",
  "url": "my-product",
  "brand_id": 2,
  "visible": 1,
  "featured": 0,
  "category_ids": [1, 3],
  "variants": [
    { "sku": "SKU-001", "name": "Default", "price": 99.99, "compare_price": 129.99, "stock": 10 }
  ]
}
```

**PUT update body** (only send fields to change):
```json
{
  "name": "Updated Name",
  "visible": 0,
  "variants": [
    { "id": 15, "price": 89.99, "stock": 5 }
  ]
}
```

---

### Categories

| Method | URL                            | Auth                            | Description        |
|--------|--------------------------------|---------------------------------|--------------------|
| GET    | `/api/categories`              | API Key                         | Full category tree |
| GET    | `/api/categories/{id}`         | API Key                         | Single category    |
| POST   | `/api/categories/create`       | API Key + Manager `categories`  | Create category    |
| PUT    | `/api/categories/update/{id}`  | API Key + Manager `categories`  | Update category    |
| DELETE | `/api/categories/delete/{id}`  | API Key + Manager `categories`  | Delete category    |

**POST create body:**
```json
{
  "name": "New Category",
  "parent_id": 0,
  "visible": 1,
  "url": "new-category",
  "meta_title": "New Category",
  "image_base64": "data:image/jpeg;base64,/9j/..."
}
```

---

### Brands

| Method | URL                        | Auth                       | Description     |
|--------|----------------------------|----------------------------|-----------------|
| GET    | `/api/brands`              | API Key                    | List brands     |
| GET    | `/api/brands/{id}`         | API Key                    | Single brand    |
| POST   | `/api/brands/create`       | API Key + Manager `brands` | Create brand    |
| PUT    | `/api/brands/update/{id}`  | API Key + Manager `brands` | Update brand    |
| DELETE | `/api/brands/delete/{id}`  | API Key + Manager `brands` | Delete brand    |

**GET query filters:**
```
?sort=position|name_asc|name_desc|newest
?product_visible=1
?selected=1,2,3
```

**POST create body:**
```json
{
  "name": "Nike",
  "url": "nike",
  "annotation": "Just do it",
  "visible": 1,
  "image_base64": "data:image/png;base64,..."
}
```

**PUT update** — send `delete_image: true` to remove existing image.

---

### Orders

| Method | URL                        | Auth                       | Description            |
|--------|----------------------------|----------------------------|------------------------|
| GET    | `/api/orders`              | API Key + Manager `orders` | List orders            |
| GET    | `/api/orders/{id}`         | API Key + Manager `orders` | Order with line items  |
| PUT    | `/api/orders/update/{id}`  | API Key + Manager `orders` | Update order           |

**GET query filters:**
```
?status_id=2
?paid=1&closed=0
?user_id=10
?from_date=2024-01-01&to_date=2024-12-31
?keyword=john
?sort=newest|oldest|total_asc|total_desc
```

**PUT update body:**
```json
{
  "status_id": 3,
  "paid": 1,
  "note": "Internal note for manager",
  "closed": 0
}
```

---

### Users

| Method | URL                      | Auth                      | Description    |
|--------|--------------------------|---------------------------|----------------|
| GET    | `/api/users`             | API Key + Manager `users` | List users     |
| GET    | `/api/users/{id}`        | API Key + Manager `users` | Single user    |
| POST   | `/api/users/create`      | API Key + Manager `users` | Create user    |
| PUT    | `/api/users/update/{id}` | API Key + Manager `users` | Update user    |
| DELETE | `/api/users/delete/{id}` | API Key + Manager `users` | Delete user    |

**POST create body:**
```json
{
  "email": "user@example.com",
  "password": "secret123",
  "name": "John",
  "last_name": "Doe",
  "phone": "+1234567890",
  "group_id": 1
}
```

---

### Blogs

| Method | URL               | Auth    | Description       |
|--------|-------------------|---------|-------------------|
| GET    | `/api/blogs`      | API Key | List blog posts   |
| GET    | `/api/blogs/{id}` | API Key | Single blog post  |

**GET query filters:**
```
?page=1&limit=25
?keyword=seo            # search by name / meta keywords
?category_id=3          # filter by blog category
?lang=en
```

**List response fields:** `id`, `name`, `url`, `visible`, `date`, `image`, `main_category_id`, `read_time`, `rating`, `votes`, `annotation`

**Single response adds:** `description`, `meta_title`, `meta_keywords`, `meta_description`, `show_table_content`, `author_id`, `updated_date`, `last_modify`

---

### Pages

| Method | URL              | Auth    | Description  |
|--------|------------------|---------|--------------|
| GET    | `/api/pages`     | API Key | List pages   |
| GET    | `/api/pages/{id}`| API Key | Single page  |

---

### Catalog Extras

| Method | URL                | Auth    | Description                               |
|--------|--------------------|---------|-------------------------------------------|
| GET    | `/api/currencies`  | API Key | All currencies with rates                 |
| GET    | `/api/deliveries`  | API Key | Active delivery methods                   |
| GET    | `/api/payments`    | API Key | Active payment methods                    |
| GET    | `/api/features`    | API Key | Product features (`?with_values=1` for values, `?category_id=5` to filter) |

---

### Feedbacks & Callbacks

| Method | URL                     | Auth                         | Description             |
|--------|-------------------------|------------------------------|-------------------------|
| GET    | `/api/feedbacks`        | API Key + Manager `feedback` | List feedback messages  |
| POST   | `/api/feedbacks/create` | API Key only                 | Submit a feedback form  |
| GET    | `/api/callbacks`        | API Key + Manager `feedback` | List callback requests  |

**POST feedbacks/create body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "message": "Hello, I have a question..."
}
```

---

## Error Codes

| Code | Meaning                                     |
|------|---------------------------------------------|
| 400  | Bad request — missing or invalid field      |
| 401  | Unauthorized — invalid/missing API key      |
| 403  | Forbidden — manager auth required or insufficient permissions |
| 404  | Not found                                   |
| 409  | Conflict — duplicate (email, login, etc.)   |
| 429  | Rate limit exceeded (100 req/min per key)   |
| 500  | Internal server error                       |

---

## Rate Limiting

100 requests per minute per API key. On limit exceeded, returns `429` with:
```json
{ "success": false, "error": "Rate limit exceeded" }
```

---

## Language Support

Pass language via header or query param:

```
X-Language: mk
# or
GET /api/products?lang=mk
```

Falls back to the store's main language if the requested language is not found.
