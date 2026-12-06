@php
    $srcFlashNotifications = [];

    foreach (['success', 'error', 'warning', 'info'] as $srcFlashType) {
        $srcFlashMessage = session($srcFlashType);
        if (is_string($srcFlashMessage) && trim($srcFlashMessage) !== '') {
            $srcFlashNotifications[] = [
                'type' => $srcFlashType,
                'message' => $srcFlashMessage,
            ];
        }
    }

    $srcValidationMessages = $errors->any() ? $errors->all() : [];
    if (isset($validationErrors) && $validationErrors->isNotEmpty()) {
        $srcValidationMessages = array_values(array_unique(array_merge(
            $srcValidationMessages,
            $validationErrors->all()
        )));
    }
@endphp

@if ($srcFlashNotifications || $srcValidationMessages)
    <script>
        (function () {
            var flashNotifications = @json($srcFlashNotifications, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            var validationMessages = @json($srcValidationMessages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

            function showNotifications() {
                if (typeof window.Swal === 'undefined') {
                    console.error('SweetAlert2 no está disponible para mostrar las notificaciones.');
                    return;
                }

                var queue = flashNotifications.map(function (notification) {
                    var titles = {
                        success: '¡Operación exitosa!',
                        error: 'No se pudo completar',
                        warning: 'Atención',
                        info: 'Información'
                    };

                    return {
                        title: titles[notification.type],
                        text: notification.message,
                        icon: notification.type,
                        confirmButtonColor: '#9e1b24'
                    };
                });

                if (validationMessages.length) {
                    queue.push({
                        title: 'Revisa los datos ingresados',
                        text: validationMessages.join(' · '),
                        icon: 'error',
                        confirmButtonColor: '#9e1b24'
                    });
                }

                queue.reduce(function (previous, options) {
                    return previous.then(function () {
                        return window.Swal.fire(options);
                    });
                }, Promise.resolve());
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', showNotifications, { once: true });
            } else {
                showNotifications();
            }
        })();
    </script>
@endif
