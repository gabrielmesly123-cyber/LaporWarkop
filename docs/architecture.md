# LaporWarkop Architecture

## Architecture style

The application uses a client-server model: a browser sends HTTP requests to Apache/PHP, and PHP reads or writes records in MySQL. Within PHP, use simple layers and MVC-inspired separation. This is intentionally small enough for a 180-minute practical examination; no framework, API server, or JavaScript build system is required.

## Layers

### Presentation layer

- A public front controller receives requests and selects the relevant controller action.
- Controllers parse requests, invoke application operations, and choose a response or view.
- PHP views render Bootstrap 5 pages and escape dynamic values before output.
- JavaScript provides client-side validation and small interactions. It is a usability aid, not a security boundary.

### Application/business logic layer

- Complaint operations validate submission data, create ticket codes, apply status transitions, and coordinate response creation.
- Authentication verifies password hashes and protects authenticated routes.
- Category operations enforce unique names and prevent deletion when a category is in use.
- Dashboard operations calculate counts and summaries from complaint records.
- Server-side validation and authorization run on every request, including requests initiated outside the browser UI.

### Database layer

- A single PDO connection uses the MySQL driver.
- Model/repository methods contain prepared SQL for users, categories, complaints, and responses.
- MySQL InnoDB tables, constraints, and indexes enforce relationships and lookup rules.
- Views and controllers do not issue SQL directly.

## Component diagram

```mermaid
flowchart LR
    Actors[Customer, Admin, Staff] --> Browser[Browser: HTML, CSS, JavaScript, Bootstrap 5]
    Browser <-->|HTTP request and response| Apache[Apache in XAMPP]
    Apache --> PHP[Native PHP application]

    subgraph App[LaporWarkop application]
        Front[Front controller and route dispatch]
        Controllers[Controllers]
        Views[PHP views]
        Services[Authentication, complaint, category, dashboard logic]
        Models[Models / repositories]
        Front --> Controllers
        Controllers --> Services
        Controllers --> Views
        Services --> Models
    end

    PHP --> Front
    Models -->|PDO prepared statements| MySQL[(MySQL database)]
    MySQL --- Tables[users, categories, complaints, responses]
    Views -->|Rendered HTML| Apache
```

## Request flow and boundaries

1. The browser requests a page or submits a form.
2. Apache passes the request to the PHP front controller.
3. The controller calls application logic; protected actions first require an authenticated session.
4. Models/repositories execute parameterized SQL through PDO.
5. The controller returns a rendered view or redirect; the browser receives HTML.

Customer requests can submit and track records without an account. Admin and Staff routes require login. PHP and MySQL are server-side; Bootstrap and JavaScript run in the browser. XAMPP, VS Code, and Git are development tools, not application components.

## Suggested source layout

```text
public/                 Web root, front controller, CSS/JS/images
app/Controllers/        Request handling
app/Models/             PDO queries and record mapping
app/Services/           Workflow and authentication rules
app/Views/              Bootstrap page templates and partials
config/                 Database settings, outside public/
database/               Schema/setup SQL
```

Use the installed PHP include/autoload approach; Composer is not required for this scope. Keep credentials out of public files and exclude local credentials from version control.
