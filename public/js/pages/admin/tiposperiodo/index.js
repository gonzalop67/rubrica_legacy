function confirmarEliminacion(idTipoPeriodo) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: "El Tipo de Periodo será enviado a la papelera.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`${base_url}/tipos_periodo/${idTipoPeriodo}/delete`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success || data.ok) {
                        Swal.fire(
                            '¡Eliminado!',
                            data.message || data.mensaje,
                            'success'
                        ).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', data.message || data.mensaje, 'error');
                    }
                })
                .catch(() => {
                    Swal.fire('Error', 'No se pudo comunicar con el servidor.', 'error');
                });
        }
    });
}
