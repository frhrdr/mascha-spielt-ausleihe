# Data model

[← Index](README.md)

All tables have the WordPress prefix plus `maus_` (`wp_maus_…`). They are created and updated by `dbDelta` in `class-db.php`; the plugin compares `MAUS_DB::VERSION` (now `9`) with the option `maus_db_version` on every page load and updates the tables when they differ. All dates and times are stored in **UTC**.

| Table | One row per | Main columns |
|---|---|---|
| `games` | BGG game | `bgg_id`, `name` (BGG), `year`, `type` (`base`/`expansion`), players, `playtime`, `weight`, `image_url`, `removed_from_bgg` |
| `game_links` | expansion → base game | `expansion_id`, `base_game_id` (filled by the future API sync) |
| `copies` | physical box | `game_id`, `bgg_collid`, `qr_code`, `label` (`#2`), `title` (own title), `lendable`, `location`, `condition_notes`, `retired`, `sticker_printed_at` |
| `members` | member | `name`, `email`, `role` (`new`/`trusted`/`team`/`admin`), `language`, `active`, `external_id`, `welcomed_at`, `notifications` (chosen categories, comma separated; empty = role default) |
| `loans` | loan | `copy_id`, `member_id`, `checked_out_at`/`_by`, `due_at`, `extended_count`, `returned_at`/`_by`, `complete`, `reminded_before_at`, `reminded_due_at`, `reminded_overdue_at`, `cancel_requested_at`/`_by`, `cancel_reason` |
| `reservations` | reservation | `game_id`, `member_id`, `kind` (`queue`/`pickup`), `status` (`waiting`/`held`/`fulfilled`/`expired`/`cancelled`), `held_copy_id`, `hold_until`, `notified_at`, `closed_at` |
| `issues` | problem report | `copy_id`, `reported_by`, `reported_at`, `text`, `resolved_at`, `resolved_by`, `resolution_note` |
| `feedback` | feedback entry | `member_id`, `member_name` (copy), `page`, `text` |
| `login_tokens` | sign-in link | `token_hash` (SHA-256), `member_id`, `expires_at`, `used_at` |
| `sessions` | signed-in browser | `token_hash` (SHA-256), `member_id`, `expires_at` |

Rules that follow from the data:

- A copy is **on loan** if it has a loan with `returned_at` empty.
- A copy is **held** if a reservation with `status = 'held'` points to it via `held_copy_id` and `hold_until` is in the future.
- A copy's display name is `title` if set, else the game's `name` (`MAUS_Copies::NAME_SQL`).
- Nothing in the catalog is deleted; retired copies and removed games are flagged.

WordPress options used: `maus_db_version`, `maus_rewrite_version` (URL rules), `maus_jobs_last_run`, `maus_jobs_lock`, `maus_digest_week`.
