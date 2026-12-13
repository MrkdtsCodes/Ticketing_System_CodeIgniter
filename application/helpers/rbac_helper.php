<?php
defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('rbac_role')) {
    function rbac_role()
    {
        $CI = &get_instance();
        return strtolower(trim((string) $CI->session->userdata('role_name')));
    }
}

if (!function_exists('rbac_is_admin')) {
    function rbac_is_admin()
    {
        return rbac_role() === 'admin';
    }
}

if (!function_exists('rbac_can')) {
    function rbac_can($permission)
    {
        $CI = &get_instance();
        if (method_exists($CI, 'can')) {
            return $CI->can($permission);
        }
        return rbac_is_admin();
    }
}

if (!function_exists('ui_theme')) {
    function ui_theme()
    {
        $theme = isset($_COOKIE['tkt_theme']) ? strtolower(trim((string) $_COOKIE['tkt_theme'])) : 'dark';
        return $theme === 'light' ? 'light' : 'dark';
    }
}
