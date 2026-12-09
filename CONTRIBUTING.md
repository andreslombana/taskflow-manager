# Guía de Contribución y Estándares de Código

## Convención de Commits
Se utiliza **Conventional Commits** para mantener un historial granular y trazable:
* `feat(scope):` Nueva funcionalidad.
* `fix(scope):` Corrección de errores.
* `chore(scope):` Configuración, dependencias o estructura base.
* `test(scope):` Pruebas automatizadas.
* `docs:` Documentación.

## Estándares de Calidad
* **Backend (PHP / Laravel):** Tipado estricto en relaciones Eloquent (`HasMany`, `BelongsTo`), validación centralizada mediante `FormRequest` en español, autorización por `Middleware` + `Policies` y ejecución de `php artisan test` antes de integrar cambios.
* **Frontend (Vue 3 / TypeScript):** Uso obligatorio de `<script setup lang="ts">`, validación estática con `pnpm type-check` (`vue-tsc --noEmit`), formateo con `pnpm format` (Prettier) y análisis estático con `pnpm lint` (ESLint).