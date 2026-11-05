# Terms & Conditions and Contact Us

The public routes `/terms` and `/contact` render published dashboard content. `/terms-and-conditions` and `/contact-us` redirect permanently to these routes. Inactive or unpublished modules return 404. The existing privacy and cancellation pages remain available.

Manage the new **Terms & Conditions** and **Contact Us** modules in the dashboard. Save a draft, then publish it to update the website. Titles, introductions and terms sections support Indonesian and English. Contact details also supply the homepage footer; the new Contact Us module takes precedence over the older Brand and SEO contact fields once published. Active pages appear in footer links.

Terms start with editable copy describing the current booking request and manual payment workflow. Contact Us starts with the supplied Bogor address, postal code 16128, +62 877-4756-0066 and support@heyroom.id. Phone, email and WhatsApp links open their respective apps; there is no contact submission form.

## Deployment

Deploy the dashboard first, publish both new modules, then deploy the frontend. On an existing installation, `php spark cms:publish-initial` publishes public modules which have never been published and skips previously published modules. Alternatively, save and publish the two modules individually in the dashboard. Frontend content cache refreshes within 15 seconds.

## Verification

Run `php tests/information-pages.php` with the backend source in the sibling `heyroom-backend` directory, or set `HEYROOM_BACKEND_PATH` to that directory. This standalone rendering test checks bilingual markup, routes, canonical URLs, exact contact details and escaping without a running CodeIgniter server.
