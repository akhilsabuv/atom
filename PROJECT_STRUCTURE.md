# Atom Polls - Project Structure Documentation

This document provides a detailed overview of the **Atom Polls** WordPress plugin project.

## Directory Structure

```text
atom/
├── assets/                  # Static assets (CSS, JS, Images)
├── includes/                # Core PHP classes and logic
├── templates/               # Admin interface view templates
├── atom.php                 # Main plugin entry point
├── atom.zip                 # Built plugin archive
├── build_plugin.sh          # Shell script for packaging the plugin
├── debug_data.php           # Debug helper (likely temporary)
├── docker-compose.yml       # Docker environment configuration
└── uninstall.php            # Plugin cleanup logic
```

---

## Key Files & Directories

### 1. Root Directory

-   **`atom.php`**: The main plugin file.
    -   Defines plugin metadata (Name, Version, Author).
    -   Defines constants (`ATOM_VERSION`, `ATOM_PLUGIN_DIR`, `ATOM_PLUGIN_URL`).
    -   Initializes the core classes (`Atom_Admin`, `Atom_Renderer`, `Atom_API`).
    -   Registers the activation hook to run `Atom_Activator`.

-   **`uninstall.php`**: Executed when the plugin is deleted via WordPress Admin.
    -   Drops the custom database tables: `atom_polls`, `atom_options`, `atom_votes`.
    -   **Warning**: This deletes all plugin data permanently.

-   **`build_plugin.sh`**: A utility script for release.
    -   Creates a clean `build/` directory.
    -   Copies only necessary files (excluding dev files like `.git`, `store`).
    -   Zips the contents into `atom.zip` for distribution.

### 2. Includes (`includes/`)

This directory contains the backend logic, organized by responsibility.

-   **`class-atom-activator.php`**: Handles plugin activation.
    -   Uses `dbDelta` to create or update the database schema.
    -   Creates 3 tables:
        1.  `atom_polls` (Poll metadata, title, question, settings).
        2.  `atom_options` (Choices for each poll, image links, redirects).
        3.  `atom_votes` (Individual votes with IP logging for fraud prevention).
    -   Adds the `atom_manage_polls` capability to Administrators.

-   **`class-atom-admin.php`**: Manages the WordPress Admin Dashboard area.
    -   **Hooks**: `admin_menu`, `admin_enqueue_scripts`, `admin_post_*`.
    -   **Menu Registration**: Adds "Atom Polls" main menu and submenus (New Poll, Settings).
    -   **Logic**:
        -   `save_poll()`: Handles creating/updating polls and options.
        -   `save_settings()`: Saves global plugin settings.
        -   `handle_bulk_actions()`: Trash/Delete multiple polls.
    -   **Assets**: Enqueues `atom-admin.css` and `atom-admin.js`.

-   **`class-atom-api.php`**: Handles AJAX requests.
    -   `submit_vote()`: Processes voting actions.
        -   Verifies Nonce.
        -   Checks Cookies to prevent double voting.
        -   Records vote in `atom_votes`.
        -   Returns updated statistics (percentages) in JSON format.

-   **`class-atom-renderer.php`**: Public-facing logic.
    -   **Shortcode**: Registers `[atom id="123"]`.
    -   **Rendering**: Generates the HTML for the poll.
    -   **Logic**:
        -   Fetches poll data and options.
        -   Checks if user has voted (via Cookie).
        -   Calculates results/percentages dynamically.
        -   Injects inline CSS based on Visual Settings (Colors, Backgrounds).
    -   **Assets**: Enqueues frontend `atom.css` and `atom.js`.

### 3. Templates (`templates/`)

These files contain the HTML/PHP mixed code for the Admin Dashboard pages.

-   **`admin-dashboard.php`**: The main list view of all polls.
    -   Table listing with columns (Title, Shortcode, Results link, Date, Status).
    -   Filters (All, Published, Trash).
    -   Search functionality.
    -   Pagination.

-   **`admin-editor.php`**: The "Add New" / "Edit" screen.
    -   Form fields for Title, Question (WP Editor), and Template selection.
    -   **Dynamic Options**: JavaScript-powered list to add/remove/reorder poll options.
    -   **Visual Settings**: Color pickers and background image selectors.
    -   **Live Preview**: A visual representation of the poll in the sidebar.

-   **`admin-settings.php`**: Global configuration.
    -   Default colors and typography for new polls.
    -   Role Management (which user roles can manage polls).
    -   Timezone information.

-   **`admin-results.php`**: Detailed stats for a specific poll (implied existence from code references, likely handles charts/graphs).
-   **`admin-help.php`**: Contextual help tabs content.

### 4. Assets (`assets/`)

-   **`css/`**:
    -   `atom-admin.css`: Styles for the backend editor and dashboard.
    -   `atom.css`: Styles for the frontend poll display (includes Template styles like "Business", "Dark Void", etc.).
-   **`js/`**:
    -   `atom-admin.js`: Backend interactivity (Drag & drop options, Media uploader integration).
    -   `atom.js`: Frontend voting logic (AJAX calls, results animation).
-   **`images/`**: Plugin icons and assets.

---

## Database Schema

The plugin creates custom tables with the WordPress prefix (usually `wp_`).

**1. `wp_atom_polls`**
-   `id`: Primary Key.
-   `title`: Internal title.
-   `question`: The actual question text (HTML allowed).
-   `template`: Visual template ID (e.g., 'business', 'slider').
-   `settings`: JSON blob containing colors, expiry date, background config.
-   `status`: 'publish' or 'trash'.
-   `created_at`, `end_date`.

**2. `wp_atom_options`**
-   `id`: Primary Key.
-   `poll_id`: Foreign Key to `atom_polls`.
-   `text`: The option label.
-   `image_id`: WP Attachment ID for option images.
-   `redirect_url`: Optional URL to redirect voters.
-   `ordering`: Sort order index.

**3. `wp_atom_votes`**
-   `id`: Primary Key.
-   `poll_id`: Foreign Key.
-   `option_id`: The chosen option.
-   `user_id`: (Nullable) Logged-in user ID.
-   `ip_address`: Voter's IP for simple fraud check.
-   `created_at`: Timestamp.

---

## Data Flow

1.  **Creation**: Admin creates a poll -> `Atom_Admin` saves to `atom_polls` and `atom_options`.
2.  **Display**: Shortcode `[atom id="x"]` -> `Atom_Renderer` fetches DB data -> Outputs HTML/CSS.
3.  **Vote**: User clicks vote -> JS sends AJAX to `Atom_API` -> Server checks cookie/nonce -> Inserts to `atom_votes` -> Returns new stats.
4.  **Update**: Frontend JS receives new stats -> Animates progress bars to reflect new percentages.

---

## Development Environment

The project is containerized using Docker provided by the `docker-compose.yml` file.

**Services:**
-   **WordPress**: `http://localhost:8000`
    -   The plugin code is mounted from the host to `/var/www/html/wp-content/plugins/atom`, allowing for instant reflection of code changes.
-   **MariaDB**: The database backend (`atom_db`).
-   **phpMyAdmin**: Database management interface accessible at `http://localhost:8080`.

**Credentials:**
-   **Database User**: `atom_user` / `atom_password`
-   **Root Password**: `root_password`
-   **WordPress Admin (Local)**: `asv` / `asv` (User Provided)

