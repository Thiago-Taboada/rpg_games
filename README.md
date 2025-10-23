# 🧠 RPG Games API – Documentation (v1)

> **Base URL:**
> `http://localhost/rpg_games/api/public/v1`
>
> **Auth type:** Bearer Token (`Authorization: Bearer <token>`)

---

## ⚙️ Health Check

|  Method | Route     | Auth | Description                           |
| :-----: | :-------- | :--: | :------------------------------------ |
| **GET** | `/health` |   ❌  | Verifies API and database connection. |

### 🧪 Test

```bash
curl -s http://localhost/rpg_games/api/public/v1/health
```

**Response**

```json
{
  "status": "ok",
  "db": "ok"
}
```

---

## 🔐 Authentication

|  Method  | Route         | Auth | Description                               |
| :------: | :------------ | :--: | :---------------------------------------- |
| **POST** | `/auth/login` |   ❌  | Authenticates a user and returns a token. |

### Request

```bash
curl -s -X POST http://localhost/rpg_games/api/public/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"player_arthur","password":"myPassword123"}'
```

### Response

```json
{
  "user": {
    "username": "player_arthur",
    "name": "Arthur Player",
    "email": "arthur@example.com",
    "roles": [2]
  },
  "token": "cGxheWVyX2FydGh1cnwxNzYxMTg5NDkz.cc645b569a2814e73aaf"
}
```

---

## 👥 Users

> Table: **users**
> Roles from **user_roles** determine access:
>
> * `1` → **ADMIN** 🧙‍♂️
> * `2` → **PLAYER** 🧑‍🚀

---

### 🔸 GET `/users/me`

Returns the authenticated user’s own profile.

**Auth:** ✅ Required (ADMIN or PLAYER)

```bash
curl -s http://localhost/rpg_games/api/public/v1/users/me \
  -H "Authorization: Bearer <token>"
```

**Response**

```json
{
  "username": "player_arthur",
  "name": "Arthur Player",
  "email": "arthur@example.com",
  "is_active": 1,
  "roles": [2]
}
```

---

### 🔸 GET `/users`

Lists all users.
**Auth:** 🔒 ADMIN only

```bash
curl -s http://localhost/rpg_games/api/public/v1/users \
  -H "Authorization: Bearer <admin_token>"
```

**Response**

```json
[
  {
    "username": "gm_master",
    "name": "Game Master",
    "email": "gm@example.com",
    "is_active": 1
  },
  {
    "username": "player_arthur",
    "name": "Arthur Player",
    "email": "arthur@example.com",
    "is_active": 1
  }
]
```

---

### 🔸 GET `/users/{username}`

Returns details of a specific user.

| Role           | Returned Fields                  |
| -------------- | -------------------------------- |
| **ADMIN (1)**  | username, name, email, is_active |
| **PLAYER (2)** | username, name, is_active        |

**Auth:** ✅ Required

```bash
curl -s http://localhost/rpg_games/api/public/v1/users/gm_master \
  -H "Authorization: Bearer <token>"
```

**ADMIN Response**

```json
{
  "username": "gm_master",
  "name": "Game Master",
  "email": "gm@example.com",
  "is_active": 1
}
```

**PLAYER Response**

```json
{
  "username": "gm_master",
  "name": "Game Master",
  "is_active": 1
}
```

---

### 🔸 POST `/users`

Creates a new user.
**Auth:** 🔒 ADMIN only

```bash
curl -s -X POST http://localhost/rpg_games/api/public/v1/users \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <admin_token>" \
  -d '{
        "username": "new_player",
        "name": "New Player",
        "email": "newplayer@example.com",
        "password": "MyStrongPassword123",
        "is_active": 1
      }'
```

**Response**

```json
{ "ok": true, "username": "new_player" }
```

> 🧩 Password is automatically hashed with `password_hash()` (bcrypt).

---

### 🔸 PUT `/users/{username}`

Updates an existing user.

| Role           | Permissions                                        |
| -------------- | -------------------------------------------------- |
| **ADMIN (1)**  | Can update any user and change `is_active`.        |
| **PLAYER (2)** | Can update only their own name, email or password. |

**Auth:** ✅ Required

```bash
curl -s -X PUT http://localhost/rpg_games/api/public/v1/users/player_arthur \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
        "name": "Arthur The Brave",
        "password": "newSecret123"
      }'
```

**Response**

```json
{ "ok": true, "affected": 1 }
```

If a PLAYER tries to edit another user:

```json
{ "error": "Forbidden: you can only update your own profile." }
```

---

### 🔸 DELETE `/users/{username}`

Deletes a user.
**Auth:** 🔒 ADMIN only

```bash
curl -s -X DELETE http://localhost/rpg_games/api/public/v1/users/new_player \
  -H "Authorization: Bearer <admin_token>"
```

**Response**

```json
{ "ok": true, "affected": 1 }
```

---

## 🔒 Auth Permission Matrix

| Role           | List all |   View any  | View self | Edit any |   Edit self   | Create | Delete |
| :------------- | :------: | :---------: | :-------: | :------: | :-----------: | :----: | :----: |
| **ADMIN (1)**  |     ✅    |      ✅      |     ✅     |     ✅    |       ✅       |    ✅   |    ✅   |
| **PLAYER (2)** |     ❌    | ✅ (limited) |     ✅     |     ❌    | ✅ (self only) |    ❌   |    ❌   |

---

## 🧩 Future Modules (planned)

| Module           | Description                              |
| :--------------- | :--------------------------------------- |
| `/v1/characters` | Manage player characters (CRUD per user) |
| `/v1/games`      | Game sessions and campaigns              |
| `/v1/items`      | Inventory, weapons, equipment            |
| `/v1/stats`      | Player stats, XP, and levels             |

---

## 🔑 Bearer Header Example

Always include your token in requests:

```bash
-H "Authorization: Bearer cGxheWVyX2FydGh1cnwxNzYxMTg5NDkz.cc645b569a2814e73aaf"
```
