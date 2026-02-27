=== ERP Private Employee Photos ===
Contributors: isrealconsulting
Donate link: https://www.icllc.cc/
Tags: wp-erp, erp, hr, human resources, employee photos, private media, security, privacy
Requires at least: 5.0
Tested up to: 6.4
Stable tag: 1.3.1
Requires PHP: 7.4
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Secure employee photos in WP ERP with access restricted to Administrators and HR Managers only.

== Description ==

Protect sensitive employee photos with this privacy-focused plugin designed specifically for WP ERP. When employees are uploaded through the WP ERP HR module, photos are automatically stored in a protected directory and are only accessible to authorized users.

This plugin ensures compliance with privacy regulations by preventing public access to employee photographs while maintaining full functionality within the HR system.

= Features =

* Automatic Protection - Employee photos are automatically detected and stored securely
* Role-Based Access - Only Administrators and HR Managers can view employee photos
* Blocks Direct Access - Prevents direct URL access to employee photos at the server level
* Separate Storage - Employee photos stored in /wp-content/uploads/employee-photos/
* Media Library Filtering - Hides employee photos from non-HR users in the media library
* Seamless Integration - Works with WP ERP's existing employee photo display
* Image Previews - Full preview support in media library and employee records
* Nginx Compatible - Includes configuration recommendations for Nginx servers
* GDPR Ready - Helps meet privacy requirements for employee data

= How It Works =

1. When you upload an employee photo through the WP ERP employee modal, the plugin automatically detects it
2. The photo is stored in a protected subdirectory: /wp-content/uploads/employee-photos/
3. Direct access to this directory is blocked by server rules
4. Photos are served through WordPress with authentication checks
5. Only users with Administrator or HR Manager roles can view the photos
6. The media library shows previews only to authorized users

= Requirements =

* WordPress 5.0 or higher
* WP ERP (free version) installed and activated
* PHP 7.4 or higher
* Apache with mod_rewrite or Nginx

= Nginx Configuration =

If you are using Nginx, add these rules to your server configuration:

# Block direct access to employee photos
location ~* ^/wp-content/uploads/employee-photos/ {
    deny all;
    return 403;
}

# Allow WordPress to serve protected files
location /wp-content/uploads/employee-photos/ {
    try_files $uri @secure_photo_handler;
}

location @secure_photo_handler {
    rewrite ^/wp-content/uploads/employee-photos/(.*)$ /index.php?erp_photo=$1 last;
}

After adding these rules, reload Nginx: sudo systemctl reload nginx

== Installation ==

1. Upload the `erp-private-employee-photos` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. For Nginx servers, add the recommended rules to your vhost configuration
4. The plugin works automatically - no additional configuration is required

== Frequently Asked Questions ==

= Will this affect my existing employee photos? =

New employee photos will be automatically protected. Existing photos that were uploaded before plugin installation will remain in the standard uploads folder and will not be protected. Contact the developer for migration assistance if needed.

= Can other user roles access employee photos? =

By default, only Administrators and users with the `erp_hr_manager` or `erp_hr_assistant` roles can access employee photos. You can extend access using the `wperp_private_photos_access_granted` filter.

= Does this work with the free version of WP ERP? =

Yes. The plugin is designed to work with both free and pro versions of WP ERP.

= What happens if someone knows the direct URL to a photo? =

Direct access is blocked at the server level. Anyone trying to access a photo directly will receive a 403 Forbidden error. Authorized users view photos through a secure handler that verifies permissions.

= Why don't I see previews in the media library? =

If you are not an Administrator or HR Manager, employee photos are hidden from your media library. If you are an authorized user and still don't see previews, ensure your Nginx rules are correctly configured.

= Will this plugin slow down my site? =

No. The plugin is lightweight and only runs when employee photos are uploaded or viewed. It uses caching headers for optimal performance.

= How are files deleted during uninstall? =

By default, employee photos are preserved when you uninstall the plugin to prevent accidental data loss. To delete all photos during uninstall, add `define('WPERP_PRIVATE_PHOTOS_REMOVE_ALL', true);` to your wp-config.php file.

= Does this work with multisite? =

Yes, the plugin is compatible with WordPress Multisite installations. Each site in the network maintains its own protected employee photos directory.

== Filters ==

The plugin provides several filters for customization:

* `wperp_private_photos_access_granted` - Customize access permissions
* `wperp_private_photos_allowed_types` - Modify allowed file types (default: jpg, jpeg, png, gif)
* `wperp_private_photos_max_size` - Change maximum file size in bytes (default: 2MB)

== Changelog ==

= 1.3.1 =
* Fixed WordPress coding standards issues
* Added proper sanitization and unslashing for all superglobals
* Replaced readfile() with WP_Filesystem for better security
* Added missing license header
* Improved Nginx configuration documentation

= 1.3.0 =
* Fixed media library preview display
* Added proper attachment URL filters
* Improved ERP photo display integration
* Added image size for employee photos

= 1.2.0 =
* Fixed issue with modal photo uploads
* Properly detects ERP upload context
* Creates employee-photos directory automatically

= 1.0.0 =
* Initial release
* Basic protection functionality

== Upgrade Notice ==

= 1.3.1 =
Critical security and coding standards update. Recommended for all users.

= 1.3.0 =
Fixes media library preview issues. Recommended if you experience blank image previews.

== Copyright ==

ERP Private Employee Photos is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 2 of the License, or any later version.

ERP Private Employee Photos is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with this program. If not, see <https://www.gnu.org/licenses/>.