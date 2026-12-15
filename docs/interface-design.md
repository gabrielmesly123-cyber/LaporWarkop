# LaporWarkop Interface Design

## Shared responsive patterns

- Use Bootstrap 5 with a mobile-first grid, semantic form labels, visible focus states, and consistent spacing.
- On narrow screens, use a single-column layout; tables become stacked cards or use a contained horizontal scroll area.
- Provide server-rendered validation messages and Bootstrap alerts. JavaScript checks required fields and formats before submit; PHP repeats validation.
- Show destructive actions with a confirmation prompt. Do not rely on color alone to communicate complaint status.

## Pages

### Customer submission

- Compact branded header, short explanation, and a card-form layout.
- Fields: type (complaint or suggestion), category, and message.
- Submit button is full width on mobile. Inline errors identify the invalid field.
- On success, show the ticket code clearly with instructions to keep it for tracking.

### Ticket tracking

- Simple form for ticket code lookup.
- A found ticket shows type, category, submitted date, current status badge, message, and chronological public responses.
- Unknown codes produce a neutral not-found message without exposing other ticket data.

### Login

- Centered, narrow form with username and password fields.
- Display a generic invalid-credentials message. Do not indicate whether a username exists.
- Provide a logout action after successful authentication.

### Admin dashboard

- Responsive navigation to dashboard, complaints, and categories, plus account name and logout.
- Summary cards for total, new, in-progress, and resolved complaints.
- A compact recent-complaints section links to complaint detail.
- Cards and list items stack on mobile; counts are populated from MySQL.

### Complaint management

- Search form for ticket code/message and filters for category/status.
- Desktop uses a Bootstrap table with ticket, type, category, status, and date columns.
- Mobile uses complaint cards with the same essential fields and a detail link.
- Include pagination only if the dataset requires it; it is not needed for the examination demo.
- Provide create, edit, and confirmed delete actions to satisfy CRUD.

### Complaint detail and response

- Show ticket metadata, category, message, status, and response history.
- Provide a status selector and response textarea for authenticated users.
- Each response shows author and timestamp. The tracking page shows the same public responses.

### Category management

- List category names with create, edit, and delete actions.
- Use a small form/modal for create and edit.
- If complaints reference a category, show a clear message that it cannot be deleted until unused.

## Navigation

- Customer pages use a minimal header and links between submit and track.
- Authenticated pages share a compact admin navigation. On mobile, use a collapsible Bootstrap navbar.
- Keep all forms and actions reachable with keyboard navigation and at readable sizes on phones.
