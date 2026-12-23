$(document).ready(function() {

    $('#step1').find('.gdBtn').on('click', () => {
        getData();
    });

    $('#step2').find('.gdBtn').on('click', () => {
        validateToken();
    });

    async function getData() {
        let url = "/api/account/gdtoken/request";

        try {
            const response = await fetch(url);
            if(!response.ok) {
                throw new Error("error");
            }

            const result = await response.json();

            $('#step1').find(".gdInput").val(result.token)

        } catch(error) {
            console.log(error);
        }
    }

    async function validateToken() {
        let url = "/api/account/gdtoken/validate";

        const username = $('#step2').find('.gdInput').val();

        try {
            const response = await fetch(url + "?" + new URLSearchParams({gd_username: username}));
            if(!response.ok) {
                throw new Error("error");
            }

            const result = await response.json();

            if(result.success == true) {
                $('#step2').find(".gdBtn").val("Validation Successful!").prop("disabled", true);
                $('#step2').find(".gdInput").prop("disabled", true);
            } else {
                $('#step2').find(".gdBtn").val("Validation Failed, Try again later!")
            }

        } catch(error) {
            console.log(error);
        }
    }
});