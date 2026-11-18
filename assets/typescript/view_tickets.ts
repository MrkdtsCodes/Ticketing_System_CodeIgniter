document.addEventListener("DOMContentLoaded", () => {

    const base_url: string = 'http://localhost/Projects/TICKETING_SYSTEM/';

    interface SelectedEmployee {
        account_id: string;
        employee_id: string;
        employee_name: string;
        ticket_id: string;
    }

    interface it_mustBe {
        success: any[];
        assigned?: number;
        message?: string;
    }

    interface mv_ongoing {
        tckt_stage: string;
        tciket_id: number | string;
    }

    // ---------- ASSIGN (only when the Assign button exists) ----------
    const assign_btn: HTMLElement | null = document.getElementById('AssignEmployeeBtn');

    if (assign_btn) {
        const department_id: string = assign_btn.getAttribute('data-department_id') ?? "";
        const ticket_id: string = assign_btn.getAttribute('data-ticket_id') ?? "";
        const form = document.getElementById('assignForm') as HTMLFormElement | null;

        get_Employee(department_id);

        form?.addEventListener('submit', function (e) {
            e.preventDefault();
            const employee_container = document.getElementById('assign-employee-dropdown');
            if (!employee_container) return;

            const checked = employee_container.querySelectorAll<HTMLInputElement>('input[type="checkbox"]:checked');

            const employees: SelectedEmployee[] = Array.from(checked).map(cb => ({
                account_id: cb.value,
                employee_id: cb.dataset.employee_id ?? "",
                employee_name: cb.dataset.employee_name ?? "",
                ticket_id: ticket_id
            }));

            assign_emp(employees);
        });
    }

    // ---------- ON-GOING (only when its button exists) ----------
    const on_going_bttn: NodeListOf<HTMLElement> =
    document.querySelectorAll(".mv_btn");

    on_going_bttn.forEach(button => {

        button.addEventListener('click', function (e) {
            e.preventDefault();

            const stage = button.getAttribute('data-tckt_stage') ?? "";
            const tid = button.getAttribute('data-ticket_id') ?? "";

            mv_tckt_ongoing(stage, tid);
        });

    });
    // ---------- FUNCTIONS ----------
    async function assign_emp(employees: SelectedEmployee[] = []) {
        if (employees.length === 0) {
            alert("You must choose 1 or More Employees");
            return;
        }

        try {
            const response = await fetch(base_url + 'assign/employee', {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ employees })
            });

            const result: it_mustBe = await response.json();
            // console.table(result);

            if (!response.ok || !result.success) {
                throw new Error(result.message ?? `Request failed: ${response.status}`);
            }
            console.log("The Output is: ", result);
            alert(`${result.assigned} employee(s) assigned.`);
            // window.location.reload();
        } catch (error) {
            console.error(error);
            alert('Could not assign employees. Please try again.');
        }
    }

    async function get_Employee(department_id: string) {
        if (!department_id) return;

        const response = await fetch(base_url + 'tickets/Reassign/getemployees/' + department_id);

        type Employee = {
            account_id: string;
            employee_fullname: string;
            dept_name: string;
            id: string;
            employee_id: string;
        };

        const text: Employee[] = await response.json();

        let html: string = '';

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

        const employee_div: HTMLElement | null = document.getElementById('assign-employee-dropdown');
        if (employee_div) {
            employee_div.innerHTML = html;
        }
    }

    async function mv_tckt_ongoing(stage: string, tid: string)
    {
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

            alert(`${result.assigned} employee(s) assigned.`);
            location.reload();
        } catch (error) {
            console.error(error);
            alert('Could not assign employees. Please try again.');
        }
    }
});