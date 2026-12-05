# ARJ Space CRM - complete package (v2)

Login: `https://yourdomain/index.php`  (Super Admin, Branch Manager, Sales Executive - sab yahi se)
CRM: `/pro/`   |   Config: `config.php`   |   Database: `database/`

## Install / upgrade
**A) Naya (khaali) database:** phpMyAdmin -> Import -> `database/crm_database.sql` (ek hi complete file; aapka sara purana data isme hai).
**B) Chalta hua database upgrade:** pehle backup lo, phir is order me import karo (dobara chalane par bhi safe):
`upgrade_01_structure.sql` -> `upgrade_02_data.sql` -> (optional) `upgrade_03_cleanup_old_tables.sql`.
Files upload karo (config.php me apna DB), cron (optional): `*/5 * * * * php /path/pro/cron.php`
PHP 8.1+, MariaDB 10.4+. `pro/storage/` writable ho.

## Naya kya hai (aapki list ke hisaab se)
1. **Masters (Lead Form Lists)**: City, Locality, Project Names, Lead Status, Lead Source, Possession + baaki lists - ab Edit / Delete sahi chalta hai (inline Edit).
2. **BM/SE Added Leads** (SA menu): sirf BM/SE ki add ki hui leads; Approve / Approve & Assign / Reject (bulk). Approve ke baad hi "All Leads" me aati hain.
3. **Employees -> Actions -> Login Dashboard**: naye tab me us BM/SE ka dashboard. Alag session, isliye SA + BM + SE ek saath login rehte hain; SA logout par ye tabs band hote hain. Top-right menu me "Login as another user (new tab)" bhi hai. Session 7 din chalta hai.
4. BM/SE ko sirf wahi dikhta hai jo SA ne permission di (menu, pages, data, dropdown - sab alag).
5. **Notification Settings**: har event on/off, SA/BM/SE ko kaun milega, sound, browser popup, message template + custom notification bhejna.
6. **Theme Settings**: SA, BM, SE panel ka alag color / background / font / size / radius / dark mode (live preview). Sidebar toggle desktop par kaam karta hai. Font Awesome icons.
7. **WhatsApp**: Templates (Meta template name + {{1}} variables jo aap chuno), Events (new lead welcome, lead assign, site visit, booking, follow-up, payment due), reminders, log, API settings.
8. **Role Permissions**: sab BM ya sab SE ke liye ek saath permission (single user override alag).
9. Tables me border, left-right scroll nahi. Employee dropdown / filter me Name (BM/SE) - Mobile.
10. Global Search page hata diya; top bar ka search ab popup me live results deta hai (`/` dabaiye).
11. Attendance Locations (SA): Google Maps link / current location + meters me radius; punch sirf radius ke andar.
12. Excel import SA, BM, SE sab ke liye (BM/SE ki import ki hui leads approval me jaati hain). Sample file har module ka. Google Sheets page par sample downloads.
13. Calling / Row Data: SA bulk assign. BM sirf apni team me transfer kar sakta hai; "Transferred By" dikhta hai.
14. API Integrations: Housing, REI, 99acres, Website DB, Custom JSON - ek hi form se.

## Dhyan dein
- Housing / REI / 99acres / WhatsApp live service se is sandbox me test nahi ho sake (parsing & duplicate check sample se test hui). Pehli baar API Integrations -> **Test connection** chalayein.
- `crm_database.sql` me API keys aur WhatsApp token aapke purane data se aaye hain - file private rakhein.
