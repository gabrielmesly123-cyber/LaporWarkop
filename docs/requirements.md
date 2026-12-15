# LaporWarkop Requirements

## Purpose and scope

LaporWarkop is a single-shop web application for anonymous customer complaints and suggestions, ticket tracking, and authenticated staff follow-up. The customer scans a QR code that opens the submission page. The application covers those workflows and the examination requirements; it does not include customer accounts, payments, file uploads, notifications, or multi-branch management.

## Assumptions

- The QR code opens the customer submission page and does not identify a table.
- Customer submissions contain a type, category, and message; no contact details are collected.
- A ticket code is a secret lookup token. Customers enter it to see status and staff responses.
- Staff responses are customer-visible; there are no private staff notes.
- Admin and staff use the same management permissions for this examination build. Account creation is performed outside the application.
- Statuses are Menunggu, Diproses, and Selesai. Complaint and response deletion is permanent; deleting a complaint also deletes its responses.

## Actors

- **Customer:** submits a complaint or suggestion and tracks it using a ticket code; no account is required.
- **Admin:** logs in and uses the authenticated management functions.
- **Staff:** logs in and uses the authenticated management functions.

For this exam scope, Admin and Staff have the same application permissions. A different permission split is not specified.

## System boundaries

**Inside:** customer submission and tracking pages, login/logout, complaint and category management, responses, statuses, search, and dashboard summaries.

**Outside:** QR-code generation/printing, customer accounts, email/SMS, file attachments, staff-account administration, multi-shop tenancy, and production hosting. The QR code itself is a link to the application.

## Functional requirements

| ID | Requirement |
|---|---|
| FR-01 | A customer can submit either a complaint or a suggestion without logging in. |
| FR-02 | A valid submission is stored in MySQL and receives a unique, non-sequential ticket code. |
| FR-03 | A customer can look up a submission using its ticket code and see its status and public responses. |
| FR-04 | Admin and Staff can log in and log out. Passwords are stored as `password_hash()` output and checked with `password_verify()`. |
| FR-05 | Authenticated users can create, read, update, and delete complaints. Deletion is confirmed and permanent. |
| FR-06 | Authenticated users can search complaint records by ticket code, message, category, and status. |
| FR-07 | Authenticated users can create, read, update, and delete categories. A category referenced by a complaint cannot be deleted. |
| FR-08 | Authenticated users can add responses to a complaint. Responses are associated with their author and complaint. |
| FR-09 | Authenticated users can update a complaint's status using the allowed status values. |
| FR-10 | The dashboard shows statistics calculated from current database records. |
| FR-11 | Forms provide JavaScript validation and useful interactive feedback; the server validates all submitted data again. |
| FR-12 | All application data is read from or written to MySQL using PDO prepared statements. |

## Non-functional requirements

- **Security:** use prepared statements, password hashing, session-based authentication, authorization checks, CSRF tokens for state-changing forms, server-side validation, and escaped output.
- **Responsive design:** use Bootstrap 5 mobile-first components; core pages work on phone and desktop widths.
- **Usability:** provide clear validation errors, status labels, empty states, and confirmation before destructive actions.
- **Maintainability:** use native PHP with clear MVC-inspired separation and shared database/session helpers; avoid unnecessary libraries.
- **Data integrity:** use foreign keys, unique ticket codes, and constrained status/type values.
- **Compatibility:** run under the chosen XAMPP Apache/PHP environment and a MySQL server.
- **Performance:** keep queries and dashboard summaries suitable for a small examination demo; no scale or uptime target is defined.

## Use case diagram

```mermaid
flowchart LR
    Customer[Customer]
    Admin[Admin]
    Staff[Staff]

    subgraph System[LaporWarkop]
        UC1([Submit complaint])
        UC2([Submit suggestion])
        UC3([Track ticket])
        UC4([Create complaint])
        UC5([Read complaint])
        UC6([Update complaint])
        UC7([Delete complaint])
        UC8([Search complaint])
        UC9([Manage categories])
        UC10([Respond to complaints])
        UC11([Update complaint status])
        UC12([Login])
        UC13([Logout])
        UC14([View dashboard])
    end

    Customer --> UC1
    Customer --> UC2
    Customer --> UC3
    UC1 -. creates record .-> UC4
    UC2 -. creates record .-> UC4

    Admin --> UC12
    Admin --> UC13
    Admin --> UC14
    Admin --> UC4
    Admin --> UC5
    Admin --> UC6
    Admin --> UC7
    Admin --> UC8
    Admin --> UC9
    Admin --> UC10
    Admin --> UC11

    Staff --> UC12
    Staff --> UC13
    Staff --> UC14
    Staff --> UC4
    Staff --> UC5
    Staff --> UC6
    Staff --> UC7
    Staff --> UC8
    Staff --> UC9
    Staff --> UC10
    Staff --> UC11
```

## Acceptance criteria

1. A customer can submit both complaint and suggestion types; each valid submission persists and returns a distinct ticket code.
2. A valid ticket code shows the matching status and responses; an invalid code shows a neutral not-found message and no other record data.
3. Admin and Staff can log in with valid credentials, are rejected with invalid credentials, and are logged out when their session is destroyed.
4. Complaint and category records support create, read, update, and delete; category deletion is blocked while complaints reference it.
5. Search filters database records by the supported fields and returns matching results.
6. A response is saved with its complaint, author, and timestamp; status changes persist and appear on the tracking page.
7. Dashboard totals and status summaries reflect database records rather than hard-coded values.
8. Passwords are never stored in plaintext; database input uses prepared statements.
9. JavaScript validation provides immediate feedback, while server-side validation rejects invalid requests without writing them.
10. Submission, tracking, login, dashboard, and management pages remain usable at mobile and desktop widths.
