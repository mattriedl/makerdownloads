# Legal pages for makerdownloads.com

The live text of About, Privacy Policy, Terms of Service, DMCA Policy and Cookie Policy.
Edit the HTML here, then load it into the site's `pages` table:

    sudo -u www-data php artisan pages:load-legal

`{{site_email}}` and `{{updated}}` are filled in when loaded. Pages edited in the admin
afterwards keep the admin's version until the command is run again.
