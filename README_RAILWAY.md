# Deploy SignalTech on Railway

This project uses a Dockerfile with PHP 8.3, Apache, MySQLi, GD, Intl, Mbstring, cURL, and Zip. Railway builds the web service from the repository root. The app expects an existing OpenCart 4.1 database; the installer is not run automatically.

## 1. Prepare the database

Create a **MySQL** service in the same Railway project as the app. Import the database you want the live store to use before exposing the storefront. For an existing local store, export to a file outside the project folder from PowerShell:

```powershell
C:\xampp\mysql\bin\mysqldump.exe --user=root --host=127.0.0.1 --port=3306 --single-transaction --no-tablespaces --default-character-set=utf8mb4 --result-file=..\reciever-deploy.sql reciever
```

Log in and link the Railway CLI to your project and environment, then import that file into a **fresh Railway MySQL database** (replace `mysql` with the database service's name):

```powershell
cmd /c "railway connect mysql < ..\reciever-deploy.sql"
```

Do not commit database dumps; they can contain customer and order data. The export command omits the database name from the SQL so the import uses the Railway database selected by the CLI.

Keep the OpenCart table prefix from the export (this project defaults to `oc_`). For a new empty database, the OpenCart 4.1 installer must be run separately before using this app; this deployment does not run installation or schema migrations.

## 2. Deploy the web service

Push this project to a Git repository, create a Railway project, then add a service from that repository. Railway detects the root `Dockerfile`. You can also deploy the current folder with the Railway CLI after login and linking a project.

Add a Railway **Volume** to the web service with mount path `/data`. This keeps OpenCart's vendor/storage files and uploaded product images between deployments. Do not mount the MySQL volume to the web service; Railway's MySQL service manages its own storage.

## 3. Set web service variables

Set these variables on the web service. In Railway's variable editor, reference the corresponding MySQL service variables so credentials stay out of the repository. For a MySQL service named `MySQL`, use the reference format `${{ MySQL.MYSQLHOST }}` and substitute the service name in each mapping:

| App variable | Railway MySQL value |
| --- | --- |
| `DB_HOSTNAME` | `MYSQLHOST` |
| `DB_PORT` | `MYSQLPORT` |
| `DB_USERNAME` | `MYSQLUSER` |
| `DB_PASSWORD` | `MYSQLPASSWORD` |
| `DB_DATABASE` | `MYSQLDATABASE` |
| `DB_PREFIX` | `oc_` (or the prefix in your imported database) |

Also set `APP_URL` to the public HTTPS URL with a trailing slash, for example `https://your-domain.up.railway.app/`. Railway injects `PORT`; the container configures Apache to listen on it. `OC_STORAGE_PATH` is already set to `/data/storage/` in the Docker image.

## 4. First launch checklist

1. Wait for both MySQL and the web service to show as deployed.
2. Open the Railway-generated HTTPS domain and sign in to `/admin/` with the admin account from the imported database.
3. Check the storefront, product images, language switcher, cart, and admin pages.
4. In Railway, enable database backups and keep a separate copy of important database exports.

If the app cannot connect to MySQL, confirm the variables are referenced from the MySQL service and both services are in the same Railway project/environment. If images or uploads disappear after redeploying, confirm the app volume is mounted at exactly `/data`.

## Local container preview

The Docker image can be previewed locally after setting the database variables and mounting a local data folder at `/data`. A Railway deployment still needs the database import and public domain configuration described above.
