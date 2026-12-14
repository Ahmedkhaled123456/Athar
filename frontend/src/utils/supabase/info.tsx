/* Supabase project settings.
 *
 * The values are read from environment variables so that no project reference or
 * key is committed. Create a `.env.local` file in `frontend/` if you use the
 * optional Supabase edge function under `src/supabase/functions`:
 *
 *   VITE_SUPABASE_PROJECT_ID=your-project-ref
 *   VITE_SUPABASE_ANON_KEY=your-anon-key
 *
 * The running website does not import this file: all app data goes through the
 * Laravel backend via `src/utils/server-api.ts`.
 */

export const projectId = import.meta.env.VITE_SUPABASE_PROJECT_ID ?? '';
export const publicAnonKey = import.meta.env.VITE_SUPABASE_ANON_KEY ?? '';
