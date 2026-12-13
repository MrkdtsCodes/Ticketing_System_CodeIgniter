<?php

class Tickets_Model extends CI_Model
{

    // ─── PRIVATE: LOG TICKET HISTORY ─────────────────────────────────────────────
    // Call this after every change to the tickets table.
    // It only inserts if the value actually changed.

    private function dd($array = []){
        echo '<pre>';
        print_r($array);
        echo '</pre>';

        exit;
    }

    private function _logHistory($ticket_id, $field, $old_value, $new_value)
    {
        // skip if nothing actually changed
        if ((string)$old_value === (string)$new_value) return;

        $data = [
            'ticket_id'     => $ticket_id,
            'field_changed' => $field,
            'old_value'     => $old_value,
            'new_value'     => $new_value,
            'changed_by'    => $this->session->userdata('user_id'),
        ];

        $this->db->insert('tickets_history', $data);
    }


    // ─── PRIVATE: GET OLD TICKET VALUES (read before write) ──────────────────────

    private function _getOldTicket($ticket_id)
    {
        return $this->db
            ->where('id', $ticket_id)
            ->get('tickets')
            ->row_array();
    }


    // ─── BASE QUERY ──────────────────────────────────────────────────────────────

    private function _baseTicketQuery()
    {
        $this->db->select("
            tickets.id,
            CONCAT('TCK-', LPAD(tickets.id, 5, '0')) AS ticket_code,
            tickets.department_id,
            department.dept_name as department_name,
            tickets.title,
            tickets.body,
            tickets.priority,
            CASE
                WHEN tickets.status = 'approved' THEN 'Approved'
                WHEN tickets.status = 'for_approval' THEN 'For Approval'
                WHEN tickets.status = 'assigned' THEN 'Assigned'
                WHEN tickets.status = 'on_going' THEN 'On-Going'
                WHEN tickets.status = 'for_testing' THEN 'For Testing'
                WHEN tickets.status = 'rejected' THEN 'Rejected'
                WHEN tickets.status = 'closed' THEN 'Closed'
            END as status,
            tickets.created_at,
            tickets.updated_at,
            department.dept_name,
            ticket_assigned.date_assigned,
            ticket_assigned.date_update,
            DATEDIFF(NOW(), tickets.created_at) AS Ticket_Age,
            TIMEDIFF(NOW(), tickets.created_at) AS Ticket_time,
            CONCAT(author_details.firstname, ' ', author_details.lastname) AS author_fullname,
            COUNT(ticket_assigned.ticket_id) as count_author_id,
            GROUP_CONCAT(assignee_details.firstname, ' ', assignee_details.lastname SEPARATOR ', ') AS assigned_employees
        ", FALSE);

        $this->db->from('tickets');

        // Author chain
        $this->db->join('account AS author_account', 'tickets.author_id = author_account.id', 'left');
        $this->db->join('employee_details AS author_details', 'author_account.emp_id = author_details.id', 'left');

        // Assignee chain
        $this->db->join('ticket_assigned', 'tickets.id = ticket_assigned.ticket_id', 'left');
        $this->db->join('account AS assignee_account', 'ticket_assigned.assigned_to = assignee_account.id', 'left');
        $this->db->join('employee_details AS assignee_details', 'assignee_account.emp_id = assignee_details.id', 'left');

        $this->db->join('department', 'tickets.department_id = department.id', 'left');
        $this->db->group_by('tickets.id');
        $this->db->order_by('tickets.created_at','DESC');
    }

    public function get_many_by($limit = 0, $offset = 0, $count = false, $order_by='', $sort_by='Desc', $params = [])
    {
        // echo "limit is: ". $limit;
        // echo '<br>';
        // echo '<br>';
        // echo "offset is: ".$offset;
        $this->_baseTicketQuery();

        if (!empty($params['f_status'])) {
            $this->db->where('tickets.status', $params['f_status']);
        }

        if(!empty($params['where'])){
            $this->db->where($params['where'], NULL, FALSE);
        }

        if (!empty($params['f_priority'])) {
            $this->db->where('tickets.priority', $params['f_priority']);
        }

        if($count){
           return $this->db->count_all_results();
        }

        if($limit != 0){
           $this->db->limit($limit, $offset);
        };

        return $this->db->get()->result_array();
    
    }

    public function filter_params($params = []){

        if(isset($params['f_status']) && isset($params['f_status'])){
            $params['where'] = $this->db->where('tickets.status', $params['f_status']);
        }

        if(isset($params['f_priority']) && isset($params['f_priority'])){
            $params['where'] = $this->db->where('tickets.priority', $params['f_priority']);
        }

        return $params = [];
    }

    public function update_status($post){

        $update_fields = array(
            'priority' => $post['priority'],
            'status'   => $post['status'],
        );

        $result = [];

        if (empty($post) || empty($post['ticket_id'])) {
            return [
                'flag'    => 0,
                'message' => 'Ticket ID is missing.',
            ];
        }
            /*
                1 doesn't have id
                2 updated successfully
                3 already updated
            */

            if( ! $post['ticket_id']){
                return $result = ['flag' => 1, 'message' => 'Ticket ID is missing.'];
            }

            //check muna if existing yung id 

            $this->db->where('id', $post['ticket_id']);
            $this->db->where('status', 'for_approval');
            $results = $this->db->update('tickets', $update_fields);

            $rows_changed = $this->db->affected_rows();

            if ($results === FALSE) {
                return ['flag' => 0, 'message' => 'Ticket ' . $post['ticket_id'] . ' could not be approved. Please try again or contact support.'];
            }

            if ($rows_changed > 0) {
                return ['flag' => 3, 'message' => 'Ticket ' . $post['ticket_id'] . ' was approved successfully.'];
            }

            return ['flag' => 2, 'message' => 'Ticket ' . $post['ticket_id'] . ' was already updated.'];

    }


    // ─── DEPARTMENTS ─────────────────────────────────────────────────────────────

    public function getDprtmnts()
    {
        return $this->db->get('department')->result_array();
    }


    // ─── CREATE TICKET ───────────────────────────────────────────────────────────

    public function addTicketAttachments($ticket_id, $files = [])
    {
        if (empty($files) || (int) $ticket_id <= 0) {
            return true;
        }

        $rows = [];
        $now = date('Y-m-d H:i:s');
        foreach ($files as $file) {
            $rows[] = [
                'ticket_id'   => (int) $ticket_id,
                'file_name'   => $file['origName'],
                'file_path'   => 'assets/images/ticket_attachments/' . $file['encryptedName'],
                'file_type'   => strtolower((string) pathinfo($file['origName'], PATHINFO_EXTENSION)),
                'uploaded_at' => $now,
            ];
        }

        return (bool) $this->db->insert_batch('ticket_attachments', $rows);
    }

    public function create_new_ticket($post, $attachments = [])
    {
        if (empty($post)) {
            return ['status' => FALSE, 'message' => 'No data received.'];
        }

        $author_id = (int) $this->session->userdata('user_id');
        if ($author_id <= 0) {
            $author_id = 1;
        }

        $this->db->trans_start();

        $data = [
            'author_id'     => $author_id,
            'department_id' => (int) ($post['department'] ?? 0),
            'title'         => trim((string) ($post['subject'] ?? '')),
            'body'          => trim((string) ($post['description'] ?? '')),
            'status'        => 'for_approval',
        ];

        $this->db->insert('tickets', $data);
        $ticket_id = (int) $this->db->insert_id();

        if (!empty($attachments)) {
            $this->addTicketAttachments($ticket_id, $attachments);
        }

        $this->_logHistory($ticket_id, 'status', NULL, 'for_approval');

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE || $ticket_id <= 0) {
            return [
                'status'  => FALSE,
                'message' => "We couldn't create your ticket. Please review your details and try again.",
            ];
        }

        $ticket_code = 'TCK-' . str_pad($ticket_id, 5, '0', STR_PAD_LEFT);
        return [
            'status'      => TRUE,
            'ticket_id'   => $ticket_id,
            'ticket_code' => $ticket_code,
            'message'     => 'Ticket created! Code: ' . $ticket_code,
        ];
    }

    public function insrtCrtdTicket($filename){
        $author_id = (int) $this->session->userdata('user_id');

        $this->db->trans_start();

        $data = [
            'author_id'     => $author_id,
            'department_id' => (int) $this->input->post('departments'),
            'title'         => trim((string) $this->input->post('ticket_title')),
            'body'          => trim((string) $this->input->post('ticket_body')),
            'status'        => 'for_approval',
        ];

        $this->db->insert('tickets', $data);
        $ticket_id = (int) $this->db->insert_id();

        if (!empty($filename)) {
            $this->addTicketAttachments($ticket_id, $filename);
        }

        // ── LOG: ticket created ──
        $this->_logHistory($ticket_id, 'status', NULL, 'for_approval');

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return ['status' => FALSE, 'message' => "We couldn't create your ticket. Please review your details and try again."];
        }

        $ticket_code = 'TCK-' . str_pad($ticket_id, 5, '0', STR_PAD_LEFT);
        return ['status' => TRUE, 'message' => 'Ticket created! Code: ' . $ticket_code];
    }


    // ─── GET ALL TICKETS ─────────────────────────────────────────────────────────

    public function getTickets()
    {
        $this->_baseTicketQuery();
        return $this->db->get()->result_array();
    }


    // ─── GET SINGLE TICKET (view/edit page) ──────────────────────────────────────

    public function get_by($tcktID)
    {
        $this->_baseTicketQuery();
        $this->db->where('tickets.id', $tcktID);
        return $this->db->get()->row_array();
    }


    // ─── GET TICKET DETAILS (detail page) ────────────────────────────────────────

    public function getData_for_ticket_details($id)
    {
        $this->_baseTicketQuery();
        $this->db->where('tickets.id', $id);
        return $this->db->get()->row_array();
    }


    // ─── UPDATE TICKET ───────────────────────────────────────────────────────────

    public function getUpdateTckts($tcktID, $fileNames)
    {
        // ── read OLD values before update ──
        $old = $this->_getOldTicket($tcktID);

        $this->db->trans_start();

        $data = [
            'department_id' => $this->input->post('departments'),
            'title'         => $this->input->post('ticket_title'),
            'body'          => $this->input->post('ticket_body'),
            'priority'      => $this->input->post('priority'),
            'status'        => $this->input->post('status')
        ];

        $this->db->where('id', $tcktID);
        $this->db->update('tickets', $data);

        if (!empty($fileNames)) {
            foreach ($fileNames as $file) {
                $attachment = [
                    'ticket_id'   => $tcktID,
                    'file_name'   => $file['origName'],
                    'file_path'   => 'assets/images/ticket_attachments/' . $file['encryptedName'],
                    'file_type'   => pathinfo($file['origName'], PATHINFO_EXTENSION),
                    'uploaded_at' => date('Y-m-d H:i:s')
                ];
                $this->db->insert('ticket_attachments', $attachment);
            }
        }

        // ── LOG: what changed ──
        $this->_logHistory($tcktID, 'status',        $old['status'],        $this->input->post('status'));
        $this->_logHistory($tcktID, 'priority',      $old['priority'],      $this->input->post('priority'));
        $this->_logHistory($tcktID, 'department_id', $old['department_id'], $this->input->post('departments'));

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return ['status' => FALSE, 'message' => "We couldn't update your ticket. Please review your details and try again."];
        }

        $ticket_code = 'TCK-' . str_pad($tcktID, 5, '0', STR_PAD_LEFT);
        return ['status' => TRUE, 'message' => 'Ticket updated! Code: ' . $ticket_code];
    }


    // ─── FOR APPROVAL TICKETS ────────────────────────────────────────────────────

    public function getForApprovalTickets()
    {
        $this->_baseTicketQuery();
        $this->db->where('tickets.status', 'For Approval');
        return $this->db->get()->result_array();
    }


    // ─── UPDATE STATUS (approve with priority) ────────────────────────────────────

    public function updateStatus($status, $id, $priority)
    {
        // ── read OLD values before update ──
        $old = $this->_getOldTicket($id);

        $data = [
            'priority' => $priority,
            'status'   => $status,
        ];

        $this->db->where('id', $id);
        $this->db->update('tickets', $data);

        // ── LOG: status and priority changed ──
        $this->_logHistory($id, 'status',   $old['status'],   $status);
        $this->_logHistory($id, 'priority', $old['priority'], $priority);
    }


    // ─── UPDATE STATUS: REJECT ────────────────────────────────────────────────────

    public function updatedStatusReject($status, $id)
    {
        // ── read OLD values before update ──
        $old = $this->_getOldTicket($id);

        $data = [
            'status'   => $status,
            'priority' => null,
        ];

        $this->db->where('id', $id);
        $this->db->update('tickets', $data);

        // ── LOG: status changed to rejected ──
        $this->_logHistory($id, 'status', $old['status'], $status);
    }


    // ─── COMMENTS ────────────────────────────────────────────────────────────────

    public function get_ticket_comments($ticket_id)
    {
        $this->db->select("
            comment.id,
            comment.comment_body,
            comment.comment_at,
            CONCAT(commenter_emp.firstname, ' ', commenter_emp.lastname) AS commenter_fullname
        ", FALSE);

        $this->db->from('comment');
        $this->db->join('account AS commenter_acc', 'comment.comment_author_id = commenter_acc.id', 'left');
        $this->db->join('employee_details AS commenter_emp', 'commenter_acc.emp_id = commenter_emp.id', 'left');
        $this->db->where('comment.ticket_id', $ticket_id);
        $this->db->order_by('comment.comment_at', 'ASC');

        return $this->db->get()->result_array();
    }

    public function insert_comment($ticket_id)
    {
        $data = [
            'ticket_id'         => $ticket_id,
            'comment_author_id' => $this->session->userdata('user_id'),
            'comment_body'      => $this->input->post('comment_body'),
            'comment_at'        => date('Y-m-d H:i:s')
        ];

        $this->db->insert('comment', $data);
        return $this->db->affected_rows() > 0;
    }


    // ─── ATTACHMENTS ─────────────────────────────────────────────────────────────

    public function get_ticket_attachments($ticket_id)
    {
        $this->db->select('id, file_name, file_path, file_type, uploaded_at');
        $this->db->from('ticket_attachments');
        $this->db->where('ticket_id', $ticket_id);
        $this->db->order_by('uploaded_at', 'DESC');

        return $this->db->get()->result_array();
    }


    // ─── GET EMPLOYEES ────────────────────────────────────────────────────────────

    public function getEmployee($dept_id)
    {
        $this->db->select("
            account.id AS account_id,
            CONCAT(employee_details.firstname, ' ', employee_details.lastname) AS employee_fullname,
            department.dept_name,
            department.id,
            employee_details.id AS employee_id
        ", FALSE);

        $this->db->from('account');
        $this->db->join('employee_details', 'account.emp_id = employee_details.id', 'left');
        $this->db->join('department', 'account.dept_id = department.id', 'left');
        $this->db->where('account.dept_id', $dept_id);
        return $this->db->get()->result_array();
    }

    public function getEmployeeForMDL($dept_id)
    {
        $this->db->select("
            account.id AS account_id,
            CONCAT(employee_details.firstname, ' ', employee_details.lastname) AS employee_fullname,
            department.dept_name,
            department.id,
            employee_details.id AS employee_id
        ", FALSE);

        $this->db->from('account');
        $this->db->join('employee_details', 'account.emp_id = employee_details.id', 'left');
        $this->db->join('department', 'account.dept_id = department.id', 'left');
        $this->db->where('account.dept_id', $dept_id);
        return $this->db->get()->result_array();
    }

    public function assign_empl($data = [])
    {
        // $this->dd($data);
        $assigned_emp = [];

        $this->db->trans_start();
        
            foreach($data as $employees => $employees_list){
                foreach ($employees_list as $list => $value){
                    array_push($assigned_emp, 
                        [
                            'ticket_id' => $value['ticket_id'],
                            'assigned_by' => $value['account_id'],
                            'assigned_to' => $value['employee_id']
                        ]
                    );
                }
            }
        // $this->dd($assigned_emp);
        $inserted = $this->db->insert_batch('ticket_assigned', $assigned_emp);
        // $result = $this->db->affected_rows() > 0;
        // print_r($assigned_emp);
        // print_r("insert result ". $inserted);
        
        if($inserted){
            //since sa isang ticket id lang siya di na need mag for each
            $ticket_id = $assigned_emp[0]['ticket_id'];
            $assigned_status = ['status' => 'assigned'];
            $this->db->where('id',  $ticket_id);  
            $result = $this->db->update('tickets', $assigned_status);
        }

        $this->db->trans_complete();

        print_r($this->db->trans_status()   );
    }

    // ─── ASSIGN EMPLOYEE (first-time INSERT) ─────────────────────────────────────

    public function assignEmployee($ticket_id, $employee_ids)
    {
        // ── read OLD values before update ──
        $old = $this->_getOldTicket($ticket_id);

        $this->db->trans_start();

        $author_id = $this->session->userdata('user_id');

        foreach ($employee_ids as $empID) {
            $data = [
                'ticket_id'   => $ticket_id,
                'assigned_by' => $author_id,
                'assigned_to' => $empID,
            ];
            $this->db->insert('ticket_assigned', $data);
        }

        $this->db->where('id', $ticket_id);
        $this->db->update('tickets', ['status' => 'assigned']);

        // ── LOG: status changed + employees assigned ──
        $this->_logHistory($ticket_id, 'status',   $old['status'], 'assigned');
        $this->_logHistory($ticket_id, 'assignee', 'Unassigned',   implode(', ', $employee_ids));

        $this->db->trans_complete();

        return $this->db->trans_status();
    }
    
    // ─── REASSIGN DEPARTMENT ──────────────────────────────────────────────────────

    public function reassignDepartment($ticket_id, $department_id)
    {
        // ── read OLD values before update ──
        $old = $this->_getOldTicket($ticket_id);

        $this->db->trans_start();

        $data = [
            'department_id' => $department_id,
            'priority'      => NULL,
            'status'        => 'For Approval',
        ];

        $this->db->where('id', $ticket_id);
        $this->db->update('tickets', $data);

        $this->db->where('ticket_id', $ticket_id);
        $this->db->delete('ticket_assigned');

        // ── LOG: department and status changed ──
        $this->_logHistory($ticket_id, 'department_id', $old['department_id'], $department_id);
        $this->_logHistory($ticket_id, 'status',        $old['status'],        'For Approval');

        $this->db->trans_complete();

        return $this->db->trans_status();
    }


    // ─── REASSIGN EMPLOYEE ONLY ───────────────────────────────────────────────────

    public function reassignEmployeeOnly($ticket_id, $employee_ids, $department_id)
    {
        $author_id = $this->session->userdata('user_id');

        $this->db->trans_start();

        $this->db->where('ticket_id', $ticket_id);
        $this->db->delete('ticket_assigned');

        foreach ($employee_ids as $empID) {
            $data = [
                'ticket_id'   => $ticket_id,
                'assigned_by' => $author_id,
                'assigned_to' => $empID,
            ];
            $this->db->insert('ticket_assigned', $data);
        }

        $this->db->where('id', $ticket_id);
        $this->db->update('tickets', ['status' => 'Assigned']);

        // ── LOG: assignee swapped ──
        $this->_logHistory($ticket_id, 'assignee', 'Previous assignee(s)', implode(', ', $employee_ids));

        $this->db->trans_complete();

        return $this->db->trans_status();
    }


    // ─── START WORKING → On Going ────────────────────────────────────────────────

    public function StrtSts($tckt_id)
    {
        // ── read OLD values before update ──
        $old = $this->_getOldTicket($tckt_id);

        $data = ['status' => 'On Going'];

        $this->db->where('id', $tckt_id);
        $result = $this->db->update('tickets', $data);

        // ── LOG: status changed to On Going ──
        $this->_logHistory($tckt_id, 'status', $old['status'], 'On Going');

        return $result;
    }


    // ─── GET TICKET HISTORY (for modal) ──────────────────────────────────────────

    public function getTicketHistory($ticket_id)
    {
        $this->db->select("
            tickets_history.field_changed,
            tickets_history.old_value,
            tickets_history.new_value,
            tickets_history.changed_at,
            CONCAT(emp.firstname, ' ', emp.lastname) AS changed_by_name
        ", FALSE);

        $this->db->from('tickets_history');
        $this->db->join('account',                'tickets_history.changed_by = account.id',  'left');
        $this->db->join('employee_details emp',   'account.emp_id = emp.id',                  'left');
        $this->db->where('tickets_history.ticket_id', $ticket_id);
        $this->db->order_by('tickets_history.changed_at', 'DESC');

        return $this->db->get()->result_array();
    }

    public function paginations($lims, $offs){
        $limit = $lims;
        $offset = $offs;

        $this->_baseTicketQuery();

        $this->db->LIMIT($limit);
        $this->db->OFFSET($offset);
        return $this->db->get()->result_array();

    }

    public function getallForPagination(){
        $this->_baseTicketQuery();
        return $this->db->get()->result_array();
    }

    public function move_status($ticket_id, $target)
    {
        // allowed moves: current status => next status
        $rules = [
            'assigned'    => 'on_going',
            'on_going'    => 'for_testing',
            'for_testing' => 'closed',
        ];

        $ticket = $this->db->select('status')
                        ->where('id', $ticket_id)
                        ->get('tickets')
                        ->row_array();

        if (!$ticket) {
            return ['success' => false, 'message' => 'Ticket not found'];
        }

        $current = $ticket['status'];

        if (!isset($rules[$current]) || $rules[$current] !== $target) {
            return ['success' => false, 'message' => "Cannot move from $current to $target"];
        }

        $this->db->where('id', $ticket_id)
                ->update('tickets', ['status' => $target]);

        if ($this->db->affected_rows() < 1) {
            return ['success' => false, 'message' => 'Update failed'];
        }

        return ['success' => true, 'status' => $target];
    }

    // ─── DASHBOARD METRICS (DYNAMIC) ─────────────────────────────────────────────

    private function _normalizedStatusSql($col = 'tickets.status')
    {
        return "LOWER(REPLACE(REPLACE(TRIM(COALESCE($col, '')), '-', '_'), ' ', '_'))";
    }

    private function _resolveDashboardRange($range)
    {
        $now = new DateTimeImmutable('now');
        $todayEnd = $now->format('Y-m-d 23:59:59');

        switch ($range) {
            case '7d':
                $days = 7;
                $start = $now->modify('-6 days')->setTime(0, 0, 0);
                $prevStart = $start->modify('-7 days');
                $prevEnd = $start->modify('-1 second');
                return [
                    'key'        => '7d',
                    'label'      => 'Last 7 days',
                    'start'      => $start->format('Y-m-d H:i:s'),
                    'end'        => $todayEnd,
                    'prev_start' => $prevStart->format('Y-m-d H:i:s'),
                    'prev_end'   => $prevEnd->format('Y-m-d H:i:s'),
                    'granularity'=> 'day',
                    'buckets'    => $days,
                    'start_dt'   => $start,
                ];
            case '90d':
                $start = $now->modify('-89 days')->setTime(0, 0, 0);
                $prevStart = $start->modify('-90 days');
                $prevEnd = $start->modify('-1 second');
                return [
                    'key'        => '90d',
                    'label'      => 'Last 90 days',
                    'start'      => $start->format('Y-m-d H:i:s'),
                    'end'        => $todayEnd,
                    'prev_start' => $prevStart->format('Y-m-d H:i:s'),
                    'prev_end'   => $prevEnd->format('Y-m-d H:i:s'),
                    'granularity'=> 'week',
                    'buckets'    => 13,
                    'start_dt'   => $start,
                ];
            case '6m':
                $start = (new DateTimeImmutable('first day of -5 months'))->setTime(0, 0, 0);
                $prevStart = $start->modify('-6 months');
                $prevEnd = $start->modify('-1 second');
                return [
                    'key'        => '6m',
                    'label'      => 'Last 6 months',
                    'start'      => $start->format('Y-m-d H:i:s'),
                    'end'        => $todayEnd,
                    'prev_start' => $prevStart->format('Y-m-d H:i:s'),
                    'prev_end'   => $prevEnd->format('Y-m-d H:i:s'),
                    'granularity'=> 'month',
                    'buckets'    => 6,
                    'start_dt'   => $start,
                ];
            case '1y':
                $start = (new DateTimeImmutable('first day of -11 months'))->setTime(0, 0, 0);
                $prevStart = $start->modify('-12 months');
                $prevEnd = $start->modify('-1 second');
                return [
                    'key'        => '1y',
                    'label'      => 'Last 12 months',
                    'start'      => $start->format('Y-m-d H:i:s'),
                    'end'        => $todayEnd,
                    'prev_start' => $prevStart->format('Y-m-d H:i:s'),
                    'prev_end'   => $prevEnd->format('Y-m-d H:i:s'),
                    'granularity'=> 'month',
                    'buckets'    => 12,
                    'start_dt'   => $start,
                ];
            case 'all':
                return [
                    'key'        => 'all',
                    'label'      => 'All time',
                    'start'      => null,
                    'end'        => null,
                    'prev_start' => null,
                    'prev_end'   => null,
                    'granularity'=> 'month',
                    'buckets'    => 6,
                    'start_dt'   => (new DateTimeImmutable('first day of -5 months'))->setTime(0, 0, 0),
                ];
            case '30d':
            default:
                $days = 30;
                $start = $now->modify('-29 days')->setTime(0, 0, 0);
                $prevStart = $start->modify('-30 days');
                $prevEnd = $start->modify('-1 second');
                return [
                    'key'        => '30d',
                    'label'      => 'Last 30 days',
                    'start'      => $start->format('Y-m-d H:i:s'),
                    'end'        => $todayEnd,
                    'prev_start' => $prevStart->format('Y-m-d H:i:s'),
                    'prev_end'   => $prevEnd->format('Y-m-d H:i:s'),
                    'granularity'=> 'day',
                    'buckets'    => $days,
                    'start_dt'   => $start,
                ];
        }
    }

    private function _applyDashboardFilters($start, $end, $department_id, $dateCol = 'tickets.created_at')
    {
        if (!empty($department_id)) {
            $this->db->where('tickets.department_id', (int) $department_id);
        }
        if ($start !== null) {
            $this->db->where($dateCol . ' >= ' . $this->db->escape($start), NULL, FALSE);
        }
        if ($end !== null) {
            $this->db->where($dateCol . ' <= ' . $this->db->escape($end), NULL, FALSE);
        }
    }

    private function _computePctDelta($current, $previous)
    {
        if ($previous === null) {
            return null;
        }
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        return (int) round((($current - $previous) / $previous) * 100);
    }

    public function getDashboardMetrics($range = '30d', $department_id = null)
    {
        $window = $this->_resolveDashboardRange($range);
        $deptId = (!empty($department_id) && is_numeric($department_id)) ? (int) $department_id : null;
        $statusExpr = $this->_normalizedStatusSql('tickets.status');

        // 1. Status counts (current period)
        $this->db->select("$statusExpr AS norm_status, COUNT(*) AS total", FALSE);
        $this->db->from('tickets');
        $this->_applyDashboardFilters($window['start'], $window['end'], $deptId);
        $this->db->group_by('norm_status');
        $statusRows = $this->db->get()->result_array();

        $statusCounts = [
            'for_approval' => 0,
            'approved'     => 0,
            'assigned'     => 0,
            'on_going'     => 0,
            'for_testing'  => 0,
            'closed'       => 0,
            'rejected'     => 0,
        ];
        foreach ($statusRows as $row) {
            $k = $row['norm_status'];
            if (array_key_exists($k, $statusCounts)) {
                $statusCounts[$k] = (int) $row['total'];
            }
        }

        $totalTickets = array_sum($statusCounts);
        $closedCount  = $statusCounts['closed'];
        $rejectedCount = $statusCounts['rejected'];
        $openCount    = $totalTickets - $closedCount - $rejectedCount;
        $inProgressCount = $statusCounts['approved'] + $statusCounts['assigned'] + $statusCounts['on_going'] + $statusCounts['for_testing'];
        $resolutionRate = $totalTickets > 0 ? round(($closedCount / $totalTickets) * 100, 1) : 0.0;

        // 2. Previous period counts for deltas
        $prevTotal = null;
        $prevClosed = null;
        $prevForApproval = null;
        $prevOpen = null;
        if ($window['prev_start'] !== null) {
            $this->db->select("
                COUNT(*) AS total,
                SUM(CASE WHEN $statusExpr = 'closed' THEN 1 ELSE 0 END) AS closed_cnt,
                SUM(CASE WHEN $statusExpr = 'for_approval' THEN 1 ELSE 0 END) AS approval_cnt,
                SUM(CASE WHEN $statusExpr NOT IN ('closed', 'rejected') THEN 1 ELSE 0 END) AS open_cnt
            ", FALSE);
            $this->db->from('tickets');
            $this->_applyDashboardFilters($window['prev_start'], $window['prev_end'], $deptId);
            $prevRow = $this->db->get()->row_array();
            $prevTotal       = (int) ($prevRow['total'] ?? 0);
            $prevClosed      = (int) ($prevRow['closed_cnt'] ?? 0);
            $prevForApproval = (int) ($prevRow['approval_cnt'] ?? 0);
            $prevOpen        = (int) ($prevRow['open_cnt'] ?? 0);
        }

        // 3. Average age (days) of open tickets & unassigned open count
        $this->db->select("
            AVG(TIMESTAMPDIFF(HOUR, tickets.created_at, NOW()) / 24) AS avg_open_days,
            SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM ticket_assigned ta WHERE ta.ticket_id = tickets.id) THEN 1 ELSE 0 END) AS unassigned_open
        ", FALSE);
        $this->db->from('tickets');
        $this->_applyDashboardFilters($window['start'], $window['end'], $deptId);
        $this->db->where("$statusExpr NOT IN ('closed', 'rejected')", NULL, FALSE);
        $healthRow = $this->db->get()->row_array();

        // 4. Time-series (Created vs Closed)
        $series = $this->_buildTicketTimeSeries($window, $deptId, $statusExpr);

        // 5. Priority breakdown
        $this->db->select("LOWER(TRIM(COALESCE(tickets.priority, ''))) AS norm_priority, COUNT(*) AS total", FALSE);
        $this->db->from('tickets');
        $this->_applyDashboardFilters($window['start'], $window['end'], $deptId);
        $this->db->group_by('norm_priority');
        $prioRows = $this->db->get()->result_array();

        $priorityCounts = ['high' => 0, 'medium' => 0, 'low' => 0, 'unset' => 0];
        foreach ($prioRows as $row) {
            $p = $row['norm_priority'];
            if (isset($priorityCounts[$p])) {
                $priorityCounts[$p] = (int) $row['total'];
            } else {
                $priorityCounts['unset'] += (int) $row['total'];
            }
        }

        // 6. Department workload (always show all departments, with active & closed counts in range)
        $deptDateCond = '';
        $bindings = [];
        if ($window['start'] !== null) {
            $deptDateCond .= ' AND tickets.created_at >= ?';
            $bindings[] = $window['start'];
        }
        if ($window['end'] !== null) {
            $deptDateCond .= ' AND tickets.created_at <= ?';
            $bindings[] = $window['end'];
        }
        $deptSql = "
            SELECT
                department.id,
                department.dept_name,
                COUNT(tickets.id) AS total_tickets,
                SUM(CASE WHEN tickets.id IS NOT NULL AND $statusExpr NOT IN ('closed', 'rejected') THEN 1 ELSE 0 END) AS open_tickets,
                SUM(CASE WHEN tickets.id IS NOT NULL AND $statusExpr = 'closed' THEN 1 ELSE 0 END) AS closed_tickets,
                SUM(CASE WHEN tickets.id IS NOT NULL AND LOWER(TRIM(COALESCE(tickets.priority, ''))) = 'high' AND $statusExpr NOT IN ('closed', 'rejected') THEN 1 ELSE 0 END) AS high_open
            FROM department
            LEFT JOIN tickets ON tickets.department_id = department.id $deptDateCond
            GROUP BY department.id, department.dept_name
            ORDER BY open_tickets DESC, total_tickets DESC, department.dept_name ASC
        ";
        $deptRows = $this->db->query($deptSql, $bindings)->result_array();
        $departmentsLoad = [];
        foreach ($deptRows as $d) {
            $departmentsLoad[] = [
                'id'             => (int) $d['id'],
                'dept_name'      => $d['dept_name'],
                'total_tickets'  => (int) $d['total_tickets'],
                'open_tickets'   => (int) $d['open_tickets'],
                'closed_tickets' => (int) $d['closed_tickets'],
                'high_open'      => (int) $d['high_open'],
            ];
        }

        // 7. Recent tickets (latest 7 in current filter)
        $this->db->select("
            tickets.id,
            CONCAT('TCK-', LPAD(tickets.id, 5, '0')) AS ticket_code,
            tickets.title,
            LOWER(TRIM(COALESCE(tickets.priority, ''))) AS priority,
            $statusExpr AS status_key,
            tickets.created_at,
            tickets.updated_at,
            department.dept_name,
            CONCAT(author_details.firstname, ' ', author_details.lastname) AS author_fullname,
            COUNT(ticket_assigned.ticket_id) AS assignee_count
        ", FALSE);
        $this->db->from('tickets');
        $this->db->join('department', 'tickets.department_id = department.id', 'left');
        $this->db->join('account AS author_account', 'tickets.author_id = author_account.id', 'left');
        $this->db->join('employee_details AS author_details', 'author_account.emp_id = author_details.id', 'left');
        $this->db->join('ticket_assigned', 'tickets.id = ticket_assigned.ticket_id', 'left');
        $this->_applyDashboardFilters($window['start'], $window['end'], $deptId);
        $this->db->group_by('tickets.id');
        $this->db->order_by('tickets.created_at', 'DESC');
        $this->db->limit(7);
        $recentRows = $this->db->get()->result_array();

        $statusLabels = [
            'for_approval' => 'For Approval',
            'approved'     => 'Approved',
            'assigned'     => 'Assigned',
            'on_going'     => 'On-Going',
            'for_testing'  => 'For Testing',
            'closed'       => 'Closed',
            'rejected'     => 'Rejected',
        ];

        $recentTickets = [];
        foreach ($recentRows as $r) {
            $sk = $r['status_key'];
            $recentTickets[] = [
                'id'              => (int) $r['id'],
                'ticket_code'     => $r['ticket_code'],
                'title'           => $r['title'],
                'priority'        => $r['priority'] !== '' ? $r['priority'] : 'unset',
                'status_key'      => $sk,
                'status_label'    => $statusLabels[$sk] ?? ucwords(str_replace('_', ' ', $sk)),
                'dept_name'       => $r['dept_name'] ?? 'Unassigned',
                'author_fullname' => trim((string) ($r['author_fullname'] ?? '')) ?: 'Unknown',
                'assignee_count'  => (int) $r['assignee_count'],
                'created_at'      => $r['created_at'],
                'updated_at'      => $r['updated_at'],
            ];
        }

        // Selected department label
        $selectedDeptName = 'All departments';
        if ($deptId !== null) {
            foreach ($departmentsLoad as $d) {
                if ($d['id'] === $deptId) {
                    $selectedDeptName = $d['dept_name'];
                    break;
                }
            }
        }

        return [
            'meta' => [
                'range'             => $window['key'],
                'range_label'       => $window['label'],
                'granularity'       => $window['granularity'],
                'department_id'     => $deptId,
                'department_name'   => $selectedDeptName,
                'generated_at'      => date('c'),
                'generated_display' => date('M j, Y · g:i A'),
            ],
            'kpis' => [
                'total'                 => $totalTickets,
                'total_delta'           => $this->_computePctDelta($totalTickets, $prevTotal),
                'open'                  => $openCount,
                'open_delta'            => $this->_computePctDelta($openCount, $prevOpen),
                'for_approval'          => $statusCounts['for_approval'],
                'for_approval_delta'    => $this->_computePctDelta($statusCounts['for_approval'], $prevForApproval),
                'in_progress'           => $inProgressCount,
                'on_going'              => $statusCounts['on_going'],
                'for_testing'           => $statusCounts['for_testing'],
                'closed'                => $closedCount,
                'closed_delta'          => $this->_computePctDelta($closedCount, $prevClosed),
                'rejected'              => $rejectedCount,
                'resolution_rate'       => $resolutionRate,
                'avg_open_days'         => $healthRow['avg_open_days'] !== null ? round((float) $healthRow['avg_open_days'], 1) : 0.0,
                'unassigned_open'       => (int) ($healthRow['unassigned_open'] ?? 0),
            ],
            'status_breakdown' => [
                ['key' => 'closed',       'label' => 'Closed',       'count' => $statusCounts['closed']],
                ['key' => 'on_going',     'label' => 'On-Going',     'count' => $statusCounts['on_going']],
                ['key' => 'assigned',     'label' => 'Assigned',     'count' => $statusCounts['assigned']],
                ['key' => 'for_testing',  'label' => 'For Testing',  'count' => $statusCounts['for_testing']],
                ['key' => 'approved',     'label' => 'Approved',     'count' => $statusCounts['approved']],
                ['key' => 'for_approval', 'label' => 'For Approval', 'count' => $statusCounts['for_approval']],
                ['key' => 'rejected',     'label' => 'Rejected',     'count' => $statusCounts['rejected']],
            ],
            'series'           => $series,
            'priority'         => $priorityCounts,
            'department_load'  => $departmentsLoad,
            'recent_tickets'   => $recentTickets,
        ];
    }

    private function _buildTicketTimeSeries($window, $deptId, $statusExpr)
    {
        $granularity = $window['granularity'];
        $buckets = [];

        if ($window['key'] === 'all') {
            // Span from earliest to latest ticket month (capped to 12 months ending at latest activity)
            $this->db->select('MIN(created_at) AS min_dt, MAX(created_at) AS max_dt', FALSE);
            $this->db->from('tickets');
            if ($deptId !== null) {
                $this->db->where('department_id', $deptId);
            }
            $bounds = $this->db->get()->row_array();
            $currentMonth = new DateTimeImmutable('first day of this month');
            $endMonth = $currentMonth;
            if (!empty($bounds['max_dt'])) {
                $latest = (new DateTimeImmutable($bounds['max_dt']))->modify('first day of this month');
                if ($latest > $currentMonth || $latest < $currentMonth->modify('-11 months')) {
                    $endMonth = $latest;
                }
            }
            $startMonth = $endMonth->modify('-5 months');
            if (!empty($bounds['min_dt'])) {
                $earliest = (new DateTimeImmutable($bounds['min_dt']))->modify('first day of this month');
                $twelveAgo = $endMonth->modify('-11 months');
                $startMonth = $earliest < $twelveAgo ? $twelveAgo : $earliest;
                if ($startMonth > $endMonth->modify('-5 months')) {
                    $startMonth = $endMonth->modify('-5 months');
                }
            }
            $cursor = $startMonth;
            while ($cursor <= $endMonth) {
                $k = $cursor->format('Y-m');
                $buckets[$k] = [
                    'key'     => $k,
                    'label'   => $cursor->format('M Y'),
                    'short'   => $cursor->format('M'),
                    'created' => 0,
                    'closed'  => 0,
                ];
                $cursor = $cursor->modify('+1 month');
            }
            $createdStart = $startMonth->format('Y-m-d 00:00:00');
            $createdEnd   = $endMonth->modify('last day of this month')->format('Y-m-d 23:59:59');
        } elseif ($granularity === 'day') {
            $cursor = $window['start_dt'];
            for ($i = 0; $i < $window['buckets']; $i++) {
                $k = $cursor->format('Y-m-d');
                $buckets[$k] = [
                    'key'     => $k,
                    'label'   => $cursor->format('M j, Y'),
                    'short'   => $window['buckets'] <= 7 ? $cursor->format('D j') : $cursor->format('M j'),
                    'created' => 0,
                    'closed'  => 0,
                ];
                $cursor = $cursor->modify('+1 day');
            }
            $createdStart = $window['start'];
            $createdEnd   = $window['end'];
        } elseif ($granularity === 'week') {
            // Weekly buckets aligned to Monday
            $startMonday = $window['start_dt']->modify('monday this week');
            $endDt = new DateTimeImmutable('now');
            $cursor = $startMonday;
            while ($cursor <= $endDt) {
                $k = $cursor->format('o-W');
                $buckets[$k] = [
                    'key'     => $k,
                    'label'   => 'Week of ' . $cursor->format('M j'),
                    'short'   => $cursor->format('M j'),
                    'created' => 0,
                    'closed'  => 0,
                ];
                $cursor = $cursor->modify('+1 week');
            }
            $createdStart = $startMonday->format('Y-m-d 00:00:00');
            $createdEnd   = $window['end'];
        } else {
            // Monthly buckets
            $cursor = $window['start_dt'];
            for ($i = 0; $i < $window['buckets']; $i++) {
                $k = $cursor->format('Y-m');
                $buckets[$k] = [
                    'key'     => $k,
                    'label'   => $cursor->format('M Y'),
                    'short'   => $cursor->format('M'),
                    'created' => 0,
                    'closed'  => 0,
                ];
                $cursor = $cursor->modify('+1 month');
            }
            $createdStart = $window['start'];
            $createdEnd   = $window['end'];
        }

        if ($granularity === 'day') {
            $createdBucketExpr = "DATE_FORMAT(tickets.created_at, '%Y-%m-%d')";
            $closedBucketExpr  = "DATE_FORMAT(COALESCE(tickets.updated_at, tickets.created_at), '%Y-%m-%d')";
        } elseif ($granularity === 'week') {
            $createdBucketExpr = "DATE_FORMAT(tickets.created_at, '%x-%v')";
            $closedBucketExpr  = "DATE_FORMAT(COALESCE(tickets.updated_at, tickets.created_at), '%x-%v')";
        } else {
            $createdBucketExpr = "DATE_FORMAT(tickets.created_at, '%Y-%m')";
            $closedBucketExpr  = "DATE_FORMAT(COALESCE(tickets.updated_at, tickets.created_at), '%Y-%m')";
        }

        // Created per bucket
        $this->db->select("$createdBucketExpr AS bucket_key, COUNT(*) AS cnt", FALSE);
        $this->db->from('tickets');
        $this->_applyDashboardFilters($createdStart, $createdEnd, $deptId, 'tickets.created_at');
        $this->db->group_by('bucket_key');
        foreach ($this->db->get()->result_array() as $row) {
            if (isset($buckets[$row['bucket_key']])) {
                $buckets[$row['bucket_key']]['created'] = (int) $row['cnt'];
            }
        }

        // Closed per bucket (using updated_at fallback to created_at)
        $this->db->select("$closedBucketExpr AS bucket_key, COUNT(*) AS cnt", FALSE);
        $this->db->from('tickets');
        $this->db->where("$statusExpr = 'closed'", NULL, FALSE);
        $this->_applyDashboardFilters($createdStart, $createdEnd, $deptId, 'COALESCE(tickets.updated_at, tickets.created_at)');
        $this->db->group_by('bucket_key');
        foreach ($this->db->get()->result_array() as $row) {
            if (isset($buckets[$row['bucket_key']])) {
                $buckets[$row['bucket_key']]['closed'] = (int) $row['cnt'];
            }
        }

        $labels = [];
        $fullLabels = [];
        $created = [];
        $closed = [];
        foreach ($buckets as $b) {
            $labels[]     = $b['short'];
            $fullLabels[] = $b['label'];
            $created[]    = $b['created'];
            $closed[]     = $b['closed'];
        }

        return [
            'labels'      => $labels,
            'full_labels' => $fullLabels,
            'created'     => $created,
            'closed'      => $closed,
        ];
    }
}