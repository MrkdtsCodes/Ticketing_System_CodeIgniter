$(function() {
    const base_url = 'http://localhost/Projects/TICKETING_SYSTEM/';


    const selectedDeptId = $('#department_dropdown').data('selected_id');

    //getting the department dropdown options
    $.ajax({
        url: base_url + "Pages/dsplyDept",
        type:"GET",
        dataType: "json", 
        // data: {}, // nillagay dito kung ano yung gusto mong ipadala sa server 
        // contentType: "HTML", //anong response yung ipapadala mo
        success: function(response){
            console.log(response);

            let optionsHtml = '<option value="" disabled selected>Select Department</option>';

            $('#department_dropdown')
                .html(`<option disabled selected>Select Department</option`);

            response.forEach(dept => {
                const isSelected = String(dept.id) === String(selectedDeptId) ? 'selected' : '';

                optionsHtml += `<option value="${dept.id}" ${isSelected}>${dept.dept_name}</option>`;
            }); 
            
            $('#department_dropdown').html(optionsHtml);
            },error: function(error){
            console.error("The Error is: ",error);
        }
    });

    $( "#create_ticket_form" ).on( "submit", function( event ) {
        event.preventDefault();

        const form = $('#create_ticket_form')[0];
        const formdata = new FormData(form);

        const subject_feild = $("[name='subject']").val().trim();
        const description_feild = $("[name='description']").val().trim();
        const deprt_feild =$('[name="department"]').val();

        let isValid = true;              

        if (subject_feild === "") {
            $('#error_subject')
                .html("Subject is required")
                .addClass('text-red-500');
            isValid = false;             
        }

        if (description_feild === "") {
            $('#error_description')
                .html("Description is required")
                .addClass('text-red-500 p-2');
            isValid = false;
        }

        if (!deprt_feild) {
            $('#error_depertment')
                .text("Please select a department")
                .addClass('text-red-500');;
            isValid = false;
        }

        if (!isValid) return;      

        fetch(
        base_url + 'ticket/creation',
        {
            method: 'POST',
            //headers: {'Content-Type': 'application/json'},
            body: formdata
        }
        )
        .then(response => {
            console.log("DATA RECEIVED");  
            return response.text()})
        .then(data => {
            console.log(data);
            if (window.notify) {
                window.notify.success(data);
            } else {
                alert(data);
            }
        })
        .catch(error => {
            console.error(error);
            if (window.notify) {
                window.notify.error('Could not create ticket. Please try again.');
            }
        });
    });
});