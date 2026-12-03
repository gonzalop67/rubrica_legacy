document.addEventListener('DOMContentLoaded', function () {
    const formulario = document.getElementById('formulario');
    const inputId = document.getElementById('id_area');
    const btnSubmit = document.getElementById('btn-submit');

    if (formulario) {
        formulario.addEventListener('submit', function (e) {
            e.preventDefault();

            // Limpiar errores previos
            document.querySelectorAll('.help-block.text-danger').forEach(el => {
                el.style.display = 'none';
                el.textContent = '';
            });

            const idArea = inputId ? inputId.value : '';
            const url = idArea
                ? `${base_url}/areas/${idArea}/update`
                : `${base_url}/areas`;

            const formData = new FormData(formulario);
            btnSubmit.disabled = true;

            fetch(url, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                btnSubmit.disabled = false;

                if (data.success || data.ok) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: data.message || data.mensaje
                    }).then(() => {
                        window.location.href = `${base_url}/areas`;
                    });
                } else if (data.errors) {
                    Object.keys(data.errors).forEach(campo => {
                        const spanError = document.getElementById(`error-${campo}`);
                        if (spanError) {
                            spanError.textContent = data.errors[campo];
                            spanError.style.display = 'block';
                        }
                    });
                } else {
                    Swal.fire('Error', data.message || data.mensaje || 'Ocurrió un error inesperado.', 'error');
                }
            })
            .catch(() => {
                btnSubmit.disabled = false;
                Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
            });
        });
    }
});
