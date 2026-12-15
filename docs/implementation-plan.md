# LaporWarkop Implementation Plan

The plan is prioritized for a 180-minute practical examination. Build and demonstrate a working end-to-end slice before polishing. Use only native PHP, PDO, MySQL, HTML/CSS/JavaScript, and Bootstrap 5.

## Prioritized checklist and time budget

### 1. Environment and database — 0–20 minutes

- [ ] Confirm Apache/PHP run in XAMPP and point PHP to a MySQL server.
- [ ] Create the four tables, foreign keys, unique constraints, and required indexes from `database-design.md`.
- [ ] Add one Admin and one Staff account with hashes produced by `password_hash()`; no plaintext seed passwords.
- [ ] Create a shared PDO connection with exception mode and UTF-8.

### 2. Authentication and shared layout — 20–40 minutes

- [ ] Build the front controller, shared Bootstrap layout, and navigation.
- [ ] Implement login with `password_verify()` and session-based route protection.
- [ ] Implement logout by clearing/destroying the session.
- [ ] Add CSRF tokens to state-changing forms and escape output in views.

### 3. Customer submission and tracking — 40–70 minutes

- [ ] Build responsive complaint/suggestion form with Bootstrap 5 and JavaScript validation.
- [ ] Repeat validation server-side and save via PDO prepared statements.
- [ ] Generate an unpredictable unique ticket code and show it after submission.
- [ ] Build ticket lookup showing matching status and public responses without requiring login.

### 4. Complaint and category management — 70–120 minutes

- [ ] Build authenticated complaint list and detail views.
- [ ] Implement complaint create/read/update/delete, including confirmation before permanent deletion.
- [ ] Implement complaint search for ticket code, message, category, and status.
- [ ] Implement status updates and response creation with author/timestamp.
- [ ] Implement category create/read/update/delete; prevent deletion of referenced categories.

### 5. Dynamic dashboard and responsive polish — 120–150 minutes

- [ ] Query database totals and counts grouped by status for dashboard cards.
- [ ] Add recent complaints and working navigation to management pages.
- [ ] Check mobile and desktop layouts; use cards or contained scrolling for wide data.
- [ ] Ensure JavaScript feedback complements server validation rather than replacing it.

### 6. Demonstration checks and fixes — 150–180 minutes

- [ ] Demonstrate customer complaint and suggestion submissions and unique ticket tracking.
- [ ] Demonstrate login, logout, invalid login, and protected management pages.
- [ ] Demonstrate complaint and category CRUD, search, responses, and status changes.
- [ ] Confirm dashboard values change with database records.
- [ ] Confirm password hashes, PDO prepared statements, invalid-form rejection, and mobile usability.

## Requirement coverage

| Examination requirement | Plan section |
|---|---|
| HTML, CSS, JavaScript validation/interactivity | 3 and 5 |
| Bootstrap 5 responsive desktop/mobile interfaces | 2, 3, and 5 |
| Native PHP, XAMPP, VS Code | All sections; environment in 1 |
| MySQL and database-driven data | 1 and all data workflows |
| Login/logout | 2 |
| `password_hash()` / `password_verify()` | 1 and 2 |
| PDO prepared statements | 1, 3, and 4 |
| Complete CRUD | 4 |
| Data searching | 4 |
| Dynamic dashboard | 5 |
