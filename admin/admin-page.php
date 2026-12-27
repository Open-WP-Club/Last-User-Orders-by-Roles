<?php defined('ABSPATH') || exit; ?>

<div class="wrap user-orders-by-role">
    <h1 class="wp-heading-inline"><?php echo esc_html(get_admin_page_title()); ?></h1>

    <div class="user-orders-controls">
        <a href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=user_orders_by_role')); ?>" class="page-title-action">
            <span class="dashicons dashicons-admin-generic"></span>
            <?php esc_html_e('Settings', 'last-user-orders-by-roles'); ?>
        </a>

        <form method="get" class="filter-form">
            <input type="hidden" name="page" value="<?php echo esc_attr(self::PAGE); ?>" />
            <select name="role" id="role-select">
                <?php foreach ($roles as $role_key => $role_name) : ?>
                    <option value="<?php echo esc_attr($role_key); ?>" <?php selected($selected_role, $role_key); ?>>
                        <?php echo esc_html(translate_user_role($role_name)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php submit_button(__('Filter', 'last-user-orders-by-roles'), 'secondary', 'submit', false); ?>
        </form>

        <?php if (!empty($users)) : ?>
            <form method="post" class="export-form">
                <?php wp_nonce_field('export_csv_action', 'export_csv_nonce'); ?>
                <input type="hidden" name="export_csv" value="1">
                <input type="hidden" name="role" value="<?php echo esc_attr($selected_role); ?>">
                <?php submit_button(__('Export CSV', 'last-user-orders-by-roles'), 'secondary', 'submit', false, array('id' => 'export-csv-button')); ?>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($users)) : ?>
        <div class="no-users-message">
            <p><?php
                /* translators: %s: role name */
                echo esc_html(sprintf(__('There are no users in the %s role.', 'last-user-orders-by-roles'), translate_user_role($roles[$selected_role])));
            ?></p>
        </div>
    <?php else : ?>
        <table class="wp-list-table widefat fixed striped users">
            <thead>
                <tr>
                    <th><?php esc_html_e('User', 'last-user-orders-by-roles'); ?></th>
                    <th><?php esc_html_e('Last Order Date', 'last-user-orders-by-roles'); ?></th>
                    <th><?php esc_html_e('Actions', 'last-user-orders-by-roles'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user) :
                    $last_order = $this->get_last_order_date($user->ID);
                    $is_inactive = !$last_order || $last_order->getTimestamp() < $inactive_before;
                    $can_change = !in_array($target_role, (array) $user->roles, true)
                        && get_current_user_id() !== $user->ID
                        && current_user_can('promote_user', $user->ID);
                ?>
                    <tr<?php echo $is_inactive ? ' class="inactive-user"' : ''; ?>>
                        <td><?php echo esc_html($user->display_name . ' (' . $user->user_email . ')'); ?></td>
                        <td><?php echo esc_html($this->format_order_date($last_order)); ?></td>
                        <td>
                            <?php if ($can_change) : ?>
                                <a href="<?php echo esc_url(add_query_arg(array(
                                                'page' => self::PAGE,
                                                'change_user_role' => '1',
                                                'user_id' => $user->ID,
                                                'role' => $selected_role,
                                                'paged' => $paged,
                                                '_wpnonce' => wp_create_nonce('change_user_role')
                                            ), admin_url('admin.php'))); ?>" class="button button-secondary change-role-button">
                                    <?php
                                    /* translators: %s: role name */
                                    echo esc_html(sprintf(__('Change to %s', 'last-user-orders-by-roles'), translate_user_role($roles[$target_role])));
                                    ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1) : ?>
            <div class="tablenav">
                <div class="tablenav-pages">
                    <?php
                    echo wp_kses_post(paginate_links(array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                        'total' => $total_pages,
                        'current' => $paged
                    )));
                    ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
