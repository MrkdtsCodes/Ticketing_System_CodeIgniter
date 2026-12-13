    <?php

    /**
     * @property CI_form_validation $form_validation
     * @property Auth_Model $Auth_Model
     * @property CI_upload $upload
     * @property CI_input $input
     * @property CI_db $db
     * @property Tickets_Model $Tickets_Model
     * @property CI_session $session
     */

    class Tickets extends MY_Controller
    {

       
        // ─── HELPER: shared file upload logic ────────────────────────────────────────
        private function _handleFileUploads()
        {
            $files_uploaded = $_FILES['userfile'];
            $fileNames = [];

            if (empty($files_uploaded['name'][0])) {
                return $fileNames;
            }

            $count = count($files_uploaded['name']);
            $this->load->library('upload');

            for ($i = 0; $i < $count; $i++) {
                $_FILES['file']['name'] = $files_uploaded['name'][$i];
                $_FILES['file']['type'] = $files_uploaded['type'][$i];
                $_FILES['file']['tmp_name'] = $files_uploaded['tmp_name'][$i];
                $_FILES['file']['error'] = $files_uploaded['error'][$i];
                $_FILES['file']['size'] = $files_uploaded['size'][$i];

                $config['upload_path'] = './assets/images/ticket_attachments';
                $config['allowed_types'] = 'gif|jpg|png|jpeg|docx|ppt|pptx|zip|rar|pdf';
                $config['encrypt_name'] = TRUE;

                $this->upload->initialize($config);

                if ($this->upload->do_upload('file')) {
                    $uploadData = $this->upload->data();
                    $fileNames[] = [
                        'origName' => $uploadData['orig_name'],
                        'encryptedName' => $uploadData['file_name']
                    ];
                } else {
                    log_message('error', $this->upload->display_errors());
                }
            }

            return $fileNames;
        }


        // ─── CREATE TICKET ───────────────────────────────────────────────────────────

        public function CrtTickets()
        {
            $this->require_permission('tickets.create');
            $this->form_validation->set_rules('ticket_title', 'Title', 'required');
            $this->form_validation->set_rules('ticket_body', 'Description', 'required');
            $this->form_validation->set_rules('departments', 'Category', 'required');

            if ($this->form_validation->run()) {
                $fileNames = $this->_handleFileUploads();
                $result = $this->Tickets_Model->insrtCrtdTicket($fileNames);

                if ($result['status'] === TRUE) {
                    $this->session->set_flashdata('success', $result['message']);
                    redirect('tickets/send');
                } else {
                    $data['error'] = $result['message'];
                    $data['departments'] = $this->Tickets_Model->getDprtmnts();
                    $this->load->view('pages/navbar', $data);
                    $this->load->view('pages/create_tickets', $data);
                }
            } else {
                $data['departments'] = $this->Tickets_Model->getDprtmnts();
                $this->load->view('pages/navbar');
                $this->load->view('pages/create_tickets', $data);
            }
        }


        // ─── VIEW SINGLE TICKET (view/edit page) ─────────────────────────────────────

        public function Viewtckts($tcktID)
        {
            $this->require_permission('tickets.view');
            $data['tckt_details'] = $this->Tickets_Model->getViewTckts($tcktID);
            $data['departments'] = $this->Tickets_Model->getDprtmnts();
            $this->load->view('pages/navbar');
            $this->load->view('pages/view_tickets', $data);
        }


        // ─── UPDATE TICKET ───────────────────────────────────────────────────────────

        public function UpdateTckts($tcktID)
        {
            $this->require_permission('tickets.edit');
            $this->form_validation->set_rules('ticket_title', 'Title', 'required');
            $this->form_validation->set_rules('ticket_body', 'Description', 'required');
            $this->form_validation->set_rules('departments', 'Category', 'required');
            $this->form_validation->set_rules('priority', 'Priority', 'required');

            if ($this->form_validation->run()) {
                $fileNames = $this->_handleFileUploads();
                $result = $this->Tickets_Model->getUpdateTckts($tcktID, $fileNames);

                if ($result['status'] === TRUE) {
                    $this->session->set_flashdata('success', $result['message']);
                    redirect('tickets/view/' . $tcktID);
                } else {
                    $data['tckt_details'] = $this->Tickets_Model->getViewTckts($tcktID);
                    $data['error'] = $result['message'];
                    $data['departments'] = $this->Tickets_Model->getDprtmnts();
                    $this->load->view('pages/navbar', $data);
                    $this->load->view('pages/view_tickets', $data);
                }
            } else {
                $data['tckt_details'] = $this->Tickets_Model->getViewTckts($tcktID);
                $data['departments'] = $this->Tickets_Model->getDprtmnts();
                $this->load->view('pages/navbar');
                $this->load->view('pages/view_tickets', $data);
            }
        }


        // ─── UPDATE STATUS ───────────────────────────────────────────────────────────

        public function updateStatus($status, $id)
        {
            $this->require_permission('tickets.approve');
            $priority = $this->input->post('modal_priority');
            $this->Tickets_Model->updateStatus($status, $id, $priority);
            $this->session->set_flashdata('success', 'Ticket status updated to ' . $status . '.');
            redirect('tickets/details/view/' . $id);
        }

        public function updatePriorityAndStatus($status,$priority, $id)
        {
            $this->require_permission('tickets.approve');
            $data = [
                'status'   => $status,
                'priority' => $priority,
            ];

            $this->db->where('id', $id);
            $this->db->update('tickets', $data);
            redirect('tickets/details/view/' . $id);
        }

        public function updateStatusReject($id)
        {
            $this->require_permission('tickets.reject');
            $this->Tickets_Model->updatedStatusReject('Rejected', $id);
            $this->session->set_flashdata('success', 'Ticket has been rejected.');
            redirect('tickets/all');
        }


        // ─── TICKET DETAILS PAGE ─────────────────────────────────────────────────────

        public function returnticketDetails($id)
        {
            $this->require_permission('tickets.view');
            $data['tckt_details'] = $this->Tickets_Model->getData_for_ticket_details($id);
            $dept_id = $data['tckt_details']['department_id'];

            $data['departments'] = $this->Tickets_Model->getDprtmnts();
            $data['comments'] = $this->Tickets_Model->get_ticket_comments($id);
            $data['attachments'] = $this->Tickets_Model->get_ticket_attachments($id);
            $data['employees'] = $this->Tickets_Model->getEmployee($dept_id);

            $this->load->view('pages/navbar');
            $this->load->view('pages/ticket_details', $data);
        }

        // ─── AJAX: load employees for modal dropdown ──────────────────────────────────

        public function getEmployees($dept_id)
        {
            $this->require_permission('tickets.assign');
            $data['employees'] = $this->Tickets_Model->getEmployee($dept_id);
            $this->load->view('pages/navbar');
            $this->load->view('pages/ticket_details', $data);
        }

        public function getEmployeesForModal($dept_id)
        {
            $this->require_permission('tickets.assign', true);
            $data = $this->Tickets_Model->getEmployeeForMDL($dept_id);
            echo json_encode($data);
        }


        // ─── POST COMMENT ─────────────────────────────────────────────────────────────

        public function postComment($ticket_id)
        {
            $this->require_permission('tickets.comment');
            $this->form_validation->set_rules('comment_body', 'Comment', 'required|trim');

            if ($this->form_validation->run()) {
                $result = $this->Tickets_Model->insert_comment($ticket_id);

                if ($result) {
                    $this->session->set_flashdata('success', 'Comment posted.');
                } else {
                    $this->session->set_flashdata('error', 'Failed to post comment.');
                }
            } else {
                $this->session->set_flashdata('error', validation_errors());
            }

            redirect('tickets/details/view/' . $ticket_id);
        }


        // ─── ASSIGN EMPLOYEE (first-time, INSERT into ticket_assigned) ────────────────

        public function assignEmployee($ticket_id)
        {
            $this->require_permission('tickets.assign');
            $employee_ids = $this->input->post('employeename');

            if (!empty($employee_ids)) {
                $this->Tickets_Model->assignEmployee($ticket_id, $employee_ids);
                $this->session->set_flashdata('success', 'Employee assigned successfully.');
            } else {
                $this->session->set_flashdata('error', 'Please choose an employee.');
            }

            redirect('tickets/details/view/' . $ticket_id);
        }


        // ─── REASSIGN DEPARTMENT (resets ticket back to For Approval, clears assignees) ──

        public function reassignDepartment($ticket_id)
        {
            $this->require_permission('tickets.reassign_department');
            $department_id = (int) $this->input->post('department');

            // Guard: department_id must be a valid non-zero integer
            if (empty($department_id)) {
                $this->session->set_flashdata('error', 'Please select a valid department.');
                redirect('tickets/details/view/' . $ticket_id);
                return;
            }

            $this->Tickets_Model->reassignDepartment($ticket_id, $department_id);
            $this->session->set_flashdata('success', 'Department re-assigned successfully. Ticket is back for approval.');
            redirect('tickets/details/view/' . $ticket_id);
        }


        // ─── REASSIGN EMPLOYEE ONLY (swap assigned employees, keep department + status) ──

        public function reassignEmployeeOnly($ticket_id)
        {
            $this->require_permission('tickets.reassign_employee');
            $employee_ids  = $this->input->post('employeename');
            $department_id = (int) $this->input->post('department_id');

            if (!empty($employee_ids)) {
                $this->Tickets_Model->reassignEmployeeOnly($ticket_id, $employee_ids, $department_id);
                $this->session->set_flashdata('success', 'Employee re-assigned successfully.');
            } else {
                $this->session->set_flashdata('error', 'Please choose at least one employee.');
            }

            redirect('tickets/details/view/' . $ticket_id);
        }


        // ─── START WORKING → set status to On Going ───────────────────────────────────

        public function strtWrking($tckt_id)
        {
            $this->require_permission('tickets.move_status', true);
            $result = $this->Tickets_Model->StrtSts($tckt_id);

            if ($result === TRUE) {
                echo json_encode(['result' => $result]);
                return;
            }

            $this->session->set_flashdata('error', 'Something went wrong.');
            redirect('tickets/details/view/' . $tckt_id);
        }

        // ─── TICKETS TABLE REFACTORED ───────────────────────────────────

        public function refactoredTckttables()
        {

            $data['tickets'] = $this->Tickets_Model->getTickets();
            $this->load->view('pages/navbar');
            $this->load->view('pages/refactsTckttable', $data);

            $this->load->library('pagination');

            $config['base_url'] = 'http://localhost/Projects/TICKETING_SYSTEM/';
            $config['total_rows'] = 200;
            $config['per_page'] = 20;

            $this->pagination->initialize($config);

            echo $this->pagination->create_links();
        }

        public function testing(){

            $getData = true;

            if ($getData === true) {
                echo json_encode(['result' => $getData]);
                return;
            }
        }

        public function pagination_pages($lims, $offs)
        {
            $data = $this->Tickets_Model->paginations($lims, $offs);

            if ($data){
                echo json_encode(['result' => $data]);
                return;
            }
        }

        public function pageCount(){
            $data = $this->Tickets_Model->getTickets();
            // $this->load->view('pages/navbar');
            // $this->load->view('pages/refactsTckttable', $data);

            if($data){
                echo json_encode($data);
                return; 
            }
        
        }

        public function getallForPagination()
        {
            $data = $this->Tickets_Model->getallForPagination();

            if($data){
                echo json_encode($data); 
                //turns the php data to JSON sino ba si json siya ba si json tatum?
                return; 
            }
        
        }

        // public function getDataexample(){
        //      $data = $this->Tickets_Model->();
        // }

        public function controller_for_batch_update()
        {
            if (!$this->input->is_ajax_request()) {
                show_404();
            }

            $data = $this->input->post('data');
            // $data = ['adxyz' => ['name' => 'sadfsdfsd', 'email' => ..., ...], 'abcd' => [...]]

            if (empty($data)) {
                $this->output
                    ->set_status_header(400)
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['status' => 'error', 'message' => 'No data received']));
                return;
            }

            foreach ($data as $student_id => $student) {
                // save/update each student row here
            }

            $response = ['status' => 'success'];

            $this->output
                ->set_content_type('application/json');
        }

        public function applyTicketFilters($limit = 0, $stats = 'on going'){
            $post = [];
            // $post =[
            //     'limit' => 15
            // ];
            // if (!$this->input->is_ajax_request()) {
            //     show_404();
            // }
            $post['where'] = [
                'status' => $stats
            ];

            $data['crtdTickets'] = $this->Tickets_Model->get_many_by($limit);
            $this->load->view('pages/tickets/posts', $data);
        }

        public function filter_tickets(){
            $this->require_permission('tickets.view');
            $post = $this->input->post();
            $params = [];

            if(!empty($post['formObjct']['status'])){
                $params['f_status'] = $post['formObjct']['status'];

                if($post['formObjct']['status'] === "assigned"){
                    $params['where'] = "EXISTS (SELECT 1 FROM ticket_assigned WHERE ticket_assigned.ticket_id = tickets.id)";
                }
            }

            if(!empty($post['formObjct']['priority'])){
                $params['f_priority'] = $post['formObjct']['priority'];
            }

            // print_r($params);
            // die();
            $offset = $this->input->post('offset');
            $data = $this->createPagination($params, $offset);

            $this->load->view('pages/tickets/posts', $data);
        }

        public function ticket_creation(){
            $this->require_permission('tickets.create', true);
            
            if($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return 'This only accepts post request';
            }
            $post = $this->input->post();

            $result = $this->Tickets_Model->create_new_ticket($post);


            if ($result['status'] === TRUE) {
                echo $result['message'];
            } else {
                echo $result['message'];
            }
        }


        //view from ticket table
        public function view($ticketId){
            $this->require_permission('tickets.view');

            $api_result = [];
            //validations
            if(! $ticketId){
                return $api_result = [
                    'message' => "Transaction ID is not Defined"
                ];
            }

            $data['ticket_data'] = $this->Tickets_Model->get_by($ticketId);
            $this->load->view('pages/view_ticket/index', $data);
        }
        
        public function approvedTicket(){
            $this->require_permission('tickets.approve', true);
            $post =[];

            if(isset($_POST['ticket_status'])){
                $post['status'] = $_POST['ticket_status'];
            }

            if(isset($_POST['ticket_id'])){
                $post['ticket_id'] = $_POST['ticket_id'];
            }

            if(isset($_POST['ticket_priority'])){
                $post['priority'] = $_POST['ticket_priority'];
            }

            //ipasa sa model
            $result = $this->Tickets_Model->update_status($post);
            // var_dump($result);
            if ($result['flag'] == 3) {
                $this->session->set_flashdata('success', $result['message']);
                echo json_encode(['status' => "approved"]);
            } else if ($result['flag'] == 2) {
                $this->session->set_flashdata('success', $result['message']);
                echo json_encode(['status' => "no_changes"]);
            } else {
                $this->session->set_flashdata('success', 'The ticket could not be approved. Please try again or contact support.');
                echo json_encode(['status' => "failed"]);
            }
        }

        public function new_view(){
            $this->load->view('pages/view_ticket/index');
        }
        
        private function createPagination($params = [], $offset = null){

            if ($offset === null) {
                $offset = $this->uri->segment(3);
            }
            $offset = (int) $offset;

            $this->load->library('pagination');
            $config['base_url'] = base_url() . 'Pages' . '/' . 'dipslay_all_tickets';
            $config['total_rows'] = $this->Tickets_Model->get_many_by(0, 0, true, '', 'Desc', $params);
            $config['per_page'] = 10;
            $config['uri_segment'] = 3;
            $config['cur_page'] = $offset; 

            $this->pagination->initialize($config);

            $data['crtdTickets'] = $this->Tickets_Model->get_many_by($config['per_page'], $offset, false, "", 'Desc', $params);
            $data['total_rows'] = $config['total_rows'];
            $data['links'] = $this->pagination->create_links();

            return $data;
        }

        public function assign_emp()
        {
            $this->require_permission('tickets.assign', true);
            $data = json_decode(file_get_contents('php://input'), true);

            if (empty($data)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'No data received'
                ]);
                return;
            }

            $result = $this->Tickets_Model->assign_empl($data);

            if (!$result) {
                echo json_encode([
                    'success' => false,
                    'message' => 'There was a problem assigning employees.'
                ]);
                return;
            }

            echo json_encode([
                'success' => true,
                'assigned' => count($data),
                'message' => 'Assigned successfully!'
            ]);
        }

        public function move_status()
        {
            $this->require_permission('tickets.move_status', true);
            $data      = json_decode(file_get_contents('php://input'), true);
            
            $ticket_id = (int) ($data['payload']['tid'] ?? 0);
            $target    = trim($data['payload']['stage'] ?? '');

            if ($ticket_id <= 0 || $target === '') {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_output(json_encode([
                        'success' => false,
                        'message' => 'Missing ticket id or status'
                    ]));
            }

            $result = $this->Tickets_Model->move_status($ticket_id, $target);

            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode($result));
        }
    }  
