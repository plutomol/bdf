# React + Vite

This template provides a minimal setup to get React working in Vite with HMR and some Oxlint rules.

## PHP Admin Panel

The admin panel is plain PHP and is separate from the React app. Import `backend_php/bdf_project_db.sql` into MySQL, and make sure the database credentials in `admin/common.php` match your local setup. Enable PHP with the PDO MySQL driver.

Serve the project root with Apache/PHP or run `php -S localhost:8000` from the project root. Open `/admin/setup.php` to create the first administrator account; after that, sign in at `/admin/login.php`. The setup page is disabled automatically once an admin exists.

The dashboard supports donor status and user management, campaign create/edit/delete, and CSV exports for users, campaigns, and requests.

Currently, two official plugins are available:

- [@vitejs/plugin-react](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react) uses [Oxc](https://oxc.rs)
- [@vitejs/plugin-react-swc](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react-swc) uses [SWC](https://swc.rs/)

## React Compiler

The React Compiler is not enabled on this template because of its impact on dev & build performances. To add it, see [this documentation](https://react.dev/learn/react-compiler/installation).

## Expanding the Oxlint configuration

If you are developing a production application, we recommend using TypeScript with type-aware lint rules enabled. Check out the [TS template](https://github.com/vitejs/vite/tree/main/packages/create-vite/template-react-ts) for information on how to integrate TypeScript and Oxlint's TypeScript related rules in your project.
