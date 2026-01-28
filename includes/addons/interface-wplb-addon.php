<?php
if (!defined('ABSPATH')) exit;

/**
 * WPLB Addon Interface
 * Defines the required methods all addons must implement.
 */
interface WPLB_Addon_Interface
{
    /**
     * Handle the form submission for the addon.
     *
     * @param int   $post_id
     * @param array $data
     * @param array $save_result
     * @return array|null Processed response or null to leave unchanged.
     */
    public function process_submission(int $post_id, array $data, array $save_result): ?array;

    /**
     * Returns the form type this addon handles.
     *
     * @return string
     */
    public function get_form_type(): string;

    /**
     * Returns the default fields used by this addon.
     *
     * @return array
     */
    public function get_default_fields(): array;
}
