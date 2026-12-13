$(function(){
    const base_url = 'http://localhost/Projects/TICKETING_SYSTEM/';

    let Selected_id = [];
    
    $(document).on('change', 'select[name="ticket_list"]', function(e){
        const action = $(this).val();

        //binabalik niya sa default yung value ng select element natin 
        $(this).prop('selectedIndex', "");
        const ticketId = $(this).data('tckt_id');

        const ticketcode = $(this).data('tckt_code');
        const ticket_author = $(this).data('author_name');
        
        if (action === 'view') {
            window.location.href = base_url + 'ticket/view/' + ticketId;
        }

        if (action  === "approved"){ 
            let modal = $('#approveModal');
            modal.attr('data-active-ticket', ticketId);
            $('#modal-code').html(ticketcode);
            $('#modal-author').html(ticket_author);

            modal.css("display", "block");
            console.log("The ticket id is: ",ticketId);
        }

        // if(action === "rejected"){
        //     //set up ajax call 
        //     $.ajax({
        //         url: ,
        //         type:,
        //         dataType: 'obj',
        //         data: ,
        //         success: function(){

        //         }, error: function(){
        //             console.error("The Error is: ",error);
        //         }
        //     })
        //     // return the message

        // }
    });

    $('#approveModal').on("submit", function(e){
        e.preventDefault();
        let ticketId = $(this).attr('data-active-ticket');
        let priority = $('#approveForm input[name="modal_priority"]:checked').val();
        console.log(ticketId);

        $.ajax({
            url: base_url + "approved/ticket",
            dataType: "json",
            type: "POST",
            data: {
                ticket_status: "approved",
                ticket_id: ticketId,
                ticket_priority: priority
            },

            success: function(response) {
                console.log("API: ", response);
                $('#approveModal').hide();

                if (!response || !response.status) {
                    console.error('Approval response missing status:', response);
                    return;
                }

                if (response.status === "approved") {
                    window.location.href = base_url + "ticket/view/" + ticketId;
                } else if (response.status === "no_changes") {
                    if (window.notify) window.notify.warning("Ticket was already updated.");
                } else if (response.status === "failed") {
                    if (window.notify) window.notify.error("Approval failed. Please try again.");
                }
            },

            error: function(error) {
                console.error("Error:", error);
                if (window.notify) window.notify.error("Could not approve ticket.");
            }
        });
    });

    $('#backbutton, #cancelApprove').on('click', function() {
        let modal = $('#approveModal');

        const activeTicketId = modal.attr('data-active-ticket');

        if (activeTicketId) {
            $(`select[data-tckt_id="${activeTicketId}"]`).val('');
        }
        modal.hide();
    });
});