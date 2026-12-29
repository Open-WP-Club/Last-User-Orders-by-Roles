<?php

/**
 * Plugin Name: Last User Orders by Roles
 * Tested up to: 7.1.4
 * Plugin URI: https://github.com/Open-WP-Club/Last-User-Orders-by-Roles
 * Description: Displays users' last order dates and allows changing roles based on order inactivity.
 * Version: 0.1.0
 * Author: Gabriel Kanev
 * Author URI: https://gkanev.com
 * License: GPL-2.0 License
 * Text Domain: last-user-orders-by-roles
 * Requires Plugins: woocommerce
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * WC requires at least: 6.0
 * WC tested up to: 11.2.2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('ABSPATH') || exit;

define('LUOBR_VERSION', '0.1.0');

add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

class Last_User_Orders_By_Roles
{
    const PAGE = 'user-orders-by-role';

    public function __construct()
    {
        add_action('plugins_loaded', array($this, 'init'));
    }

    public function init()
    {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_inactive_notice'));
            return;
        }

        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_plugin_action_links'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'handle_user_role_change'));
        add_action('admin_init', array($this, 'handle_export'));
        add_filter('woocommerce_settings_tabs_array', array($this, 'add_settings_tab'), 50);
        add_action('woocommerce_settings_tabs_user_orders_by_role', array($this, 'settings_tab_content'));
        add_action('woocommerce_update_options_user_orders_by_role', array($this, 'update_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_styles'));
    }

    public function woocommerce_inactive_notice()
    {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('"Last User Orders by Roles" requires WooCommerce to be active. Please activate WooCommerce first.', 'last-user-orders-by-roles') . '</p></div>';
    }

    public function add_plugin_action_links($links)
    {
        $settings_link = '<a href="' . esc_url(admin_url('admin.php?page=wc-settings&tab=user_orders_by_role')) . '">' . esc_html__('Settings', 'last-user-orders-by-roles') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }

    public function add_admin_menu()
    {
        add_submenu_page(
            'woocommerce',
            __('User Orders by Role', 'last-user-orders-by-roles'),
            __('User Orders by Role', 'last-user-orders-by-roles'),
            'manage_woocommerce',
            self::PAGE,
            array($this, 'render_admin_page')
        );
    }

    public function add_settings_tab($settings_tabs)
    {
        $settings_tabs['user_orders_by_role'] = __('User Orders by Role', 'last-user-orders-by-roles');
        return $settings_tabs;
    }

    public function settings_tab_content()
    {
        woocommerce_admin_fields($this->get_settings());
    }

    public function update_settings()
    {
        woocommerce_update_options($this->get_settings());
    }

    public function get_settings()
    {
        $settings = array(
            array(
                'title' => __('User Orders by Role Settings', 'last-user-orders-by-roles'),
                'type'  => 'title',
                'desc'  => '',
                'id'    => 'user_orders_by_role_section_title'
            ),
            array(
                'title'   => __('Months Difference', 'last-user-orders-by-roles'),
                'desc'    => __('Number of months to check for order inactivity.', 'last-user-orders-by-roles'),
                'id'      => 'user_orders_by_role_months_difference',
                'default' => '4',
                'type'    => 'number',
                'custom_attributes' => array('min' => 1),
            ),
            array(
                'title'   => __('Default Role', 'last-user-orders-by-roles'),
                'desc'    => __('Role shown when the User Orders by Role page opens.', 'last-user-orders-by-roles'),
                'id'      => 'user_orders_by_role_default_role',
                'default' => 'customer',
                'type'    => 'select',
                'options' => wp_roles()->get_names(),
            ),
            array(
                'title'   => __('Change Inactive Users To', 'last-user-orders-by-roles'),
                'desc'    => __('Role the change button gives a user.', 'last-user-orders-by-roles'),
                'id'      => 'user_orders_by_role_target_role',
                'default' => 'customer',
                'type'    => 'select',
                'options' => wp_roles()->get_names(),
            ),
            array(
                'title'   => __('Users Per Page', 'last-user-orders-by-roles'),
                'desc'    => __('Number of users to display per page in the admin list.', 'last-user-orders-by-roles'),
                'id'      => 'user_orders_by_role_users_per_page',
                'default' => '25',
                'type'    => 'number',
                'custom_attributes' => array('min' => 1),
            ),
            array(
                'title'    => __( 'Uninstall', 'last-user-orders-by-roles' ),
                'desc'     => __( 'Keep data when the plugin is deleted', 'last-user-orders-by-roles' ),
                'desc_tip' => __( 'When unticked, deleting the plugin from the Plugins screen also removes its settings and data.', 'last-user-orders-by-roles' ),
                'id'       => 'user_orders_by_role_keep_data',
                'type'     => 'checkbox',
                'default'  => 'no',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'user_orders_by_role_section_end'
            )
        );
        return apply_filters('user_orders_by_role_settings', $settings);
    }

    /**
     * The role users are changed to, falling back to customer if the saved role no longer exists.
     */
    public function get_target_role()
    {
        $role = get_option('user_orders_by_role_target_role', 'customer');
        return wp_roles()->is_role($role) ? $role : 'customer';
    }

    public function render_admin_page()
    {
        $roles = wp_roles()->get_names();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
        $selected_role = isset($_GET['role']) ? sanitize_key(wp_unslash($_GET['role'])) : get_option('user_orders_by_role_default_role', 'customer');
        if (!isset($roles[$selected_role])) {
            $selected_role = 'customer';
        }
        $months_difference = max(1, (int) get_option('user_orders_by_role_months_difference', 4));
        $users_per_page = max(1, (int) get_option('user_orders_by_role_users_per_page', 25));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination.
        $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $target_role = $this->get_target_role();
        $inactive_before = strtotime("-$months_difference months");

        $users = get_users(array(
            'role' => $selected_role,
            'number' => $users_per_page,
            'paged' => $paged,
        ));
        $total_users = count_users()['avail_roles'][$selected_role] ?? 0;
        $total_pages = (int) ceil($total_users / $users_per_page);

        include plugin_dir_path(__FILE__) . 'admin/admin-page.php';
    }

    /**
     * Date of the user's last paid order, or null if there is none.
     *
     * Failed, cancelled and unpaid orders are not purchases, so they do not
     * keep a user active.
     *
     * @return WC_DateTime|null
     */
    public function get_last_order_date($user_id)
    {
        $orders = wc_get_orders(array(
            'customer' => $user_id,
            'status' => apply_filters('user_orders_by_role_order_statuses', wc_get_is_paid_statuses()),
            'limit' => 1,
            'orderby' => 'date',
            'order' => 'DESC',
        ));

        return empty($orders) ? null : $orders[0]->get_date_created();
    }

    public function format_order_date($date)
    {
        return $date ? $date->date_i18n('Y-m-d H:i:s') : __('No orders', 'last-user-orders-by-roles');
    }

    public function handle_user_role_change()
    {
        if (!isset($_GET['change_user_role'], $_GET['user_id'])) {
            return;
        }
        check_admin_referer('change_user_role');

        $user_id = absint($_GET['user_id']);
        if (!current_user_can('promote_user', $user_id) || get_current_user_id() === $user_id) {
            wp_die(esc_html__('You are not allowed to change this user\'s role.', 'last-user-orders-by-roles'), 403);
        }

        $user = get_userdata($user_id);
        if ($user) {
            $user->set_role($this->get_target_role());
        }

        wp_safe_redirect(add_query_arg(array(
            'page' => self::PAGE,
            'role' => isset($_GET['role']) ? sanitize_key(wp_unslash($_GET['role'])) : '',
            'paged' => isset($_GET['paged']) ? absint($_GET['paged']) : 1,
        ), admin_url('admin.php')));
        exit;
    }

    /**
     * Sends the CSV before the admin page starts printing.
     */
    public function handle_export()
    {
        if (!isset($_POST['export_csv'])) {
            return;
        }
        check_admin_referer('export_csv_action', 'export_csv_nonce');
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You are not allowed to export users.', 'last-user-orders-by-roles'), 403);
        }

        $role = isset($_POST['role']) ? sanitize_key(wp_unslash($_POST['role'])) : '';
        if (!wp_roles()->is_role($role)) {
            wp_die(esc_html__('Unknown role.', 'last-user-orders-by-roles'), 400);
        }

        $filename = 'user_orders_by_role_' . $role . '_' . wp_date('YmdHis') . '.csv';
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        fputcsv($output, array('User', 'Email', 'Last Order Date'));

        $paged = 1;
        $users_per_page = 100;

        do {
            $users = get_users(array(
                'role' => $role,
                'number' => $users_per_page,
                'paged' => $paged,
            ));

            foreach ($users as $user) {
                fputcsv($output, array(
                    $this->csv_cell($user->display_name),
                    $user->user_email,
                    $this->format_order_date($this->get_last_order_date($user->ID)),
                ));
            }

            $paged++;
        } while (count($users) === $users_per_page);

        fclose($output); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    /**
     * Keeps spreadsheet apps from running a name that starts like a formula.
     */
    private function csv_cell($value)
    {
        return preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'" . $value : $value;
    }

    public function enqueue_admin_styles($hook)
    {
        if ('woocommerce_page_' . self::PAGE !== $hook) {
            return;
        }
        wp_enqueue_style('last-user-orders-by-roles-admin', plugin_dir_url(__FILE__) . 'admin-style.css', array(), LUOBR_VERSION);
    }
}

new Last_User_Orders_By_Roles();
