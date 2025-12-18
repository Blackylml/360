document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('actionBtn');
    
    btn.addEventListener('click', function() {
        console.log('Acción registrada en el sistema');
        alert('Operación realizada con éxito');
    });

    function validateInput(input) {
        return input.trim() !== '';
    }
});
