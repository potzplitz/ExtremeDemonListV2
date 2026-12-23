$(document).ready(function() {
    const $token = $('#step1 .gdInput');
    const $username = $('#step2 .gdInput');
    const $verify = $('#step2 .gdBtn');

    // einzige Stelle, die Felder und Buttons an- oder ausschaltet
    function setStep(step) {
        $('#step1 .request').prop('disabled', step !== 1);
        $('#step1 .gdInput, #step1 .copy').prop('disabled', step !== 2);
        $('#step2 .gdInput, #step2 .gdBtn').prop('disabled', step !== 2);
        $('#step3 .link').prop('disabled', step !== 3);
        $('#step3 .unlink').prop('disabled', step !== 4);
    }

    function restart() {
        $token.val('');
        $username.val('');
        $verify.val('Verify Token');
        setStep(1);
    }

    async function api(action, params = null) {
        const query = params ? '?' + new URLSearchParams(params) : '';
        const response = await fetch('/api/account/gdtoken/' + action + query);
        if(!response.ok) {
            throw new Error(action + ': HTTP ' + response.status);
        }
        return response.json();
    }

    $('#step1 .request').on('click', async () => {
        try {
            const result = await api('request');
            $token.val(result.token);
            setStep(2);
        } catch(error) {
            console.log(error);
        }
    });

    $('#step1 .copy').on('click', () => {
        navigator.clipboard.writeText($token.val());
    });

    $verify.on('click', async () => {
        $verify.prop('disabled', true);

        try {
            const result = await api('validate', {gd_username: $username.val()});
            if(result.success) {
                $verify.val('Validation Successful!');
                setStep(3);
                return;
            }
            $verify.val('Validation Failed, Try again later!');
        } catch(error) {
            console.log(error);
        }

        $verify.prop('disabled', false);
    });

    $('#step3 .link').on('click', async () => {
        try {
            const result = await api('link');
            result.success ? setStep(4) : restart();
        } catch(error) {
            console.log(error);
        }
    });

    $('#step3 .unlink').on('click', async () => {
        try {
            await api('unlink');
            restart();
        } catch(error) {
            console.log(error);
        }
    });

    setStep(Number($('#gdLink').data('step')));
});