# Frontend Standards (Blade, CSS & JavaScript)

## 1. Strict Separation Rules
- **No inline `<script>` tags** in application Blade layouts or views; register interactive behavior as ES modules in `resources/js/` and import in `resources/js/app.js`.
- **No inline `onclick=`, `onchange=`, `onsubmit=` attributes**; use `data-*` attributes (`data-confirm`, `data-image-preview`, `data-print`, `data-permission-matrix`, `data-add-material-row`) with delegated event listeners.
- **No inline `<style>` tags** in application Blade layouts; place shared rules (e.g. `[x-cloak]`, `.erp-card`, `.erp-table`) in `resources/css/components/erp.css`.

## 2. Reusable ERP Blade Components (`resources/views/components/erp/`)
- `<x-erp.page-header title="..." subtitle="...">`
- `<x-erp.alert-banner />`
- `<x-erp.filter-bar :action="...">`
- `<x-erp.data-table>` + `<x-erp.empty-state colspan="..." />`
- `<x-erp.status-badge :status="..." />`
- `<x-erp.pagination :paginator="..." />`

## 3. Vite Production Build
Always run `npm run build` after modifying `resources/css/`, `resources/js/`, or adding new Tailwind utility classes in Blade templates.
