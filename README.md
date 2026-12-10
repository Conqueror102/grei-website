# GREI Group website

Laravel 13 site for GREI Group (Global Real Estate & Interior Design): Home, Real Estate, Interiors, Stays, About and Contact.

## Run it locally

Needs PHP 8.4+, Composer and Node 22+.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build        # or `npm run dev` while editing
php artisan serve    # http://127.0.0.1:8000
php artisan test
```

## Where things live

| What | Where |
| --- | --- |
| Design (ported 1:1 from the Zenith template) | Blade components in `resources/views/components` use Zenith's exact classes: `#111111` ink, `#F5F5F5` sections, `#EAEAEA` hairlines, DM Sans |
| Contact details, currency, page images | `config/grei.php` (or `GREI_*` values in `.env`) |
| Sample properties, projects, stays | `database/seeders/data/*.php` (placeholders, replace with real content) |
| Pages | `resources/views/{pages,real-estate,interiors,stays}` |
| Shared pieces (header, footer, cards, forms) | `resources/views/components` |
| Logo | `public/images/brand/grei-mark-dark-tight.png` (navbar/footer), `grei-mark-light-*` for dark backgrounds |
| Dither mountain footer | `resources/js/ridgeline.ts` + `resources/css/ridgeline.css` (Zenith's footer, without React) |

Icons are Phosphor duotone (`@phosphor-icons/web`): `<i class="ph-duotone ph-house"></i>`. Browse names at phosphoricons.com.

Real-estate photos are Zenith's own images, served from `public/images/photos`. Interiors and stays photos are free Unsplash photos (Unsplash License), referenced by photo id and served from Unsplash's CDN. To swap one, change the id in `config/grei.php` or a seeder, or put a file in `public/images/` and use its path instead (`'images/my-photo.jpg'`). If an Unsplash photo fails to load, one of the local photos is shown in its place.

## Enquiries and stays bookings

General, consultation and property forms save to the `enquiries` table and email `GREI_ENQUIRIES_TO` when configured (mail goes to the log until `MAIL_*` is configured). Stay date enquiries use a direct WhatsApp handoff and are not saved as website reservations.

Guests select a residence and dates, see an indicative estimate, and send a prefilled enquiry to GREI on WhatsApp. Staff confirm price, availability and payment separately. `App\Contracts\StayBookingProvider` supplies estimate and availability checks; `StayController` handles the WhatsApp handoff without creating a reservation or payment session.

## Not built yet

- Listing, media and enquiry management screens beyond the admin access foundation.
- Real content, photography and contact details.

## December meeting revisions

The homepage, Interiors and Stays copy follow the reviewed meeting feedback. The header's property-listing action is removed; the homepage Explore GREI button leads to the three service links. Complimentary introductory consultations are 20-30 minute phone calls. Physical design consultations are billed separately.

Stays use direct WhatsApp enquiries after validating dates, minimum nights and guest capacity. The enquiry includes the residence, dates, guests, purpose, notes and page link. The team confirms price and availability separately; the website does not reserve dates, take payment or create a website reservation record. While the WhatsApp number is blank, the form prepares a copyable enquiry and provides the contact form as a fallback.

Set `GREI_EMAIL`, `GREI_PHONE`, `GREI_WHATSAPP_NUMBER`, `GREI_GROUP_SOCIAL_URL` and `GREI_DESIGN_SOCIAL_URL` to confirmed business details. Empty or placeholder numbers do not become live links; missing social URLs are omitted. After changing these on a cached deployment, run `php artisan config:cache`.

Run `php artisan migrate` when deploying these revisions. The new data migration removes the withdrawn airport-transfer amenities and the old sample airport meet-and-greet sentence without reseeding or replacing other listing content. Run `php artisan test` and `npm run build` before publishing.

## Admin foundation

The admin panel is at `/admin`. Set `GREI_ADMIN_ENABLED=true` to enable it locally or on a configured staging environment. Production remains disabled by default. `APP_URL` must contain the canonical origin; admin requests reject other hosts, and production admin requests require HTTPS. Publish Filament assets with `php artisan filament:upgrade` after Composer installs (also configured in the Composer hook).

After configuring working email delivery, run `php artisan grei:invite-owner owner@your-company.com` to send the first owner an invitation. No default password or administrator is seeded. The link expires after 48 hours and is stored only as a hash. Once accepted, the owner signs in and enrols in mandatory authenticator-app MFA. Recovery codes are single-use. The initial owner command refuses a second active owner or pending owner invitation; subsequent invitations are managed from Staff.

Owners can invite staff, change roles, suspend accounts, revoke sessions and read the audit log. Staff access changes require password confirmation. Editors and enquiry staff cannot access owner-only screens. Sessions expire after 30 minutes idle or 8 hours overall; access changes and password resets invalidate existing sessions. The final active owner cannot be suspended or demoted.

This milestone includes authentication and staff administration. Listing management, uploads, editable site settings and enquiry assignment are subsequent milestones. Before production activation, verify real email delivery, MFA and recovery, persistent atomic cache locks, backup restoration and the permission tests on a separate staging environment. Keep the database, environment and backups outside the public document root.
