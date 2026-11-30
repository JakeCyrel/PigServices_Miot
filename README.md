# PigServices_Miot

Responsive PHP/MySQL starter system for connecting male and female pig owners in Bindoy, Negros Oriental.

## Run with XAMPP

1. Copy this folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. In phpMyAdmin, create and select a database named `pig_breeding_services`, then import `database.sql` into it.
4. Check the credentials in `config.php`.
5. Visit `/Pig_Services_for_Bindoy_Negros_Oriental/setup_admin.php` once.
6. Delete `setup_admin.php` after setup.

The demo listing is included for testing. New accounts are available immediately after registration. Administrators can view the registered user directory from their dashboard.

For an existing database, run `migrations/2026_11_29_add_service_image.sql` and `migrations/2026_11_29_add_geographic_locations.sql` once each in phpMyAdmin. Existing accounts default to private map visibility; users can select a validated location and opt in from **My profile**. Existing services keep working, but only services created with the new location form have map coordinates.

The province, municipality, and barangay selectors load free PSGC-based GeoJSON from [faeldon/philippines-json-maps](https://github.com/faeldon/philippines-json-maps) (MIT license). Barangay geometry supplies the approximate map pin; no geocoding API key is needed. The public map uses [Leaflet](https://leafletjs.com/) and [OpenStreetMap tiles](https://www.openstreetmap.org/copyright), with required attribution. Location selection and public map access need an internet connection. Map sharing is opt-in; coordinates are rounded and nearby pins are combined. Names, phone numbers, exact addresses, and exact coordinates are not sent by the map-data endpoint.

Ensure the PHP/Apache process can write to `storage/pigs/`, and allow uploads up to 5 MB in PHP settings. Uploaded images are limited to JPEG, PNG, and WebP; they are served only to signed-in users for active breeding listings.

## Publish a visual preview with GitHub Pages

The static preview is in `docs/`. It shows the public landing page and works on phones, but GitHub Pages does not run PHP or MySQL, so sign-in, registration, service requests, and messaging are disabled there.

1. Push this repository to GitHub.
2. In the repository, open **Settings → Pages**.
3. Under **Build and deployment**, choose **Deploy from a branch**, select the branch containing `docs/`, choose the `/docs` folder, and save.
4. Open the published address shown on that settings page. Project sites usually use `https://<account>.github.io/<repository>/`.

Do not commit database passwords or other hosting credentials to GitHub. Use a PHP/MySQL host for the fully functional system.

## View from another device on the same Wi-Fi

1. Keep Apache and MySQL running on the computer with XAMPP.
2. Find that computer's local IPv4 address (for example, with `ipconfig` on Windows).
3. On another device connected to the same Wi-Fi, open `http://<computer-ip>/Pig_Services_for_Bindoy_Negros_Oriental/`.
4. If the page cannot be reached, allow Apache through the computer's firewall for private networks.

This only works while the XAMPP computer is on and connected to the same local network. It does not publish the site to the internet.

## Publish on a PHP/MySQL host

Choose a host that provides PHP, MySQL, and a public web address. Create and select a MySQL database there, import `database.sql` using the host's database tool, and upload this project's PHP files and `assets` folder to the host's web root.

Set these environment variables in the host's PHP/app settings to the database credentials it provides:

- `DB_HOST`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

If the host does not support environment variables, put its database values in `config.php` before uploading, and do not publish that file in a public source repository. The local XAMPP defaults remain in place when the variables are unset.

Run `setup_admin.php` once on the hosted site and choose your administrator email and a strong password, then delete that file. Hosting providers' free plans and setup requirements vary; this project is ready for a compatible host, but it has not been uploaded or made public from this workspace.

## Enable real-time conversation messages

Real-time chat uses [Pusher Channels](https://pusher.com/channels/), a hosted WebSocket service. Messages are still saved in MySQL; Pusher delivers new-message events to the other participant's private conversation channel. Create a Channels app in the Pusher dashboard and choose a plan that fits its current free-tier limits.

Set these variables in the **PHP app host's runtime environment** (not in source files  or a public GitHub repository):

- `PUSHER_APP_ID`
- `PUSHER_APP_KEY`
- `PUSHER_APP_SECRET`
- `PUSHER_APP_CLUSTER`

The app key and cluster are used by the browser; the app secret stays on the PHP server. The server requires PHP cURL enabled to publish events. After configuring the variables, restart the PHP app and open a conversation as both participants to test live delivery. If Pusher is unavailable or not configured, messages are still saved and can be seen after refreshing.

GitHub is the source-code host, not the WebSocket server. GitHub Pages serves only the static `docs/` preview and cannot run this PHP app, MySQL, or the real-time authorization endpoint. Deploy the PHP files to a PHP/MySQL host that can make outbound HTTPS requests to Pusher. Provider quotas and free-plan terms can change; check the current [Pusher Channels pricing](https://pusher.com/channels/pricing/). Never put the Pusher secret in GitHub Pages files or commit it to the repository.
