# Database design

All money columns are integer paisa. Tenant tables have `company_id`
(nullable on `users` for the super admin).

| Table | Main columns | Unique |
|---|---|---|
| plans | name, max_customers, monthly_fee | name |
| companies | name, subdomain, plan_id, grace_days, status | subdomain |
| users | name, phone, password, role (super_admin, isp_admin, collector, customer), zone_id | company_id + phone |
| zones | name | company_id + name |
| packages | name, speed_mbps, price | company_id + name |
| routers | name, mode (mikrotik, manual), host, port, username, password (encrypted) | company_id + name |
| customers | user_id, zone_id, package_id, router_id, pppoe_username, billing_day, line_status, active | router_id + pppoe_username |
| invoices | customer_id, period, amount, paid, due_date | customer_id + period |
| payments | customer_id, amount, method, status, trx_id, collected_by, received_at | company_id + method + trx_id |
| expenses | category, amount, spent_on, note | |
| line_tasks | customer_id, action, state (pending, done, failed), attempts, last_error | |
| complaints | customer_id, message, state, assigned_to | |

The migrations are the source of truth for columns; `online_payments`, `company_fees` and
`sms_logs` also exist.

Advance money is the sum of payments minus the sum of invoice `paid`.
