# Design

Records the current look. Source of truth for values: `resources/css/app.css` (colours are admin-editable CSS variables).

## Colour
- `navy` (#0B1D2A): text, header, footer.
- `teal` (#1AA6B7) and `teal-ink`: links, primary buttons. Use `teal-ink` for text.
- `sand` (#F4EBDD, softened in CSS): quiet surfaces and badges.
- `gold` (#C9A24B) and `gold-ink`: the short rule under headings.
- No raw hex colours in Blade views.

## Type
Playfair Display for headings and prices. Inter for everything else. Form fields are 16px.

## Shape
Radius: fields and buttons `lg`, cards `2xl`. Cards use a hairline ring and a small shadow. No cards inside cards: separate with a divider.

## Components
- `.btn-primary`, `.btn-ghost`, `.field`, `.badge`, `.card`.
- `x-field`: visible label and error beside the input.
- `x-island-card`: photo, title, place, price, then ownership and size on one line.
- `x-verify-note`: one note above any grid of island cards.

## Layout
- Phones first. Price is near the title; the main action stays in the bottom bar.
- Use logical properties (`start`, `end`) so Arabic mirrors. Wrap measurements in `dir="ltr"`.
