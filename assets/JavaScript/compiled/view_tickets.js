"use strict";
document.addEventListener("DOMContentLoaded", () => {
    const base_url = 'http://localhost/Projects/TICKETING_SYSTEM/';
    // ---------- ASSIGN (only when the Assign button exists) ----------
    const assign_btn = document.getElementById('AssignEmployeeBtn');
    if (assign_btn) {
        const department_id = assign_btn.getAttribute('data-department_id') ?? "";
        const ticket_id = assign_btn.getAttribute('data-ticket_id') ?? "";
        const form = document.getElementById('assignForm');
        get_Employee(department_id);
        form?.addEventListener('submit', function (e) {
            e.preventDefault();
            const employee_container = document.getElementById('assign-employee-dropdown');
            if (!employee_container)
                return;
            const checked = employee_container.querySelectorAll('input[type="checkbox"]:checked');
            const employees = Array.from(checked).map(cb => ({
                account_id: cb.value,
                employee_id: cb.dataset.employee_id ?? "",
                employee_name: cb.dataset.employee_name ?? "",
                ticket_id: ticket_id
            }));
            assign_emp(employees);
        });
    }
    // ---------- ON-GOING (only when its button exists) ----------
    const on_going_bttn = document.querySelectorAll(".mv_btn");
    on_going_bttn.forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();
            const stage = button.getAttribute('data-tckt_stage') ?? "";
            const tid = button.getAttribute('data-ticket_id') ?? "";
            mv_tckt_ongoing(stage, tid);
        });
    });
    const notifyApi = window.notify;
    // ---------- FUNCTIONS ----------
    async function assign_emp(employees = []) {
        if (employees.length === 0) {
            if (notifyApi)
                notifyApi.warning("Choose at least 1 employee.");
            else
                alert("You must choose 1 or More Employees");
            return;
        }
        try {
            const response = await fetch(base_url + 'assign/employee', {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ employees })
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message ?? `Request failed: ${response.status}`);
            }
            if (notifyApi)
                notifyApi.success(`${result.assigned} employee(s) assigned.`);
            else
                alert(`${result.assigned} employee(s) assigned.`);
            setTimeout(() => location.reload(), 900);
        }
        catch (error) {
            console.error(error);
            if (notifyApi)
                notifyApi.error('Could not assign employees. Please try again.');
            else
                alert('Could not assign employees. Please try again.');
        }
    }
    async function get_Employee(department_id) {
        if (!department_id)
            return;
        const response = await fetch(base_url + 'tickets/Reassign/getemployees/' + department_id);
        const text = await response.json();
        let html = '';
        text.forEach(element => {
            html += `
                <label class="flex items-center gap-2 p-1 cursor-pointer">
                    <input type="checkbox" name="employee_ids[]" value="${element.account_id}"
                        data-employee_id="${element.account_id}"
                        data-employee_name="${element.employee_fullname}"
                        >
                    ${element.employee_fullname}
                </label>
            `;
        });
        const employee_div = document.getElementById('assign-employee-dropdown');
        if (employee_div) {
            employee_div.innerHTML = html;
        }
    }
    async function mv_tckt_ongoing(stage, tid) {
        console.log(stage);
        const payload = {
            stage: stage,
            tid: tid
        };
        try {
            const response = await fetch(base_url + 'ticket/move', {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ payload })
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message ?? `Request failed: ${response.status}`);
            }
            if (notifyApi)
                notifyApi.success(`Ticket moved to ${stage.replace('_', ' ')}.`);
            else
                alert(`Ticket moved to ${stage.replace('_', ' ')}.`);
            setTimeout(() => location.reload(), 900);
        }
        catch (error) {
            console.error(error);
            if (notifyApi)
                notifyApi.error('Could not move ticket status. Please try again.');
            else
                alert('Could not move ticket status. Please try again.');
        }
    }
});
//# sourceMappingURL=view_tickets.js.map