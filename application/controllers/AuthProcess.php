<?php
/**
 * @property CI_Form_validation $form_validation
 * @property Auth_Model $Auth_Model
 * @property CI_Input $input
 * @property Tickets_Model $Tickets_Model
 * @property CI_Session $session
 */

class AuthProcess extends MY_Controller
{
    public function VerifyUsrs()
    {
        $this->form_validation->set_rules('email', 'Email', 'required');
        $this->form_validation->set_rules('password', 'Password', 'required');

        if ($this->form_validation->run()) {
            $username = $this->input->post('email');
            $password = $this->input->post('password');

            $user = $this->Auth_Model->verifyAdmin($username, $password);

            if ($user) {
                if (strtolower(trim((string) ($user->status ?? 'active'))) === 'inactive') {
                    $this->session->set_flashdata('error', 'This account has been deactivated. Contact an administrator.');
                    redirect('login');
                    return;
                }

                $this->session->set_flashdata('Loggedin', "Welcome $username");
                $user_data = [
                    'user_id'     => $user->account_id,
                    'dept_id'     => $user->dept_id,
                    'lastname'    => $user->lastname,
                    'firstname'   => $user->firstname,
                    'middlename'  => $user->middlename,
                    'role_name'   => $user->role_name,
                    'is_loggedin' => true,
                ];

                $this->session->set_userdata($user_data);

                redirect('tickets/dashboard');
            } else {
                $this->session->set_flashdata('error', 'Email and Password did not match');
                redirect('login');
            }
        } else {
            $this->load->view('pages/login_page');
        }
    }

    public function Insrtdata()
    {
        $this->require_permission('employees.create');

        $this->form_validation->set_rules('lname', 'Lastname', 'required');
        $this->form_validation->set_rules('fname', 'Firstname', 'required');
        $this->form_validation->set_rules('mname', 'Middlename', 'required');
        $this->form_validation->set_rules('bday', 'BirthDate', 'required');
        $this->form_validation->set_rules('address', 'Address', 'required');
        $this->form_validation->set_rules('zipcode', 'Zipcode', 'required');
        $this->form_validation->set_rules('email', 'Email', 'required');
        $this->form_validation->set_rules('password', 'Password', 'required|min_length[8]');
        $this->form_validation->set_rules('role', 'Roles Category', 'required');

        if ($this->form_validation->run()) {
            $is_saved = $this->Auth_Model->InsrtEmply();

            if ($is_saved) {
                echo "Pasok";
            } else {
                echo "hindi pumasok";
            }
        } else {
            $data['roles'] = $this->Auth_Model->getRoles();
            $this->load->view('pages/create_account', $data);
        }
    }

    public function createUser()
    {
        $this->require_permission('employees.create');

        $this->form_validation->set_rules('lastname', 'Lastname', 'required');
        $this->form_validation->set_rules('firstname', 'Firstname', 'required');
        $this->form_validation->set_rules('middlename', 'Middlename', 'required');
        $this->form_validation->set_rules('birthdate', 'BirthDate', 'required');
        $this->form_validation->set_rules('address', 'Address', 'required');
        $this->form_validation->set_rules('zipcode', 'Zipcode', 'required');
        $this->form_validation->set_rules('email', 'Email', 'required');
        $this->form_validation->set_rules('password', 'Password', 'required|min_length[8]');
        $this->form_validation->set_rules('role', 'Roles Category', 'required');
        $this->form_validation->set_rules('department', 'Department', 'required');

        if ($this->form_validation->run() === TRUE) {
            $is_saved = $this->Auth_Model->_insrtUsr();

            if ($is_saved) {
                redirect('employees');
            } else {
                $this->session->set_flashdata('error', 'Failed to create employee account.');
                redirect('employees');
            }
        } else {
            redirect('employees');
        }
    }

    public function accounts()
    {
        $this->require_permission('employees.view');
        redirect('employees');
    }

    public function updateUsr($acc_id)
    {
        $this->require_permission('employees.edit', true);

        $is_saved = $this->Auth_Model->_updateUsr($acc_id);

        if ($is_saved) {
            $this->_json_response([
                'status'   => 'success',
                'message'  => 'User updated successfully',
                'accounts' => [],
            ]);
        } else {
            $this->_json_response(['status' => 'error'], 500);
        }
    }

    public function updtdStatus($id)
    {
        $this->require_permission('employees.soft_delete', true);

        if ((int) $id === (int) $this->session->userdata('user_id')) {
            $this->_json_response([
                'status'  => 'error',
                'message' => 'Cannot deactivate your own account.',
            ], 422);
        }

        $updated = $this->Auth_Model->deactivateUsr($id);

        $this->_json_response([
            'message' => $updated,
        ]);
    }

    // ─── ADMIN EMPLOYEES JSON ENDPOINTS (CREATE / EDIT / SOFT DELETE / RESTORE) ──

    public function createEmployee()
    {
        $this->require_permission('employees.create', true);

        if ($this->input->method(TRUE) !== 'POST') {
            $this->_json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        $this->form_validation->set_rules('firstname', 'First name', 'required|trim');
        $this->form_validation->set_rules('lastname', 'Last name', 'required|trim');
        $this->form_validation->set_rules('middlename', 'Middle name', 'trim');
        $this->form_validation->set_rules('birthdate', 'Birthdate', 'required|trim');
        $this->form_validation->set_rules('address', 'Address', 'required|trim');
        $this->form_validation->set_rules('zipcode', 'Zip code', 'required|trim');
        $this->form_validation->set_rules('department', 'Department', 'required|integer');
        $this->form_validation->set_rules('role', 'Role', 'required|integer');
        $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');
        $this->form_validation->set_rules('password', 'Password', 'required|min_length[8]');

        if ($this->form_validation->run() === FALSE) {
            $this->_json_response([
                'success' => false,
                'message' => 'Please fix the highlighted fields.',
                'errors'  => $this->form_validation->error_array(),
            ], 422);
        }

        $email = trim((string) $this->input->post('email'));
        if ($this->Auth_Model->emailExists($email)) {
            $this->_json_response([
                'success' => false,
                'message' => 'An account with this email already exists.',
                'errors'  => ['email' => 'This email is already registered.'],
            ], 422);
        }

        $created = $this->Auth_Model->createEmployee([
            'firstname'  => $this->input->post('firstname'),
            'lastname'   => $this->input->post('lastname'),
            'middlename' => $this->input->post('middlename'),
            'birthdate'  => $this->input->post('birthdate'),
            'address'    => $this->input->post('address'),
            'zipcode'    => $this->input->post('zipcode'),
            'department' => $this->input->post('department'),
            'role'       => $this->input->post('role'),
            'email'      => $email,
            'password'   => $this->input->post('password'),
        ]);

        if (!$created) {
            $this->_json_response([
                'success' => false,
                'message' => 'Could not create employee account. Please try again.',
            ], 500);
        }

        $dir = $this->Auth_Model->getEmployeesDirectory();

        $this->_json_response([
            'success'  => true,
            'message'  => 'Employee account created.',
            'employee' => $created,
            'summary'  => $dir['summary'],
        ], 201);
    }

    public function updateEmployee($account_id)
    {
        $this->require_permission('employees.edit', true);

        if ($this->input->method(TRUE) !== 'POST') {
            $this->_json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        $account_id = (int) $account_id;
        if ($account_id <= 0) {
            $this->_json_response(['success' => false, 'message' => 'Invalid employee ID.'], 400);
        }

        $this->form_validation->set_rules('firstname', 'First name', 'required|trim');
        $this->form_validation->set_rules('lastname', 'Last name', 'required|trim');
        $this->form_validation->set_rules('middlename', 'Middle name', 'trim');
        $this->form_validation->set_rules('birthdate', 'Birthdate', 'required|trim');
        $this->form_validation->set_rules('address', 'Address', 'required|trim');
        $this->form_validation->set_rules('zipcode', 'Zip code', 'required|trim');
        $this->form_validation->set_rules('department', 'Department', 'required|integer');
        $this->form_validation->set_rules('role', 'Role', 'required|integer');
        $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');

        $newPassword = (string) $this->input->post('password');
        if ($newPassword !== '') {
            $this->form_validation->set_rules('password', 'Password', 'min_length[8]');
        }

        if ($this->form_validation->run() === FALSE) {
            $this->_json_response([
                'success' => false,
                'message' => 'Please fix the highlighted fields.',
                'errors'  => $this->form_validation->error_array(),
            ], 422);
        }

        $email = trim((string) $this->input->post('email'));
        if ($this->Auth_Model->emailExists($email, $account_id)) {
            $this->_json_response([
                'success' => false,
                'message' => 'Another account already uses this email.',
                'errors'  => ['email' => 'This email is already registered to another account.'],
            ], 422);
        }

        $updated = $this->Auth_Model->updateEmployee($account_id, [
            'firstname'  => $this->input->post('firstname'),
            'lastname'   => $this->input->post('lastname'),
            'middlename' => $this->input->post('middlename'),
            'birthdate'  => $this->input->post('birthdate'),
            'address'    => $this->input->post('address'),
            'zipcode'    => $this->input->post('zipcode'),
            'department' => $this->input->post('department'),
            'role'       => $this->input->post('role'),
            'email'      => $email,
            'password'   => $newPassword,
        ]);

        if (!$updated) {
            $this->_json_response([
                'success' => false,
                'message' => 'Employee not found or update failed.',
            ], 404);
        }

        $dir = $this->Auth_Model->getEmployeesDirectory();

        $this->_json_response([
            'success'  => true,
            'message'  => 'Employee details updated.',
            'employee' => $updated,
            'summary'  => $dir['summary'],
        ]);
    }

    public function softDeleteEmployee($account_id)
    {
        $this->require_permission('employees.soft_delete', true);

        if ($this->input->method(TRUE) !== 'POST') {
            $this->_json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        $account_id = (int) $account_id;
        if ($account_id <= 0) {
            $this->_json_response(['success' => false, 'message' => 'Invalid employee ID.'], 400);
        }

        if ($account_id === (int) $this->session->userdata('user_id')) {
            $this->_json_response([
                'success' => false,
                'message' => 'You cannot soft-delete your own active admin account.',
            ], 422);
        }

        $result = $this->Auth_Model->softDeleteAccount($account_id);

        if ($result['status'] === 'not_found') {
            $this->_json_response(['success' => false, 'message' => 'Employee account not found.'], 404);
        }

        if ($result['status'] === 'already_inactive') {
            $this->_json_response(['success' => false, 'message' => 'Employee is already soft-deleted.'], 409);
        }

        if ($result['status'] !== 'success') {
            $this->_json_response(['success' => false, 'message' => 'Failed to soft-delete employee.'], 500);
        }

        $dir = $this->Auth_Model->getEmployeesDirectory();

        $this->_json_response([
            'success'  => true,
            'message'  => 'Employee soft-deleted. Login access has been revoked.',
            'employee' => $this->Auth_Model->getEmployeeById($account_id),
            'summary'  => $dir['summary'],
        ]);
    }

    public function restoreEmployee($account_id)
    {
        $this->require_permission('employees.restore', true);

        if ($this->input->method(TRUE) !== 'POST') {
            $this->_json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        $account_id = (int) $account_id;
        if ($account_id <= 0) {
            $this->_json_response(['success' => false, 'message' => 'Invalid employee ID.'], 400);
        }

        $result = $this->Auth_Model->restoreAccount($account_id);

        if ($result['status'] === 'not_found') {
            $this->_json_response(['success' => false, 'message' => 'Employee account not found.'], 404);
        }

        if ($result['status'] === 'already_active') {
            $this->_json_response(['success' => false, 'message' => 'Employee account is already active.'], 409);
        }

        if ($result['status'] !== 'success') {
            $this->_json_response(['success' => false, 'message' => 'Failed to restore employee.'], 500);
        }

        $dir = $this->Auth_Model->getEmployeesDirectory();

        $this->_json_response([
            'success'  => true,
            'message'  => 'Employee account restored to active.',
            'employee' => $this->Auth_Model->getEmployeeById($account_id),
            'summary'  => $dir['summary'],
        ]);
    }

    public function LogOut()
    {
        $this->session->sess_destroy();
        redirect('login');
    }
}
