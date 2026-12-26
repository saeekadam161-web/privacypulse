PrivacyPulse - privacy governance and readiness platform

RUN WITH XAMPP (Windows)
1. Install XAMPP (PHP 8.1 or newer). Start Apache and MySQL.
2. Copy the privacypulse folder into C:\xampp\htdocs\
3. Open http://localhost/privacypulse/setup.php and click Continue.
4. Log in: admin / admin123

WITHOUT MYSQL
   Change 'mysql' to 'sqlite' in config.php, then run:  php -S localhost:8000

DEMO SCRIPT (about 3 minutes)
1. Dashboard: score, high risks, two drifted settings.
2. Safeguards: set ICT log retention back to 180. Score and drift update.
3. Vendors: add a contract for BulkSMS. Its risk drops.
4. Requests: close the overdue erasure request.
5. Incidents: show the 6-hour and 72-hour clocks.
6. Report: Print / save as PDF.

FILES
config.php  database settings      rules.php    scoring and drift engine
setup.php   tables and sample data index.php    login and layout
actions.php form handling          pages.php    screens

LIMITS (say these if a judge asks)
- Records are entered by hand; nothing scans real systems.
- One demo admin, no roles. Change the password and do not host publicly as is.
- Closing an erasure request only records it; it does not erase data anywhere.
- Checks cover a selection of DPDP and CERT-In duties, not all of them.
  Children's data and Significant Data Fiduciary duties are not covered.
- Sample names and vendors are fictional.
