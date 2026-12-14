<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        @if(session()->has('swal'))
            @php
                $swal = session('swal');
            @endphp
            Swal.fire({
                title: {!! json_encode($swal['title'] ?? '¡Éxito!') !!},
                text: {!! json_encode($swal['text'] ?? '') !!},
                icon: {!! json_encode($swal['icon'] ?? 'success') !!},
                confirmButtonColor: {!! json_encode($swal['confirmButtonColor'] ?? '#1d4ed8') !!},
                confirmButtonText: 'Aceptar',
                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#1e293b'
            });
        @endif
    });

    window.addEventListener('swal', event => {
        const data = Array.isArray(event.detail) ? event.detail[0] : event.detail;
        if (!data) return;
        
        Swal.fire({
            title: data.title || 'Información',
            text: data.text || '',
            icon: data.icon || 'info',
            confirmButtonColor: data.confirmButtonColor || '#1d4ed8',
            confirmButtonText: 'Aceptar',
            background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#1e293b'
        });
    });
</script>
