# JPKCom ACF Jobs

**Plugin Name:** JPKCom ACF Jobs  
**Plugin URI:** https://github.com/JPKCom/jpkcom-acf-jobs  
**Description:** Job application plugin for ACF  
**Version:** 1.5.12  
**Author:** Jean Pierre Kolb <jpk@jpkc.com>  
**Author URI:** https://www.jpkc.com/  
**Contributors:** JPKCom  
**Tags:** ACF, Fields, CPT, CTT, Taxonomy, Forms  
**Requires Plugins:** advanced-custom-fields-pro, acf-quickedit-fields  
**Requires at least:** 7.0  
**Tested up to:** 7.2  
**Requires PHP:** 8.3  
**Network:** true  
**Stable tag:** 1.5.12  
**License:** GPL-2.0-or-later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html  
**Text Domain:** jpkcom-acf-jobs  
**Domain Path:** /languages  
**Update URI:** https://github.com/JPKCom/jpkcom-acf-jobs

A plugin to provide a job application tool for ACF Pro.


## Description

**JPKCom ACF Jobs** is a job listing and application management system built on Advanced Custom Fields Pro. This plugin provides a complete solution for creating, managing, and displaying job postings on your WordPress website with powerful features for recruitment teams, HR departments, and job boards.

### Key Features

- **Three Custom Post Types**: Jobs, Locations, and Companies with hierarchical organization
- **Flexible Job Listings**: Full-time, part-time, contract, temporary, and internship positions
- **Advanced Filtering**: Filter jobs by type, location, company, and custom attributes
- **Archive Control**: Disable or redirect the job archive page to any custom URL
- **Schema.org Integration**: Built-in JobPosting structured data for improved SEO and visibility in Google for Jobs
- **Multilingual Ready**: Full WPML support with translation-aware field configuration
- **Template Override System**: Customize any template via child theme, parent theme, or mu-plugins
- **Developer-Friendly**: Helper functions, filters, and shortcodes for easy customization
- **Bootstrap 5 Ready**: Pre-styled templates with modern responsive markup
- **Application Management**: Custom application buttons, forms, and contact information per job
- **Automatic Updates**: Secure GitHub-based plugin updates with SHA256 checksum verification

### Requirements

The following plugins are **required** for this plugin to work:

- [Advanced Custom Fields Pro](https://www.advancedcustomfields.com/) 6.8.11 or newer; on WordPress 7.2 and newer 6.8.13.1 or newer. With an older version the plugin keeps working and shows a notice on the Plugins and Updates screens: before 6.8.11 authors could link their own entry to an entry they are not allowed to edit, and before 6.8.13.1 WordPress 7.2 permanently damages the links in text fields when an entry is saved
- [ACF Quick Edit Fields](https://wordpress.org/plugins/acf-quickedit-fields/) (for inline editing)

**Optional:**
- [WPML](https://wpml.org/) for multilingual job postings

### What's Included

- **Custom Fields** (`includes/acf-field_groups.php`) - Programmatically registered ACF field groups for jobs, locations, and companies
- **Custom Post Types** (`includes/acf-post_types.php`) - Job, Location, and Company post types with proper admin organization
- **Custom Taxonomies** (`includes/acf-taxonomies.php`) - Job attributes taxonomy for benefits, perks, and requirements
- **Template System** (`templates/`) - Templates for the single pages and the job archive with override support (companies and locations have no archive)
- **Schema.org** (`includes/schema.php`) - Automatic JobPosting JSON-LD structured data generation
- **Shortcodes** (`includes/shortcodes.php`) - Display filtered job lists and attribute taxonomies anywhere
- **Helper Functions** (`includes/helpers.php`) - Utility functions for rendering fields and formatting dates

### Documentation

**API Documentation:** Complete PHPDoc-generated API documentation is available at:
[https://jpkcom.github.io/jpkcom-acf-jobs/docs/](https://jpkcom.github.io/jpkcom-acf-jobs/docs/)

The documentation includes detailed information about all functions, classes, hooks, and filters available in the plugin.

### Get Template Parts

```php
// Your theme's copy, the mu-plugin override or the plugin's own file.
jpkcom_acf_jobs_get_template_part( 'partials/job/job_company' );
```

### Shortcodes

All shortcode attributes are optional.

#### Job list with filter functions:
```
[jpkcom_acf_jobs_list type="FULL_TIME" company="6,8" location="1,3,7,11" limit="10" sort="DSC" style="background:transparent;" class="mb-5" title="Attributes Headline"]
```

#### List of attributes displayd as `<details>` tags with filter functions:
```
[jpkcom_acf_jobs_attributes id="3,7,21" style="background:transparent;" class="mb-5" title="Attributes Headline"]
```

### Helper functions

#### Renders all ACF fields of a post with Bootstrap 5 markup.

`@param string $post_type` Optional post type for field group query. If empty, 'current_post_type' is used.

```php
jpkcom_render_acf_fields();
```

Prints nothing while the post is password-protected and the visitor has not entered the password.

### Unpublished companies, locations and jobs (since 1.6.0)

A job shows only those of its companies and locations that are **published**. Drafts, private, pending, scheduled and
trashed entries are left out on the website: on the job page, in the archive, in the shortcodes and in the structured
data, also in your theme's own copies of the templates. The same applies to the list of jobs of a company or location.
The link itself stays stored and is still shown in the editor; as soon as the entry is published, it appears again.

- Editors and previews see the same as visitors. To check a job with a new company, publish the company first.
- In your own code this applies to `get_field()` for the fields `job_company`, `job_location`, `job_company_jobs` and
  `job_location_jobs`: the list contains published posts only and can be empty. Read the stored IDs with
  `get_field( 'job_company', $post_id, false )`.

### Password-protected jobs, companies and locations (since 1.5.10)

Set a password in the WordPress editor and the plugin hides the fields and the featured image of that job,
company or location until the visitor has entered it.

- **Job page:** title, date and the password form. No structured data and no redirect to an external job
  address. An expired job still redirects to the archive.
- **`/jobs/` archive and `[jpkcom_acf_jobs_list]`:** title and date only.
- **Protected company or location on an open job:** the title stays visible with WordPress' "Protected:"
  prefix; logo, website and address are hidden. The structured data names the company, but has no logo and no
  address. The job page shows no password form, so visitors cannot unlock these details there. If applicants
  should see them, remove the password from the company or location.
- **One password for what belongs together:** WordPress remembers only the last password a visitor entered, and
  visitors cannot open the page of a company or location to enter one. Give a job and its companies and
  locations the same password; the form on the job page then unlocks all of them. If several protected jobs
  share a company or location, all of these jobs need that same password.
- **Still visible:** title, address (URL) and date, the job attributes in WordPress' REST API
  (`/wp-json/wp/v2/jobs`), and uploaded files, including the featured image: their address opens them without a
  password, and WordPress' REST API lists them for everybody (`/wp-json/wp/v2/media`). A list filtered by `type`,
  `company` or `location` also contains the protected jobs that match, so it reveals that value.
- **No password needed:** in the admin area, in AJAX, REST and XML-RPC requests for users who can edit the
  entry (on the website they need it too), and for WP-CLI and cron.
- **REST API with `?password=…`:** this parameter opens only what WordPress itself protects, the content and the
  excerpt. `featured_media` stays `0`; it is filled for visitors with the `wp-postpass_…` cookie and for users
  who can edit the entry.
- **Page caches** must skip visitors with the `wp-postpass_…` cookie, also on the archive and on pages with the
  shortcode. Otherwise an unlocked page can be stored and shown to everybody.

To leave protected jobs out of the shortcode lists:

```php
add_filter( 'jpkcom_acf_jobs_list_query_args', static function ( $args ) {
    $args['has_password'] = false;
    return $args;
} );
```

### Abilities API (since 1.4.0)

The plugin registers three **read-only** WordPress Abilities, so AI assistants, MCP clients and REST
automation can query your job listings as structured data instead of scraping the page:

- `jpkcom-acf-jobs/list-filters` — which job types, companies, locations and job attributes exist on
  this site, so a caller can filter with real values instead of guessing
- `jpkcom-acf-jobs/query-jobs` — a filtered, paginated list of jobs
- `jpkcom-acf-jobs/get-job` — one job in full

Who can use them, and what they see:

- Access requires a **logged-in user** with the `read` capability — that includes subscribers. Anonymous
  requests are rejected.
- Only **published** jobs without a password are ever returned. `query-jobs` and `list-filters` otherwise
  apply the same visibility rule as the `/jobs/` archive and the `[jpkcom_acf_jobs_list]` shortcode.
  `get-job` also answers for a published job that no listing shows, for example an expired one, and says so
  with `listed: false` and the reason.
- Detailed fields — salary, postal address, application details, the full job description — are returned
  **only for jobs whose detail page a visitor could actually open**. A job that redirects to an external
  application URL and an expired job have no public detail page, so those fields are withheld and the
  reason is stated in the response. If an expired job also has an external URL, the reason is `expired` and
  the URL is not named.
- A mail address or phone number entered as the URL of the job does not redirect (since 1.6.0). `get-job` returns
  it as `detail.application.contact`.
- An unpublished or protected company or location in a filter of `query-jobs` is reported as unknown, like an ID
  that does not exist.
- A **password-protected** job is a different case and is not covered by the point above: it is not
  trimmed, it is not returned at all, not even to editors or after the password has been entered.
  `query-jobs` omits it from the results, `list-filters` does not count it when building the filter
  vocabulary, and `get-job` answers for it with the same message and the same 404 it gives an ID that
  names nothing — deliberately identical, so that the abilities cannot be used to work out which post IDs
  the site holds.
- A **password-protected company or location** is left out too, from the filter list and from the
  `companies` and `locations` of every job that uses it, without a note in the response.
- In both cases the website shows more: the `/jobs/` archive, the `[jpkcom_acf_jobs_list]` shortcode and
  the job page still print the title, in WordPress' usual protected form.
- Note that WordPress lists the abilities themselves — their names, descriptions and parameter
  definitions — to any logged-in user. That is core behaviour, not a setting of this plugin.

To switch the feature off entirely, add this to `wp-config.php`:

```php
define( 'JPKCOM_ACFJOBS_ABILITIES', false );
```

To keep the abilities but restrict who may run them, raise the required capability:

```php
add_filter( 'jpkcom_acf_jobs_ability_capability', static function ( $capability ) {
    return 'edit_posts';
} );
```

## FAQ

### Why do I need Advanced Custom Fields Pro?

This plugin relies on ACF Pro's powerful field group system to provide flexible job data management. ACF Pro offers advanced field types (repeaters, flexible content, groups) that are essential for complex job listings with salary information, multiple locations, and rich content layouts.

### How do I create my first job posting?

1. After activation, go to **Jobs → Add New** in your WordPress admin
2. Enter the job title and description
3. Fill in the ACF fields: job type, location, company, salary, etc.
4. Add job attributes (benefits, requirements) using the taxonomy on the right
5. Set an expiry date if the position is time-limited. After that day the page redirects to the job archive, and the
   job is left out of the lists, the XML sitemap, the search of your website and the links to the previous and next job
6. Publish the job

The URL field of a job sends visitors to another website or page instead of the job page. With a mail address
(`mailto:jobs@example.com`) or phone number (`tel:+4971112345`) the job page stays and shows it as a button.

The job will automatically appear in your job archive and be indexed by search engines with Schema.org markup.

### How do I display jobs on my website?

**Option 1: Use the shortcode**
```
[jpkcom_acf_jobs_list limit="10" sort="DSC"]
```

**Option 2: Navigate to the archive**
Visit `/jobs/` on your site to see all published jobs.

**Option 3: Create a custom template**
Use `WP_Query` with `post_type => 'job'` to build custom job displays.

### How does the Schema.org integration work?

The plugin automatically generates JobPosting structured data (JSON-LD) for each job post. This markup is recognized by Google for Jobs and other search engines, improving visibility and displaying rich snippets in search results. No configuration needed - it works out of the box!

There is no structured data for a job that is marked as already filled, and for a password-protected job until the password has been entered.

- **Description:** the short description and all texts of the content rows. Shortcodes and what they enclose are left out.
- **Home office:** Google only accepts a remote job that names the country people may work from. The plugin takes it from the location of the job. Without a location that has a country, the job is not marked as remote.
- **Application:** the address of the application button, if the button is switched on.

`directApply` is not set, because the plugin cannot know whether applicants can finish their application on that page. You can add it, or anything else, yourself:

```php
add_filter( 'jpkcom_acf_jobs_schema_job_posting', static function ( $schema, $post_id ) {
    $schema['directApply'] = true;
    return $schema;
}, 10, 2 );
```

### Which jobs are in the XML sitemap?

All published jobs that have not expired, in the sitemaps of WordPress, Rank Math and Yoast SEO. Rank Math stores its finished sitemap; the plugin has the part with the jobs renewed once a day. A job that redirects to an external URL is still listed. In another sitemap plugin you have to exclude expired jobs yourself.

### How do I protect a job with a password?

Set the visibility of the job to "Password protected" in the WordPress editor. Visitors then see the title, the date and the password form. If its company or location should be protected as well, give them **the same password as the job**; with different passwords visitors can never unlock both together. Details: [Password-protected jobs, companies and locations](#password-protected-jobs-companies-and-locations-since-1510).

### Is this plugin compatible with WPML?

Yes! The plugin includes full WPML support via `wpml-config.xml`. Jobs, locations, companies, and taxonomies can all be translated. Fields are configured with appropriate translation strategies (translate, copy, or copy-once) for optimal multilingual workflow.

### How do I customize the job templates?

You have three options:

**Option 1: Child Theme Override** (Recommended)
Copy templates from `plugins/jpkcom-acf-jobs/templates/` to `your-child-theme/jpkcom-acf-jobs/` and customize them.

**Option 2: Parent Theme Override**
Copy templates to `your-theme/jpkcom-acf-jobs/` (works if no child theme is active).

**Option 3: MU-Plugin Override**
Copy templates to `mu-plugins/jpkcom-acf-jobs-overrides/templates/` for site-wide customization.

**Your own copies of the templates**

A copy keeps the state of the day you made it, including errors that have been fixed in the plugin since. After an
update compare your copies with the plugin's files, above all after a security fix in the changelog.

**Password-protected jobs in your own templates**

- `get_field()`, `the_field()`, `get_sub_field()`, `get_fields()` and the featured image are empty for a locked
  job. You do not have to change anything for them.
- **Not** covered: `get_field( $name, $id, false )`, `get_sub_field( $name, false )`, `get_row()`,
  `get_post_meta()` and `get_the_terms()`; `have_rows()` still runs once per row. Check
  `post_password_required()` yourself before you use them.
- Also not covered: values stored without ACF's field reference (the hidden `_fieldname` entry), for example by an
  import that writes only plain post meta. ACF returns them unformatted. Save such a job, company or location once
  in the editor, or check `post_password_required()`.
- `jpkcom_acf_jobs_get_template_part()` prints the password form in place of the first `partials/job/…`
  template other than `job_closed`. A `single-job.php` without these partials gets the form in the footer, so the
  theme has to call `wp_footer()`; to place it yourself, use `echo get_the_password_form();`.

### How to overwrite functional libraries?

```php
/**
 * Add new path for overwrites of functional libraries
 */
add_filter( 'jpkcom_acfjobs_file_paths', function( $paths, $filename ) {
    array_unshift( $paths, WP_CONTENT_DIR . '/custom-overrides/' . $filename );
    return $paths;
}, 10, 2 );
```

### How to overwrite template paths programmatically?

```php
/**
 * Add a new path, for example from the child theme or custom directory
 */
add_filter( 'jpkcom_acf_jobs_template_paths', function( $paths, $template_name ) {
    array_unshift( $paths, WP_CONTENT_DIR . '/custom-templates/jpkcom-acf-jobs/' . $template_name );
    return $paths;
}, 10, 2 );
```

```php
/**
 * Last chance to dynamically overwrite template path
 */
add_filter( 'jpkcom_acf_jobs_final_template', function( $template ) {
    if ( is_singular( 'job' ) ) {
        return WP_CONTENT_DIR . '/special/single-job-custom.php';
    }
    return $template;
});
```

### How do plugin updates work?

The plugin uses a secure GitHub-based update system. When a new version is released:

1. WordPress checks `https://jpkcom.github.io/jpkcom-acf-jobs/plugin_jpkcom-acf-jobs.json` for updates
2. Update notifications appear in your WordPress admin (Plugins page and Updates page)
3. When you click "Update Now", WordPress downloads the plugin ZIP from GitHub
4. The download is verified using SHA256 checksum for security
5. If the checksum matches, the update proceeds automatically

You can also download releases manually from the [GitHub repository](https://github.com/JPKCom/jpkcom-acf-jobs/releases).

### Can I filter jobs by location or company?

Yes! Use the shortcode attributes:

```
[jpkcom_acf_jobs_list location="1,3,7" company="6,8" type="FULL_TIME"]
```

Location and company values are post IDs. You can find them in the admin when editing locations or companies (look at the URL: `post=123`).

### What are job attributes?

Job attributes are custom taxonomy terms (like tags) that you can assign to jobs. Use them for:
- Benefits: "Health Insurance", "Remote Work", "Flexible Hours"
- Requirements: "Driver's License", "Security Clearance"
- Perks: "Company Car", "Free Lunch", "Gym Membership"

Display them with the shortcode:
```
[jpkcom_acf_jobs_attributes]
```

### How do I disable the job archive page?

If you want to prevent visitors from accessing the job archive page (`/jobs/`), you can disable it:

1. Go to **Jobs → Options** in your WordPress admin
2. Check the box **"Disable Job Archive"**
3. Optionally, specify a custom redirect URL: a path that starts with a slash (e.g., `/careers/`) or a full address (`https://…`)
4. Click **Save Changes**

When enabled:
- Visitors accessing `/jobs/` will be redirected to your specified URL (or homepage if empty)
- Individual job pages (`/job/job-title/`) remain fully accessible
- The redirect uses HTTP 307 (Temporary Redirect) status

This is useful when you want to use shortcodes to display jobs on custom pages instead of the default archive.

## Installation

### Prerequisites

Before installing this plugin, ensure you have:
- WordPress 7.0 or higher
- PHP 8.3 or higher
- [Advanced Custom Fields Pro](https://www.advancedcustomfields.com/) 6.8.11 or higher (6.8.13.1 or higher on WordPress 7.2+) installed and activated
- [ACF Quick Edit Fields](https://wordpress.org/plugins/acf-quickedit-fields/) installed and activated

### Method 1: Upload via WordPress Admin (Recommended)

1. Download the latest release ZIP file from the [GitHub Releases page](https://github.com/JPKCom/jpkcom-acf-jobs/releases)
2. In your WordPress admin panel, navigate to **Plugins → Add New**
3. Click the **Upload Plugin** button at the top of the page
4. Click **Choose File** and select the downloaded `jpkcom-acf-jobs.zip` file
5. Click **Install Now** and wait for the upload to complete
6. Click **Activate Plugin** to enable the plugin immediately

### Method 2: Manual Installation via FTP/SFTP

1. Download the latest release ZIP file from the [GitHub Releases page](https://github.com/JPKCom/jpkcom-acf-jobs/releases)
2. Extract the ZIP file on your local computer
3. Using an FTP/SFTP client, upload the extracted `jpkcom-acf-jobs` folder to `/wp-content/plugins/`
4. In your WordPress admin panel, navigate to **Plugins**
5. Find "JPKCom ACF Jobs" in the list and click **Activate**

### Method 3: GitHub Clone (For Developers)

```bash
cd /path/to/wordpress/wp-content/plugins/
git clone https://github.com/JPKCom/jpkcom-acf-jobs.git
```

Then activate the plugin in the WordPress admin panel.

### Post-Installation Steps

1. **Verify Dependencies**: Go to **Plugins** and ensure ACF Pro and ACF Quick Edit Fields are active
2. **Check Custom Post Types**: You should now see **Jobs**, **Locations**, and **Companies** in your admin menu
3. **Review Settings**: Visit **Jobs → Options** to configure archive settings and other options
4. **Create Test Content**:
   - Create a location: **Locations → Add New**
   - Create a company: **Companies → Add New**
   - Create a job: **Jobs → Add New** (assign the location and company)
5. **View Frontend**: Visit `/jobs/` on your site to see the job archive
6. **Add to Navigation** (Optional): Add the job archive to your site menu via **Appearance → Menus**

### Automatic Updates

Once installed, the plugin will automatically check for updates from GitHub. Update notifications will appear in:
- **Dashboard → Updates**
- **Plugins** page (update notice below plugin name)

Simply click **Update Now** to install the latest version securely with SHA256 checksum verification.

### Multisite Installation

This plugin is **network-compatible**. To install on a multisite network:

1. Follow Method 1 or 2 above
2. Go to **Network Admin → Plugins**
3. Click **Network Activate**. The plugin is then active on all sites; it cannot be activated for single sites

Each site adds the addresses of the job pages by itself on its next visit (since 1.6.0). If something else on the site
removes them again, the plugin tries once a day.

### Troubleshooting Installation

**Issue: Plugin fails to activate**
- Ensure PHP 8.3+ and WordPress 7.0+ requirements are met
- Check that ACF Pro is installed and activated first

**Issue: No Jobs menu in admin**
- Verify the plugin is activated (not just installed)
- Check for PHP errors in **Tools → Site Health → Info → Server**

**Issue: Templates not displaying correctly**
- Ensure your theme supports Bootstrap 5 markup, or customize the templates
- Enable `WP_DEBUG` to load debug templates for troubleshooting


## Changelog

### 1.6.0 (unreleased)
* Changed: companies and locations that are not published no longer appear on the website. Until now a company or location that was a draft, private, pending or scheduled was still shown on every job linked to it, with logo, website and address, and in the structured data for search engines. **If a company or location is missing after the update, it is not published: open it and publish it.** The link is not lost, and nothing changes in the editor. If a job has no published company left, its structured data calls the employer "confidential", as for a job without a company
* Changed: the page of an entry in the embed format (`/embed/`, which other websites show as a preview) is WordPress' own small card again. Until now it contained the complete job page
* Changed: the `jpkcom_acf_jobs_final_template` filter now also runs for the single and archive pages of this plugin, as the README always described. Until now it was skipped exactly there. **If your site contains code for this filter that never had an effect, check it before you update**
* Fixed: with `WP_DEBUG` switched on, parts of the pages were missing: templates of your theme that load the plugin's partials stayed empty there, and the shortcodes used a reduced layout or showed nothing
* Fixed: on a multisite network the job pages of all sites but one answered 404 after the network activation, until somebody saved the permalinks on each site. Every site now repairs this itself, also sites that have been affected for a long time
* Fixed: with WPML, finishing a translation copied hidden data of other plugins from the original into the translation, for example its SEO title, and could damage it. Only the field keys of ACF are copied now. Data that was copied before stays as it is
* Fixed: `jpkcom_render_acf_fields()` stopped the page with an error for fields that return terms, posts or users. It now shows their names
* Security: currency and period of the salary are escaped on the job page. An author could store a script there with a manipulated request. Update ACF Pro too, see below. **If your theme has its own copy of `partials/job/job_base_salary_group.php` or `partials/job/job_application_shortcode.php`, the error is still in there: compare it with the new file**
* Security: HTML around the application shortcode is filtered like post content, so a script in this field no longer runs. The output of the shortcode itself, for example a form, is unchanged. **If somebody entered other HTML than the shortcode there, such as the `<script>` or `<form>` of an applicant system, it is no longer shown: use a shortcode or the application button instead.** An `<iframe>` stays
* Changed: a job that is marked as already filled has no structured data any more, as Google asks for. Its page stays online. Administrators read the reason in the debug panel below the job
* Changed: the structured data contains the full job description instead of the short description only
* Changed: the structured data no longer contains `directApply`, and the address of the application button only if the button is switched on. Until now the address of a hidden button was public. How to add `directApply` yourself: see the FAQ
* Changed: a home office job is only marked as remote in the structured data if its location has a country. Google rejects the mark without one. **Give your home office jobs a location with a country**
* Changed: an expired job with an external URL redirects to the job archive, like every expired job. Until now visitors were still sent to the external application page
* Changed: expired jobs are no longer in the XML sitemap (WordPress, Rank Math, Yoast SEO) or in the search of your website, and are skipped by the links to the previous and next job
* Changed: the job list shortcode shows "No jobs found." when no job matches. Until now it showed nothing
* Fixed: a mail address or phone number as the URL of a job led visitors to an error page. The job page is now shown, with the address as a button. If your theme has its own copy of `partials/job/job_application_button.php`, take over the new part of the file, or the button is missing. A URL without a scheme (`//example.com/`) leads to that website instead of an error page, and a URL saved by an author no longer has `&amp;` in it
* Fixed: titles, companies, places and terms had HTML codes such as `&#038;` in the structured data and in the answers of the abilities
* Fixed: a company logo without alternative text gets the name of the company, and the star of a featured job has a text for screen readers
* Fixed: with ACF Pro switched off the job pages stopped with an error. The theme now shows them without the fields
* Fixed: the option for the redirect of the job archive accepts a path such as `/careers/`, as described here
* Fixed: the ability `query-jobs` confirmed the ID of an unpublished or protected company or location and which jobs use it. It is now reported as unknown
* Added: `get-job` returns the mail address or phone number of a job as `contact`, and its description names the reason `unreadable`
* Removed: the templates `archive-job_company.php` and `archive-job_location.php`. They were never used, because companies and locations have no archive
* Removed: the function `acf_get_field_label()`, whose name belongs to ACF. The plugin never used it; use `jpkcom_get_acf_field_label()`
* Added: a notice on the Plugins and Updates screens when ACF Pro is older than 6.8.11, or older than 6.8.13.1 on WordPress 7.2. Older versions let authors link entries they are not allowed to edit, and on WordPress 7.2 they permanently damage links in text fields when an entry is saved. The plugin itself keeps working
* Docs: ACF Pro 6.8.11 and WordPress 7.0 are named as the minimum; the example for template parts with `get_template_part()` is gone, because that function never found the plugin's own files. The address of a job page is `/job/job-title/`, not `/jobs/job-title/`, and on a multisite network the plugin can only be activated for all sites
* Fixed: every JPKCom plugin looked up the address of the update server on every page view. That normally takes milliseconds, but while the name service (DNS) of the server did not answer, each plugin delayed every page by up to ten seconds. The lookup now only happens when updates are actually requested (updater 1.5.2)
* Fixed: after a failed request to the update server, "View details" and a clicked update of a JPKCom plugin were refused for up to an hour with a message about a failed security verification, and `wp plugin update <plugin>` answered "already updated". All three now ask the server again, and say that the update information is not available if that is the reason; `wp plugin update <plugin>` then ends with an error (exit code 1) instead of success. The checksum check of every package is unchanged
* Added: "Check again" on the Updates screen now also asks for new versions of the JPKCom plugins. Until now a new release could take up to 30 hours to appear there

### 1.5.12
* Security: the featured image of a password-protected job, company or location is now hidden until the password is entered, like its fields. Until now only the plugin's own templates left it out. Themes with their own copies of the templates from before 1.5.10 still showed it, and the entry's own answer in WordPress' REST API and the preview for embeds still named it. The image file itself is not protected: its address opens it without a password, and the media list of WordPress' REST API still shows it, as for every uploaded file
* Fixed: the salary in the structured data for search engines is now a plain number (`52000` or `17.5`). It was written in German notation (`52.000,00`), which schema.org does not allow
* Fixed: the structured data of an open job with a password-protected company or location called the company "Protected: …" and contained an address with empty values. Now the company has its plain name, and a location without a readable address is left out. Empty parts of an address are no longer written for any job
* Changed: over XML-RPC, users who can edit a password-protected job, company or location now read its fields and its image without the password, as in the WordPress admin area and over REST
* Docs: how password protection works for jobs, companies and locations, why they need the same password, and what to check in your own templates; corrected the description of the Abilities API and the template part examples

### 1.5.11
* Security: hardening for the password protection of 1.5.10. Custom code that reads a field of a revision of a protected job, company or location now gets nothing without the password either, as for the post itself. No page of this plugin is known to have shown such fields

### 1.5.10
* Security: the password of a password-protected job now protects its fields. Until now WordPress asked for no password on the job page: description, salary, company, address, application details and the structured data for search engines were shown to everybody, the job list and the archive showed type, company and location, and a job with an external address sent visitors there. Without the password a visitor now sees the title and the password form, and in lists the title only. This also works in themes that have their own copies of the templates. Protected companies and locations hide their details in the same way. If your site has password-protected jobs, please update
* Changed: on the website editors and administrators need the password of a protected job too, as for every other WordPress post. Nothing changes in the WordPress admin area

### 1.5.9
* Fixed: after activating the plugin the job pages (single jobs, the archive, locations and companies) answered 404 until the permalinks were saved by hand: nothing rebuilt the rewrite rules once the post types were registered (measured on WordPress 7.2-RC6 with WP-CLI 2.12 and 3.0.1; not new in 7.2). The activation now has them rebuilt once on the next request, when every post type and taxonomy is registered, and the deactivation removes the plugin's post types and taxonomies before rebuilding, so their rules no longer stay behind. Requests that arrive in parallel right after the activation get the new rules too: they each rebuild them until the first request has written them, and a WordPress quirk that left such a request on the old rules (its option cache is not refreshed when another request has just written the same rules) is handled. Measured: 31 of 40 parallel first requests answered 404 without this, 0 of 40 with it
* Added: on WordPress 7.2 the abilities declare the capability they need (`read`, or what the `jpkcom_acf_jobs_ability_capability` filter returns) as `required_capabilities`. WordPress checks it before the permission check of each ability, which stays as it is, and the abilities list over REST with `has_required_capabilities=true` shows each user only the abilities they may run. Nothing changes on WordPress 7.0 and 7.1
* Fixed: a JPKCom plugin installed as a Git worktree or submodule, where `.git` is a file rather than a folder, is now recognised as a version-control checkout and is no longer offered the release package, which would have replaced the working tree. WordPress 7.2's own automatic updater checks the same way (updater 1.5.1)
* Changed: `Tested up to` raised to WordPress 7.2 (tested against 7.2-RC6), and tested with WP-CLI 3.0.1

### 1.5.8
* Added: updates for inactive JPKCom plugins. WordPress never runs the code of a deactivated plugin, so its own updater never ran and it was never offered an update. Every JPKCom plugin now ships updater 1.5.0; one copy answers for all installed JPKCom plugins, active or not, with the update row, the icon and "View details". The SHA-256 check applies to an inactive plugin exactly as to an active one. On multisite, at least one JPKCom plugin must be network-active or active on the main site
* Security: the stored list of plugin updates no longer contains JPKCom download URLs; they are added back only while a JPKCom updater is loaded, so a request without one cannot install an unverified package. The checksum check now also verifies a package another plugin supplied instead of accepting it, and recognises every GitHub address of a release file
* Changed: plugins installed as a Git (or other version-control) checkout or in a renamed folder are told about a new release but never updated automatically, because an update would delete the checkout or the renamed folder. Update information is fetched only for users who can update plugins, in WordPress's update cron and in WP-CLI, never for anonymous visitors

### 1.5.7
* Added: a plugin icon. The update manifest now points WordPress to the JPKCom logo, so the Updates screen (Dashboard → Updates) shows it next to this plugin instead of the generic pattern wordpress.org generates from the slug

### 1.5.6
* Security: the plugin header now carries `Update URI: https://github.com/JPKCom/jpkcom-acf-jobs`. Without it, WordPress also asks wordpress.org for updates under this plugin's slug, so a same-named plugin published there with a higher version would be offered as an update of this one. With the header, wordpress.org answers nothing for this plugin and updates come only from this repository
* Changed: the updater keeps its manifest cache, its failure marker and its fetch lock in site transients. On multisite the network now fetches the manifest once instead of once per site; on a single site nothing changes. The old per-site entries expire on their own within a day
* Changed: the release workflow downloads phpDocumentor from a fixed GitHub release and verifies its SHA-256 before running it, instead of executing whatever phpdoc.org serves that day. No effect on the shipped plugin
* CI: `shivammathur/setup-php` pinned to 2.40.0

### 1.5.5

* Fixed: the 1.4.0 release note and the Abilities API section both listed a password-protected job alongside a redirecting one and an expired one, as a job whose detailed fields are withheld. That understated what actually happens. A redirecting or expired job **is** returned, as a summary, with the reason stated. A password-protected job is not returned at all: `query-jobs` omits it, `list-filters` does not count it, and `get-job` answers with the same message and the same 404 it gives an id that names nothing — deliberately identical, so the abilities cannot be used to work out which post IDs the site holds. Both places have been corrected, and the documentation now also records that the `/jobs/` archive and the `[jpkcom_acf_jobs_list]` shortcode *do* list such a job, which makes this the one point where the abilities are narrower than the site's own listing. No code is affected — the behaviour was always this; only its description was wrong

### 1.5.4
* Added: the updater's four security messages are now translated in all seven languages — German, Spanish, French, Hungarian, Italian and Polish. These are the messages a site owner sees when an update is refused because its checksum does not match or cannot be checked at all, so they are exactly the ones that should not appear in a foreign language
* Changed: the five translations without a `.po` — Spanish, French, Hungarian, Italian, Polish — were extended directly in their PHP translation file, the format WordPress loads first and the one they were written in. Their existing entries are untouched, verified entry by entry
* Hardened: the build check added in 1.5.2 reported entries carrying a context as missing from the compiled catalogue although they were present. It now reads the context the way WordPress stores it

### 1.5.3
* Fixed: the note published with 1.5.1 about the Spanish, French, Hungarian, Italian and Polish translations was wrong. It said they existed "only in their compiled form", could not be updated and were frozen. None of that is true. Those five are authored directly as PHP translation files — the format WordPress has loaded first since 6.5, and a supported way to ship a translation, not a by-product of something else. They are maintainable in exactly the way they were written. What is true is narrower: they cover the texts of the earlier releases and have not caught up with the newer ones, which is an ordinary backlog. The note has been corrected and the same wrong assumption removed from the developer documentation
* Changed: the build check introduced in 1.5.2 no longer treats a PHP translation file containing more than its `.po` as a failure. That is a legitimate state here — for five of the seven locales the PHP file is the only source. It is now reported as a note, with the warning that regenerating from the `.po` would delete the difference, which is the mistake 1.5.1 actually made. A translation present in the `.po` and missing from the PHP file still fails the build, because it means the translation is not being served

### 1.5.2
* Fixed: version 1.5.1 removed 27 German translations. They existed only in the compiled translation file and not in the source file it is generated from, so regenerating the source overwrote them — and because WordPress reads the compiled file first, those were the translations actually being shown. Affected were parts of the settings screens and the employment type labels, among others. All 27 are restored and are now in the source file as well, so they can be maintained for the first time. Nothing else changed: no existing translation was altered
* Hardened: the build now also compares the compiled translation file against its source, in both directions. A translation in the source but not in the compiled file means the build step was skipped; one in the compiled file but not in the source means the source is not the source, and the next regeneration destroys work — which is precisely what happened in 1.5.1. Neither can pass unnoticed again

### 1.5.1
* Fixed: the translation catalogue was last generated in October 2025 and had fallen far behind. It listed 64 texts while the abilities file alone contains 129, so every message the abilities return appeared in English on a translated site, and nothing indicated that. The catalogue now covers the whole plugin: 64 entries became 210. The existing German translations are unchanged and one obsolete entry was dropped; the newly listed texts are not translated yet and still appear in English
* Fixed: an explanatory comment had been placed between the note for translators and the text it describes, which silently detached the two — the note would never have reached a translator. Found by the first run of the regeneration step this release adds
* Hardened: the build now fails when the catalogue falls behind the code. Regenerating it was neither automated nor on the release checklist, which is how ten months went by without anyone noticing. It is now both
* Note: the Spanish, French, Hungarian, Italian and Polish translations are maintained directly as PHP translation files, the format WordPress loads first, and have no `.po` alongside them. They currently cover the texts of the previous releases and are behind the rest. **The wording originally published here — that they could not be updated and were frozen — was wrong; see 1.5.3**

### 1.5.0
* Fixed: `jpkcom-acf-jobs/get-job` accepted input it does not understand. Sending a parameter the ability never declared — a mistyped name, or a filter that only exists on `query-jobs` — was answered with a normal, successful response in which that parameter had simply been ignored. The other two abilities refused the same input with a clear error naming what they accept, so a caller that had learned the rule from them had every reason to trust the one ability that did not follow it. `get-job` now refuses it the same way. **This can change what an existing caller sees:** a request that sent extra parameters and got an answer will now get an error instead, naming the parameter it rejected and the ones it accepts
* Changed: the message all three abilities return for an unrecognised parameter is now worded for all of them. It previously explained the danger only in terms of filtering, which does not describe `get-job`, where the answer is determined by the job ID alone
* Changed: WordPress 7.0 is now the minimum. Up to 6.9 an unexpected error inside an ability callback ended the whole request with a blank page instead of a readable message, and the plugin carried its own guards against that. From 7.0 WordPress catches it itself. The guards stay in place, but the plugin is no longer tested against 6.9 and no longer claims to run there
* Hardened: two build checks were added, because the defect above was invisible to a green test suite — every check written for the parameter guard happened to target an ability that had it. One check now asserts that every ability calls the guard at all; the other compares the parameters each ability guards against the parameters it publishes in its schema, so the two cannot drift apart unnoticed
* Changed: the "no input given" default of `list-filters` and `query-jobs` is now written directly as an empty object instead of being produced by a helper. What clients receive is unchanged

### 1.4.0
* Added: three read-only WordPress Abilities — `jpkcom-acf-jobs/list-filters`, `jpkcom-acf-jobs/query-jobs` and `jpkcom-acf-jobs/get-job` — so AI assistants, MCP clients and REST automation can read your job listings as structured data instead of scraping the page. They are on by default for logged-in users with the `read` capability and can be switched off with `define( 'JPKCOM_ACFJOBS_ABILITIES', false )`; see the Abilities API section above
* Added: `jpkcom_acf_jobs_ability_meta`, `jpkcom_acf_jobs_ability_capability` and `jpkcom_acf_jobs_ability_query_args` filters, so a site can change which abilities are exposed, who may run them, and what their query contains
* Added: the abilities return only jobs your site's own listing shows, and withhold salary, address and application details for jobs that have no public detail page — one that redirects to an external application URL, or one that has expired. **This entry as originally published also named password-protected jobs here. That was wrong: such a job is not trimmed, it is not returned at all, by any of the three abilities; see 1.5.5**
* Added: `includes/jobs-data.php`, which now holds the job visibility rule that previously existed as three separate copies — in the `[jpkcom_acf_jobs_list]` shortcode, in the job archive query, and about to become a fourth. The shortcode and the archive return exactly what they returned before; this was verified by comparing the generated SQL, the returned post IDs and the rendered HTML before and after the change
* Hardened: a single job whose stored data is corrupt — the usual causes are an import, a migration or a translation copy — no longer takes the whole listing down. It used to make the query answer with a blank server error for every caller, on whichever page that job fell, until someone repaired the data. The job is now left out of the list, the rest of the page answers normally, and the response says how many were left out
* Hardened: asking for one job whose *detail* data is unreadable now returns that job's summary with a stated reason instead of claiming the job does not exist — which it did while the listing was showing that same job
* Fixed: the visibility figures beside the filter list were wrong on any site whose jobs have no expiry date, which is the ordinary case once the date field has been saved and cleared. Every such job was counted as expired while the same response listed it, so the numbers could add up to more jobs than the site has. They are now derived from the listing rule itself and add up exactly
* Changed: the job query no longer returns a site-wide visibility block beside a filtered result. The figures never changed with the filters, so reading them next to a filtered total suggested jobs that do not exist. They remain on the filter-list ability, where they describe the site
* Fixed: `include_closed` — the only switch that changes which jobs come back — could not be sent over the REST route at all, because that route accepts only GET and the parameter demanded a strict true/false. It now accepts the same spellings every other WordPress REST endpoint does
* Fixed: the filter-list ability published an input description that is not valid JSON Schema, which made strict AI clients reject the tool — and with it the other two, since a client that refuses one entry can refuse the whole list. A later attempt at that fix briefly made any request with an unrecognised parameter answer with a server error, without credentials; both are closed
* Fixed: a parameter the abilities do not accept — a typo, or a filter sent at the wrong nesting level — used to be ignored silently, so the answer was every job on the site presented as a filtered result. All three abilities now refuse it and name what they accept
* Fixed: the search description promised to cover job content. It searches titles only, because this plugin stores job text in ACF fields; a search that found nothing was being read as proof that no such job exists. The description now says what it does not reach and points at the filters that do
* Hardened: if another plugin alters the job query after this one has built it, the abilities now detect that the query which ran is not the query they built and refuse to answer, rather than returning an unfiltered list labelled as a filtered one. What they cannot detect — a plugin that changes only paging, ordering or the search term — is documented rather than implied
* Added: `tools/seed-jobs.php` and `tools/unseed-jobs.php` for creating and removing the edge-case job fixtures a test installation needs
* Fixed: the source-level guards in `tests/test-conventions.php` matched only one spelling of the date rule, so `gmdate( 'Y-m-d' )` and `date( 'Y-m-d', $timestamp )` both slipped past although each carries the timezone bug the rule exists to prevent. They also scanned `includes/` alone, and the taxonomy guard could not see the `'taxonomy' => '…'` array form. All three gaps are closed
* Note for developers: reading an ACF wysiwyg field with the default two-argument `get_field()` runs WordPress's shortcode and oEmbed pipeline, which for a job description containing a bare URL performs an outbound HTTP request and creates a database row. Every long-form field in this plugin is now read unformatted, and a test fails the build if that changes. `CLAUDE.md` documents this and eleven further traps in detail

### 1.3.11
* Fixed: the debug schema template printed an untranslated German sentence after the translated parse-error message; it now prints the translated message alone, escaped with `esc_html__()`
* Changed: the update manifest generator now defaults a missing `Network:` header to false instead of true, matching WordPress' own default. No change for this plugin, which declares `Network: true` explicitly
* CI: the lint and guard workflow now also runs on pushes to `main`. It only covered pull requests, so a direct push with bypass rights skipped every check
* Changed: comments, workflow step names and CI output across the repository are now English throughout, and the developer notes in `CLAUDE.md` were translated and trimmed. No effect on the shipped plugin

### 1.3.10
* Changed: `Tested up to` raised to WordPress 7.1
* Changed: the bundled updater's runtime floor now matches the plugin's own minimum. It bailed out below WordPress 6.8 while the plugin header has required 6.9 for several releases, so the check could never fire on a supported installation
* Docs: the remaining "WordPress 6.8" requirement statements now say 6.9, matching the plugin header
* CI: the release manifest's fallback values for `requires` and `tested` now say 6.9 and 7.1. They only apply when the README metadata cannot be read, but a stale fallback would have published a minimum the plugin no longer supports

### 1.3.9
* Changed: the plugin banners (`assets/banner-1544x500.avif`, `assets/banner-772x250.avif`) are now a plain `#3c4955` surface with no lettering

### 1.3.8
* Fixed: the attributes partial looked terms up under `job_attribute`, the field name, instead of `job-attribute`, the registered taxonomy. `get_term_by()` returned false for every string value and the attribute was dropped from the output with no error anywhere. Not reached with the shipped `return_format => 'id'`, but immediate the moment anything hands that partial strings
* Fixed: `tools/check-term-sync.php` could not run at all — a `declare(strict_types=1)` halfway down the file made the documented `wp eval-file` invocation a fatal error
* Fixed: the same script reported every translated post as drifted, because it compared raw meta against `wp_get_object_terms()`, which WPML rewrites to the current language
* Added: `tests/test-conventions.php` compares every literal taxonomy argument against the slugs actually passed to `register_taxonomy()`
* Docs: corrected the section on `tax_query`. None of the three fields the list shortcode filters is taxonomy-backed, so the switch made in `jpkcom-acf-references` does not apply here

### 1.3.7
* **Fixed:** job expiry was compared against the UTC date. WordPress sets the PHP timezone to UTC, so `date( 'Y-m-d' )` returns the UTC day and expired listings stayed visible for the length of the site's UTC offset after local midnight (1–2 hours for Europe/Berlin). `shortcodes.php`, `archive.php` and `redirects.php` now use `current_time( 'Y-m-d' )`. The `date()` call in `schema.php` is deliberately unchanged — it round-trips a stored date string and never refers to "now"
* **Fixed:** the single-job redirect checked `current_user_can( 'administrator' )`, passing a role name where a capability belongs. That works only because the role is a key in the capability array, bypassing `map_meta_cap` and missing differently named roles with the same rights. Now checks `manage_options`
* **Added:** `tools/check-term-sync.php` — a read-only checker reporting whether the serialised `job_attribute` meta values and the real `job-attribute` term assignments agree. Groundwork for moving the shortcode filters from unindexed `meta_query` + `LIKE` to indexed `tax_query`
* **Added:** `tests/test-conventions.php` — regression guards for both fixes above, precise enough to leave the legitimate `schema.php` date call alone. Run in CI on every pull request
* **Docs:** `CLAUDE.md` gained the Security & Correctness section it was missing — the only JPKCom plugin without one

### 1.3.6
* Security: update packages are now verified *before* installation — the verified file is handed to WordPress instead of being downloaded a second time, so the bytes that were checked are the bytes that get installed
* Security: a missing or unfetchable SHA-256 checksum now aborts the update instead of installing unverified code (previously it silently skipped verification)
* Security: pinned every GitHub Action to a full commit SHA and added Dependabot with a 7-day cooldown, so a moved tag can no longer change the release build
* Security: tightened which download the updater claims, so sibling plugins cannot match each other's package
* Fixed: `sprintf()` calls in the updater bound named arguments to a variadic parameter, which raises `ArgumentCountError` on PHP 8.3
* Fixed: the "View Details" modal could fail with a `TypeError` when the manifest omitted `requires_plugins`
* Performance: a failed manifest fetch is now cached for an hour instead of being retried on every admin request
* Added: CI workflow on every pull request (PHP lint, named-argument check, YAML validation, action-pinning guard)

### 1.3.5
* Fixed broken `<main>` element in the single job template: it was closed immediately after opening, leaving the entire job content outside of it and producing an unmatched closing tag at the end of the template
* Fixed a leftover duplicate logo call in the job company partial that passed the ACF field array where an attachment ID is expected, which could render an unrelated image before every company logo

### 1.3.4
* Raised the minimum WordPress version to 6.9 and "Tested up to" to WordPress 7.0
* Switched license metadata to the SPDX identifier `GPL-2.0-or-later` with the HTTPS license URI

### 1.3.3
* Security: prevent JSON-LD script-tag breakout (stored XSS) in JobPosting schema output (`JSON_HEX_TAG | JSON_HEX_AMP`, plus output-point hardening in `single-job.php`)
* Security: updater prefers exact match against manifest `download_url` over the slug heuristic, so a tampered manifest can no longer bypass the checksum gate
* Security: updater checksum comparison is now timing-safe (`hash_equals()`) with an `is_string()` guard against `hash_file()` failures
* Security: manifest fetch uses `wp_safe_remote_get()` (SSRF defense-in-depth)
* Fixed PHP warning + missing contributor names in the plugin detail popup (`display_name` now provided)
* Fixed PHP warning/deprecation on `wp plugin list` by completing the `no_update` transient entry (`new_version`, `package`, `tested`, `requires_php`)

### 1.3.2
* Fixed missing output escaping across all templates and debug templates (`esc_html__()`, `esc_html()`, `esc_url()`, `esc_attr()`)
* Fixed pagination template: added `flex-wrap` with `row-gap-2` for responsive wrapping on small screens
* Fixed pagination template: empty `<li>` elements no longer rendered when no previous/next post exists
* Fixed pagination template: previous/next links now use proper `page-link` class for consistent Bootstrap styling
* Fixed pagination template: archive URL now escaped with `esc_url()`

### 1.3.1
* Fixed updater checksum verification failing on manual ZIP uploads (local file path instead of URL)
* Fixed release ZIP missing top-level directory, causing WordPress to not recognize the update

### 1.3.0
* Added archiv redirect options

### 1.2.5
* Added translation for "job_type"

### 1.2.4
* Added translations for ES, FR, HU, IT and PL

### 1.2.3
* Added check for "SitePress" class

### 1.2.2
* Fix for incorrect database content caused by WPML

### 1.2.1
* Fix for incorrect database content caused by WPML

### 1.2.0
* Security enhancement
* AI support

### 1.1.12
* Added WPML support

### 1.1.11
* Improvements to jpkcom_acfjobs_textdomain()

### 1.1.10
* Updater bugfix

### 1.1.9
* "display_name" for update-core.php

### 1.1.8
* "display_name" for plugin-install.php

### 1.1.7
* New namespace for updater

### 1.1.6
* Updater bugfix

### 1.1.5
* Plugin icon support

### 1.1.4
* Plugin details

### 1.1.3
* Updater bugfix

### 1.1.2
* Improvements for GitHub workflow

### 1.1.1
* Improvements for GitHub workflow

### 1.1.0
* Improvements for GitHub workflow

### 1.0.9
* Removed plugin dependency

### 1.0.8
* Improvements for GitHub workflow
* Improvements to plugin JSON
* Updater improvements

### 1.0.7
* Improvements for GitHub workflow
* Bugfix plugin JSON
* Updater improvements

### 1.0.6
* Bugfix for GitHub workflow

### 1.0.5
* Bugfix plugin JSON

### 1.0.4
* Bugfix for GitHub workflow

### 1.0.3
* Updater improvements

### 1.0.2
* Bugfix for GitHub workflow

### 1.0.1
* GitHub workflow

### 1.0.0
* Initial Release
