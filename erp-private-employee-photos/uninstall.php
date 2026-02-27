<?php
/**
 * Uninstall script for ERP Private Employee Photos
 * 
 * This file runs when the plugin is deleted through the WordPress admin.
 * It cleans up plugin data and optionally removes protected files.
 * 
 * @package WPERP_Private_Employee_Photos
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Class to handle plugin uninstallation
 */
class WPERP_Private_Photos_Uninstall {
    
    /**
     * Run uninstall procedures
     */
    public static function uninstall() {
        // Ask user confirmation via constant (set in wp-config.php for safety)
        $remove_all_data = defined('WPERP_PRIVATE_PHOTOS_REMOVE_ALL') && WPERP_PRIVATE_PHOTOS_REMOVE_ALL;
        
        // Clean up database
        self::remove_plugin_metadata();
        
        // Optionally remove files (disabled by default for safety)
        if ($remove_all_data) {
            self::remove_protected_files();
        } else {
            self::log_safe_uninstall();
        }
        
        // Clean up any scheduled events
        self::clear_scheduled_events();
    }
    
    /**
     * Remove all plugin metadata from database
     */
    private static function remove_plugin_metadata() {
        // Delete post meta using WordPress functions
        delete_post_meta_by_key('_erp_private_photo');
        delete_post_meta_by_key('_erp_secure_url');
        
        // Delete options using WordPress options API
        global $wpdb;
        $options = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                'wperp_private_photos_%'
            )
        );
        
        foreach ($options as $option) {
            delete_option($option);
        }
        
        // Clear cache
        wp_cache_flush();
    }
    
    /**
     * Remove protected employee photos (optional - OFF by default)
     * 
     * To enable, add this to wp-config.php:
     * define('WPERP_PRIVATE_PHOTOS_REMOVE_ALL', true);
     */
    private static function remove_protected_files() {
        $upload_dir = wp_upload_dir();
        $protected_dir = $upload_dir['basedir'] . '/employee-photos';
        
        if (file_exists($protected_dir)) {
            // Initialize WP_Filesystem
            require_once ABSPATH . 'wp-admin/includes/file.php';
            global $wp_filesystem;
            
            if (empty($wp_filesystem)) {
                WP_Filesystem();
            }
            
            if ($wp_filesystem) {
                // Use WP_Filesystem to delete the directory
                $wp_filesystem->delete($protected_dir, true);
            } else {
                // Fallback only if WP_Filesystem unavailable
                self::recursive_remove_directory_fallback($protected_dir);
            }
        }
        
        // Log the action only if WP_DEBUG is enabled
        self::log_debug('ERP Private Photos: Protected files removed during uninstall');
    }
    
    /**
     * Fallback method for recursive directory removal
     * Only used if WP_Filesystem is unavailable
     * 
     * @param string $directory Path to directory
     * @return bool Success/failure
     */
    private static function recursive_remove_directory_fallback($directory) {
        if (!file_exists($directory)) {
            return true;
        }
        
        // Ensure we're only deleting within uploads directory
        $upload_dir = wp_upload_dir();
        $real_directory = realpath($directory);
        $real_upload_dir = realpath($upload_dir['basedir']);
        
        if ($real_directory === false || strpos($real_directory, $real_upload_dir) !== 0) {
            self::log_debug('ERP Private Photos: Attempted to delete outside uploads directory - blocked');
            return false;
        }
        
        $files = array_diff(scandir($directory), ['.', '..']);
        foreach ($files as $file) {
            $path = $directory . '/' . $file;
            if (is_dir($path)) {
                self::recursive_remove_directory_fallback($path);
            } else {
                // Use wp_delete_file for files
                wp_delete_file($path);
            }
        }
        
        // Remove the directory itself
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
        return rmdir($directory);
    }
    
    /**
     * Log debug messages only when WP_DEBUG is enabled
     * 
     * @param string $message The message to log
     */
    private static function log_debug($message) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log($message);
        }
    }
    
    /**
     * Log that uninstall happened without removing files
     */
    private static function log_safe_uninstall() {
        self::log_debug(
            'ERP Private Photos: Plugin uninstalled. ' .
            'Employee photos retained in /uploads/employee-photos/. ' .
            'To remove files during uninstall, define WPERP_PRIVATE_PHOTOS_REMOVE_ALL in wp-config.php'
        );
    }
    
    /**
     * Clear any scheduled cron events
     */
    private static function clear_scheduled_events() {
        $timestamp = wp_next_scheduled('wperp_private_photos_daily_cleanup');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'wperp_private_photos_daily_cleanup');
        }
        
        wp_clear_scheduled_hook('wperp_private_photos_daily_cleanup');
    }
}

// Run uninstall
WPERP_Private_Photos_Uninstall::uninstall();