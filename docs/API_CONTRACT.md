# Rabesh — REST API Contract (v1)

Base URL: `/api/v1`. Format: JSON. Auth: Bearer token (Laravel Sanctum).
All responses wrapped: `{ "data": ... }` for success, `{ "message": ..., "errors": {...} }`
for 4xx. Standard codes: 200/201 ok, 401 unauthenticated, 403 forbidden (RBAC),
404 not found, 422 validation.

Auth header: `Authorization: Bearer <token>` · `Accept: application/json`.

## Conventions
- List endpoints support `?page=`, `?per_page=` (paginated), and documented filters.
- Timestamps ISO-8601. Money as decimal strings. `locale` respected via `Accept-Language`.
- RBAC enforced by middleware `role:<role>` + policies. Merchant/Driver must be `active`.

## Auth (UC-01, UC-02) — public
| Method | Path | Body | Notes |
|--------|------|------|-------|
| POST | `/auth/register` | name, phone, email, password, password_confirmation, role, locale? | Customer→active; Merchant/Driver→pending. FR-1.* |
| POST | `/auth/login` | email\|phone, password | Returns token + user. Rejects pending/banned. FR-2.* |
| POST | `/auth/logout` | — | Revokes current token. |
| GET  | `/auth/me` | — | Current user + profile. |
| POST | `/auth/forgot-password` | email | Sends reset link. FR-2.5 |
| POST | `/auth/fcm-token` | fcm_token | Register device for push. |

## Reference data — auth required
| GET | `/categories` | tree of categories |
| GET | `/makes` | vehicle makes |
| GET | `/makes/{make}/models` | models for a make |

## Customer (role:customer)
| Method | Path | Purpose (UC / FR) |
|--------|------|-------------------|
| GET | `/vin/{vin}` | Decode 17-char VIN → vehicle + compatible parts ranked. UC-03 / FR-3.* |
| GET | `/parts` | Browse/filter/sort. Query: `make_id, model_id, category_id, condition, brand, min_price, max_price, city, q, sort(price_asc\|price_desc\|rating\|newest)`. UC-04 / FR-4.* |
| GET | `/parts/{id}` | Full details incl. images, compatibility, merchant rating. UC-05 / FR-5.* |
| POST | `/parts/{id}/favorite` / DELETE | toggle favorite |
| GET | `/favorites` | saved parts |
| GET | `/cart` · POST `/cart` (part_id, qty) · PATCH `/cart/{item}` · DELETE `/cart/{item}` | UC-06 / FR-6.1 |
| POST | `/orders` | body: delivery_address, city, lat, lng (cart→order, COD). UC-06 / FR-6.2..6.5 |
| GET | `/orders` · GET `/orders/{id}` | order history + tracking. UC-09 / FR-9.* |
| GET | `/orders/{id}/tracking` | status history + latest driver location. FR-9.3 |
| POST | `/orders/{id}/return` | reason, description, images[]. UC-10 / FR-10.* |
| POST | `/orders/{id}/review` | rating(1-5), comment. UC-11 / FR-11.* |
| POST | `/part-requests` | part_name, vehicle_id?, vin?, category_id?, description, photo?. UC-07 / FR-7.1 |
| GET | `/part-requests` · GET `/part-requests/{id}` | my requests + bids received. FR-7.3 |
| POST | `/part-requests/{id}/bids/{bid}/accept` | accept bid → creates order. FR-7.4 |

## Consultation chat (UC-08) — customer/merchant/specialist
| GET | `/conversations` | my conversations |
| POST | `/conversations` | merchant_id? / specialist_id? / part_id? , subject |
| GET | `/conversations/{id}/messages` | history. FR-8.3 |
| POST | `/conversations/{id}/messages` | body?, image?. FR-8.1/8.2, push on offline FR-8.4 |
| POST | `/conversations/{id}/read` | mark read |

## Merchant (role:merchant, active)
| GET | `/merchant/parts` · POST `/merchant/parts` · GET/PUT/DELETE `/merchant/parts/{id}` | Inventory. UC-12 / FR-12.* (new→pending; ≥1 photo required) |
| POST | `/merchant/parts/{id}/images` · DELETE `/merchant/parts/{id}/images/{img}` | photos |
| PATCH | `/merchant/parts/{id}/stock` | mark sold/out_of_stock. FR-12.5 |
| GET | `/merchant/part-requests` | open requests matching inventory. UC-13 / FR-13.1 |
| POST | `/merchant/part-requests/{id}/bids` | price, condition, availability, photo?. FR-13.2 |
| GET | `/merchant/orders` · GET `/merchant/orders/{id}` | incoming orders. UC-14 / FR-14.1 |
| PATCH | `/merchant/orders/{id}/accept` · `/reject` · `/ready` | order transitions. FR-14.2/14.3 |

## Delivery Driver (role:driver, active)
| GET | `/driver/deliveries` | available + assigned tasks. UC-15 / FR-15.1 |
| POST | `/driver/deliveries/{order}/accept` | claim task. FR-15.2 |
| PATCH | `/driver/deliveries/{order}/status` | picked_up\|out_for_delivery\|delivered (+cod_collected). FR-15.4 |
| POST | `/driver/deliveries/{order}/location` | lat, lng → live tracking. FR-9.3/15.3 |

## Administrator (role:admin) — API mirror of Blade panel
| GET | `/admin/users` · PATCH `/admin/users/{id}/approve|reject|ban` | UC-16 / FR-16.1/16.2 |
| GET | `/admin/parts/pending` · PATCH `/admin/parts/{id}/approve|reject` | moderation. FR-16.3/16.4 |
| GET | `/admin/disputes` · PATCH `/admin/disputes/{id}/approve|reject` | UC-17 / FR-17.1/17.2 |
| GET | `/admin/reviews/pending` · PATCH `/admin/reviews/{id}/approve|reject` | FR-11.3 |
| GET | `/admin/conversations/flagged` · POST `/admin/conversations/{id}/action` | UC-18 / FR-18.* |
| GET | `/admin/analytics` | orders, users, listings counts. FR-17.4 |

## Notifications
| GET | `/notifications` · POST `/notifications/{id}/read` | in-app feed (mirror of FCM) |

## Order status machine
`pending → accepted → ready_for_pickup → out_for_delivery → delivered → completed`
Side paths: `pending → rejected|cancelled`; `delivered → under_review` (return) → back to
`completed` or refund. Each transition writes `order_status_history` and fires a
notification (FCM + in-app).
