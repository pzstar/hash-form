<?php
defined('ABSPATH') || die();

/**
 * Seasonal sale promo for Hash Form Pro. Shows only while Pro is not installed.
 */
class HashFormSale {

    private $sale = false;

    public function __construct() {
        // admin_menu runs before admin_init, so each hook checks the sale itself.
        add_action('admin_menu', array($this, 'menu_badge'), 999);
        add_action('admin_init', array($this, 'init'));
    }

    /**
     * The sale running today, or false. Month-day windows, so they repeat yearly.
     */
    public static function active_sale() {
        $sales = apply_filters('hashform_sale_campaigns', array(
            array(
                'id' => 'blackfriday',
                'start' => '11-20',
                'end' => '12-02',
                'icon' => 'mdi-tag-outline',
                'label' => __('Black Friday', 'hash-form'),
                'title' => __('Black Friday deal on Hash Form Pro', 'hash-form'),
                'button' => __('Claim the Black Friday deal', 'hash-form'),
                'discount' => 40,
            ),
            array(
                'id' => 'newyear',
                'start' => '12-15',
                'end' => '01-05',
                'icon' => 'mdi-gift-outline',
                'label' => __('Holiday Sale', 'hash-form'),
                'title' => __('Holiday deal on Hash Form Pro', 'hash-form'),
                'button' => __('Claim the holiday deal', 'hash-form'),
                'discount' => 40,
            ),
        ));

        $today = current_time('m-d');

        foreach ($sales as $sale) {
            if (empty($sale['start']) || empty($sale['end'])) {
                continue;
            }

            // An end before the start means the window crosses New Year.
            if ($sale['end'] < $sale['start']) {
                $running = ($today >= $sale['start'] || $today <= $sale['end']);
            } else {
                $running = ($today >= $sale['start'] && $today <= $sale['end']);
            }

            if ($running) {
                /* translators: %d: discount percentage */
                $sale['discount'] = sprintf(__('%d%% OFF', 'hash-form'), absint($sale['discount']));

                return $sale;
            }
        }

        return false;
    }

    private function sale() {
        if (false === $this->sale) {
            $this->sale = (!HashFormUpgrade::pro_active() && current_user_can('manage_options')) ? self::active_sale() : null;
        }

        return $this->sale;
    }

    public function init() {
        if (!$this->sale()) {
            return;
        }

        add_action('admin_enqueue_scripts', array($this, 'enqueue'));
        add_action('hashform_list_header_extra', array($this, 'chip'));
        add_action('hashform_upgrade_top', array($this, 'card'));
        add_filter('plugin_action_links_' . plugin_basename(HASHFORM_FILE), array($this, 'action_link'));
    }

    private function url($placement) {
        return add_query_arg(array(
            'utm_source' => 'wordpress',
            'utm_medium' => 'hash-form-' . $placement,
            'utm_campaign' => 'hash-form-' . $this->sale['id'],
        ), HashFormUpgrade::PRO_URL . 'pricing/');
    }

    public function enqueue() {
        wp_enqueue_style('hashform-sale', HASHFORM_URL . 'css/sale.css', array(), HASHFORM_VERSION);
    }

    public function menu_badge() {
        global $submenu;

        if (!$this->sale() || empty($submenu['hashform'])) {
            return;
        }

        foreach ($submenu['hashform'] as $i => $item) {
            if (HashFormUpgrade::PAGE_SLUG === $item[2]) {
                $submenu['hashform'][$i][0] .= ' <span class="hf-sale-badge">' . esc_html__('Sale', 'hash-form') . '</span>';
            }
        }
    }

    public function action_link($links) {
        $links['hf-sale-deal'] = sprintf('<a class="hf-sale-link" href="%s" target="_blank" rel="noopener">%s</a>', esc_url($this->url('plugins-list')), esc_html($this->sale['label'] . ' – ' . $this->sale['discount']));

        return $links;
    }

    /**
     * Coupon chip in the header bar of every Hash Form screen.
     */
    public function chip() {
        $sale = $this->sale;
        $href = HashFormUpgrade::is_screen() ? '#hf-sale' : admin_url('admin.php?page=' . HashFormUpgrade::PAGE_SLUG) . '#hf-sale';
        ?>
        <a class="hf-sale-chip hf-sale-<?php echo esc_attr($sale['id']); ?>" href="<?php echo esc_url($href); ?>">
            <span class="hf-sale-chip-label"><span class="mdi <?php echo esc_attr($sale['icon']); ?>" aria-hidden="true"></span><?php echo esc_html($sale['label']); ?></span>
            <span class="hf-sale-chip-off"><?php
                /* translators: %s: discount, e.g. 40% OFF */
                printf(esc_html__('Pro %s', 'hash-form'), esc_html($sale['discount']));
            ?></span>
        </a>
        <?php
    }

    /**
     * The deal on the Upgrade screen, laid out as a filled-in form.
     */
    public function card() {
        $sale = $this->sale;
        $perks = array(
            __('Payments with 20 gateways and subscriptions', 'hash-form'),
            __('AI form builder and formula assistant', 'hash-form'),
            __('79 form templates and 18 pre-built styles', 'hash-form'),
            __('50 field types, multi-step forms and signatures', 'hash-form'),
            __('73 integration modules', 'hash-form'),
        );
        ?>
        <section id="hf-sale" class="hf-sale-card hf-sale-<?php echo esc_attr($sale['id']); ?>" aria-labelledby="hf-sale-title">
            <div class="hf-sale-intro">
                <span class="hf-sale-eyebrow"><span class="mdi <?php echo esc_attr($sale['icon']); ?>" aria-hidden="true"></span><?php echo esc_html($sale['label']); ?></span>
                <h2 id="hf-sale-title"><?php echo esc_html($sale['title']); ?></h2>
                <p><?php esc_html_e('Every Pro feature, at a special price for a limited time.', 'hash-form'); ?></p>
                <strong class="hf-sale-big"><?php echo esc_html($sale['discount']); ?></strong>
            </div>

            <div class="hf-sale-form" role="presentation">
                <div class="hf-sale-field">
                    <span class="hf-sale-field-label"><?php esc_html_e('Plan', 'hash-form'); ?></span>
                    <span class="hf-sale-choice">
                        <span class="hf-sale-radio" aria-hidden="true"></span>
                        <?php esc_html_e('Hash Form Pro', 'hash-form'); ?>
                        <span class="hf-sale-tag"><?php echo esc_html($sale['discount']); ?></span>
                    </span>
                </div>

                <div class="hf-sale-field">
                    <span class="hf-sale-field-label"><?php esc_html_e('Included', 'hash-form'); ?></span>
                    <ul class="hf-sale-checks">
                        <?php foreach ($perks as $i => $perk) { ?>
                            <li style="--hf-i:<?php echo (int) $i; ?>"><span class="hf-sale-check" aria-hidden="true"></span><?php echo esc_html($perk); ?></li>
                        <?php } ?>
                    </ul>
                </div>

                <a class="hf-sale-submit" href="<?php echo esc_url($this->url('upgrade-screen')); ?>" target="_blank" rel="noopener"><?php echo esc_html($sale['button']); ?><span class="mdi mdi-arrow-right" aria-hidden="true"></span></a>
            </div>
        </section>
        <?php
    }

}

new HashFormSale();
