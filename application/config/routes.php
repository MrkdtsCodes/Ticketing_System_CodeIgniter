<?php
defined('BASEPATH') or exit('No direct script access allowed');

$route['default_controller'] = 'Pages/displaylogin';
$route['404_override']       = '';
$route['translate_uri_dashes'] = FALSE;

// ─── AUTH ────────────────────────────────────────────────────────────────────
$route['login']           = 'Pages/displaylogin';
$route['validate/user']   = 'AuthProcess/VerifyUsrs';

// ─── ACCOUNT / EMPLOYEES (ADMIN RBAC) ────────────────────────────────────────
$route['employees']                             = 'Pages/displayEmployees';
$route['employees/create']                      = 'AuthProcess/createEmployee';
$route['employees/update/(:num)']               = 'AuthProcess/updateEmployee/$1';
$route['employees/soft-delete/(:num)']          = 'AuthProcess/softDeleteEmployee/$1';
$route['employees/restore/(:num)']              = 'AuthProcess/restoreEmployee/$1';
$route['tickets/account']                       = 'Pages/displayEmployees';
$route['tickets/updatedaccount']                = 'Pages/getUpdatedtableData';
$route['tickets/create/account']                = 'AuthProcess/createUser';
$route['tickets/update/account/(:num)']         = 'AuthProcess/updateUsr/$1';
$route['tickets/update/status/(:num)']          = 'AuthProcess/updtdStatus/$1';

// ─── DASHBOARD ───────────────────────────────────────────────────────────────
$route['tickets/dashboard']      = 'Pages/displayDashboard';
$route['tickets/dashboard/data'] = 'Pages/dashboardData';
$route['tickets/all']            = 'Pages/displayAllTckts';

// ─── NAVBAR ──────────────────────────────────────────────────────────────────
$route['navbar'] = 'Pages/displayNav';

// ─── CREATE TICKET ───────────────────────────────────────────────────────────
$route['tickets/create'] = 'Pages/displayCreateTickets';
$route['tickets/send']   = 'Tickets/CrtTickets';

// ─── VIEW / EDIT TICKET ──────────────────────────────────────────────────────
$route['tickets/view/(:any)']   = 'Tickets/Viewtckts/$1';
$route['tickets/update/(:any)'] = 'Tickets/UpdateTckts/$1';

// ─── TICKET DETAILS PAGE ─────────────────────────────────────────────────────
$route['tickets/details/view/(:any)']          = 'Tickets/returnticketDetails/$1';
$route['tickets/Reassign/getemployees/(:num)'] = 'Tickets/getEmployeesForModal/$1';

// ─── ASSIGN / REASSIGN ───────────────────────────────────────────────────────
$route['tickets/assign/(:num)']             = 'Tickets/assignEmployee/$1';
$route['tickets/reassign/(:num)']           = 'Tickets/reassignDepartment/$1';       // Re-Assign Department
$route['tickets/reassignEmployee/(:num)']   = 'Tickets/reassignEmployeeOnly/$1';     // Re-Assign Employee only

// ─── COMMENTS ────────────────────────────────────────────────────────────────
$route['tickets/comment/(:any)'] = 'Tickets/postComment/$1';

// ─── STATUS — specific routes FIRST, generic LAST ────────────────────────────
$route['tickets/status/rejected/(:num)']    = 'Tickets/updateStatusReject/$1';
$route['tickets/status/approved/(:num)']    = 'Tickets/updateStatus/Approved/$1';
$route['tickets/status/ongoing/(:any)/(:num)']     = 'Tickets/updatePriorityAndStatus/on going/$1/$2';
$route['tickets/status/fortesting/(:any)/(:num)']  = 'Tickets/updatePriorityAndStatus/For Testing/$1/$2';
$route['tickets/status/closed/(:any)/(:num)']  = 'Tickets/updatePriorityAndStatus/Closed/$1/$2';
// $route['tickets/status/failtest/(:num)']    = 'Tickets/updateStatus/On Going/$1';
// $route['tickets/status/closed/(:num)']      = 'Tickets/updateStatusClosed/$1';

// ─── APPROVAL PAGE ───────────────────────────────────────────────────────────
$route['tickets/approval'] = 'Pages/displayApprvlPgs';

// ─── START WORKING (AJAX) ────────────────────────────────────────────────────
$route['tickets/working/(:num)'] = 'Tickets/strtWrking/$1';

// ─── LOGOUT ──────────────────────────────────────────────────────────────────
$route['Logout'] = 'AuthProcess/Logout';

// ─── Refactored files ─────────────────────────────────────────────────────────

$route['refactored'] = 'Tickets/refactoredTckttables';
$route['test/ajax'] = 'Tickets/testing';
// $route['test/page2/(:num)'] = 'Tickets/pagination_page2/$1';
$route['test/page2/(:num)/(:num)'] = 'Tickets/pagination_pages/$1/$2';

$route['test/pageCount'] = 'Tickets/pageCount';

$route['get/all/forPagination'] = 'Tickets/getallForPagination';

// ─── Testing files ─────────────────────────────────────────────────────────
$route['example_form'] = 'Pages/displayFormPage';
$route['example_to_controller'] = 'Tickets/controller_for_batch_update';

// ─── new creatiton of ticket ─────────────────────────────────────────────────────────

//display means show the UI

$route['all/tickets'] = 'Pages/dipslay_all_tickets';
$route['filterTicket'] = 'Tickets/filter_tickets';
// $route['filterTicket/(:num)'] = 'Tickets/applyTicketFilters/$1';

//create tickets
$route['create/tickets'] = 'Pages/create_ticket';
$route['ticket/creation'] = 'Tickets/ticket_creation';

//ticket/action/id
$route['ticket/(:any)/(:any)'] = 'Tickets/$1/$2';
$route['view/ticxkss'] = 'Tickets/new_view';

//ticket status
$route['approved/ticket'] = 'Tickets/approvedTicket';

//
$route['assign/employee'] = 'Tickets/assign_emp';

// move ticket
$route['ticket/move'] = 'Tickets/move_status';