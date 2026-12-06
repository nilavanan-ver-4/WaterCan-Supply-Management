# Surya Water Can — API Documentation

Base URL: `/api/v1`

Authentication: Laravel Sanctum token auth. Include `Authorization: Bearer <token>` header for authenticated endpoints.

## Public Endpoints

### POST /auth/otp/request
Request OTP for phone login.
```json
{
  "phone": "+919000000001"
}
```
Response:
```json
{
  "message": "OTP sent",
  "data": {
    "otp": "123456"  // Only in dev when OTP_EXPOSE_IN_RESPONSE=true
  }
}
```

### POST /auth/otp/verify
Verify OTP and get token.
```json
{
  "phone": "+919000000001",
  "code": "123456"
}
```
Response:
```json
{
  "data": {
    "token": "1|abc123...",
    "user": {
      "id": 1,
      "name": "Demo Customer",
      "phone": "+919000000001",
      "role_as": 0
    }
  }
}
```

### POST /auth/admin/login
Admin/staff login with email/password.
```json
{
  "email": "admin@surya.local",
  "password": "admin123"
}
```
Response: same as OTP verify.

### GET /products
List all visible products.
Response:
```json
{
  "data": [
    {
      "id": 1,
      "name": "Surya 20L Can",
      "unit": "20L",
      "selling_price": 40,
      "quantity": 200,
      ...
    }
  ]
}
```

### GET /products/{id}
Get product details.

### GET /settings
Get public settings (ordering rules).
Response:
```json
{
  "data": {
    "max_cans_per_customer_per_day": 10,
    "global_daily_order_cap": 500,
    "cutoff_time": "20:00",
    "min_order_qty": 1,
    "default_can_rate": 40
  }
}
```

### GET /slots
List active delivery slots.
Response:
```json
{
  "data": [
    {
      "id": 1,
      "name": "Morning (7 AM - 11 AM)",
      "start_time": "07:00",
      "end_time": "11:00",
      "capacity": 100
    }
  ]
}
```

## Authenticated Endpoints

### POST /auth/logout
Revoke current token.

### GET /auth/me
Get current user profile.

### POST /devices/register
Register FCM device token.
```json
{
  "token": "fcm_device_token_here",
  "platform": "android"
}
```

### GET /notifications
Get notification history.

### GET /orders
Get current user's orders.

### GET /orders/{id}
Get order details.

### GET /orders/{id}/tracking
Get order tracking info (status + delivery location).

### POST /orders
Place new order.
```json
{
  "product_id": 1,
  "quantity": 2,
  "delivery_date": "2026-12-07",
  "slot_id": 1,
  "address_id": 1
}
```
Response:
```json
{
  "data": {
    "id": 10,
    "tracking_no": "SWC-20261206-0010",
    "status_message": "Placed",
    ...
  }
}
```
Validation errors (422):
- `blocked_customer`: customer is blocked
- `min_order_qty`: quantity below minimum
- `past_date`: delivery date in past
- `past_cutoff`: past cutoff time for same-day
- `max_cans_per_day`: exceeds per-customer daily limit
- `global_cap`: global daily cap reached
- `slot_full`: slot at capacity
- `insufficient_stock`: not enough stock

### POST /orders/{id}/reorder
Reorder previous order.

### POST /orders/{id}/cancel
Cancel order (only if status is Placed or Confirmed).

## Customer Endpoints

### GET /addresses
Get customer's addresses.

### POST /addresses
Add new address.
```json
{
  "label": "Home",
  "address_line": "12 MG Road, Chennai",
  "lat": 13.0827,
  "lng": 80.2707,
  "is_default": true
}
```

### PUT /addresses/{id}
Update address.

### DELETE /addresses/{id}
Delete address.

### GET /orders/limits
Get current customer's ordering limits (with per-customer overrides applied).

## Staff Endpoints

### GET /delivery/orders
Get orders assigned to current staff.

### POST /delivery/orders/location
Update delivery staff location.
```json
{
  "lat": 13.0827,
  "lng": 80.2707
}
```

### PUT /admin/orders/{id}/status
Update order status (staff can update orders assigned to them).
```json
{
  "status": "Out for Delivery"
}
```

## Admin Endpoints

### GET /admin/dashboard
Get dashboard stats.
Response:
```json
{
  "data": {
    "daily_orders": 15,
    "cans_delivered_today": 45,
    "pending_deliveries": 8,
    "revenue_today": 1800.00,
    "outstanding_total": 500.00
  }
}
```

### GET /admin/orders
Get all orders (with filters: `?status=Placed&date=2026-12-06`).

### PUT /admin/orders/{id}/status
Update order status (admin can update any order).

### PUT /admin/orders/{id}/assign
Assign order to delivery staff.
```json
{
  "delivery_staff_id": 2
}
```

### POST /admin/orders/{id}/payments
Record payment.
```json
{
  "mode": "cash",
  "amount": 80.00
}
```

### POST /admin/orders/{id}/empty-returns
Record empty can return.
```json
{
  "quantity": 2
}
```

### GET /admin/products
Get all products (including hidden).

### POST /admin/products
Create product.

### PUT /admin/products/{id}
Update product.

### DELETE /admin/products/{id}
Delete product.

### GET /admin/customers
Get all customers (with search: `?search=john`).

### POST /admin/customers
Create customer.

### PUT /admin/customers/{id}
Update customer.

### POST /admin/customers/{id}/block
Block customer.
```json
{
  "reason": "Non-payment"
}
```

### POST /admin/customers/{id}/unblock
Unblock customer.

### GET /admin/settings
Get all settings.

### POST /admin/settings
Update setting.
```json
{
  "key": "max_cans_per_customer_per_day",
  "value": 10
}
```

### GET /admin/slots
Get all delivery slots.

### POST /admin/slots
Create slot.

### PUT /admin/slots/{id}
Update slot.

### DELETE /admin/slots/{id}
Delete slot.
