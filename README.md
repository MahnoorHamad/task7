
# Task 7 – Blogging REST API (PHP + MySQL + JS)

Clean, human-friendly REST API for a blogging platform with **users**, **posts**, **comments**, and **likes**.
Built using **PHP (PDO)**, **MySQL**, and a tiny **JavaScript** client for testing.

## Highlights
- Register, Login, Logout, Me (session-based auth)
- Secure passwords (`password_hash` / `password_verify`)
- Posts CRUD (author can edit/delete own posts; admin can manage all)
- Comments (add, list; users can delete their own comments; admin can delete any)
- Likes (toggle like/unlike per user)
- Pagination: `GET /posts?page=&limit=` and `GET /posts/{id}/comments?page=&limit=`
- Clean routing + middleware
- Seeded users, posts, and comments to get you started
- Postman collection included


## Quick Start (XAMPP)
1. Create DB & tables: open **phpMyAdmin** → import `schema.sql`.
2. Edit DB credentials in `api/config.php` if needed.
3. Copy `api/` to `C:\xampp\htdocs\task7\api` (for example).
4. Open `client/index.html` and set API base to `http://localhost/task7/api` (already default).
5. Try the seeded users:
   - **Admin**: `admin@example.com` / `Admin@123`
   - **User**:  `jane@example.com` / `Admin@123` (same password for demo)

## Endpoints (base: `/task7/api`)
### Auth
- `POST /auth/register` → `{ name, email, password }` (role=viewer by default)
- `POST /auth/login` → `{ email, password }`
- `POST /auth/logout`
- `GET  /auth/me`

### Posts
- `GET    /posts` (pagination `?page=&limit=`, search `?q=`)
- `GET    /posts/{id}`
- `POST   /posts` (auth required)
- `PUT    /posts/{id}` (author or admin)
- `DELETE /posts/{id}` (author or admin)
- `POST   /posts/{id}/like` (toggle like/unlike for current user)

### Comments
- `GET    /posts/{id}/comments` (pagination `?page=&limit=`)
- `POST   /posts/{id}/comments` → `{ body }` (auth required)
- `DELETE /comments/{id}` (author or admin)

## Example cURL
```bash
# Register
curl -X POST http://localhost/task7/api/auth/register -H "Content-Type: application/json"   -d "{"name":"John","email":"john@example.com","password":"Secret@123"}"

# Login
curl -c cookies.txt -X POST http://localhost/task7/api/auth/login -H "Content-Type: application/json"   -d "{"email":"admin@example.com","password":"Admin@123"}"

# Create post
curl -b cookies.txt -X POST http://localhost/task7/api/posts -H "Content-Type: application/json"   -d "{"title":"My Post","content":"Hello world"}"
```

## Notes
- Uses **sessions** (HTTP-only cookie). Switch to JWT later if needed.
- CORS is enabled for easy local testing.
- Make sure Apache `mod_rewrite` is enabled for `.htaccess`.
the_end_task7