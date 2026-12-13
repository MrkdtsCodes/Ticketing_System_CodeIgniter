<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Base controller providing centralized authentication and Role-Based Access Control (RBAC).
 *
 * @property CI_Session $session
 * @property CI_Input $input
 * @property CI_Output $output
 * @property Auth_Model $Auth_Model
 * @property Tickets_Model $Tickets_Model
 */
class MY_Controller extends CI_Controller
{
    /**
     * Central permission matrix keyed by normalized lowercase role name.
     * Any authenticated non-admin role falls back to 'employee' permissions.
     */
    protected $rbacPermissions = [
        'admin' => [
            'dashboard.view',
            'tickets.view',
            'tickets.create',
            'tickets.edit',
            'tickets.comment',
            'tickets.approve',
            'tickets.reject',
            'tickets.assign',
            'tickets.reassign_department',
            'tickets.reassign_employee',
            'tickets.move_status',
            'employees.view',
            'employees.create',
            'employees.edit',
            'employees.soft_delete',
            'employees.restore',
        ],
        'employee' => [
            'dashboard.view',
            'tickets.view',
            'tickets.create',
            'tickets.comment',
            'tickets.move_status',
        ],
    ];

    public function __construct()
    {
        parent::__construct();
    }

    protected function current_role()
    {
        return strtolower(trim((string) $this->session->userdata('role_name')));
    }

    protected function is_admin()
    {
        return $this->current_role() === 'admin';
    }

    public function can($permission)
    {
        if (!$this->session->userdata('is_loggedin')) {
            return false;
        }

        $role = $this->current_role();
        $grants = $this->rbacPermissions[$role] ?? $this->rbacPermissions['employee'];

        return in_array($permission, $grants, true);
    }

    protected function _wants_json($forceJson = false)
    {
        if ($forceJson || $this->input->is_ajax_request()) {
            return true;
        }
        $accept = (string) $this->input->get_request_header('Accept', TRUE);
        return stripos($accept, 'application/json') !== false;
    }

    protected function _json_response($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
        $this->output->_display();
        exit;
    }

    /**
     * Ensures user is logged in AND their account is still active (not soft-deleted).
     */
    protected function require_login($forceJson = false)
    {
        $wantsJson = $this->_wants_json($forceJson);

        if (!$this->session->userdata('is_loggedin')) {
            if ($wantsJson) {
                $this->_json_response([
                    'success' => false,
                    'status'  => 'unauthenticated',
                    'error'   => 'Session expired. Please sign in again.',
                    'message' => 'Session expired. Please sign in again.',
                ], 401);
            }
            $this->session->set_flashdata('error', 'Please sign in to access that page.');
            redirect('login');
            exit;
        }

        $userId = (int) $this->session->userdata('user_id');
        if ($userId > 0 && !$this->Auth_Model->isAccountActive($userId)) {
            $this->session->sess_destroy();
            if ($wantsJson) {
                $this->_json_response([
                    'success' => false,
                    'status'  => 'inactive',
                    'error'   => 'Your account has been deactivated.',
                    'message' => 'Your account has been deactivated.',
                ], 403);
            }
            redirect('login');
            exit;
        }
    }

    /**
     * Enforces login + specific RBAC permission.
     */
    protected function require_permission($permission, $forceJson = false)
    {
        $this->require_login($forceJson);

        if ($this->can($permission)) {
            return;
        }

        if ($this->_wants_json($forceJson)) {
            $this->_json_response([
                'success' => false,
                'status'  => 'forbidden',
                'error'   => 'Access denied. Admin privileges required.',
                'message' => 'Access denied. You do not have permission for this action.',
            ], 403);
        }

        $this->session->set_flashdata('error', 'Access denied. You do not have permission to view that page.');
        redirect('tickets/dashboard');
        exit;
    }
}
