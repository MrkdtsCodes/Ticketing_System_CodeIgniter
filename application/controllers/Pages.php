<?php

/**
 * @property CI_Form_validation $form_validation
 * @property Auth_Model $Auth_Model
 * @property Tickets_Model $Tickets_Model
 * @property CI_Session $session
 */

class Pages extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->driver('cache', array('adapter' => 'file'));
    }
    
    //display login page
    public function displaylogin()
    {
        if ($this->session->userdata('is_loggedin')) {
            redirect('tickets/dashboard');
        }

        $this->load->view('pages/login_page');
    }

    //create account page
    public function displayCreateAcc()
    {
        $this->require_permission('employees.create');
        $data['roles'] = $this->Auth_Model->getRoles();
        $this->load->view('pages/create_account', $data);
    }

    //create ticket page
    public function displayCreateTickets()
    {
        $this->require_permission('tickets.create');
        $data['departments'] = $this->Tickets_Model->getDprtmnts();
        $this->load->view('pages/navbar');
        $this->load->view('pages/create_tickets', $data);
    }

    //dashboard
    public function displayDashboard()
    {
        $this->require_permission('dashboard.view');

        $range = $this->input->get('range') ?: 'all';
        $dept  = $this->input->get('department');

        $data['departments'] = $this->Tickets_Model->getDprtmnts();
        $data['dashboard']   = $this->Tickets_Model->getDashboardMetrics($range, $dept);

        $this->load->view('pages/navbar');
        $this->load->view('pages/Dashboard', $data);
    }

    //dashboard JSON endpoint for dynamic filters & live refresh
    public function dashboardData()
    {
        $this->require_permission('dashboard.view', true);

        $allowedRanges = ['7d', '30d', '90d', '6m', '1y', 'all'];
        $range = strtolower(trim((string) $this->input->get('range')));
        if (!in_array($range, $allowedRanges, true)) {
            $range = 'all';
        }

        $dept = $this->input->get('department');
        $payload = $this->Tickets_Model->getDashboardMetrics($range, $dept);

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
    }

    // Admin Employees directory (create, edit, soft delete, restore)
    public function displayEmployees()
    {
        $this->require_permission('employees.view');

        $directory = $this->Auth_Model->getEmployeesDirectory();

        $data['departments']     = $this->Tickets_Model->getDprtmnts();
        $data['roles']           = $this->Auth_Model->getRoles();
        $data['accounts']        = $directory['accounts'];
        $data['summary']         = $directory['summary'];
        $data['current_user_id'] = (int) $this->session->userdata('user_id');

        $this->load->view('pages/navbar');
        $this->load->view('pages/employees/index', $data);
    }

    // Legacy accounts route alias -> Admin Employees directory
    public function displayAccounts()
    {
        $this->displayEmployees();
    }

    //update table data for ajax 
    public function getUpdatedtableData(){
        $this->require_permission('employees.view', true);

        $directory = $this->Auth_Model->getEmployeesDirectory();

        $this->_json_response([
            'status'   => 'success',
            'accounts' => $directory['accounts'],
            'summary'  => $directory['summary'],
        ]);
    }

    public function displayAllTckts()
    {
        $this->require_permission('tickets.view');

        $data['crtdTickets'] = $this->Tickets_Model->getTickets();
        $this->load->view('pages/navbar');
        $this->load->view('pages/ticketstable', $data);
    }


    //navigation bar
    public function displayNav()
    {
        $this->require_login();
        $this->load->view('pages/navbar');
    }


    //department dropdown values
    public function dsplyDept()
    {
        $this->require_login(true);

        //check if it has cached
        $departments = $this->cache->get('departments');

        //if false save it 
        if( $departments === FALSE){
            $departments = $this->Tickets_Model->getDprtmnts();

            $this->cache->save('departments', $departments, 300);
        }

        $this->_json_response($departments);
    }

    public function displayFormPage(){
        $this->require_login();
        $this->load->view('pages/forms');
    }

    public function diplayTickt()
    {
        $this->require_permission('tickets.view');
        $this->load->view('pages/navbar');
        $this->load->view('pages/view_tickets');
    }

    //     public function DisplayDtlsVw()
    // {

    //     if ($this->session->userdata('is_loggedin')) {  
    //         $this->load->view('pages/navbar');
    //         $this->load->view('pages/ticket_details');
    //     } else {
    //         $this->session->set_flashdata('error', "You must be logged in to access Different page.");
    //         redirect('login');
    //     }
    // }

    //------------------------------------TABLE PAGES---------------------------------------------------------------------/

    public function displayApprvlPgs(){
        $this->require_permission('tickets.approve');
        $data['crtdTickets'] = $this->Tickets_Model->getForApprovalTickets();

        $this->load->view('pages/navbar');
        $this->load->view('pages/approval_page', $data);
    }


    public function display_new_createTicket(){
        $this->require_permission('tickets.create', true);
        $input = json_decode(file_get_contents("php://input"), true);
        $name = $this->input->post('input[firstname]');
        echo $input;
        return("Success");
    }

    public function dipslay_all_tickets()
    {
        $this->require_permission('tickets.view');
        $data = $this->createPagination();
        $this->load->view('pages/navbar');
        $this->load->view('pages/tickets/index', $data);
        // $this->output->enable_profiler(TRUE);
    }

    public function create_ticket(){
        $this->require_permission('tickets.create');
        $this->load->view('pages/crt_ticket/index');
    }

    private function createPagination(){

        $this->load->library('pagination');
        $config['base_url'] = base_url() . $this->router->fetch_class() . '/' . $this->router->fetch_method();
        $config['total_rows'] = $this->Tickets_Model->get_many_by( 0, 0, true);
        $config['per_page'] = 10;
        $config['uri_segment'] = 3;   // this checks the uri for the number it holds 
        $offset = $this->uri->segment(3);
        $this->pagination->initialize($config);  
        $data['crtdTickets'] = $this->Tickets_Model->get_many_by($config['per_page'], $offset);
        $data['total_rows'] = $config['total_rows'];
        $data['links'] = $this->pagination->create_links();

        return $data;
    }
    
}
