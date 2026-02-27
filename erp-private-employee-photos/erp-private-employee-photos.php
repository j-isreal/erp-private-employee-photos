<?php
/**
 * Plugin Name: ERP Private Employee Photos
 * Plugin URI: https://github.com/j-isreal/erp-private-employee-photos
 * Description: Securely stores employee photos for ERP privately, accessible only to Admins and HR Managers
 * Version: 1.3.1
 * Author: Isreal Consulting, LLC
 * Author URI: https://www.icllc.cc/
 * Text Domain: erp-private-employee-photos
 * Requires at least: 6.2
 * Requires Plugins: erp
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WPERP_Private_Employee_Photos {
    
    public function __construct() {
        // Hook into WordPress media uploader when it's used by ERP
        add_filter('upload_dir', [$this, 'intercept_erp_upload'], 999);
        add_filter('wp_handle_upload_prefilter', [$this, 'check_if_erp_upload']);
        add_action('add_attachment', [$this, 'mark_erp_attachment']);
        
        // Fix attachment URLs for display
        add_filter('wp_get_attachment_url', [$this, 'fix_attachment_url'], 10, 2);
        add_filter('wp_get_attachment_image_src', [$this, 'fix_attachment_image_src'], 10, 4);
        add_filter('wp_prepare_attachment_for_js', [$this, 'fix_attachment_for_js'], 10, 3);
        
        // Block direct access
        add_action('init', [$this, 'protect_employee_photos']);
        
        // Filter media library
        add_action('pre_get_posts', [$this, 'filter_media_library']);
        
        // Modify ERP photo display
        add_filter('erp_get_employee_photo', [$this, 'get_employee_photo_url'], 10, 2);
        
        // Add custom image size for employee photos
        add_action('after_setup_theme', [$this, 'add_employee_image_size']);
    }
    
    /**
     * Add custom image size for employee photos
     */
    public function add_employee_image_size() {
        add_image_size('employee-photo', 150, 150, true);
    }
    
    /**
     * Check if this upload is from ERP
     */
    private function is_erp_upload() {
        // Check referer - ERP modals come from HR pages
        $referer = '';
        if (isset($_SERVER['HTTP_REFERER'])) {
            $referer = esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER']));
        }
        
        if (strpos($referer, 'page=erp-hr') !== false) {
            return true;
        }
        
        // Check if this is an AJAX request from ERP
        if (defined('DOING_AJAX') && DOING_AJAX) {
            $action = '';
            if (isset($_REQUEST['action'])) {
                $action = sanitize_text_field(wp_unslash($_REQUEST['action']));
            }
            
            // ERP uses standard media uploader actions
            if (in_array($action, ['upload-attachment', 'erp-hr-upload-photo'], true)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Check if attachment is an employee photo
     */
    private function is_employee_photo($attachment_id) {
        return (bool) get_post_meta($attachment_id, '_erp_private_photo', true);
    }
    
    /**
     * Intercept upload and redirect to employee-photos folder
     */
    public function intercept_erp_upload($dir) {
        if ($this->is_erp_upload()) {
            // Create employee-photos directory
            $dir['subdir'] = '/employee-photos';
            $dir['path'] = $dir['basedir'] . '/employee-photos';
            $dir['url'] = $dir['baseurl'] . '/employee-photos';
            
            // Create protection files
            $this->create_protection_files($dir['basedir'] . '/employee-photos');
        }
        
        return $dir;
    }
    
    /**
     * Validate upload
     */
    public function check_if_erp_upload($file) {
        if ($this->is_erp_upload()) {
            // Only allow images
            $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
            if (!in_array($file['type'], $allowed, true)) {
                $file['error'] = __('Only JPG, PNG, and GIF images are allowed for employee photos.', 'erp-private-employee-photos');
            }
            
            // Limit size to 2MB
            if ($file['size'] > 2 * 1024 * 1024) {
                $file['error'] = __('Employee photos must be less than 2MB.', 'erp-private-employee-photos');
            }
        }
        
        return $file;
    }
    
    /**
     * Mark attachment as employee photo
     */
    public function mark_erp_attachment($attachment_id) {
        if ($this->is_erp_upload()) {
            update_post_meta($attachment_id, '_erp_private_photo', true);
            
            // Generate secure URL for the attachment
            $upload_dir = wp_upload_dir();
            $file_path = get_attached_file($attachment_id);
            $file_name = basename($file_path);
            
            // Store the secure URL in post meta for easy access
            update_post_meta($attachment_id, '_erp_secure_url', home_url('/?erp_photo=' . urlencode($file_name)));
        }
    }
    
    /**
     * Fix attachment URL for display
     */
    public function fix_attachment_url($url, $post_id) {
        if ($this->is_employee_photo($post_id)) {
            $secure_url = get_post_meta($post_id, '_erp_secure_url', true);
            if ($secure_url) {
                return $secure_url;
            }
            
            // Generate secure URL if not stored
            $file_path = get_attached_file($post_id);
            if ($file_path) {
                $file_name = basename($file_path);
                return home_url('/?erp_photo=' . urlencode($file_name));
            }
        }
        return $url;
    }
    
    /**
     * Fix attachment image source
     */
    public function fix_attachment_image_src($image, $attachment_id, $size, $icon) {
        if ($this->is_employee_photo($attachment_id)) {
            $secure_url = $this->fix_attachment_url('', $attachment_id);
            
            // Get image dimensions
            $file_path = get_attached_file($attachment_id);
            $dimensions = @getimagesize($file_path);
            
            if ($dimensions) {
                $image[0] = $secure_url;
                $image[1] = $dimensions[0];
                $image[2] = $dimensions[1];
            } else {
                $image[0] = $secure_url;
                $image[1] = 150;
                $image[2] = 150;
            }
        }
        return $image;
    }
    
    /**
     * Fix attachment data for JavaScript (media library)
     */
    public function fix_attachment_for_js($response, $attachment, $meta) {
        if ($this->is_employee_photo($attachment->ID)) {
            $secure_url = $this->fix_attachment_url('', $attachment->ID);
            
            // Update URLs in response
            $response['url'] = $secure_url;
            $response['link'] = $secure_url;
            
            // Update sizes if they exist
            if (isset($response['sizes']) && is_array($response['sizes'])) {
                foreach ($response['sizes'] as $size => $data) {
                    if (is_array($data)) {
                        $response['sizes'][$size]['url'] = $secure_url;
                    }
                }
            }
            
            // Add custom class for styling
            $response['class'] = 'erp-private-photo';
        }
        return $response;
    }
    
    /**
     * Create protection files
     */
    private function create_protection_files($directory) {
        if (!file_exists($directory)) {
            wp_mkdir_p($directory);
            
            // .htaccess for Apache
            $htaccess = $directory . '/.htaccess';
            if (!file_exists($htaccess)) {
                $rules = "Order Deny,Allow\nDeny from all\n";
                require_once ABSPATH . 'wp-admin/includes/file.php';
                global $wp_filesystem;
                
                if (empty($wp_filesystem)) {
                    WP_Filesystem();
                }
                
                if ($wp_filesystem) {
                    $wp_filesystem->put_contents($htaccess, $rules, FS_CHMOD_FILE);
                } else {
                    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
                    file_put_contents($htaccess, $rules);
                }
            }
            
            // index.php for security
            $index = $directory . '/index.php';
            if (!file_exists($index)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                global $wp_filesystem;
                
                if (empty($wp_filesystem)) {
                    WP_Filesystem();
                }
                
                if ($wp_filesystem) {
                    $wp_filesystem->put_contents($index, '<?php // Silence is golden', FS_CHMOD_FILE);
                } else {
                    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
                    file_put_contents($index, '<?php // Silence is golden');
                }
            }
        }
    }
    
    /**
     * Check if user can access employee photos
     */
    private function user_can_access() {
        if (!is_user_logged_in()) {
            return false;
        }
        
        return current_user_can('manage_options') || 
               current_user_can('erp_hr_manager') ||
               current_user_can('erp_hr_assistant');
    }
    
    /**
     * Protect direct access
     */
    public function protect_employee_photos() {
        // Handle secure URLs
        if (isset($_GET['erp_photo'])) {
            $photo = sanitize_text_field(wp_unslash($_GET['erp_photo']));
            $this->serve_photo($photo);
        }
        
        // Block direct access to employee-photos folder
        if (isset($_SERVER['REQUEST_URI'])) {
            $uri = esc_url_raw(wp_unslash($_SERVER['REQUEST_URI']));
            
            if (strpos($uri, '/wp-content/uploads/employee-photos/') !== false) {
                if (!$this->user_can_access()) {
                    status_header(403);
                    wp_die(
                        esc_html__('Access denied.', 'erp-private-employee-photos'),
                        esc_html__('Forbidden', 'erp-private-employee-photos'),
                        ['response' => 403]
                    );
                }
                
                // If user can access, serve the file directly
                $file_path = ABSPATH . ltrim(parse_url($uri, PHP_URL_PATH), '/');
                if (file_exists($file_path)) {
                    $this->serve_file($file_path);
                    exit;
                }
            }
        }
    }
    
    /**
     * Serve photo securely
     */
    private function serve_photo($photo) {
        if (!$this->user_can_access()) {
            status_header(403);
            wp_die(
                esc_html__('Access denied.', 'erp-private-employee-photos'),
                esc_html__('Forbidden', 'erp-private-employee-photos'),
                ['response' => 403]
            );
        }
        
        $upload_dir = wp_upload_dir();
        $file = $upload_dir['basedir'] . '/employee-photos/' . basename($photo);
        
        if (file_exists($file)) {
            $this->serve_file($file);
            exit;
        }
        
        status_header(404);
        wp_die(
            esc_html__('File not found.', 'erp-private-employee-photos'),
            esc_html__('Not Found', 'erp-private-employee-photos'),
            ['response' => 404]
        );
    }
    
    /**
     * Serve file with proper headers using WP_Filesystem
     */
    private function serve_file($file) {
        // Initialize WP_Filesystem
        require_once ABSPATH . 'wp-admin/includes/file.php';
        global $wp_filesystem;
        
        if (empty($wp_filesystem)) {
            WP_Filesystem();
        }
        
        if (!$wp_filesystem || !$wp_filesystem->exists($file)) {
            status_header(404);
            wp_die(esc_html__('File not found.', 'erp-private-employee-photos'));
        }
        
        // Get file contents using WP_Filesystem
        $file_contents = $wp_filesystem->get_contents($file);
        if ($file_contents === false) {
            status_header(500);
            wp_die(esc_html__('Error reading file.', 'erp-private-employee-photos'));
        }
        
        $mime = mime_content_type($file);
        $size = $wp_filesystem->size($file);
        $etag = md5($file . $size);
        
        // Set caching headers
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        header('Cache-Control: private, max-age=3600');
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');
        header('ETag: "' . $etag . '"');
        
        // Check if file was modified
        $last_modified = filemtime($file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_filemtime
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $last_modified) . ' GMT');
        
        // Output file
        echo $file_contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    
    /**
     * Filter media library
     */
    public function filter_media_library($query) {
        if (is_admin() && function_exists('get_current_screen')) {
            $screen = get_current_screen();
            
            if ($screen && $screen->id === 'upload' && !$this->user_can_access()) {
                $meta_query = (array) $query->get('meta_query');
                $meta_query[] = [
                    'key' => '_erp_private_photo',
                    'compare' => 'NOT EXISTS'
                ];
                $query->set('meta_query', $meta_query);
            }
        }
    }
    
    /**
     * Get secure photo URL for ERP
     */
    public function get_employee_photo_url($url, $employee_id) {
        // If it's already our secure URL pattern, return as is
        if (strpos($url, '?erp_photo=') !== false) {
            return $url;
        }
        
        // Check if this URL points to our employee-photos folder
        if (strpos($url, '/employee-photos/') !== false) {
            $filename = basename($url);
            return home_url('/?erp_photo=' . urlencode($filename));
        }
        
        return $url;
    }
}

// Initialize
new WPERP_Private_Employee_Photos();